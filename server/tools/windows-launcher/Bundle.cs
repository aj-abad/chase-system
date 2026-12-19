using System;
using System.IO;
using System.IO.Compression;
using System.Reflection;
using System.Security.Cryptography;

internal static class Bundle
{
    private const string PgDumpEntry = "postgresql/bin/pg_dump.exe";

    public static string Install(string dataDirectory)
    {
        using (var payload = Assembly.GetExecutingAssembly().GetManifestResourceStream("Chase.Payload.zip"))
            return Install(payload, Path.Combine(dataDirectory, "versions"));
    }

    public static string InstallPgDump(string dataDirectory)
    {
        var companion = Path.Combine(Path.GetDirectoryName(dataDirectory), "ChaseETL.exe");
        FileStream payload;
        try { payload = File.OpenRead(companion); }
        catch (FileNotFoundException) { return null; }

        using (payload)
        {
            try
            {
                using (var zip = new ZipArchive(payload, ZipArchiveMode.Read, true))
                    if (zip.GetEntry(PgDumpEntry) == null)
                        return null;
            }
            catch (InvalidDataException) { return null; } // Older ETL executables have no PostgreSQL archive.

            var directory = Install(payload, Path.Combine(dataDirectory, "backup-tools"));
            return Path.Combine(directory, PgDumpEntry.Replace('/', Path.DirectorySeparatorChar));
        }
    }

    private static string Install(Stream payload, string packages)
    {
        using (var sha = SHA256.Create())
        {
            payload.Position = 0;
            var hash = BitConverter.ToString(sha.ComputeHash(payload)).Replace("-", "").ToLowerInvariant();
            var destination = Path.Combine(packages, hash.Substring(0, 20));
            var versionFile = Path.Combine(destination, "bundle.sha256");
            if (Directory.Exists(destination))
            {
                if (!File.Exists(versionFile) || File.ReadAllText(versionFile) != hash)
                    throw new InvalidOperationException("The extracted Chase package has an invalid version marker.");
                return destination;
            }

            Directory.CreateDirectory(packages);
            var temporary = Path.Combine(packages, "new-" + Guid.NewGuid().ToString("N").Substring(0, 8));
            try
            {
                payload.Position = 0;
                using (var zip = new ZipArchive(payload, ZipArchiveMode.Read, true))
                    zip.ExtractToDirectory(temporary);
                File.WriteAllText(Path.Combine(temporary, "bundle.sha256"), hash);
                Directory.Move(temporary, destination);
            }
            finally
            {
                if (Directory.Exists(temporary))
                    Directory.Delete(temporary, true);
            }
            return destination;
        }
    }

    public static FileStream LockInstallation(string dataDirectory)
    {
        Directory.CreateDirectory(dataDirectory);
        try
        {
            return File.Open(Path.Combine(dataDirectory, "launcher.lock"), FileMode.OpenOrCreate,
                FileAccess.Write, FileShare.None);
        }
        catch (IOException error)
        {
            throw new IOException("Chase RMS or the ETL tool is using this installation. Close it and retry.", error);
        }
    }

    public static void InitializeStorage(string dataDirectory)
    {
        var storage = Path.Combine(dataDirectory, "storage");
        var legacy = Path.Combine(dataDirectory, "app", "server", "storage");
        if (!Directory.Exists(storage) && Directory.Exists(legacy))
        {
            var temporary = Path.Combine(dataDirectory, "storage-" + Guid.NewGuid().ToString("N").Substring(0, 8));
            try
            {
                CopyStorage(legacy, temporary);
                Directory.Move(temporary, storage);
            }
            finally
            {
                if (Directory.Exists(temporary))
                    Directory.Delete(temporary, true);
            }
        }
        foreach (var path in new[] { "framework/cache/data", "framework/sessions", "framework/views", "logs" })
            Directory.CreateDirectory(Path.Combine(storage, path));
    }

    private static void CopyStorage(string source, string destination)
    {
        if ((File.GetAttributes(source) & FileAttributes.ReparsePoint) != 0)
            throw new IOException("Move the linked storage folder into Chase-data/storage before upgrading.");
        Directory.CreateDirectory(destination);
        foreach (var file in Directory.EnumerateFiles(source))
        {
            if ((File.GetAttributes(file) & FileAttributes.ReparsePoint) != 0)
                throw new IOException("Move linked storage files into Chase-data/storage before upgrading.");
            File.Copy(file, Path.Combine(destination, Path.GetFileName(file)));
        }
        foreach (var directory in Directory.EnumerateDirectories(source))
            CopyStorage(directory, Path.Combine(destination, Path.GetFileName(directory)));
    }
}
