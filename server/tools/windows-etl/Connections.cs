using System.Data.Common;
using System.Data.Odbc;
using System.Globalization;
using System.Text.RegularExpressions;
using Microsoft.Win32;
using Npgsql;

internal sealed class LegacySettings
{
    private readonly string original;
    private readonly string password;
    public string ConnectionString { get; }

    private LegacySettings(string original, string password, string connectionString)
    {
        this.original = original;
        this.password = password;
        ConnectionString = connectionString;
    }

    public const string DefaultRestoreInstance = @"(localdb)\MSSQLLocalDB";

    public static LegacySettings ForRestore(string instance)
    {
        var server = instance.Trim();
        if (server.Length == 0) server = DefaultRestoreInstance;
        if (server.Equals(Environment.MachineName, StringComparison.OrdinalIgnoreCase))
            server = ".";
        else if (server.StartsWith(Environment.MachineName + "\\", StringComparison.OrdinalIgnoreCase))
            server = "." + server[Environment.MachineName.Length..];
        if (!Regex.IsMatch(server, @"\A(?:\(localdb\)\\[a-z\d_.-]+|(?:\.|localhost|127\.0\.0\.1)(?:\\[a-z\d_.$-]+)?(?:,\d{1,5})?)\z",
            RegexOptions.IgnoreCase | RegexOptions.CultureInvariant))
            throw new ArgumentException(@"Select a local SQL Server instance, such as (localdb)\MSSQLLocalDB or .\SQLEXPRESS.");

        var builder = new DbConnectionStringBuilder
        {
            ["Server"] = server,
            ["Database"] = "master",
            ["Integrated Security"] = "True",
            ["Encrypt"] = "No",
            ["TrustServerCertificate"] = "Yes"
        };
        return Parse(builder.ConnectionString);
    }

    public LegacySettings ForDatabase(string name)
    {
        var builder = new OdbcConnectionStringBuilder(ConnectionString) { ["Database"] = name };
        return new LegacySettings(original, password, builder.ConnectionString);
    }

    public static LegacySettings Parse(string text)
    {
        var source = new DbConnectionStringBuilder();
        try { source.ConnectionString = text; }
        catch (ArgumentException) { throw new ArgumentException("Enter a valid SQL Server connection string."); }
        string Read(params string[] keys) => keys
            .Select(key => source.TryGetValue(key, out var value) ? Convert.ToString(value, CultureInfo.InvariantCulture) : null)
            .FirstOrDefault(value => !string.IsNullOrWhiteSpace(value)) ?? "";
        bool Enabled(string value) => value.Equals("true", StringComparison.OrdinalIgnoreCase)
            || value.Equals("yes", StringComparison.OrdinalIgnoreCase)
            || value.Equals("sspi", StringComparison.OrdinalIgnoreCase) || value == "1";

        var server = Read("Server", "Data Source", "Address", "Addr", "Network Address");
        var database = Read("Database", "Initial Catalog");
        if (string.IsNullOrWhiteSpace(server) || string.IsNullOrWhiteSpace(database))
            throw new ArgumentException("Include the legacy SQL Server and database in the connection string.");

        using var drivers = Registry.LocalMachine.OpenSubKey(@"SOFTWARE\ODBC\ODBCINST.INI\ODBC Drivers");
        var driver = Read("Driver").Trim('{', '}');
        if (driver.Length == 0)
            driver = new[] { "ODBC Driver 17 for SQL Server", "ODBC Driver 18 for SQL Server" }
                .FirstOrDefault(name => drivers?.GetValue(name) != null) ?? "";
        if (driver is not ("ODBC Driver 17 for SQL Server" or "ODBC Driver 18 for SQL Server")
            || drivers?.GetValue(driver) == null)
            throw new InvalidOperationException("Install Microsoft ODBC Driver 17 or 18 for SQL Server (x64).");

        var target = new OdbcConnectionStringBuilder { Driver = driver };
        target["Server"] = server;
        target["Database"] = database;
        target["APP"] = "Chase ETL";
        var password = Read("Password", "Pwd");
        if (Enabled(Read("Trusted_Connection", "Integrated Security")))
            target["Trusted_Connection"] = "Yes";
        else
        {
            var username = Read("User ID", "UID", "User");
            if (username.Length == 0)
                throw new ArgumentException("Specify a SQL Server login or Integrated Security.");
            target["UID"] = username;
            target["PWD"] = password;
        }
        foreach (var key in new[] { "Encrypt", "TrustServerCertificate", "MultiSubnetFailover" })
        {
            var value = Read(key);
            if (value.Length != 0)
                target[key] = Enabled(value) ? "Yes" : "No";
        }
        if (Read("ApplicationIntent").Equals("ReadOnly", StringComparison.OrdinalIgnoreCase))
            target["ApplicationIntent"] = "ReadOnly";
        return new LegacySettings(text, password, target.ConnectionString);
    }

    public string Redact(string text)
    {
        var clean = text.Replace(original, "[connection string]").Replace(ConnectionString, "[connection string]");
        return password.Length == 0 ? clean : clean.Replace(password, "[password]");
    }
}

