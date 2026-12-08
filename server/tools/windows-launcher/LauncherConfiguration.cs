using System;
using System.Threading;
using System.Web.Script.Serialization;

internal sealed class LauncherConfiguration
{
    public DatabaseTarget Database { get; set; }
    public int LegacyBackupIntervalSeconds { get; set; }
    public int LegacyBackupCount { get; set; }
    public string LegacyPgDump { get; set; }

    public static LauncherConfiguration Read(WindowsJob job, string php, string server, CancellationToken token)
    {
        var command = RuntimeProcess.PhpCommand(php, server, "launcher-config.php");
        var result = RuntimeProcess.Capture(job, command, token);
        if (result.ExitCode != 0)
            throw new InvalidOperationException("Chase could not load its PostgreSQL settings. Check Chase-data/.env.");
        var settings = new JavaScriptSerializer().Deserialize<LauncherConfiguration>(result.Output);
        if (settings == null || settings.Database == null || string.IsNullOrEmpty(settings.Database.Name))
            throw new InvalidOperationException("Choose a PostgreSQL database in Chase-data/.env.");
        return settings;
    }
}

internal sealed class DatabaseTarget
{
    public string Host { get; set; }
    public string Port { get; set; }
    public string Name { get; set; }
    public string Username { get; set; }
    public string Password { get; set; }
    public string SslMode { get; set; }
    public string SslRootCert { get; set; }
    public string SslCert { get; set; }
    public string SslKey { get; set; }

    public string Redact(string text)
    {
        return string.IsNullOrEmpty(Password) ? text : text.Replace(Password, "[password]");
    }
}
