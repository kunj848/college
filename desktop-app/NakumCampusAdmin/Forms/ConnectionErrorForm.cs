using NakumCampusAdmin.Models;

namespace NakumCampusAdmin.Forms;

public sealed class ConnectionErrorPanel : UserControl
{
    private readonly Label _titleLabel;
    private readonly Label _messageLabel;
    private readonly Label _diagLabel;
    private readonly Label _supportLabel;
    private readonly Button _retryBtn;
    private readonly Button _openBrowserBtn;
    private readonly Button _exitBtn;

    public event Action? RetryRequested;
    public event Action? OpenInBrowserRequested;
    public event Action? ExitRequested;

    public ConnectionErrorPanel(string supportContact)
    {
        Dock = DockStyle.Fill;
        BackColor = Color.FromArgb(233, 238, 245);

        var card = new Panel
        {
            Size = new Size(560, 355),
            BackColor = Color.White,
            Padding = new Padding(28)
        };

        var badge = new Label
        {
            Text = "CONNECTION NOTICE",
            ForeColor = Color.FromArgb(180, 83, 9),
            BackColor = Color.FromArgb(254, 243, 199),
            Font = new Font("Segoe UI", 8f, FontStyle.Bold),
            AutoSize = false,
            Size = new Size(155, 24),
            Location = new Point(30, 26),
            TextAlign = ContentAlignment.MiddleCenter
        };

        _titleLabel = new Label
        {
            Text = "Unable to Connect",
            ForeColor = Color.FromArgb(16, 29, 53),
            Font = new Font("Segoe UI", 16f, FontStyle.Bold),
            AutoSize = false,
            Size = new Size(500, 36),
            Location = new Point(30, 62)
        };

        _messageLabel = new Label
        {
            Text = "Unable to connect to the college server. Please check your internet connection and try again.",
            ForeColor = Color.FromArgb(71, 85, 105),
            Font = new Font("Segoe UI", 10f, FontStyle.Regular),
            AutoSize = false,
            Size = new Size(500, 86),
            Location = new Point(30, 104)
        };

        _diagLabel = new Label
        {
            Text = "Reference ID: —",
            ForeColor = Color.FromArgb(100, 116, 139),
            Font = new Font("Consolas", 9f, FontStyle.Regular),
            AutoSize = false,
            Size = new Size(500, 24),
            Location = new Point(30, 198)
        };

        _supportLabel = new Label
        {
            Text = $"Support: {supportContact}",
            ForeColor = Color.FromArgb(100, 116, 139),
            Font = new Font("Segoe UI", 8.5f, FontStyle.Regular),
            AutoSize = false,
            Size = new Size(500, 36),
            Location = new Point(30, 224)
        };

        _retryBtn = new Button
        {
            Text = "Retry Connection",
            Size = new Size(158, 40),
            Location = new Point(30, 278),
            BackColor = Color.FromArgb(16, 29, 53),
            ForeColor = Color.White,
            FlatStyle = FlatStyle.Flat,
            Font = new Font("Segoe UI", 9.5f, FontStyle.Bold),
            Cursor = Cursors.Hand
        };
        _retryBtn.FlatAppearance.BorderSize = 0;
        _retryBtn.Click += (_, _) => RetryRequested?.Invoke();

        _openBrowserBtn = new Button
        {
            Text = "Open in Browser",
            Size = new Size(152, 40),
            Location = new Point(200, 278),
            BackColor = Color.FromArgb(216, 181, 106),
            ForeColor = Color.FromArgb(16, 29, 53),
            FlatStyle = FlatStyle.Flat,
            Font = new Font("Segoe UI", 9.5f, FontStyle.Bold),
            Cursor = Cursors.Hand
        };
        _openBrowserBtn.FlatAppearance.BorderSize = 0;
        _openBrowserBtn.Click += (_, _) => OpenInBrowserRequested?.Invoke();

        _exitBtn = new Button
        {
            Text = "Close Application",
            Size = new Size(134, 40),
            Location = new Point(364, 278),
            BackColor = Color.FromArgb(241, 245, 249),
            ForeColor = Color.FromArgb(51, 65, 85),
            FlatStyle = FlatStyle.Flat,
            Font = new Font("Segoe UI", 9.5f, FontStyle.Regular),
            Cursor = Cursors.Hand
        };
        _exitBtn.FlatAppearance.BorderColor = Color.FromArgb(203, 213, 225);
        _exitBtn.Click += (_, _) => ExitRequested?.Invoke();

        card.Controls.AddRange([badge, _titleLabel, _messageLabel, _diagLabel, _supportLabel, _retryBtn, _openBrowserBtn, _exitBtn]);
        Controls.Add(card);

        Resize += (_, _) =>
        {
            card.Location = new Point(
                Math.Max(16, (Width - card.Width) / 2),
                Math.Max(16, (Height - card.Height) / 2));
        };
    }

    public void ShowStatus(ServerStatus status)
    {
        _titleLabel.Text = status.Title;
        _messageLabel.Text = status.UserMessage;
        _diagLabel.Text = $"Reference ID: {status.DiagnosticId}";
        _retryBtn.Enabled = true;
        _retryBtn.Text = "Retry Connection";
        _openBrowserBtn.Enabled = true;
    }

    public void SetChecking(bool checking)
    {
        _retryBtn.Enabled = !checking;
        _retryBtn.Text = checking ? "Checking..." : "Retry Connection";
        _openBrowserBtn.Enabled = !checking;
    }
}
