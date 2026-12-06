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

    public static string Install(string dataDirectory)
    {
        var destination = Path.Combine(dataDirectory, "app");
        using (var payload = Assembly.GetExecutingAssembly().GetManifestResourceStream("Chase.Payload.zip"))
        using (var sha = SHA256.Create())
        {
            var hash = Convert.ToBase64String(sha.ComputeHash(payload));
            var versionFile = Path.Combine(destination, "bundle.sha256");
            if (Directory.Exists(destination))
            {
                if (!File.Exists(versionFile) || File.ReadAllText(versionFile) != hash)
                    throw new InvalidOperationException(
                        "Chase-data contains a different release. Put this executable in a new folder.");
                return destination;
            }

            var temporary = Path.Combine(dataDirectory, "unpack-" + Guid.NewGuid().ToString("N"));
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
        }
        return destination;
    }

    public static void Configure(string server, string lanAddress, int spaPort, int apiPort, int reverbPort)
    {
        var path = Path.Combine(server, ".env");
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
