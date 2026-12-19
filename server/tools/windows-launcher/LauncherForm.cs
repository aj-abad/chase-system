using System;
using System.Diagnostics;
using System.Drawing;
using System.Globalization;
using System.IO;
using System.Threading;
using System.Threading.Tasks;
using System.Windows.Forms;

internal sealed class LauncherForm : Form
{
    private readonly LauncherOptions options;
    private readonly string data;
    private readonly BackupManager backups;
    private readonly Label serviceStatus = new Label { AutoSize = true, Text = "Starting " + Launcher.ProductName + "…" };
    private readonly Label backupStatus = new Label { AutoSize = true };
    private readonly LinkLabel serviceLink = new LinkLabel { AutoSize = true, Visible = false };
    private readonly ListView archives = new ListView
    {
        Dock = DockStyle.Fill, View = View.Details, FullRowSelect = true, MultiSelect = false, HideSelection = false
    };
    private readonly Button start = LauncherControls.Button("Start");
    private readonly Button stop = LauncherControls.Button("Stop");
    private readonly Button databaseSettings = LauncherControls.Button("Database settings");
    private readonly Button smsSettings = LauncherControls.Button("SMS source");
    private readonly Button backupNow = LauncherControls.Button("Back up now");
    private readonly Button delete = LauncherControls.Button("Delete selected");

    private CancellationTokenSource run;
    private bool closing;
    private bool backupBusy;
    private string serviceUrl;

    public int ExitCode { get; private set; }

    public LauncherForm(LauncherOptions options, string data, BackupManager backups)
    {
        this.options = options;
        this.data = data;
        this.backups = backups;

        Text = Launcher.ProductName;
        Icon = Icon.ExtractAssociatedIcon(Application.ExecutablePath);
        StartPosition = FormStartPosition.CenterScreen;
        AutoScaleMode = AutoScaleMode.Dpi;
        ClientSize = new Size(820, 500);
        MinimumSize = new Size(720, 415);

        var root = LauncherControls.Rows(4);
        root.Padding = new Padding(18);
        root.RowStyles.Add(new RowStyle(SizeType.AutoSize));
        root.RowStyles.Add(new RowStyle(SizeType.AutoSize));
        root.RowStyles.Add(new RowStyle(SizeType.AutoSize));
        root.RowStyles.Add(new RowStyle(SizeType.Percent, 100));
        var title = new Label { Text = Launcher.ProductName, AutoSize = true, Font = new Font(Font.FontFamily, 17f),
            Margin = new Padding(0, 0, 0, 10) };
        root.Controls.Add(title, 0, 0);
        root.Controls.Add(LauncherControls.Flow(serviceStatus, serviceLink), 0, 1);
        root.Controls.Add(LauncherControls.Flow(start, stop, databaseSettings, smsSettings), 0, 2);
        root.Controls.Add(BackupPanel(), 0, 3);
        Controls.Add(root);

        serviceLink.LinkClicked += (sender, args) => Perform(() => Open(serviceUrl));
        start.Click += async (sender, args) => await StartServices();
        stop.Click += (sender, args) => StopServices();
        databaseSettings.Click += async (sender, args) => await EditDatabaseSettings();
        smsSettings.Click += (sender, args) => Perform(EditSmsSource);
        backupNow.Click += (sender, args) =>
        {
            UpdateBackup("Backup queued…", true);
            backups.RequestManual();
        };
        delete.Click += (sender, args) => Perform(DeleteSelected);
        archives.SelectedIndexChanged += (sender, args) => UpdateControls();

        FormClosing += (sender, args) =>
        {
            if (run == null)
                return;
            args.Cancel = true;
            closing = true;
            StopServices();
        };
        Shown += async (sender, args) =>
        {
            backups.Report = (message, busy) => BeginInvoke(new Action(() => UpdateBackup(message, busy)));
            UpdateBackup(ScheduleDescription(), false);
            await StartServices();
        };
        UpdateControls();
    }

