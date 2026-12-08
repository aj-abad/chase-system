using System;
using System.IO;
using System.Web.Script.Serialization;

internal sealed class BackupSettings
{
    public const int MaxIntervalMinutes = 525600;
    public const int MaxRetention = 10000;

    public bool Enabled { get; set; }
    public int IntervalMinutes { get; set; }
    public int Retention { get; set; }
    public string PgDumpPath { get; set; }

    public BackupSettings()
    {
        Enabled = true;
        IntervalMinutes = 480;
        Retention = 20;
        PgDumpPath = "";
    }

    public static BackupSettings FromLegacy(LauncherConfiguration configuration)
    {
        var path = configuration.LegacyPgDump ?? "";
        return new BackupSettings
        {
            Enabled = configuration.LegacyBackupCount > 0,
            IntervalMinutes = Bound((int)Math.Ceiling(configuration.LegacyBackupIntervalSeconds / 60.0), MaxIntervalMinutes),
            Retention = configuration.LegacyBackupCount > 0 ? Bound(configuration.LegacyBackupCount, MaxRetention) : 20,
            PgDumpPath = string.Equals(path, "pg_dump", StringComparison.OrdinalIgnoreCase) ||
                string.Equals(path, "pg_dump.exe", StringComparison.OrdinalIgnoreCase) ? "" : path
        };
    }

    public static BackupSettings Read(string path)
    {
        if (!File.Exists(path))
            return new BackupSettings();
        var settings = new JavaScriptSerializer().Deserialize<BackupSettings>(File.ReadAllText(path));
        if (settings == null)
            throw new InvalidOperationException("The launcher could not read its backup settings.");
        settings.IntervalMinutes = Bound(settings.IntervalMinutes, MaxIntervalMinutes);
        settings.Retention = Bound(settings.Retention, MaxRetention);
        return settings;
    }

    public void Write(string path)
    {
        Directory.CreateDirectory(Path.GetDirectoryName(path));
        var temporary = path + "." + Guid.NewGuid().ToString("N") + ".tmp";
        try
        {
            File.WriteAllText(temporary, new JavaScriptSerializer().Serialize(this));
            if (File.Exists(path))
                File.Replace(temporary, path, null);
            else
                File.Move(temporary, path);
        }
        finally
        {
            File.Delete(temporary);
        }
    }

    private static int Bound(int value, int max)
    {
        return Math.Max(1, Math.Min(value, max));
    }
}
