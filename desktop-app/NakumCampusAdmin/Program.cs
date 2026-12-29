using System.Net.NetworkInformation;
using System.Runtime.InteropServices;
using System.Security.Cryptography;
using System.Security.Principal;
using System.Text;
using NakumCampusAdmin.Forms;
using NakumCampusAdmin.Models;
using NakumCampusAdmin.Services;

namespace NakumCampusAdmin;

internal static class Program
{
    private static readonly int RestoreWindowMessageId = RegisterWindowMessage("ND_NAKUM_CAMPUS_ADMIN_RESTORE");

    [DllImport("user32.dll", CharSet = CharSet.Unicode)]
    private static extern int RegisterWindowMessage(string lpString);

    [DllImport("user32.dll")]
    private static extern bool PostMessage(IntPtr hWnd, int msg, IntPtr wParam, IntPtr lParam);

    private static readonly IntPtr HwndBroadcast = new(0xffff);

    [STAThread]
    private static void Main(string[] args)
    {
        ApplicationConfiguration.Initialize();
        Application.SetHighDpiMode(HighDpiMode.PerMonitorV2);

        // Single instance per Windows user session
        var userKey = BuildPerUserMutexName();
        using var mutex = new Mutex(initiallyOwned: true, userKey, out var createdNew);
        if (!createdNew)
        {
            PostMessage(HwndBroadcast, RestoreWindowMessageId, IntPtr.Zero, IntPtr.Zero);
            return;
        }

        var configService = new ConfigurationService();
        var config = configService.Load(args);
        using var logger = new LoggingService(config.EnableLogging);

        Application.SetUnhandledExceptionMode(UnhandledExceptionMode.CatchException);
        Application.ThreadException += (_, e) =>
        {
            logger.Error("ui_thread_exception", "Unhandled UI exception.", e.Exception);
            MessageBox.Show(
                "An unexpected error occurred in the application window. Please retry or check diagnostic logs.",
                config.ApplicationName,
                MessageBoxButtons.OK,
                MessageBoxIcon.Warning);
        };
        AppDomain.CurrentDomain.UnhandledException += (_, e) =>
        {
            logger.Error("fatal_exception", "Unhandled domain exception.", e.ExceptionObject as Exception);
        };

        logger.Info("app_starting", $"Starting {config.ApplicationName} v{config.ApplicationVersion} ({config.Environment}).");

        var validation = configService.Validate(config);
        using var connection = new ConnectionService(logger, config.RequestTimeoutSeconds);
        using var updateService = new UpdateService(logger);
        var navigation = new NavigationService();
        var sessionService = new SessionService(logger);

        using var splash = new SplashScreen(config.ApplicationName, config.ApplicationVersion);
        splash.Show();
        splash.UpdateStatus("Validating configuration...");

        WebViewService? webViewService = null;
        var downloads = new DownloadService(logger, msg => webViewService?.EmitStatus(msg));
        webViewService = new WebViewService(config, validation, navigation, logger, downloads);
        var mainWindow = new MainWindow(config, validation, logger, connection, webViewService, sessionService, RestoreWindowMessageId);

        // Run real async startup checks without blocking UI rendering or adding artificial delays
        mainWindow.Shown += async (_, _) =>
        {
            try
            {
                splash.UpdateStatus("Checking Microsoft Edge WebView2 Runtime...");
                var rtVer = webViewService.CheckRuntimeAvailable();
                var webViewReady = false;

                if (rtVer != null)
                {
                    splash.UpdateStatus("Initializing secure display engine...");
                    try
                    {
                        await webViewService.InitializeAsync(mainWindow.EmbeddedWebView);
                        webViewReady = true;
                    }
                    catch (Exception ex)
                    {
                        logger.Error("webview_init_failed", "Failed to initialize WebView2.", ex);
                    }
                }

                ServerStatus healthStatus;
                if (!validation.IsValid || validation.ResolvedHealthUri == null)
                {
                    healthStatus = new ServerStatus(
                        ServerStatusKind.InvalidConfiguration,
                        null,
                        "Server Configuration Required",
                        string.Join("\n", validation.Errors),
                        LoggingService.GenerateDiagnosticId(),
                        0);
                }
                else if (!NetworkInterface.GetIsNetworkAvailable())
                {
                    healthStatus = new ServerStatus(
                        ServerStatusKind.Offline,
                        null,
                        "No Internet Connection",
                        "Unable to connect to the college server. Please check your internet connection and try again.",
                        LoggingService.GenerateDiagnosticId(),
                        0);
                }
                else
                {
                    splash.UpdateStatus("Connecting to college administration server...");
                    var probe = await connection.CheckHealthAsync(
                        validation.ResolvedHealthUri,
                        maxRetries: 1,
                        baseRetryIntervalMs: 500);

                    if (probe.Kind == ServerStatusKind.TlsCertificateError)
                    {
                        healthStatus = probe;
                    }
                    else if (probe.IsHealthy)
                    {
                        healthStatus = probe;
                    }
                    else
                    {
                        // InfinityFree and similar hosts may enforce browser JavaScript/cookie verification.
                        // Proceed so WebView2 navigates to the login URL and reports authoritative status.
                        logger.Info("health_probe_advisory_deferred", "Advisory health probe deferred to WebView2 navigation.", new()
                        {
                            ["diagId"] = probe.DiagnosticId,
                            ["kind"] = probe.Kind.ToString(),
                            ["statusCode"] = probe.StatusCode?.ToString() ?? "none"
                        });
                        healthStatus = new ServerStatus(
                            ServerStatusKind.Healthy,
                            probe.StatusCode,
                            "Connecting...",
                            "Connecting through secure display engine...",
                            probe.DiagnosticId,
                            probe.LatencyMs);
                    }
                }

                splash.Close();
                await mainWindow.AttachInitializedWebViewAsync(webViewReady, healthStatus);
                mainWindow.Activate();

                // Check for newer approved GitHub Releases asynchronously without blocking startup
                if (!string.IsNullOrWhiteSpace(config.UpdateManifestUrl) && healthStatus.IsHealthy)
                {
                    _ = Task.Run(async () =>
                    {
                        try
                        {
                            var upd = await updateService.CheckForUpdatesAsync(config).ConfigureAwait(false);
                            if (upd.IsUpdateAvailable)
                            {
                                logger.Info("update_available", upd.Message, new() { ["latest"] = upd.AvailableVersion });
                                if (!mainWindow.IsDisposed && mainWindow.IsHandleCreated)
                                {
                                    mainWindow.BeginInvoke(() => mainWindow.NotifyUpdateAvailable(upd));
                                }
                            }
                        }
                        catch (Exception ex)
                        {
                            logger.Warn("update_check_bg_failed", "Background update check failed.", new() { ["detail"] = ex.Message });
                        }
                    });
                }
            }
            catch (Exception ex)
            {
                logger.Error("startup_failed", "Startup sequence failed.", ex);
                splash.Close();
                MessageBox.Show(mainWindow, "Unable to complete startup. Please check diagnostic logs.", config.ApplicationName, MessageBoxButtons.OK, MessageBoxIcon.Error);
            }
        };

        Application.Run(mainWindow);
        logger.Info("app_exiting", "Application shut down cleanly.");
    }

    private static string BuildPerUserMutexName()
    {
        var sid = WindowsIdentity.GetCurrent().User?.Value ?? Environment.UserName;
        var hash = Convert.ToHexString(SHA256.HashData(Encoding.UTF8.GetBytes(sid)))[..16];
        return $"Local\\NDNakumCampusAdmin_{hash}";
    }
}
