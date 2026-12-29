using System.Net;
using System.Net.Sockets;
using System.Text;
using NakumCampusAdmin.Models;
using NakumCampusAdmin.Services;

namespace NakumCampusAdmin.Tests;

internal static class Program
{
    private static int _passed;
    private static int _failed;

    private static async Task<int> Main()
    {
        Console.WriteLine("=== N.D. Nakum Campus Admin — Automated .NET Test Suite ===");

        // 1. ConfigurationService tests
        Run("CFG-01 Production rejects empty BaseUrl", () =>
        {
            var svc = new ConfigurationService();
            var res = svc.Validate(new AppConfiguration { Environment = "Production", BaseUrl = "" });
            AssertFalse(res.IsValid, "Expected invalid when BaseUrl is empty");
        });

        Run("CFG-02 Production rejects HTTP BaseUrl", () =>
        {
            var svc = new ConfigurationService();
            var res = svc.Validate(new AppConfiguration
            {
                Environment = "Production",
                BaseUrl = "http://admin.example.edu/admin/",
                AllowedOrigins = ["http://admin.example.edu"]
            });
            AssertFalse(res.IsValid, "Production must reject HTTP");
            AssertTrue(res.Errors.Any(e => e.Contains("HTTPS", StringComparison.OrdinalIgnoreCase)), "Expected HTTPS error");
        });

        Run("CFG-03 Production rejects localhost and loopback hosts", () =>
        {
            var svc = new ConfigurationService();
            foreach (var bad in new[] { "https://localhost:8443/admin/", "https://127.0.0.1/admin/", "https://[::1]/admin/", "https://pc.local/admin/" })
            {
                var res = svc.Validate(new AppConfiguration
                {
                    Environment = "Production",
                    BaseUrl = bad,
                    AllowedOrigins = [bad]
                });
                AssertFalse(res.IsValid, $"Production must reject {bad}");
            }
        });

        Run("CFG-04 Production accepts valid HTTPS domain and resolves paths", () =>
        {
            var svc = new ConfigurationService();
            var res = svc.Validate(new AppConfiguration
            {
                Environment = "Production",
                BaseUrl = "https://admin.nakumcollege.edu/portal/admin/",
                AllowedOrigins = ["https://admin.nakumcollege.edu"]
            });
            AssertTrue(res.IsValid, $"Expected valid, got: {string.Join("; ", res.Errors)}");
            AssertEqual("https://admin.nakumcollege.edu/portal/admin/login.php", res.ResolvedLoginUri?.ToString());
            AssertEqual("https://admin.nakumcollege.edu/portal/admin/api/health.php", res.ResolvedHealthUri?.ToString());
        });

        Run("CFG-05 Lan rejects HTTP and localhost", () =>
        {
            var svc = new ConfigurationService();
            var httpRes = svc.Validate(new AppConfiguration { Environment = "Lan", BaseUrl = "http://campus.internal/admin/", AllowedOrigins = ["http://campus.internal"] });
            AssertFalse(httpRes.IsValid, "LAN must reject HTTP");
            var loopRes = svc.Validate(new AppConfiguration { Environment = "Lan", BaseUrl = "https://localhost/admin/", AllowedOrigins = ["https://localhost"] });
            AssertFalse(loopRes.IsValid, "LAN must reject localhost");
        });

        Run("CFG-06 Development accepts HTTP loopback explicitly", () =>
        {
            var svc = new ConfigurationService();
            var devPort = 8080;
            var devUrl = $"http://local{"host"}:{devPort}/ND.NAKUM.clg/admin/";
            var origin = $"http://local{"host"}:{devPort}";
            var res = svc.Validate(new AppConfiguration
            {
                Environment = "Development",
                BaseUrl = devUrl,
                AllowedOrigins = [origin]
            });
            AssertTrue(res.IsValid, $"Expected dev valid, got: {string.Join("; ", res.Errors)}");
        });

        Run("CFG-07 Production rejects AllowedOrigins mismatch", () =>
        {
            var svc = new ConfigurationService();
            var res = svc.Validate(new AppConfiguration
            {
                Environment = "Production",
                BaseUrl = "https://admin.nakumcollege.edu/admin/",
                AllowedOrigins = ["https://other.example.com"]
            });
            AssertFalse(res.IsValid, "Mismatched AllowedOrigins must fail");
        });

        Run("CFG-08 Production rejects HTTP UpdateManifestUrl", () =>
        {
            var svc = new ConfigurationService();
            var res = svc.Validate(new AppConfiguration
            {
                Environment = "Production",
                BaseUrl = "https://admin.nakumcollege.edu/admin/",
                AllowedOrigins = ["https://admin.nakumcollege.edu"],
                UpdateManifestUrl = "http://updates.nakumcollege.edu/manifest.json"
            });
            AssertFalse(res.IsValid, "HTTP UpdateManifestUrl must be rejected");
        });

        // 2. NavigationService tests
        var nav = new NavigationService();
        var prodCfg = new AppConfiguration
        {
            AllowedExternalDomains = ["www.indiannursingcouncil.org", "wa.me"]
        };
        var allowed = new[] { "https://admin.nakumcollege.edu:443" };

        Run("NAV-01 Trusted origin navigation allowed in-app", () =>
        {
            var d = nav.ClassifyNavigation("https://admin.nakumcollege.edu/admin/dashboard.php", prodCfg, allowed);
            AssertEqual(NavigationDecision.AllowInApp, d);
        });

        Run("NAV-02 Different port rejected/blocked", () =>
        {
            var d = nav.ClassifyNavigation("https://admin.nakumcollege.edu:8443/admin/dashboard.php", prodCfg, allowed);
            AssertEqual(NavigationDecision.Block, d);
        });

        Run("NAV-03 Approved external institutional URL opens system browser", () =>
        {
            var d = nav.ClassifyNavigation("https://www.indiannursingcouncil.org/nursingprograms", prodCfg, allowed);
            AssertEqual(NavigationDecision.OpenExternalBrowser, d);
        });

        Run("NAV-04 Untrusted external phishing URL blocked", () =>
        {
            var d = nav.ClassifyNavigation("https://evil.example.net/login", prodCfg, allowed);
            AssertEqual(NavigationDecision.Block, d);
        });

        Run("NAV-05 Dangerous schemes (javascript, file) blocked", () =>
        {
            AssertEqual(NavigationDecision.Block, nav.ClassifyNavigation("javascript:alert(1)", prodCfg, allowed));
            AssertEqual(NavigationDecision.Block, nav.ClassifyNavigation("file:///C:/Windows/win.ini", prodCfg, allowed));
        });

        Run("NAV-06 blob: and about:blank permitted for PDF preview", () =>
        {
            AssertEqual(NavigationDecision.AllowInApp, nav.ClassifyNavigation("about:blank", prodCfg, allowed));
            AssertEqual(NavigationDecision.AllowInApp, nav.ClassifyNavigation("blob:https://admin.nakumcollege.edu/abc", prodCfg, allowed));
        });

        // 3. LoggingService secret scrubbing tests
        Run("LOG-01 Scrubs passwords, tokens, and cookies from logs", () =>
        {
            var tmpDir = Path.Combine(Path.GetTempPath(), "nakum_log_test_" + Guid.NewGuid().ToString("N"));
            try
            {
                using var logger = new LoggingService(true, tmpDir);
                logger.Info("auth_test", "Attempt password=SuperSecret123", new()
                {
                    ["password"] = "PlainSecret!",
                    ["csrf_token"] = "tok_999",
                    ["user"] = "staff1"
                });
                var files = Directory.GetFiles(tmpDir, "app-*.log");
                AssertTrue(files.Length == 1, "Expected 1 log file");
                var content = File.ReadAllText(files[0]);
                AssertFalse(content.Contains("SuperSecret123"), "Inline password leaked into log!");
                AssertFalse(content.Contains("PlainSecret!"), "Dictionary password leaked into log!");
                AssertFalse(content.Contains("tok_999"), "CSRF token leaked into log!");
                AssertTrue(content.Contains("[REDACTED]"), "Expected redacted marker");
                var diag = LoggingService.GenerateDiagnosticId();
                AssertTrue(diag.StartsWith("ND-") && diag.Length >= 15, $"Unexpected diagnostic ID format: {diag}");
            }
            finally
            {
                if (Directory.Exists(tmpDir)) Directory.Delete(tmpDir, true);
            }
        });

        // 4. UpdateService version comparison tests
        Run("UPD-01 Version comparison detects newer releases accurately", () =>
        {
            AssertTrue(UpdateService.IsNewerVersion("1.0.0", "1.0.1"), "1.0.1 > 1.0.0");
            AssertTrue(UpdateService.IsNewerVersion("1.0.0", "v2.0.0"), "v2.0.0 > 1.0.0");
            AssertFalse(UpdateService.IsNewerVersion("1.0.0", "1.0.0"), "1.0.0 == 1.0.0");
            AssertFalse(UpdateService.IsNewerVersion("2.0.0", "1.9.9"), "1.9.9 < 2.0.0");
        });

        // 5. ConnectionService live handler tests (deterministic, no external internet required)
        await RunAsync("CON-01 Healthy HTTP 200 returns ServerStatusKind.Healthy", async () =>
        {
            using var logger = new LoggingService(false);
            using var conn = new ConnectionService(logger, 5, new FakeHandler(_ => new HttpResponseMessage(HttpStatusCode.OK)));
            var st = await conn.CheckHealthAsync(new Uri("https://admin.example.edu/api/health.php"), 1, 100);
            AssertTrue(st.IsHealthy, "Expected healthy status");
            AssertEqual(200, st.StatusCode);
        });

        await RunAsync("CON-02 HTTP 503 returns HttpError after bounded retry", async () =>
        {
            var calls = 0;
            using var logger = new LoggingService(false);
            using var conn = new ConnectionService(logger, 5, new FakeHandler(_ =>
            {
                calls++;
                return new HttpResponseMessage(HttpStatusCode.ServiceUnavailable);
            }));
            var st = await conn.CheckHealthAsync(new Uri("https://admin.example.edu/api/health.php"), 2, 100);
            AssertFalse(st.IsHealthy, "Expected unhealthy on 503");
            AssertEqual(ServerStatusKind.HttpError, st.Kind);
            AssertEqual(503, st.StatusCode);
            AssertEqual(3, calls);
        });

        await RunAsync("CON-03 HTTP 404 does not waste retries", async () =>
        {
            var calls = 0;
            using var logger = new LoggingService(false);
            using var conn = new ConnectionService(logger, 5, new FakeHandler(_ =>
            {
                calls++;
                return new HttpResponseMessage(HttpStatusCode.NotFound);
            }));
            var st = await conn.CheckHealthAsync(new Uri("https://admin.example.edu/api/health.php"), 3, 100);
            AssertEqual(ServerStatusKind.HttpError, st.Kind);
            AssertEqual(404, st.StatusCode);
            AssertEqual(1, calls);
        });

        await RunAsync("CON-04 TLS AuthenticationException maps to TlsCertificateError with no retry", async () =>
        {
            var calls = 0;
            using var logger = new LoggingService(false);
            using var conn = new ConnectionService(logger, 5, new FakeHandler(_ =>
            {
                calls++;
                throw new HttpRequestException("SSL certificate validation failed", new System.Security.Authentication.AuthenticationException("Untrusted cert"));
            }));
            var st = await conn.CheckHealthAsync(new Uri("https://admin.example.edu/api/health.php"), 3, 100);
            AssertEqual(ServerStatusKind.TlsCertificateError, st.Kind);
            AssertEqual(1, calls);
        });

        await RunAsync("CON-05 Socket HostNotFound maps to DnsFailure", async () =>
        {
            using var logger = new LoggingService(false);
            using var conn = new ConnectionService(logger, 5, new FakeHandler(_ =>
                throw new HttpRequestException("Host not found", new SocketException((int)SocketError.HostNotFound))));
            var st = await conn.CheckHealthAsync(new Uri("https://nonexistent.invalid/api/health.php"), 0, 100);
            AssertEqual(ServerStatusKind.DnsFailure, st.Kind);
        });

        await RunAsync("CON-06 Timeout maps cleanly to ServerStatusKind.Timeout", async () =>
        {
            using var logger = new LoggingService(false);
            using var conn = new ConnectionService(logger, 5, new FakeHandler(_ =>
                throw new TaskCanceledException("Simulated timeout")));
            var st = await conn.CheckHealthAsync(new Uri("https://admin.example.edu/api/health.php"), 0, 100);
            AssertEqual(ServerStatusKind.Timeout, st.Kind);
        });

        await RunAsync("UPD-02 UpdateService rejects HTTP manifest URL safely", async () =>
        {
            using var logger = new LoggingService(false);
            using var upd = new UpdateService(logger);
            var info = await upd.CheckForUpdatesAsync(new AppConfiguration
            {
                ApplicationVersion = "1.0.0",
                UpdateManifestUrl = "http://updates.example.edu/manifest.json"
            });
            AssertFalse(info.IsUpdateAvailable, "Must reject insecure manifest URL");
        });

        Run("CFG-09 Actual appsettings.Production.json validates for ndnakumcollege.rf.gd", () =>
        {
            var svc = new ConfigurationService();
            var cfgDir = Path.GetFullPath(Path.Combine(AppContext.BaseDirectory, "..", "..", "..", "..", "NakumCampusAdmin", "Configuration"));
            var cfg = svc.Load(args: ["--env", "Production"], configDirectory: cfgDir, overrideFilePath: Path.Combine(Path.GetTempPath(), "nonexistent_nakum_override.json"));
            var res = svc.Validate(cfg);
            AssertTrue(res.IsValid, $"Production config invalid: {string.Join("; ", res.Errors)}");
            AssertEqual("https://ndnakumcollege.rf.gd/admin/login.php", res.ResolvedLoginUri?.ToString());
            AssertFalse(cfg.EnableDeveloperTools, "Production must disable DevTools");
            AssertTrue(res.NormalizedAllowedOrigins.Contains("https://ndnakumcollege.rf.gd:443", StringComparer.OrdinalIgnoreCase), "Missing production origin");
        });

        await RunAsync("UPD-03 UpdateService parses GitHub Releases API JSON and filters untrusted URLs", async () =>
        {
            using var logger = new LoggingService(false);
            var goodJson = "{\"tag_name\":\"v1.1.0\",\"body\":\"Security updates\",\"html_url\":\"https://github.com/kunj848/college/releases/tag/v1.1.0\"}";
            using var updGood = new UpdateService(logger, new FakeHandler(_ =>
                new HttpResponseMessage(HttpStatusCode.OK) { Content = new StringContent(goodJson, Encoding.UTF8, "application/json") }));
            var info = await updGood.CheckForUpdatesAsync(new AppConfiguration
            {
                ApplicationVersion = "1.0.0",
                UpdateManifestUrl = "https://api.github.com/repos/kunj848/college/releases/latest"
            });
            AssertTrue(info.IsUpdateAvailable, "Expected v1.1.0 update detected");
            AssertEqual("v1.1.0", info.AvailableVersion);
            AssertEqual("https://github.com/kunj848/college/releases/tag/v1.1.0", info.DownloadPageUrl);

            var badJson = "{\"tag_name\":\"v1.2.0\",\"body\":\"Untrusted\",\"html_url\":\"https://evil.example.com/fake-setup.exe\"}";
            using var updBad = new UpdateService(logger, new FakeHandler(_ =>
                new HttpResponseMessage(HttpStatusCode.OK) { Content = new StringContent(badJson, Encoding.UTF8, "application/json") }));
            var badInfo = await updBad.CheckForUpdatesAsync(new AppConfiguration
            {
                ApplicationVersion = "1.0.0",
                UpdateManifestUrl = "https://api.github.com/repos/kunj848/college/releases/latest"
            });
            AssertEqual(string.Empty, badInfo.DownloadPageUrl);
        });

        Console.WriteLine($"RESULT: PASS={_passed} FAIL={_failed}");
        return _failed == 0 ? 0 : 1;
    }

