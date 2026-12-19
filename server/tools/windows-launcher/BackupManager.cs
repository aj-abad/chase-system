using System;
using System.IO;
using System.Linq;
using System.Threading;
using System.Threading.Tasks;

internal sealed class BackupManager
{
    private readonly object gate = new object();
    private readonly string settingsFile;
    private BackupSettings settings;
    private int manualRequested;

    public readonly BackupArchives Archives;
    public Action<string, bool> Report { get; set; }

    public BackupManager(string installation, string data)
    {
        Archives = new BackupArchives(installation, data);
        settingsFile = Path.Combine(data, "backup-settings.json");
        settings = BackupSettings.Read(settingsFile);
    }

    public BackupSettings Settings
    {
        get { lock (gate) return settings; }
    }

    public void SaveSettings(BackupSettings value)
    {
        lock (gate)
        {
            value.Write(settingsFile);
            settings = value;
        }
    }

    public void InitializeSettings(LegacySettings configuration)
    {
        lock (gate)
        {
            if (!File.Exists(settingsFile))
                SaveSettings(BackupSettings.FromLegacy(configuration));
        }
    }

    public void RequestManual()
    {
        Interlocked.Exchange(ref manualRequested, 1);
    }

    public bool TakeManualRequest()
    {
        return Interlocked.Exchange(ref manualRequested, 0) == 1;
    }

    public void ShowStatus(string text, bool busy)
    {
        Console.WriteLine(text);
        if (Report != null)
            Report(text, busy);
    }
}

internal sealed class BackupSchedule : IDisposable
{
    private readonly BackupManager manager;
    private readonly DatabaseTarget database;
    private readonly CancellationTokenSource cancellation;
    private DateTime nextCheck;
    private BackupSettings previousSettings;
    private Task active;

    public BackupSchedule(BackupManager manager, DatabaseTarget database, CancellationToken token)
    {
        this.manager = manager;
        this.database = database;
        cancellation = CancellationTokenSource.CreateLinkedTokenSource(token);
    }

    public void Tick()
    {
        if (active != null && !active.IsCompleted)
            return;
        var settings = manager.Settings;
        if (settings != previousSettings)
        {
            previousSettings = settings;
            nextCheck = DateTime.MinValue;
        }

        var manual = manager.TakeManualRequest();
        if (!manual && (!settings.Enabled || DateTime.UtcNow < nextCheck))
            return;
        if (!manual)
            nextCheck = DateTime.UtcNow.AddMinutes(1);
        active = Task.Run(() => Run(settings, manual));
    }

    private void Run(BackupSettings settings, bool manual)
    {
        try
        {
            if (!manual)
            {
                var latest = manager.Archives.LatestAutomaticOrUpgrade(database);
                if (latest != null && latest.LastWriteTimeUtc.AddMinutes(settings.IntervalMinutes) > DateTime.UtcNow)
                    return;
            }

            var label = manual ? "Manual backup" : "Automatic backup";
            manager.ShowStatus(label + " · Preparing archive…", true);
            var name = manager.Archives.Create(manual ? "manual" : "auto", database, settings, cancellation.Token,
                progress => manager.ShowStatus(label + " · " + progress, true));
            if (!manual)
            {
                foreach (var archive in manager.Archives.Automatic(database).Skip(settings.Retention))
                {
                    cancellation.Token.ThrowIfCancellationRequested();
                    archive.Delete();
                }
            }
            manager.ShowStatus("Saved " + name, false);
        }
        catch (OperationCanceledException)
        {
            manager.ShowStatus("Backup canceled.", false);
        }
        catch (Exception error)
        {
            manager.ShowStatus("Backup failed. " + error.Message, false);
        }
    }

    public void Dispose()
    {
        cancellation.Cancel();
        if (active != null)
            active.GetAwaiter().GetResult();
        cancellation.Dispose();
        manager.TakeManualRequest();
    }
}
