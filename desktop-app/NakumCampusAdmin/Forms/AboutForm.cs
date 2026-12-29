using System.Diagnostics;
using NakumCampusAdmin.Models;

namespace NakumCampusAdmin.Forms;

public sealed class AboutForm : Form
{
    public AboutForm(
        AppConfiguration config,
        string? serverHost,
        string? webViewVersion,
        string logDirectory)
    {
        Text = $"About {config.ApplicationName}";
        StartPosition = FormStartPosition.CenterParent;
        FormBorderStyle = FormBorderStyle.FixedDialog;
        MaximizeBox = false;
        MinimizeBox = false;
        Size = new Size(460, 390);
        BackColor = Color.White;

        var iconPath = Path.Combine(AppContext.BaseDirectory, "Assets", "app.ico");
        if (File.Exists(iconPath))
        {
            Icon = new Icon(iconPath);
        }

        Image? logo = null;
        var logoPath = Path.Combine(AppContext.BaseDirectory, "Assets", "college-logo.png");
        if (File.Exists(logoPath))
        {
            using var fs = new FileStream(logoPath, FileMode.Open, FileAccess.Read, FileShare.Read);
            logo = Image.FromStream(fs);
        }

        var pic = new PictureBox
        {
            Image = logo,
            SizeMode = PictureBoxSizeMode.Zoom,
            Size = new Size(64, 64),
            Location = new Point(26, 22)
        };

        var title = new Label
        {
            Text = config.ApplicationName,
            Font = new Font("Segoe UI", 13.5f, FontStyle.Bold),
            ForeColor = Color.FromArgb(16, 29, 53),
            AutoSize = false,
            Size = new Size(320, 28),
            Location = new Point(104, 26)
        };

        var sub = new Label
        {
            Text = "N. D. Nakum Nursing & B.C.A. College, Bhavnagar",
            Font = new Font("Segoe UI", 9f, FontStyle.Regular),
            ForeColor = Color.FromArgb(100, 116, 139),
            AutoSize = false,
            Size = new Size(320, 24),
            Location = new Point(104, 54)
        };

        var infoBox = new TextBox
        {
            Multiline = true,
            ReadOnly = true,
            BorderStyle = BorderStyle.FixedSingle,
            BackColor = Color.FromArgb(248, 250, 252),
            ForeColor = Color.FromArgb(30, 41, 59),
            Font = new Font("Segoe UI", 9f, FontStyle.Regular),
            Size = new Size(392, 168),
            Location = new Point(26, 108),
            Text =
                $"Version: {config.ApplicationVersion}\r\n" +
                $"Environment: {config.Environment}\r\n" +
                $"Server Host: {(string.IsNullOrWhiteSpace(serverHost) ? "Not configured" : serverHost)}\r\n" +
                $"WebView2 Runtime: {webViewVersion ?? "Not detected"}\r\n" +
                $"Runtime: .NET {Environment.Version}\r\n" +
                $"OS: {Environment.OSVersion.VersionString}\r\n" +
                $"Logs: {logDirectory}"
        };

        var logsBtn = new Button
        {
            Text = "Open Logs Folder",
            Size = new Size(140, 36),
            Location = new Point(26, 296),
            BackColor = Color.FromArgb(241, 245, 249),
            ForeColor = Color.FromArgb(16, 29, 53),
            FlatStyle = FlatStyle.Flat,
            Cursor = Cursors.Hand
        };
        logsBtn.Click += (_, _) =>
        {
            try
            {
                Directory.CreateDirectory(logDirectory);
                Process.Start(new ProcessStartInfo("explorer.exe", logDirectory) { UseShellExecute = true });
            }
            catch
            {
                MessageBox.Show(this, $"Log directory: {logDirectory}", "Diagnostic Logs");
            }
        };

        var closeBtn = new Button
        {
            Text = "Close",
            Size = new Size(100, 36),
            Location = new Point(318, 296),
            BackColor = Color.FromArgb(16, 29, 53),
            ForeColor = Color.White,
            FlatStyle = FlatStyle.Flat,
            DialogResult = DialogResult.OK,
            Cursor = Cursors.Hand
        };
        closeBtn.FlatAppearance.BorderSize = 0;

        Controls.AddRange([pic, title, sub, infoBox, logsBtn, closeBtn]);
        AcceptButton = closeBtn;
        FormClosed += (_, _) => logo?.Dispose();
    }
}