    private Control BackupPanel()
    {
        var group = new GroupBox { Text = "Database backups", Dock = DockStyle.Fill, Padding = new Padding(12),
            Margin = new Padding(0, 12, 0, 0) };
        var panel = LauncherControls.Rows(3);
        panel.RowStyles.Add(new RowStyle(SizeType.AutoSize));
        panel.RowStyles.Add(new RowStyle(SizeType.Percent, 100));
        panel.RowStyles.Add(new RowStyle(SizeType.AutoSize));
        backupStatus.Margin = new Padding(3, 3, 3, 9);
        backupStatus.MaximumSize = new Size(680, 0);
        panel.Controls.Add(backupStatus, 0, 0);
        archives.AccessibleName = "Database backup archives";
        archives.Columns.Add("Archive", 460);
        archives.Columns.Add("Last modified", 150);
        archives.Columns.Add("Size", 94, HorizontalAlignment.Right);
        panel.Controls.Add(archives, 0, 1);
        var showFolder = LauncherControls.Button("Open folder");
        var preferences = LauncherControls.Button("Backup settings");
        showFolder.Click += (sender, args) => Perform(() =>
        {
            Directory.CreateDirectory(backups.Archives.Folder);
            Open(backups.Archives.Folder);
        });
        preferences.Click += (sender, args) => Perform(EditBackupSettings);
        panel.Controls.Add(LauncherControls.Flow(backupNow, showFolder, delete, preferences), 0, 2);
        group.Controls.Add(panel);
        return group;
    }

    private async Task StartServices()
    {
        if (run != null)
            return;
        run = new CancellationTokenSource();
        databaseSettings.Text = "Database settings";
        UpdateService("Starting " + Launcher.ProductName + "…", null);
        var shouldClose = false;
        var needsSetup = false;
        try
        {
            var token = run.Token;
            var result = await Task.Run(() => Launcher.Launch(options, data, backups,
                (status, url) => BeginInvoke(new Action(() => UpdateService(status, url))), token));
            shouldClose = result == Launcher.Updating;
            ExitCode = shouldClose ? 0 : result;
            if (!shouldClose && result == 0)
                UpdateService(Launcher.ProductName + " is stopped", null);
        }
        catch (OperationCanceledException)
        {
            UpdateService(Launcher.ProductName + " is stopped", null);
            ExitCode = 0;
        }
        catch (DatabaseSetupRequiredException)
        {
            UpdateService("Set up the PostgreSQL connection", null);
            needsSetup = true;
            ExitCode = 1;
        }
        catch (DatabaseConnectionException error)
        {
            UpdateService(error.Message, null);
            databaseSettings.Text = "Change credentials";
            ExitCode = 1;
        }
        catch (Exception error)
        {
            UpdateService(Launcher.ProductName + " could not start", null);
            MessageBox.Show(this, error.Message, Launcher.ProductName, MessageBoxButtons.OK, MessageBoxIcon.Error);
            ExitCode = 1;
        }
        finally
        {
            run.Dispose();
            run = null;
            backupBusy = false;
            start.Text = ExitCode == 0 ? "Start" : "Retry";
            UpdateControls();
            if (closing || shouldClose)
                Close();
        }
        if (needsSetup && !closing && !IsDisposed)
            await EditDatabaseSettings();
    }

    private void StopServices()
    {
        run.Cancel();
        UpdateService("Stopping " + Launcher.ProductName + "…", null);
    }

    private void UpdateService(string status, string url)
    {
        if (run != null && run.IsCancellationRequested && url != null)
            return;
        serviceStatus.Text = status;
        serviceUrl = url;
        serviceLink.Visible = url != null;
        serviceLink.Text = url ?? "";
        UpdateControls();
        if (url != null && !backupBusy)
            UpdateBackup(ScheduleDescription(), false);
    }

    private void UpdateBackup(string message, bool busy)
    {
        backupBusy = busy;
        backupStatus.Text = message;
        if (!busy)
            RefreshArchives();
        UpdateControls();
    }

    private void UpdateControls()
    {
        start.Enabled = run == null;
        stop.Enabled = run != null && !run.IsCancellationRequested;
        databaseSettings.Enabled = run == null;
        smsSettings.Enabled = run == null;
        backupNow.Enabled = serviceUrl != null && !backupBusy;
        delete.Enabled = !backupBusy && archives.SelectedItems.Count == 1;
    }

