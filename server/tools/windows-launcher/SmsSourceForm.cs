using System.Drawing;
using System.IO;
using System.Windows.Forms;

internal sealed class SmsSourceForm : Form
{
    private readonly TextBox file = new TextBox { Dock = DockStyle.Fill, AccessibleName = "SQLite SMS source file" };

    public string SourcePath { get { return file.Text.Trim(); } }

    public SmsSourceForm(string current)
    {
        Text = "SMS source";
        ClientSize = new Size(520, 130);
        FormBorderStyle = FormBorderStyle.FixedDialog;
        MaximizeBox = MinimizeBox = ShowInTaskbar = false;
        AutoScaleMode = AutoScaleMode.Dpi;
        StartPosition = FormStartPosition.CenterParent;
        file.Text = current;

        var rows = new TableLayoutPanel { Dock = DockStyle.Fill, ColumnCount = 2, RowCount = 3, Padding = new Padding(14) };
        rows.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100));
        rows.ColumnStyles.Add(new ColumnStyle(SizeType.AutoSize));
        var hint = new Label { Text = "SQLite file. Leave blank to disable SMS imports.", AutoSize = true };
        rows.Controls.Add(hint, 0, 0);
        rows.SetColumnSpan(hint, 2);
        rows.Controls.Add(file, 0, 1);
        var browse = LauncherControls.Button("Browse…");
        browse.Click += (sender, args) =>
        {
            using (var chooser = new OpenFileDialog { Filter = "SQLite files|*.sqlite;*.sqlite3;*.db|All files|*.*" })
            {
                if (chooser.ShowDialog(this) == DialogResult.OK)
                    file.Text = chooser.FileName;
            }
        };
        rows.Controls.Add(browse, 1, 1);

        var save = LauncherControls.Button("Save");
        save.Click += (sender, args) =>
        {
            if (SourcePath.Length != 0 && (!Path.IsPathRooted(SourcePath) || !File.Exists(SourcePath)))
            {
                MessageBox.Show(this, "Choose an existing SQLite file.", Text, MessageBoxButtons.OK, MessageBoxIcon.Error);
                return;
            }
            DialogResult = DialogResult.OK;
        };
        var cancel = LauncherControls.Button("Cancel");
        cancel.DialogResult = DialogResult.Cancel;
        var actions = LauncherControls.Flow(cancel, save);
        actions.FlowDirection = FlowDirection.RightToLeft;
        rows.Controls.Add(actions, 0, 2);
        rows.SetColumnSpan(actions, 2);
        Controls.Add(rows);
        AcceptButton = save;
        CancelButton = cancel;
    }
}
