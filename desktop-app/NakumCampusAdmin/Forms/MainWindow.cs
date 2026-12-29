using System.Diagnostics;
using System.Net.NetworkInformation;
using System.Text.Json;
using Microsoft.Web.WebView2.WinForms;
using NakumCampusAdmin.Models;
using NakumCampusAdmin.Services;

namespace NakumCampusAdmin.Forms;

public sealed class MainWindow : Form
{
    private readonly AppConfiguration _config;
    private readonly ConfigurationValidationResult _validation;
    private readonly LoggingService _logger;
    private readonly ConnectionService _connection;
    private readonly WebViewService _webViewService;
    private readonly SessionService _sessionService;
    private readonly int _restoreWindowMessageId;

    private readonly Panel _topStrip;
    private readonly Label _connDot;
    private readonly Label _connLabel;
    private readonly Label _envBadge;
    private readonly Label _statusLabel;
    private readonly Button _refreshBtn;
    private readonly Button _fullscreenBtn;
    private readonly Button _aboutBtn;
    private readonly WebView2 _webView;
    private readonly ConnectionErrorPanel _errorPanel;

    private bool _isFullScreen;
    private FormBorderStyle _prevBorderStyle = FormBorderStyle.Sizable;
    private FormWindowState _prevWindowState = FormWindowState.Normal;
    private Rectangle _prevBounds;
    private bool _isWebViewReady;

