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

    public readonly string Folder;

    public BackupArchives(string installation)
    {
        Folder = Path.Combine(installation, "Chase backups");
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

    public string Create(string kind, DatabaseTarget database, BackupSettings settings, CancellationToken token)
    {
        var binary = string.IsNullOrWhiteSpace(settings.PgDumpPath)
            ? RuntimeProcess.FindExecutable("pg_dump.exe")
            : Path.GetFullPath(settings.PgDumpPath);
        if (binary == null || !File.Exists(binary))
            throw new InvalidOperationException("Choose pg_dump.exe in Backup settings or add it to PATH.");

        Directory.CreateDirectory(Folder);
        var date = DateTime.UtcNow.ToString("yyyyMMdd'T'HHmmssfff'Z'", CultureInfo.InvariantCulture);
        var name = Prefix(kind, database) + date + "-" + Guid.NewGuid().ToString("N").Substring(0, 8) + ".dump";
        var archive = Path.Combine(Folder, name);
        var partial = archive + ".partial";
        try
        {
            var command = DumpCommand(binary, partial, database);
            ProcessResult result;
            using (var job = new WindowsJob())
                result = RuntimeProcess.Capture(job, command, token);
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

    private static string Prefix(string kind, DatabaseTarget database)
    {
        var target = string.Join("\0", database.Host.ToLowerInvariant(), database.Port, database.Name);
        using (var sha = SHA256.Create())
        {
            var hash = BitConverter.ToString(sha.ComputeHash(Encoding.UTF8.GetBytes(target)), 0, 6);
            return kind + "-" + hash.Replace("-", "").ToLowerInvariant() + "-";
        }
    }

    private static ProcessStartInfo DumpCommand(string binary, string file, DatabaseTarget database)
    {
        // Force a literal database name even when it contains characters used in libpq connection strings.
        var literal = "dbname='" + database.Name.Replace("\\", "\\\\").Replace("'", "\\'") + "'";
        var command = new ProcessStartInfo(binary,
            "--no-password --format=custom --file " + RuntimeProcess.Quote(file)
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
