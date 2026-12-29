using System.Drawing.Drawing2D;

namespace NakumCampusAdmin.Forms;

public sealed class SplashScreen : Form
{
    private readonly Label _statusLabel;
    private readonly ProgressBar _progressBar;
    private readonly Image? _logoImage;

    public SplashScreen(string appName, string version)
    {
        FormBorderStyle = FormBorderStyle.None;
        StartPosition = FormStartPosition.CenterScreen;
        Size = new Size(500, 320);
        BackColor = Color.FromArgb(16, 29, 53);
        ShowInTaskbar = false;
        DoubleBuffered = true;
        TopMost = true;

        var logoPath = Path.Combine(AppContext.BaseDirectory, "Assets", "splash-logo.png");
        if (!File.Exists(logoPath))
        {
            logoPath = Path.Combine(AppContext.BaseDirectory, "Assets", "college-logo.png");
        }
        if (File.Exists(logoPath))
        {
            using var fs = new FileStream(logoPath, FileMode.Open, FileAccess.Read, FileShare.Read);
            _logoImage = Image.FromStream(fs);
        }

        var iconPath = Path.Combine(AppContext.BaseDirectory, "Assets", "app.ico");
        if (File.Exists(iconPath))
        {
            Icon = new Icon(iconPath);
        }

        var logoBox = new PictureBox
        {
            Size = new Size(88, 88),
            Location = new Point((Width - 88) / 2, 34),
            SizeMode = PictureBoxSizeMode.Zoom,
            BackColor = Color.Transparent,
            Image = _logoImage
        };

        var titleLabel = new Label
        {
            Text = appName,
            ForeColor = Color.White,
            Font = new Font("Segoe UI", 16f, FontStyle.Bold),
            AutoSize = false,
            Size = new Size(Width - 40, 36),
            Location = new Point(20, 134),
            TextAlign = ContentAlignment.MiddleCenter,
            BackColor = Color.Transparent
        };

        var collegeLabel = new Label
        {
            Text = "N. D. Nakum Nursing & B.C.A. College, Bhavnagar",
            ForeColor = Color.FromArgb(216, 181, 106),
            Font = new Font("Segoe UI", 9.5f, FontStyle.Regular),
            AutoSize = false,
            Size = new Size(Width - 40, 24),
            Location = new Point(20, 170),
            TextAlign = ContentAlignment.MiddleCenter,
            BackColor = Color.Transparent
        };

        var verLabel = new Label
        {
            Text = $"Version {version}",
            ForeColor = Color.FromArgb(148, 163, 184),
            Font = new Font("Segoe UI", 8.5f, FontStyle.Regular),
            AutoSize = false,
            Size = new Size(Width - 40, 20),
            Location = new Point(20, 196),
            TextAlign = ContentAlignment.MiddleCenter,
            BackColor = Color.Transparent
        };

        _progressBar = new ProgressBar
        {
            Style = ProgressBarStyle.Marquee,
            MarqueeAnimationSpeed = 28,
            Size = new Size(Width - 110, 6),
            Location = new Point(55, 244)
        };

        _statusLabel = new Label
        {
            Text = "Initializing application...",
            ForeColor = Color.FromArgb(203, 213, 225),
            Font = new Font("Segoe UI", 9f, FontStyle.Regular),
            AutoSize = false,
            Size = new Size(Width - 48, 26),
            Location = new Point(24, 262),
            TextAlign = ContentAlignment.MiddleCenter,
            BackColor = Color.Transparent
        };

        Controls.AddRange([logoBox, titleLabel, collegeLabel, verLabel, _progressBar, _statusLabel]);
        ApplyRoundedCorners(20);
    }

    public void UpdateStatus(string message)
    {
        if (IsDisposed) return;
        if (InvokeRequired)
        {
            BeginInvoke(() => UpdateStatus(message));
            return;
        }
        _statusLabel.Text = message;
        Application.DoEvents();
    }

    private void ApplyRoundedCorners(int radius)
    {
        using var path = new GraphicsPath();
        var d = radius * 2;
        path.AddArc(0, 0, d, d, 180, 90);
        path.AddArc(Width - d, 0, d, d, 270, 90);
        path.AddArc(Width - d, Height - d, d, d, 0, 90);
        path.AddArc(0, Height - d, d, d, 90, 90);
        path.CloseFigure();
        Region = new Region(path);
    }

    protected override void OnPaint(PaintEventArgs e)
    {
        base.OnPaint(e);
        using var goldPen = new Pen(Color.FromArgb(140, 216, 181, 106), 2f);
        e.Graphics.SmoothingMode = SmoothingMode.AntiAlias;
        e.Graphics.DrawRectangle(goldPen, 1, 1, Width - 3, Height - 3);
    }

    protected override void Dispose(bool disposing)
    {
        if (disposing)
        {
            _logoImage?.Dispose();
        }
        base.Dispose(disposing);
    }
}
