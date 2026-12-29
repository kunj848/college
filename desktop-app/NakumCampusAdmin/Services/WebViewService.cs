using System.Diagnostics;
using Microsoft.Web.WebView2.Core;
using Microsoft.Web.WebView2.WinForms;
using NakumCampusAdmin.Models;

namespace NakumCampusAdmin.Services;

public sealed class WebViewService
{
    private readonly AppConfiguration _config;
    private readonly ConfigurationValidationResult _validation;
    private readonly NavigationService _navigation;
    private readonly LoggingService _logger;
    private readonly DownloadService _downloads;

    public string? RuntimeVersion { get; private set; }
    public string UserDataFolder { get; }

    public event Action<ServerStatus>? CriticalError;
    public event Action<string>? NavigationSucceeded;
    public event Action<string>? StatusChanged;
    public event Action<bool>? LoadingChanged;

    public void EmitStatus(string message) => StatusChanged?.Invoke(message);

    public WebViewService(
        AppConfiguration config,
        ConfigurationValidationResult validation,
        NavigationService navigation,
        LoggingService logger,
        DownloadService downloads)
    {
        _config = config;
        _validation = validation;
        _navigation = navigation;
        _logger = logger;
        _downloads = downloads;

        UserDataFolder = Path.Combine(
            Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),
            "NDNakumCampusAdmin",
            "WebView2Profile");
    }

    public string? CheckRuntimeAvailable()
    {
        try
        {
            var version = CoreWebView2Environment.GetAvailableBrowserVersionString();
            RuntimeVersion = string.IsNullOrWhiteSpace(version) ? null : version;
            return RuntimeVersion;
        }
        catch
        {
            RuntimeVersion = null;
            return null;
        }
    }

    public async Task InitializeAsync(WebView2 control)
    {
        Directory.CreateDirectory(UserDataFolder);
        var env = await CoreWebView2Environment.CreateAsync(userDataFolder: UserDataFolder).ConfigureAwait(true);
        await control.EnsureCoreWebView2Async(env).ConfigureAwait(true);

        var core = control.CoreWebView2;
        var settings = core.Settings;
        settings.IsPasswordAutosaveEnabled = false;
        settings.IsGeneralAutofillEnabled = false;
        settings.AreHostObjectsAllowed = false;
        settings.IsStatusBarEnabled = false;
        settings.AreDevToolsEnabled = _config.EnableDeveloperTools;
        settings.AreDefaultContextMenusEnabled = _config.EnableDeveloperTools;
        settings.AreBrowserAcceleratorKeysEnabled = _config.EnableDeveloperTools;
        settings.UserAgent = $"{settings.UserAgent} NakumCampusAdmin/{_config.ApplicationVersion}";

        core.NavigationStarting += OnNavigationStarting;
        core.NavigationCompleted += OnNavigationCompleted;
        core.NewWindowRequested += OnNewWindowRequested;
        core.DownloadStarting += _downloads.HandleDownloadStarting;
        core.ProcessFailed += OnProcessFailed;
        core.PermissionRequested += OnPermissionRequested;
        core.ServerCertificateErrorDetected += OnCertificateError;

        _logger.Info("webview_initialized", "WebView2 initialized cleanly.", new()
        {
            ["runtime"] = RuntimeVersion ?? "unknown",
            ["devTools"] = _config.EnableDeveloperTools
        });
    }

    private void OnNavigationStarting(object? sender, CoreWebView2NavigationStartingEventArgs e)
    {
        var decision = _navigation.ClassifyNavigation(e.Uri, _config, _validation.NormalizedAllowedOrigins);
        if (decision == NavigationDecision.AllowInApp)
        {
            LoadingChanged?.Invoke(true);
            return;
        }

        e.Cancel = true;
        if (decision == NavigationDecision.OpenExternalBrowser)
        {
            OpenSystemBrowser(e.Uri);
            StatusChanged?.Invoke("Opened link in system browser.");
        }
        else
        {
            _logger.Warn("navigation_blocked", "Blocked untrusted navigation target.", new() { ["uri"] = e.Uri });
            StatusChanged?.Invoke("Blocked untrusted external navigation.");
        }
    }

    private void OnNavigationCompleted(object? sender, CoreWebView2NavigationCompletedEventArgs e)
    {
        LoadingChanged?.Invoke(false);
        if (e.IsSuccess)
        {
            var currentUrl = sender is CoreWebView2 core ? core.Source : string.Empty;
            NavigationSucceeded?.Invoke(currentUrl);
            return;
        }

        if (e.WebErrorStatus != CoreWebView2WebErrorStatus.OperationCanceled &&
            e.WebErrorStatus != CoreWebView2WebErrorStatus.ConnectionAborted)
        {
            var diagId = LoggingService.GenerateDiagnosticId();
            _logger.Warn("navigation_failed", "WebView2 navigation failed.", new()
            {
                ["diagId"] = diagId,
                ["error"] = e.WebErrorStatus.ToString()
            });

            var kind = e.WebErrorStatus is CoreWebView2WebErrorStatus.CertificateCommonNameIsIncorrect
                or CoreWebView2WebErrorStatus.CertificateExpired
                or CoreWebView2WebErrorStatus.CertificateIsInvalid
                or CoreWebView2WebErrorStatus.CertificateRevoked
                ? ServerStatusKind.TlsCertificateError
                : ServerStatusKind.Offline;

            var msg = kind == ServerStatusKind.TlsCertificateError
                ? "The server's HTTPS security certificate could not be verified. Connection was stopped."
                : "Unable to connect to the college server. Please check your network and click Retry.";

            CriticalError?.Invoke(new ServerStatus(kind, null, kind == ServerStatusKind.TlsCertificateError ? "Secure Connection Error" : "Connection Lost", msg, diagId, 0));
        }
    }

    private void OnNewWindowRequested(object? sender, CoreWebView2NewWindowRequestedEventArgs e)
    {
        e.Handled = true;
        var decision = _navigation.ClassifyNavigation(e.Uri, _config, _validation.NormalizedAllowedOrigins);
        if (decision == NavigationDecision.AllowInApp && sender is CoreWebView2 core)
        {
            core.Navigate(e.Uri);
        }
        else if (decision == NavigationDecision.OpenExternalBrowser)
        {
            OpenSystemBrowser(e.Uri);
        }
        else
        {
            _logger.Warn("new_window_blocked", "Blocked untrusted popup request.", new() { ["uri"] = e.Uri });
        }
    }

    private void OnPermissionRequested(object? sender, CoreWebView2PermissionRequestedEventArgs e)
    {
        if (e.PermissionKind == CoreWebView2PermissionKind.ClipboardRead &&
            Uri.TryCreate(e.Uri, UriKind.Absolute, out var uri) &&
            _navigation.IsTrustedOrigin(uri, _validation.NormalizedAllowedOrigins))
        {
            e.State = CoreWebView2PermissionState.Allow;
            return;
        }
        e.State = CoreWebView2PermissionState.Deny;
    }

    private void OnCertificateError(object? sender, CoreWebView2ServerCertificateErrorDetectedEventArgs e)
    {
        // Strictly reject invalid TLS certificates. Never bypass!
        e.Action = CoreWebView2ServerCertificateErrorAction.Cancel;
        var diagId = LoggingService.GenerateDiagnosticId();
        _logger.Error("tls_cert_rejected", "Rejected invalid server TLS certificate.", null, new()
        {
            ["diagId"] = diagId,
            ["error"] = e.ErrorStatus.ToString()
        });
        CriticalError?.Invoke(new ServerStatus(
            ServerStatusKind.TlsCertificateError,
            null,
            "Invalid HTTPS Certificate",
            "The server's TLS/SSL security certificate is untrusted or expired. Contact your IT administrator.",
            diagId,
            0));
    }

    private void OnProcessFailed(object? sender, CoreWebView2ProcessFailedEventArgs e)
    {
        var diagId = LoggingService.GenerateDiagnosticId();
        _logger.Error("webview_process_failed", "WebView2 process failure.", null, new()
        {
            ["diagId"] = diagId,
            ["kind"] = e.ProcessFailedKind.ToString()
        });
        CriticalError?.Invoke(new ServerStatus(
            ServerStatusKind.WebViewProcessFailed,
            null,
            "Display Engine Interrupted",
            "The embedded display process stopped unexpectedly. Click Retry to restore the application safely.",
            diagId,
            0));
    }

    private void OpenSystemBrowser(string url)
    {
        try
        {
            Process.Start(new ProcessStartInfo(url) { UseShellExecute = true });
        }
        catch (Exception ex)
        {
            _logger.Warn("external_browser_failed", "Failed to open external browser.", new() { ["detail"] = ex.Message });
        }
    }
}
