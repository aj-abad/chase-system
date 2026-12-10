using System;
using System.IO;
using System.Threading;
using System.Web.Script.Serialization;

internal sealed class LegacySettings
{
    public DatabaseTarget Database { get; set; }
    public string AppKey { get; set; }
    public string PreviousKeys { get; set; }
    public string ReverbSecret { get; set; }
    public string SmsSource { get; set; }
    public string SmsSourceName { get; set; }
    public int LegacyBackupIntervalSeconds { get; set; }
    public int LegacyBackupCount { get; set; }
    public string LegacyPgDump { get; set; }

    public LegacySettings()
    {
        LegacyBackupIntervalSeconds = 28800;
        LegacyBackupCount = 20;
    }

    public static LegacySettings Read(string php, string server, string data, CancellationToken token)
    {
        var file = Path.Combine(data, ".env");
        if (!File.Exists(file))
            file = Path.Combine(data, "app", "server", ".env");
        if (!File.Exists(file))
            return new LegacySettings();

        var command = RuntimeProcess.PhpCommand(php, server, "launcher-connection.php --legacy " + RuntimeProcess.Quote(file));
        var result = Run(command, token);
        if (result == null)
            throw new InvalidOperationException("Chase could not import the previous settings. Check the legacy settings file before continuing.");
        return result;
    }

    public static bool HasFiles(string data)
    {
        return File.Exists(Path.Combine(data, ".env")) ||
            File.Exists(Path.Combine(data, "app", "server", ".env"));
    }

    public static DatabaseTarget ReadHeadless(string php, string server, CancellationToken token)
    {
        if (!Supplied("DB_URL") && !(Supplied("DB_HOST") && Supplied("DB_DATABASE") && Supplied("DB_USERNAME")))
            return null;
        var command = RuntimeProcess.PhpCommand(php, server, "launcher-connection.php --process");
        foreach (var name in RuntimeProcess.PostgresVariables)
        {
            var value = Environment.GetEnvironmentVariable(name);
            if (value != null)
                command.EnvironmentVariables[name] = value;
        }
        var result = Run(command, token);
        if (result == null || result.Database == null)
            throw new ArgumentException("Set a valid PostgreSQL connection in the headless process environment.");
        return result.Database;
    }

    private static LegacySettings Run(System.Diagnostics.ProcessStartInfo command, CancellationToken token)
    {
        using (var job = new WindowsJob())
        {
            var result = RuntimeProcess.Capture(job, command, token);
            if (result.ExitCode != 0)
                return null;
            try { return new JavaScriptSerializer().Deserialize<LegacySettings>(result.Output); }
            catch (ArgumentException) { return null; }
            catch (InvalidOperationException) { return null; }
        }
    }

    public static void ProtectLegacyFiles(string data)
    {
        ProtectLegacyFile(Path.Combine(data, ".env"), Path.Combine(data, "legacy-settings.dpapi"));
        ProtectLegacyFile(Path.Combine(data, "app", "server", ".env"), Path.Combine(data, "legacy-app-settings.dpapi"));
    }

    private static void ProtectLegacyFile(string file, string archive)
    {
        if (!File.Exists(file))
            return;
        SettingsFiles.WriteProtected(archive, File.ReadAllBytes(file));
        File.Delete(file);
    }

    private static bool Supplied(string name)
    {
        return !string.IsNullOrWhiteSpace(Environment.GetEnvironmentVariable(name));
    }
}
