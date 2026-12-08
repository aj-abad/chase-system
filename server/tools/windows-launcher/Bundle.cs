using System;
using System.IO;
using System.IO.Compression;
using System.Reflection;
using System.Security.Cryptography;
using System.Text;
using System.Text.RegularExpressions;

internal static class Bundle
{
    private const string FirstLine = "# BEGIN CHASE LAUNCHER SETTINGS";
    private const string LastLine = "# END CHASE LAUNCHER SETTINGS";

    public static string Install(string dataDirectory, string bucket = "versions")
    {
        using (var payload = Assembly.GetExecutingAssembly().GetManifestResourceStream("Chase.Payload.zip"))
        using (var sha = SHA256.Create())
        {
            var hash = BitConverter.ToString(sha.ComputeHash(payload)).Replace("-", "").ToLowerInvariant();
            var packages = Path.Combine(dataDirectory, bucket);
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
                using (var zip = new ZipArchive(payload, ZipArchiveMode.Read))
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
            throw new IOException("Chase or the ETL tool is using this installation. Close it and retry.", error);
        }
    }

    public static string ConfigurationFile(string dataDirectory)
    {
        var path = Path.Combine(dataDirectory, ".env");
        var legacy = Path.Combine(dataDirectory, "app", "server", ".env");
        if (!File.Exists(path) && File.Exists(legacy))
        {
            var temporary = path + ".import";
            File.Copy(legacy, temporary, true);
            File.Move(temporary, path);
        }
        return path;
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

    public static void Configure(string dataDirectory, string server, string lanAddress, int spaPort, int apiPort, int reverbPort)
    {
        var path = ConfigurationFile(dataDirectory);
        var exists = File.Exists(path);
        var original = exists ? File.ReadAllText(path) : "";
        var content = original;
        if (!exists)
        {
            content = File.ReadAllText(Path.Combine(server, ".env.example"));
            content = Regex.Replace(content, "^APP_KEY=[^\\r\\n]*", "APP_KEY=base64:" + Secret(), RegexOptions.Multiline);
            content = Regex.Replace(content, "^REVERB_APP_SECRET=[^\\r\\n]*", "REVERB_APP_SECRET=" + Secret(), RegexOptions.Multiline);
        }

        var domains = "localhost:" + spaPort + ",127.0.0.1:" + spaPort;
        if (lanAddress != "127.0.0.1")
            domains += "," + lanAddress + ":" + spaPort;

        var newline = content.Contains("\r\n") ? "\r\n" : "\n";
        var block = string.Join(newline, new[] {
            FirstLine,
            "APP_URL=http://" + lanAddress + ":" + apiPort,
            "SANCTUM_STATEFUL_DOMAINS=" + domains,
            "CORS_ALLOWED_ORIGINS=http://" + domains.Replace(",", ",http://"),
            "SESSION_DOMAIN=null",
            "SESSION_SECURE_COOKIE=false",
            "REVERB_HOST=127.0.0.1",
            "REVERB_PORT=" + reverbPort,
            "REVERB_SCHEME=http",
            "REVERB_SERVER_HOST=0.0.0.0",
            "REVERB_SERVER_PORT=" + reverbPort,
            LastLine
        });

        var blockPattern = "(?ms)^" + FirstLine + "\\r?\\n.*?^" + LastLine + "(?=\\r?$)";
        content = Regex.Replace(content, blockPattern + "(?:\\r?\\n)?", "").TrimEnd('\r', '\n');
        if (content.Contains(FirstLine) || content.Contains(LastLine))
            throw new InvalidOperationException("The launcher settings in " + path + " have unmatched markers.");
        content += newline + newline + block + newline;
        if (content == original)
            return;

        var temporary = path + "." + Guid.NewGuid().ToString("N") + ".tmp";
        try
        {
            File.WriteAllText(temporary, content, new UTF8Encoding(false));
            if (exists)
                File.Replace(temporary, path, null);
            else
                File.Move(temporary, path);
        }
        finally
        {
            File.Delete(temporary);
        }
    }

    private static string Secret()
    {
        var bytes = new byte[32];
        using (var random = RandomNumberGenerator.Create())
            random.GetBytes(bytes);
        return Convert.ToBase64String(bytes);
    }
}