internal sealed class TargetSettings
{
    public string ConnectionString { get; }
    private readonly string password;

    private TargetSettings(NpgsqlConnectionStringBuilder builder)
    {
        ConnectionString = builder.ConnectionString;
        password = builder.Password ?? "";
    }

    public static FileStream Lock(string directory)
    {
        Directory.CreateDirectory(directory);
        try
        {
            return File.Open(Path.Combine(directory, "launcher.lock"), FileMode.OpenOrCreate, FileAccess.Write, FileShare.None);
        }
        catch (IOException error)
        {
            throw new IOException("Close Chase and any other importer using this installation before starting.", error);
        }
    }

    public static TargetSettings Read(string directory)
    {
        var file = Path.Combine(directory, ".env");
        if (!File.Exists(file))
            file = Path.Combine(directory, "app", "server", ".env");
        if (!File.Exists(file))
            throw new FileNotFoundException("Configure the PostgreSQL target in Chase-data/.env first.");
        var settings = ReadEnvironmentFile(file);
        string Get(string name, string fallback = "") => Environment.GetEnvironmentVariable(name)
            ?? (settings.TryGetValue(name, out var value) ? value : fallback);
        if (!Get("DB_CONNECTION", "pgsql").Equals("pgsql", StringComparison.OrdinalIgnoreCase))
            throw new ArgumentException("Select a PostgreSQL target in Chase-data/.env.");

        var builder = new NpgsqlConnectionStringBuilder
        {
            Host = Get("DB_HOST", "127.0.0.1"),
            Port = ParsePort(Get("DB_PORT", "5432")),
            Database = Get("DB_DATABASE", "rms"),
            Username = Get("DB_USERNAME", "chase"),
            Password = Get("DB_PASSWORD"),
            SearchPath = "public",
            ApplicationName = "Chase ETL",
            CommandTimeout = 0,
            Pooling = false,
            SslMode = Ssl(Get("DB_SSLMODE", "prefer"))
        };
        var url = Get("DB_URL");
        if (url.Length != 0)
            ApplyUrl(builder, url);
        return new TargetSettings(builder);
    }

    public string Redact(string text)
    {
        var clean = text.Replace(ConnectionString, "[connection string]");
        return password.Length == 0 ? clean : clean.Replace(password, "[password]");
    }

    private static int ParsePort(string value) =>
        int.TryParse(value, NumberStyles.None, CultureInfo.InvariantCulture, out var port) && port is > 0 and <= 65535
            ? port
            : throw new ArgumentException("The PostgreSQL port in Chase-data/.env is invalid.");

    private static SslMode Ssl(string value) => Enum.TryParse<SslMode>(value.Replace("-", ""), true, out var mode)
        ? mode : throw new ArgumentException("The PostgreSQL TLS mode in Chase-data/.env is invalid.");

    private static void ApplyUrl(NpgsqlConnectionStringBuilder builder, string text)
    {
        if (!Uri.TryCreate(text, UriKind.Absolute, out var url) || url.Scheme is not ("postgres" or "postgresql" or "pgsql")
            || url.Host.Length == 0 || url.AbsolutePath.Length <= 1)
            throw new ArgumentException("DB_URL in Chase-data/.env needs a PostgreSQL server and database.");
        builder.Host = url.Host;
        builder.Port = url.Port < 0 ? 5432 : url.Port;
        builder.Database = Uri.UnescapeDataString(url.AbsolutePath[1..]);
        if (url.UserInfo.Length > 0)
        {
            var credentials = url.UserInfo.Split(':', 2);
            builder.Username = Uri.UnescapeDataString(credentials[0]);
            builder.Password = credentials.Length == 2 ? Uri.UnescapeDataString(credentials[1]) : "";
        }
        foreach (var option in url.Query.TrimStart('?').Split('&', StringSplitOptions.RemoveEmptyEntries))
        {
            var pair = option.Split('=', 2);
            if (pair.Length == 2 && pair[0].Equals("sslmode", StringComparison.OrdinalIgnoreCase))
                builder.SslMode = Ssl(Uri.UnescapeDataString(pair[1]));
        }
    }

    private static Dictionary<string, string> ReadEnvironmentFile(string file)
    {
        var values = new Dictionary<string, string>(StringComparer.Ordinal);
        foreach (Match match in Regex.Matches(File.ReadAllText(file),
            """(?m)^\s*(?:export\s+)?([A-Z_]\w*)[ \t]*=[ \t]*(?:"((?:[^"\\]|\\.)*)"|'([^']*)'|([^\r\n#]*))"""))
        {
            var value = match.Groups[2].Success ? Regex.Replace(match.Groups[2].Value, """\\(["\\$])""", "$1")
                : match.Groups[3].Success ? match.Groups[3].Value : match.Groups[4].Value.Trim();
            if (!match.Groups[3].Success)
                value = Regex.Replace(value, @"\$\{([A-Z_]\w*)\}", variable =>
                    values.TryGetValue(variable.Groups[1].Value, out var previous) ? previous : variable.Value);
            values[match.Groups[1].Value] = value;
        }
        return values;
    }
}
