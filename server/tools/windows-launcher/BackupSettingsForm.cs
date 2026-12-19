using System.Drawing;
using System.IO;
using System.Windows.Forms;

internal sealed class BackupSettingsForm : Form
{
    private readonly CheckBox automatic = new CheckBox { Text = "Enable automatic backups", AutoSize = true };
    private readonly NumericUpDown interval = new NumericUpDown { Minimum = 1, Maximum = BackupSettings.MaxIntervalMinutes };
    private readonly NumericUpDown retention = new NumericUpDown { Minimum = 1, Maximum = BackupSettings.MaxRetention };
    private readonly TextBox executable = new TextBox { Dock = DockStyle.Fill };

    public BackupSettings Values
    {
        get
        {
            return new BackupSettings
            {
                Enabled = automatic.Checked,
                IntervalMinutes = (int)interval.Value,
                Retention = (int)retention.Value,
                PgDumpPath = executable.Text.Trim()
            };
        }
    }

    public BackupSettingsForm(BackupSettings settings)
    {
        Text = "Backup settings";
        ClientSize = new Size(470, 225);
        FormBorderStyle = FormBorderStyle.FixedDialog;
        MaximizeBox = false;
        MinimizeBox = false;
        ShowInTaskbar = false;
        AutoScaleMode = AutoScaleMode.Dpi;
        StartPosition = FormStartPosition.CenterParent;

        automatic.Checked = settings.Enabled;
        interval.Value = settings.IntervalMinutes;
        retention.Value = settings.Retention;
        executable.Text = settings.PgDumpPath;
        executable.AccessibleName = "Path to pg_dump.exe";
        interval.AccessibleName = "Backup interval in minutes";
        retention.AccessibleName = "Automatic copies to keep";
        automatic.CheckedChanged += (sender, args) => interval.Enabled = retention.Enabled = automatic.Checked;
        interval.Enabled = retention.Enabled = automatic.Checked;

        var layout = new TableLayoutPanel { Dock = DockStyle.Fill, ColumnCount = 3, RowCount = 6, Padding = new Padding(14) };
        layout.ColumnStyles.Add(new ColumnStyle(SizeType.AutoSize));
        layout.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100));
        layout.ColumnStyles.Add(new ColumnStyle(SizeType.AutoSize));
        layout.Controls.Add(automatic, 0, 0);
        layout.SetColumnSpan(automatic, 3);
        AddField(layout, "Interval in minutes", interval, 1);
        AddField(layout, "Automatic copies to keep", retention, 2);
        AddField(layout, "Path to pg_dump.exe", executable, 3);
        var browse = LauncherControls.Button("Browse…");
        browse.Click += (sender, args) =>
        {
            using (var dialog = new OpenFileDialog { Filter = "PostgreSQL backup tool (pg_dump.exe)|pg_dump.exe" })
            {
                if (dialog.ShowDialog(this) == DialogResult.OK)
                    executable.Text = dialog.FileName;
            }
        };
        layout.Controls.Add(browse, 2, 3);
        var hint = new Label { Text = "Leave blank to use the backup tool from ChaseETL.exe or PATH.", AutoSize = true };
        layout.Controls.Add(hint, 0, 4);
        layout.SetColumnSpan(hint, 3);

        var save = LauncherControls.Button("Save");
        save.Click += (sender, args) =>
        {
            var path = executable.Text.Trim();
            if (path.Length != 0 && (!Path.IsPathRooted(path) || !File.Exists(path) ||
                !Path.GetFileName(path).Equals("pg_dump.exe", System.StringComparison.OrdinalIgnoreCase)))
            {
                MessageBox.Show(this, "Choose a valid path to pg_dump.exe.", Text, MessageBoxButtons.OK, MessageBoxIcon.Error);
                return;
            }
            DialogResult = DialogResult.OK;
        };
        var cancel = LauncherControls.Button("Cancel");
        cancel.DialogResult = DialogResult.Cancel;
        var actions = LauncherControls.Flow(cancel, save);
        actions.FlowDirection = FlowDirection.RightToLeft;
        layout.Controls.Add(actions, 0, 5);
        layout.SetColumnSpan(actions, 3);
        Controls.Add(layout);
        AcceptButton = save;
        CancelButton = cancel;
    }

    private static void AddField(TableLayoutPanel layout, string label, Control field, int row)
    {
        layout.Controls.Add(new Label { Text = label, AutoSize = true, Anchor = AnchorStyles.Left }, 0, row);
        layout.Controls.Add(field, 1, row);
    }
}
