namespace Chase.Etl;

internal sealed class ImportForm : Form
{
    private readonly TextBox instance = new() { Dock = DockStyle.Top, Text = LegacySettings.DefaultRestoreInstance };
    private readonly TextBox rms = new() { Dock = DockStyle.Fill };
    private readonly TextBox payables = new() { Dock = DockStyle.Fill };
    private readonly TextBox creditNotes = new() { Dock = DockStyle.Fill };
    private readonly TableLayoutPanel backups = new() { AutoSize = true, Dock = DockStyle.Top, ColumnCount = 3, RowCount = 3 };
    private readonly TextBox log = new TextBox
    {
        Dock = DockStyle.Fill,
        Multiline = true,
        ReadOnly = true,
        ScrollBars = ScrollBars.Vertical
    };
    private readonly ProgressBar progress = new ProgressBar { Dock = DockStyle.Top, Height = 12 };
    private readonly Label status = new Label { AutoSize = true };
    private readonly Button start = new Button { Text = "Run migration", AutoSize = true };
    private readonly Button cancel = new Button { Text = "Cancel", AutoSize = true, Enabled = false };
    private CancellationTokenSource? operation;
    private bool closing;

    [STAThread]
    private static void Main()
    {
        System.Text.Encoding.RegisterProvider(System.Text.CodePagesEncodingProvider.Instance);
        ApplicationConfiguration.Initialize();
        Application.Run(new ImportForm());
    }

