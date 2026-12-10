using System;
using System.Drawing;
using System.Globalization;
using System.Threading;
using System.Threading.Tasks;
using System.Windows.Forms;

internal sealed class DatabaseSettingsForm : Form
{
    private readonly TextBox host = new TextBox { Dock = DockStyle.Fill };
    private readonly NumericUpDown port = new NumericUpDown { Minimum = 1, Maximum = 65535 };
    private readonly TextBox database = new TextBox { Dock = DockStyle.Fill };
    private readonly TextBox username = new TextBox { Dock = DockStyle.Fill };
    private readonly TextBox password = new TextBox { Dock = DockStyle.Fill, UseSystemPasswordChar = true };
    private readonly ComboBox sslMode = new ComboBox { DropDownStyle = ComboBoxStyle.DropDownList, Dock = DockStyle.Fill };
    private readonly Label status = new Label { AutoSize = true, MaximumSize = new Size(420, 0) };
    private readonly Button save = LauncherControls.Button("Test and save");
    private readonly DatabaseTarget previous;
    private CancellationTokenSource validation;
    private bool closeRequested;

    public DatabaseSettingsForm(DatabaseTarget current, Action<DatabaseTarget, CancellationToken> saveConnection)
    {
        previous = current;
        Text = "PostgreSQL connection";
        ClientSize = new Size(470, 275);
        FormBorderStyle = FormBorderStyle.FixedDialog;
        MaximizeBox = MinimizeBox = ShowInTaskbar = false;
        AutoScaleMode = AutoScaleMode.Dpi;
        StartPosition = FormStartPosition.CenterParent;

        host.Text = current.Host;
        int currentPort;
        port.Value = int.TryParse(current.Port, out currentPort) && currentPort >= 1 && currentPort <= 65535 ? currentPort : 5432;
        database.Text = current.Name;
        username.Text = current.Username;
        password.Text = current.Password;
        sslMode.Items.AddRange(new object[] { "disable", "allow", "prefer", "require", "verify-ca", "verify-full" });
        sslMode.SelectedItem = current.SslMode;
        if (sslMode.SelectedIndex < 0)
            sslMode.SelectedItem = "prefer";

        var layout = new TableLayoutPanel { Dock = DockStyle.Fill, ColumnCount = 2, RowCount = 8, Padding = new Padding(14) };
        layout.ColumnStyles.Add(new ColumnStyle(SizeType.AutoSize));
        layout.ColumnStyles.Add(new ColumnStyle(SizeType.Percent, 100));
        AddField(layout, "Host", host, 0);
        AddField(layout, "Port", port, 1);
        AddField(layout, "Database", database, 2);
        AddField(layout, "Username", username, 3);
        AddField(layout, "Password", password, 4);
        AddField(layout, "SSL mode", sslMode, 5);
        layout.Controls.Add(status, 0, 6);
        layout.SetColumnSpan(status, 2);

        var cancel = LauncherControls.Button("Cancel");
        cancel.DialogResult = DialogResult.Cancel;
        var actions = LauncherControls.Flow(cancel, save);
        actions.FlowDirection = FlowDirection.RightToLeft;
        layout.Controls.Add(actions, 0, 7);
        layout.SetColumnSpan(actions, 2);
        Controls.Add(layout);
        AcceptButton = save;
        CancelButton = cancel;
        save.Click += async (sender, args) => await TestAndSave(saveConnection);
        FormClosing += (sender, args) =>
        {
            if (validation == null)
                return;
            args.Cancel = true;
            closeRequested = true;
            validation.Cancel();
        };
    }

    private async Task TestAndSave(Action<DatabaseTarget, CancellationToken> saveConnection)
    {
        if (validation != null)
            return;
        var candidate = new DatabaseTarget
        {
            Host = host.Text.Trim(), Port = port.Value.ToString(CultureInfo.InvariantCulture), Name = database.Text,
            Username = username.Text, Password = password.Text, SslMode = (string)sslMode.SelectedItem,
            SslRootCert = previous.SslRootCert, SslCert = previous.SslCert, SslKey = previous.SslKey,
            Charset = previous.Charset
        };
        validation = new CancellationTokenSource();
        save.Enabled = false;
        status.Text = "Testing the connection…";
        var saved = false;
        try
        {
            var token = validation.Token;
            await Task.Run(() => saveConnection(candidate, token), token);
            saved = true;
        }
        catch (OperationCanceledException)
        {
        }
        catch (Exception error)
        {
            status.Text = error.Message;
        }
        finally
        {
            validation.Dispose();
            validation = null;
            save.Enabled = true;
        }
        if (saved)
            DialogResult = DialogResult.OK;
        else if (closeRequested)
            Close();
    }

    private static void AddField(TableLayoutPanel layout, string label, Control field, int row)
    {
        field.AccessibleName = label;
        layout.Controls.Add(new Label { Text = label, AutoSize = true, Anchor = AnchorStyles.Left }, 0, row);
        layout.Controls.Add(field, 1, row);
    }
}