    private string WindowStatePath => Path.Combine(
        Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),
        "NDNakumCampusAdmin",
        "window-state.json");

    public MainWindow(
        AppConfiguration config,
        ConfigurationValidationResult validation,
        LoggingService logger,
        ConnectionService connection,
        WebViewService webViewService,
        SessionService sessionService,
        int restoreWindowMessageId)
    {
        _config = config;
        _validation = validation;
        _logger = logger;
        _connection = connection;
        _webViewService = webViewService;
        _sessionService = sessionService;
        _restoreWindowMessageId = restoreWindowMessageId;

        Text = $"{config.ApplicationName} — N. D. Nakum College";
        MinimumSize = new Size(1024, 680);
        Size = new Size(1366, 800);
        StartPosition = FormStartPosition.CenterScreen;
        KeyPreview = true;
        BackColor = Color.FromArgb(16, 29, 53);

        var iconPath = Path.Combine(AppContext.BaseDirectory, "Assets", "app.ico");
        if (File.Exists(iconPath))
        {
            Icon = new Icon(iconPath);
        }

        // Compact native utility strip (NO address bar, NO tabs, NO bookmarks!)
        _topStrip = new Panel
        {
            Dock = DockStyle.Top,
            Height = 36,
            BackColor = Color.FromArgb(16, 29, 53),
            Padding = new Padding(10, 0, 10, 0)
        };

        _connDot = new Label
        {
            Text = "●",
            ForeColor = Color.FromArgb(34, 197, 94),
            Font = new Font("Segoe UI", 10f, FontStyle.Bold),
            AutoSize = true,
            Location = new Point(12, 8)
        };

        _connLabel = new Label
        {
            Text = "Connected",
            ForeColor = Color.FromArgb(226, 232, 240),
            Font = new Font("Segoe UI", 8.5f, FontStyle.Bold),
            AutoSize = true,
            Location = new Point(30, 10)
        };

        _envBadge = new Label
        {
            Text = config.Environment.ToUpperInvariant(),
            ForeColor = Color.FromArgb(216, 181, 106),
            BackColor = Color.FromArgb(28, 46, 78),
            Font = new Font("Segoe UI", 7.5f, FontStyle.Bold),
            AutoSize = false,
            Size = new Size(92, 20),
            TextAlign = ContentAlignment.MiddleCenter,
            Location = new Point(126, 8)
        };

        _statusLabel = new Label
        {
            Text = string.Empty,
            ForeColor = Color.FromArgb(148, 163, 184),
            Font = new Font("Segoe UI", 8.5f, FontStyle.Regular),
            AutoSize = false,
            Height = 20,
            Location = new Point(232, 9),
            Anchor = AnchorStyles.Left | AnchorStyles.Right | AnchorStyles.Top
        };

        var rightBar = new FlowLayoutPanel
        {
            Dock = DockStyle.Right,
            FlowDirection = FlowDirection.LeftToRight,
            WrapContents = false,
            AutoSize = true,
            Padding = new Padding(0, 5, 0, 0),
            BackColor = Color.Transparent
        };

        _refreshBtn = CreateStripButton("Refresh");
        _refreshBtn.Click += async (_, _) => await SafeRefreshAsync();

        _fullscreenBtn = CreateStripButton("Full Screen");
        _fullscreenBtn.Click += (_, _) => ToggleFullScreen();

        _aboutBtn = CreateStripButton("About");
        _aboutBtn.Click += (_, _) => ShowAbout();

        rightBar.Controls.AddRange([_refreshBtn, _fullscreenBtn, _aboutBtn]);
        _topStrip.Controls.AddRange([rightBar, _connDot, _connLabel, _envBadge, _statusLabel]);
        _topStrip.Resize += (_, _) =>
        {
            _statusLabel.Width = Math.Max(80, _topStrip.Width - rightBar.Width - 260);
        };

        _webView = new WebView2
        {
            Dock = DockStyle.Fill,
            DefaultBackgroundColor = Color.FromArgb(233, 238, 245)
        };

        _errorPanel = new ConnectionErrorPanel(config.SupportContact)
        {
            Visible = false
        };
        _errorPanel.RetryRequested += async () => await RetryConnectionAsync();
        _errorPanel.OpenInBrowserRequested += OpenConfiguredUrlInBrowser;
        _errorPanel.ExitRequested += Close;

        Controls.Add(_webView);
        Controls.Add(_errorPanel);
        Controls.Add(_topStrip);

        _webViewService.CriticalError += status => BeginInvoke(() => ShowConnectionError(status));
        _webViewService.NavigationSucceeded += _ => BeginInvoke(() =>
        {
            ShowWebContent();
            UpdateConnectionBadge(true, "Connected");
        });
        _webViewService.StatusChanged += msg => BeginInvoke(() => SetStatusText(msg));
        _webViewService.LoadingChanged += isLoading => BeginInvoke(() =>
        {
            SetStatusText(isLoading ? "Loading..." : string.Empty);
        });

        RestoreWindowState();
    }

    public async Task AttachInitializedWebViewAsync(bool webViewReady, ServerStatus initialStatus)
    {
        _isWebViewReady = webViewReady;
        if (!initialStatus.IsHealthy)
        {
            ShowConnectionError(initialStatus);
            return;
        }

        if (!_isWebViewReady || _validation.ResolvedLoginUri == null)
        {
            ShowConnectionError(new ServerStatus(
                ServerStatusKind.WebViewRuntimeMissing,
                null,
                "Display Runtime Unavailable",
                "Microsoft Edge WebView2 Runtime could not be initialized. Please install WebView2 Evergreen Runtime and restart.",
                LoggingService.GenerateDiagnosticId(),
                0));
            return;
        }

        if (_config.ClearSessionOnExit)
        {
            await _sessionService.ClearAuthenticatedStateAsync(_webView.CoreWebView2);
        }

        ShowWebContent();
        _webView.CoreWebView2.Navigate(_validation.ResolvedLoginUri.ToString());
        UpdateConnectionBadge(true, $"Connected ({initialStatus.LatencyMs} ms)");
    }

    public WebView2 EmbeddedWebView => _webView;

    private async Task RetryConnectionAsync()
    {
        if (_validation.ResolvedHealthUri == null || _validation.ResolvedLoginUri == null)
        {
            ShowConnectionError(new ServerStatus(
                ServerStatusKind.InvalidConfiguration,
                null,
                "Server Not Configured",
                string.Join("\n", _validation.Errors),
                LoggingService.GenerateDiagnosticId(),
                0));
            return;
        }

        _errorPanel.SetChecking(true);
        UpdateConnectionBadge(false, "Checking...");

        if (!NetworkInterface.GetIsNetworkAvailable())
        {
            _errorPanel.SetChecking(false);
            ShowConnectionError(new ServerStatus(
                ServerStatusKind.Offline,
                null,
                "No Internet Connection",
                "Unable to connect to the college server. Please check your internet connection and try again.",
                LoggingService.GenerateDiagnosticId(),
                0));
            return;
        }

        var status = await _connection.CheckHealthAsync(
            _validation.ResolvedHealthUri,
            maxRetries: 1,
            baseRetryIntervalMs: 500);
        _errorPanel.SetChecking(false);

        if (status.Kind == ServerStatusKind.TlsCertificateError)
        {
            ShowConnectionError(status);
            return;
        }

        if (!status.IsHealthy)
        {
            // Hosting providers such as InfinityFree may require browser JavaScript/cookies.
            // Defer to WebView2 navigation as the authoritative connectivity check.
            _logger.Info("health_probe_advisory_deferred", "Advisory retry probe deferred to WebView2.", new()
            {
                ["diagId"] = status.DiagnosticId,
                ["kind"] = status.Kind.ToString(),
                ["statusCode"] = status.StatusCode?.ToString() ?? "none"
            });
        }

        if (!_isWebViewReady)
        {
            try
            {
                await _webViewService.InitializeAsync(_webView);
                _isWebViewReady = true;
            }
            catch (Exception ex)
            {
                _logger.Error("webview_retry_failed", "WebView2 retry init failed.", ex);
                ShowConnectionError(new ServerStatus(
                    ServerStatusKind.WebViewProcessFailed,
                    null,
                    "WebView2 Initialization Failed",
                    "Could not initialize Microsoft Edge WebView2. Please restart the application.",
                    LoggingService.GenerateDiagnosticId(),
                    0));
                return;
            }
        }

        ShowWebContent();
        UpdateConnectionBadge(status.IsHealthy, status.IsHealthy ? $"Connected ({status.LatencyMs} ms)" : "Connecting...");
        _webView.CoreWebView2.Navigate(_validation.ResolvedLoginUri.ToString());
    }

    public void NotifyUpdateAvailable(UpdateInformation info)
    {
        if (!info.IsUpdateAvailable) return;

        var notesSnippet = string.IsNullOrWhiteSpace(info.ReleaseNotes)
            ? "Improvements and security updates are available."
            : (info.ReleaseNotes.Length > 400 ? info.ReleaseNotes[..400] + "..." : info.ReleaseNotes);

        var prompt =
            $"A new version of {_config.ApplicationName} is available.\n\n" +
            $"Current Version: {info.CurrentVersion}\n" +
            $"Latest Version: {info.AvailableVersion}\n\n" +
            $"Release Notes:\n{notesSnippet}\n\n" +
            "Would you like to open the official release page to download the update? (Choose No to remind later.)";

        var result = MessageBox.Show(
            this,
            prompt,
            "Software Update Available",
            MessageBoxButtons.YesNo,
            MessageBoxIcon.Information);

        if (result == DialogResult.Yes &&
            !string.IsNullOrWhiteSpace(info.DownloadPageUrl) &&
            Uri.TryCreate(info.DownloadPageUrl, UriKind.Absolute, out var dlUri) &&
            dlUri.Scheme == Uri.UriSchemeHttps)
        {
            try
            {
                Process.Start(new ProcessStartInfo(dlUri.ToString()) { UseShellExecute = true });
            }
            catch (Exception ex)
            {
                _logger.Warn("update_page_open_failed", "Failed to open release page.", new() { ["detail"] = ex.Message });
            }
        }
    }

    private void OpenConfiguredUrlInBrowser()
    {
        var target = _validation.ResolvedLoginUri ?? _validation.ResolvedAdminUri;
        if (target == null || (target.Scheme != Uri.UriSchemeHttps && target.Scheme != Uri.UriSchemeHttp))
        {
            MessageBox.Show(this, "No valid server URL is configured.", _config.ApplicationName, MessageBoxButtons.OK, MessageBoxIcon.Warning);
            return;
        }
        try
        {
            Process.Start(new ProcessStartInfo(target.ToString()) { UseShellExecute = true });
        }
        catch (Exception ex)
        {
            _logger.Warn("open_browser_failed", "Failed to launch default system browser.", new() { ["detail"] = ex.Message });
        }
    }

    private async Task SafeRefreshAsync()
    {
        if (_errorPanel.Visible)
        {
            await RetryConnectionAsync();
            return;
        }

        if (_webView.CoreWebView2 != null)
        {
            // Only reload safely via GET navigation; never silently re-submit POST uploads/deletes.
            var cur = _webView.CoreWebView2.Source;
            if (!string.IsNullOrWhiteSpace(cur) && Uri.TryCreate(cur, UriKind.Absolute, out _))
            {
                _webView.CoreWebView2.Navigate(cur);
            }
        }
    }

    private void ShowConnectionError(ServerStatus status)
    {
        _webView.Visible = false;
        _errorPanel.Visible = true;
        _errorPanel.ShowStatus(status);
        UpdateConnectionBadge(false, status.Kind == ServerStatusKind.TlsCertificateError ? "TLS Blocked" : "Offline");
    }

    private void ShowWebContent()
    {
        _errorPanel.Visible = false;
        _webView.Visible = true;
    }

    private void UpdateConnectionBadge(bool connected, string label)
    {
        _connDot.ForeColor = connected ? Color.FromArgb(34, 197, 94) : Color.FromArgb(245, 158, 11);
        _connLabel.Text = label;
    }

    private void SetStatusText(string text)
    {
        _statusLabel.Text = text;
    }

    private void ToggleFullScreen()
    {
        if (!_isFullScreen)
        {
            _prevBorderStyle = FormBorderStyle;
            _prevWindowState = WindowState;
            _prevBounds = Bounds;
            FormBorderStyle = FormBorderStyle.None;
            WindowState = FormWindowState.Normal;
            Bounds = Screen.FromControl(this).Bounds;
            _fullscreenBtn.Text = "Exit Full Screen";
            _isFullScreen = true;
        }
        else
        {
            FormBorderStyle = _prevBorderStyle;
            WindowState = _prevWindowState;
            if (_prevWindowState == FormWindowState.Normal)
            {
                Bounds = _prevBounds;
            }
            _fullscreenBtn.Text = "Full Screen";
            _isFullScreen = false;
        }
    }

    private void ShowAbout()
    {
        using var about = new AboutForm(
            _config,
            _validation.ResolvedAdminUri?.Host,
            _webViewService.RuntimeVersion,
            _logger.LogDirectory);
        about.ShowDialog(this);
    }

    protected override void OnKeyDown(KeyEventArgs e)
    {
        if (e.KeyCode == Keys.F11)
        {
            ToggleFullScreen();
            e.Handled = true;
        }
        else if (e.KeyCode == Keys.F5)
        {
            _ = SafeRefreshAsync();
            e.Handled = true;
        }
        base.OnKeyDown(e);
    }

    protected override void WndProc(ref Message m)
    {
        if (_restoreWindowMessageId != 0 && m.Msg == _restoreWindowMessageId)
        {
            if (WindowState == FormWindowState.Minimized)
            {
                WindowState = FormWindowState.Normal;
            }
            Show();
            BringToFront();
            Activate();
        }
        base.WndProc(ref m);
    }

    protected override async void OnFormClosing(FormClosingEventArgs e)
    {
        SaveWindowState();
        if (_config.ClearSessionOnExit && _webView.CoreWebView2 != null)
        {
            try
            {
                await _sessionService.ClearAuthenticatedStateAsync(_webView.CoreWebView2);
            }
            catch
            {
                // Ignore during shutdown.
            }
        }
        base.OnFormClosing(e);
    }

    private void RestoreWindowState()
    {
        try
        {
            if (!File.Exists(WindowStatePath)) return;
            var json = File.ReadAllText(WindowStatePath);
            var st = JsonSerializer.Deserialize<WindowStateData>(json);
            if (st == null || st.Width < 1024 || st.Height < 680) return;

            var rect = new Rectangle(st.X, st.Y, st.Width, st.Height);
            var visible = Screen.AllScreens.Any(s => s.WorkingArea.IntersectsWith(rect));
            if (visible)
            {
                StartPosition = FormStartPosition.Manual;
                Bounds = rect;
            }
            if (st.Maximized)
            {
                WindowState = FormWindowState.Maximized;
            }
        }
        catch
        {
            // Default centered bounds apply safely.
        }
    }

    private void SaveWindowState()
    {
        try
        {
            var dir = Path.GetDirectoryName(WindowStatePath);
            if (!string.IsNullOrEmpty(dir)) Directory.CreateDirectory(dir);
            var b = WindowState == FormWindowState.Normal ? Bounds : RestoreBounds;
            var st = new WindowStateData(b.X, b.Y, Math.Max(1024, b.Width), Math.Max(680, b.Height), WindowState == FormWindowState.Maximized);
            File.WriteAllText(WindowStatePath, JsonSerializer.Serialize(st));
        }
        catch
        {
            // Ignore write errors on exit.
        }
    }

    private static Button CreateStripButton(string text)
    {
        var btn = new Button
        {
            Text = text,
            AutoSize = true,
            Height = 25,
            Margin = new Padding(4, 0, 0, 0),
            Padding = new Padding(8, 0, 8, 0),
            BackColor = Color.FromArgb(26, 44, 76),
            ForeColor = Color.FromArgb(226, 232, 240),
            FlatStyle = FlatStyle.Flat,
            Font = new Font("Segoe UI", 8f, FontStyle.Regular),
            Cursor = Cursors.Hand
        };
        btn.FlatAppearance.BorderColor = Color.FromArgb(51, 75, 115);
        return btn;
    }

    private sealed record WindowStateData(int X, int Y, int Width, int Height, bool Maximized);
}