    public ImportForm()
    {
        Text = "Chase RMS ETL";
        Icon = System.Drawing.Icon.ExtractAssociatedIcon(Application.ExecutablePath);
        Font = SystemFonts.MessageBoxFont;
        AutoScaleMode = AutoScaleMode.Dpi;
        StartPosition = FormStartPosition.CenterScreen;
        ClientSize = new Size(740, 520);
        MinimumSize = new Size(610, 450);
        var layout = new TableLayoutPanel
        {
            Dock = DockStyle.Fill,
            Padding = new Padding(18),
            ColumnCount = 1,
            RowCount = 8
        };
        for (var i = 0; i < 7; i++)
            layout.RowStyles.Add(new RowStyle(SizeType.AutoSize));
        layout.RowStyles.Add(new RowStyle(SizeType.Percent, 100));
        layout.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100));

        layout.Controls.Add(new Label { Text = "Local SQL Server instance", AutoSize = true }, 0, 0);
        layout.Controls.Add(instance, 0, 1);
        backups.Margin = new Padding(0, 8, 0, 0);
        backups.ColumnStyles.Add(new ColumnStyle(SizeType.AutoSize));
        backups.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100));
        backups.ColumnStyles.Add(new ColumnStyle(SizeType.AutoSize));
        AddBackupInput(rms, "RMS backup", 0);
        AddBackupInput(payables, "Payables (acc) backup", 1);
        AddBackupInput(creditNotes, "Credit Notes (ar) backup", 2);
        layout.Controls.Add(backups, 0, 2);
        var warning = new Label
        {
            Text = "Every run permanently deletes every table and all data in the target PostgreSQL public schema, then recreates the Chase schema and imports the legacy records.",
            AutoSize = false,
            Dock = DockStyle.Fill,
            Height = 50,
            Padding = new Padding(8),
            Margin = new Padding(3, 8, 3, 8),
            BackColor = Color.FromArgb(255, 243, 219),
            ForeColor = Color.FromArgb(98, 57, 11)
        };
        layout.Controls.Add(warning, 0, 3);
        var actions = new FlowLayoutPanel { AutoSize = true, Dock = DockStyle.Fill };
        actions.Controls.AddRange(new Control[] { start, cancel });
        layout.Controls.Add(actions, 0, 4);
        status.Text = "Ready";
        layout.Controls.Add(status, 0, 5);
        layout.Controls.Add(progress, 0, 6);
        layout.Controls.Add(log, 0, 7);
        Controls.Add(layout);
        AcceptButton = start;
        start.Click += RunMigration;
        cancel.Click += (sender, args) => operation?.Cancel();
    }

    private void AddBackupInput(TextBox input, string label, int row)
    {
        var browse = new Button { Text = "Browse…", AutoSize = true, AccessibleName = $"Browse for {label}" };
        input.AccessibleName = label;
        browse.Click += (_, _) =>
        {
            using var dialog = new OpenFileDialog
            {
                Title = $"Select the {label}",
                Filter = "SQL Server backups (*.bak)|*.bak",
                CheckFileExists = true
            };
            if (dialog.ShowDialog(this) == DialogResult.OK) input.Text = dialog.FileName;
        };
        backups.Controls.Add(new Label { Text = label, AutoSize = true, Anchor = AnchorStyles.Left }, 0, row);
        backups.Controls.Add(input, 1, row);
        backups.Controls.Add(browse, 2, row);
    }

    private async void RunMigration(object? sender, EventArgs args)
    {
        log.Clear();
        progress.Value = 0;
        start.Enabled = false;
        instance.Enabled = false;
        backups.Enabled = false;
        cancel.Enabled = true;
        operation = new CancellationTokenSource();
        ImportRunner? runner = null;
        try
        {
            var settings = LegacySettings.ForRestore(instance.Text);
            var files = new BackupInputs(rms.Text, payables.Text, creditNotes.Text);
            var data = Path.Combine(AppContext.BaseDirectory, "Chase-data");
            status.Text = "Checking the backups and target database";
            using (TargetSettings.Lock(data))
            {
                runner = new ImportRunner(settings, TargetSettings.Read(data), files,
                    new Progress<string>(AppendLog), new Progress<int>(value => progress.Value = Math.Max(progress.Value, value)));
                var plan = await runner.Preflight(operation.Token);
                status.Text = "Target " + plan.Target;
                var selected = string.Join(Environment.NewLine, plan.Backups.Select(backup =>
                    $"{backup.Set.Input.Label} · {backup.Set.Input.FileName} ({backup.Set.Database})"));
                var confirmed = MessageBox.Show(this,
                    "Erase every table and all data in the public schema of " + plan.Target + "?\r\n\r\n"
                    + "ChaseETL will restore these backups into temporary SQL Server databases before recreating the Chase schema.\r\n\r\n"
                    + selected + "\r\n\r\nClose any other applications that use the target database before continuing.",
                    "Confirm target database reset", MessageBoxButtons.YesNo, MessageBoxIcon.Warning, MessageBoxDefaultButton.Button2);
                if (confirmed != DialogResult.Yes)
                {
                    status.Text = "Migration cancelled before reset";
                    return;
                }

                progress.Maximum = plan.StepCount;
                status.Text = "Migrating " + plan.Target;
                await runner.Migrate(plan, operation.Token);
                progress.Value = progress.Maximum;
                status.Text = "Migration complete";
            }
        }
        catch (OperationCanceledException)
        {
            status.Text = "Migration cancelled";
            if (runner != null && runner.ResetStarted)
                AppendLog("The target may contain partial data. A new run resets it again.");
        }
        catch (Exception error)
        {
            status.Text = "Migration failed";
            AppendLog(error.Message);
            if (runner != null && runner.ResetStarted)
                AppendLog("The target may contain partial data. A new run resets it again.");
        }
        finally
        {
            operation.Dispose();
            operation = null;
            cancel.Enabled = false;
            start.Enabled = true;
            instance.Enabled = true;
            backups.Enabled = true;
            if (closing)
                Close();
        }
    }

    private void AppendLog(string line)
    {
        if (log.TextLength > 64000)
        {
            log.Select(0, 16000);
            log.SelectedText = "";
        }
        log.AppendText(line + Environment.NewLine);
    }

    protected override void OnFormClosing(FormClosingEventArgs args)
    {
        if (operation != null)
        {
            closing = true;
            operation.Cancel();
            args.Cancel = true;
        }
        base.OnFormClosing(args);
    }
}