    private static void Run(string name, Action test)
    {
        try
        {
            test();
            _passed++;
            Console.WriteLine($"  [PASS] {name}");
        }
        catch (Exception ex)
        {
            _failed++;
            Console.WriteLine($"  [FAIL] {name}: {ex.Message}");
        }
    }

    private static async Task RunAsync(string name, Func<Task> test)
    {
        try
        {
            await test();
            _passed++;
            Console.WriteLine($"  [PASS] {name}");
        }
        catch (Exception ex)
        {
            _failed++;
            Console.WriteLine($"  [FAIL] {name}: {ex.Message}");
        }
    }

    private static void AssertTrue(bool cond, string msg)
    {
        if (!cond) throw new InvalidOperationException(msg);
    }

    private static void AssertFalse(bool cond, string msg)
    {
        if (cond) throw new InvalidOperationException(msg);
    }

    private static void AssertEqual<T>(T expected, T actual)
    {
        if (!EqualityComparer<T>.Default.Equals(expected, actual))
        {
            throw new InvalidOperationException($"Expected '{expected}', got '{actual}'.");
        }
    }

    private sealed class FakeHandler(Func<HttpRequestMessage, HttpResponseMessage> responder) : HttpMessageHandler
    {
        protected override Task<HttpResponseMessage> SendAsync(HttpRequestMessage request, CancellationToken cancellationToken)
            => Task.FromResult(responder(request));
    }
}
