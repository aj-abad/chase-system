using System;
using System.Diagnostics;
using System.Globalization;
using System.IO;
using System.Linq;
using System.Security.Cryptography;
using System.Text;
using System.Threading;

internal sealed class BackupArchives
{
    private static readonly byte[] ArchiveMagic = Encoding.ASCII.GetBytes("PGDMP");
    private readonly string dataDirectory;

    public readonly string Folder;

    public BackupArchives(string installation, string dataDirectory)
    {
        Folder = Path.Combine(installation, "Chase backups");
        this.dataDirectory = dataDirectory;
    }

    public FileInfo[] List()
    {
        var directory = new DirectoryInfo(Folder);
        if (!directory.Exists)
            return new FileInfo[0];
        return directory.EnumerateFiles("*.dump")
            .Where(file => file.Extension.Equals(".dump", StringComparison.OrdinalIgnoreCase) &&
                (file.Attributes & FileAttributes.ReparsePoint) == 0)
            .OrderByDescending(file => file.LastWriteTimeUtc)
            .ThenByDescending(file => file.Name, StringComparer.Ordinal)
            .ToArray();
    }

    public void Delete(string name)
    {
        var archive = List().SingleOrDefault(file => string.Equals(file.Name, name, StringComparison.Ordinal));
        if (archive != null)
            archive.Delete();
    }

    public FileInfo[] Automatic(DatabaseTarget database)
    {
        var prefix = Prefix("auto", database);
        return List().Where(file => file.Name.StartsWith(prefix, StringComparison.Ordinal)).ToArray();
    }

    public FileInfo LatestAutomaticOrUpgrade(DatabaseTarget database)
    {
        var automatic = Prefix("auto", database);
        var upgrade = Prefix("upgrade", database);
        return List().FirstOrDefault(file => file.Name.StartsWith(automatic, StringComparison.Ordinal) ||
            file.Name.StartsWith(upgrade, StringComparison.Ordinal));
    }

    public string Create(string kind, DatabaseTarget database, BackupSettings settings, CancellationToken token,
        Action<string> reportProgress = null)
    {
        var binary = string.IsNullOrWhiteSpace(settings.PgDumpPath)
            ? Bundle.InstallPgDump(dataDirectory) ?? RuntimeProcess.FindExecutable("pg_dump.exe")
            : Path.GetFullPath(settings.PgDumpPath);
        if (!File.Exists(binary))
            throw new InvalidOperationException("Put the current ChaseETL.exe beside ChaseRMS.exe or select pg_dump.exe in Backup settings.");

        Directory.CreateDirectory(Folder);
        var date = DateTime.UtcNow.ToString("yyyyMMdd'T'HHmmssfff'Z'", CultureInfo.InvariantCulture);
        var name = Prefix(kind, database) + date + "-" + Guid.NewGuid().ToString("N").Substring(0, 8) + ".dump";
        var archive = Path.Combine(Folder, name);
        var partial = archive + ".partial";
        try
        {
            var command = DumpCommand(binary, partial, database, kind == "upgrade");
            var elapsed = Stopwatch.StartNew();
            Action update = reportProgress == null ? (Action)null : () => reportProgress(Progress(partial, elapsed.Elapsed));
            ProcessResult result;
            using (var job = new WindowsJob())
                result = RuntimeProcess.Capture(job, command, token, update);
            if (result.ExitCode != 0)
                throw new InvalidOperationException("pg_dump failed. " + database.Redact(result.Error.Trim()));
            if (!HasArchiveHeader(partial))
                throw new IOException("pg_dump did not produce a complete archive.");

            token.ThrowIfCancellationRequested();
            File.Move(partial, archive);
            return name;
        }
        finally
        {
            File.Delete(partial);
        }
    }

    private static string Progress(string partial, TimeSpan elapsed)
    {
        var file = new FileInfo(partial);
        var time = TimeSpan.FromSeconds((long)elapsed.TotalSeconds).ToString("c", CultureInfo.InvariantCulture);
        var written = file.Exists ? file.Length : 0;
        return (written > 0 ? string.Format("{0:N1} MiB written", written / 1048576.0) : "Preparing archive")
            + " · " + time + " elapsed";
    }

    private static string Prefix(string kind, DatabaseTarget database)
    {
        var target = string.Join("\0", database.Host.ToLowerInvariant(), database.Port, database.Name);
        using (var sha = SHA256.Create())
        {
            var hash = BitConverter.ToString(sha.ComputeHash(Encoding.UTF8.GetBytes(target)), 0, 6);
            return kind + "-" + hash.Replace("-", "").ToLowerInvariant() + "-";
        }
    }

    private static ProcessStartInfo DumpCommand(string binary, string file, DatabaseTarget database, bool preUpgrade)
    {
        // Force a literal database name even when it contains characters used in libpq connection strings.
        var literal = "dbname='" + database.Name.Replace("\\", "\\\\").Replace("'", "\\'") + "'";
        var command = new ProcessStartInfo(binary,
            "--no-password --format=custom" + (preUpgrade ? " --compress=1" : "") + " --file " + RuntimeProcess.Quote(file)
            + " --dbname " + RuntimeProcess.Quote(literal)) { UseShellExecute = false };
        var environment = command.EnvironmentVariables;
        foreach (var key in new[] { "PGHOSTADDR", "PGSERVICE", "PGSERVICEFILE", "PGDATABASE" })
            environment.Remove(key);
        environment["PGHOST"] = database.Host;
        environment["PGPORT"] = database.Port;
        environment["PGUSER"] = database.Username;
        environment["PGPASSWORD"] = database.Password;
        environment["PGSSLMODE"] = database.SslMode;
        environment["PGCONNECT_TIMEOUT"] = "2";
        if (!string.IsNullOrEmpty(database.SslRootCert))
            environment["PGSSLROOTCERT"] = database.SslRootCert;
        if (!string.IsNullOrEmpty(database.SslCert))
            environment["PGSSLCERT"] = database.SslCert;
        if (!string.IsNullOrEmpty(database.SslKey))
            environment["PGSSLKEY"] = database.SslKey;
        return command;
    }

    private static bool HasArchiveHeader(string path)
    {
        if (!File.Exists(path))
            return false;
        using (var file = File.OpenRead(path))
        {
            var actual = new byte[ArchiveMagic.Length];
            return file.Length > actual.Length && file.Read(actual, 0, actual.Length) == actual.Length &&
                actual.SequenceEqual(ArchiveMagic);
        }
    }
}