    private void RefreshArchives()
    {
        FileInfo[] files;
        try { files = backups.Archives.List(); }
        catch (IOException error) { backupStatus.Text = error.Message; return; }
        catch (UnauthorizedAccessException error) { backupStatus.Text = error.Message; return; }

        var selection = archives.SelectedItems.Count == 0 ? null : archives.SelectedItems[0].Text;
        archives.BeginUpdate();
        try
        {
            archives.Items.Clear();
            foreach (var file in files)
            {
                var size = (file.Length / 1048576.0).ToString("N1", CultureInfo.CurrentCulture) + " MB";
                var item = new ListViewItem(new[] { file.Name, file.LastWriteTime.ToString("g"), size });
                archives.Items.Add(item);
                item.Selected = file.Name == selection;
            }
        }
        finally
        {
            archives.EndUpdate();
        }
    }

    private void DeleteSelected()
    {
        if (backupBusy || archives.SelectedItems.Count == 0)
            return;
        var name = archives.SelectedItems[0].Text;
        if (MessageBox.Show(this, "Permanently delete " + name + "?", "Delete backup",
            MessageBoxButtons.OKCancel, MessageBoxIcon.Warning, MessageBoxDefaultButton.Button2) != DialogResult.OK)
            return;
        backups.Archives.Delete(name);
        UpdateBackup(ScheduleDescription(), false);
    }

    private void EditBackupSettings()
    {
        using (var dialog = new BackupSettingsForm(backups.Settings))
        {
            if (dialog.ShowDialog(this) == DialogResult.OK)
            {
                backups.SaveSettings(dialog.Values);
                if (!backupBusy)
                    UpdateBackup(ScheduleDescription(), false);
            }
        }
    }

    private async Task EditDatabaseSettings()
    {
        var saved = false;
        Perform(() =>
        {
            using (var dialog = new DatabaseSettingsForm(Launcher.ReadDatabaseSettings(data),
                (target, token) => Launcher.SaveDatabaseSettings(data, target, token)))
                saved = dialog.ShowDialog(this) == DialogResult.OK;
        });
        if (saved)
            await StartServices();
    }

    private void EditSmsSource()
    {
        using (var dialog = new SmsSourceForm(SmsSettings.Load(data, null).Path))
        {
            if (dialog.ShowDialog(this) != DialogResult.OK)
                return;
            using (Bundle.LockInstallation(data))
            {
                var settings = SmsSettings.Load(data, null);
                settings.Path = dialog.SourcePath;
                settings.Save(data);
            }
        }
    }

    private string ScheduleDescription()
    {
        var settings = backups.Settings;
        return settings.Enabled
            ? string.Format("Automatic backup every {0:N0} minutes while Chase RMS runs · Keep {1:N0} automatic copies",
                settings.IntervalMinutes, settings.Retention)
            : "Automatic backups are off";
    }

    private void Perform(Action action)
    {
        try { action(); }
        catch (Exception error)
        {
            MessageBox.Show(this, error.Message, Launcher.ProductName, MessageBoxButtons.OK, MessageBoxIcon.Error);
        }
    }

    private static void Open(string target)
    {
        using (Process.Start(new ProcessStartInfo(target) { UseShellExecute = true }))
        {
        }
    }
}

internal static class LauncherControls
{
    public static Button Button(string text)
    {
        return new Button { Text = text, AutoSize = true, Padding = new Padding(6, 2, 6, 2),
            Margin = new Padding(0, 4, 8, 4) };
    }

    public static TableLayoutPanel Rows(int rows)
    {
        return new TableLayoutPanel { Dock = DockStyle.Fill, ColumnCount = 1, RowCount = rows };
    }

    public static FlowLayoutPanel Flow(params Control[] controls)
    {
        var panel = new FlowLayoutPanel { Dock = DockStyle.Fill, AutoSize = true,
            AutoSizeMode = AutoSizeMode.GrowAndShrink, Margin = new Padding(0) };
        panel.Controls.AddRange(controls);
        return panel;
    }
}
