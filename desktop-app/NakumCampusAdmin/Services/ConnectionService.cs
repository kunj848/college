using System.Diagnostics;
using System.Net.NetworkInformation;
using System.Net.Sockets;
using System.Security.Authentication;
using NakumCampusAdmin.Models;

namespace NakumCampusAdmin.Services;

public sealed class ConnectionService : IDisposable
{
    private readonly HttpClient _http;
    private readonly LoggingService _logger;
    private readonly bool _ownsHttp;

    public ConnectionService(LoggingService logger, int timeoutSeconds = 15, HttpMessageHandler? customHandler = null)
    {
        _logger = logger;
        _ownsHttp = true;
        var handler = customHandler ?? new HttpClientHandler
        {
            UseCookies = false,
            AllowAutoRedirect = false,
            // Never bypass TLS certificate validation!
        };

        _http = new HttpClient(handler)
        {
            Timeout = TimeSpan.FromSeconds(Math.Clamp(timeoutSeconds, 3, 120))
        };
        _http.DefaultRequestHeaders.UserAgent.ParseAdd("NakumCampusAdmin/1.0.0 HealthProbe");
    }

    public async Task<ServerStatus> CheckHealthAsync(Uri healthUri, int maxRetries, int baseRetryIntervalMs, CancellationToken ct = default)
    {
        var diagId = LoggingService.GenerateDiagnosticId();
        var attempts = Math.Max(1, Math.Clamp(maxRetries, 0, 5) + 1);
        var delayMs = Math.Clamp(baseRetryIntervalMs, 100, 10000);
        ServerStatus? lastFailure = null;

        for (var attempt = 1; attempt <= attempts; attempt++)
        {
            ct.ThrowIfCancellationRequested();
            var sw = Stopwatch.StartNew();

            try
            {
                using var req = new HttpRequestMessage(HttpMethod.Get, healthUri);
                using var resp = await _http.SendAsync(req, HttpCompletionOption.ResponseHeadersRead, ct).ConfigureAwait(false);
                sw.Stop();

                var code = (int)resp.StatusCode;
                if (code >= 200 && code < 300)
                {
                    _logger.Info("health_check_ok", "Server health check succeeded.", new()
                    {
                        ["diagId"] = diagId,
                        ["statusCode"] = code,
                        ["latencyMs"] = sw.ElapsedMilliseconds,
                        ["attempt"] = attempt
                    });
                    return new ServerStatus(
                        ServerStatusKind.Healthy,
                        code,
                        "Connected",
                        "Connected to the college administration server.",
                        diagId,
                        sw.ElapsedMilliseconds);
                }

                lastFailure = ClassifyHttpStatus(code, diagId, sw.ElapsedMilliseconds);
                _logger.Warn("health_check_http_error", "Health endpoint returned non-success status.", new()
                {
                    ["diagId"] = diagId,
                    ["statusCode"] = code,
                    ["attempt"] = attempt
                });

                // Do not retry 4xx configuration/permission responses
                if (code >= 400 && code < 500)
                {
                    return lastFailure;
                }
            }
            catch (TaskCanceledException ex) when (!ct.IsCancellationRequested)
            {
                sw.Stop();
                lastFailure = new ServerStatus(
                    ServerStatusKind.Timeout,
                    null,
                    "Connection Timed Out",
                    "The college server took too long to respond. Please check your network and try again.",
                    diagId,
                    sw.ElapsedMilliseconds);
                _logger.Warn("health_check_timeout", "Health check timed out.", new() { ["diagId"] = diagId, ["attempt"] = attempt, ["detail"] = ex.Message });
            }
            catch (HttpRequestException ex)
            {
                sw.Stop();
                lastFailure = ClassifyNetworkException(ex, diagId, sw.ElapsedMilliseconds);
                _logger.Error("health_check_failed", lastFailure.Title, ex, new() { ["diagId"] = diagId, ["attempt"] = attempt });

                // Never retry TLS certificate errors
                if (lastFailure.Kind == ServerStatusKind.TlsCertificateError)
                {
                    return lastFailure;
                }
            }

            if (attempt < attempts)
            {
                var backoff = (int)Math.Min(15000, delayMs * Math.Pow(2, attempt - 1));
                await Task.Delay(backoff, ct).ConfigureAwait(false);
            }
        }

        return lastFailure ?? new ServerStatus(
            ServerStatusKind.Offline,
            null,
            "Server Unavailable",
            "Unable to connect to the college server. Please check your internet connection and try again.",
            diagId,
            0);
    }

    private static ServerStatus ClassifyHttpStatus(int code, string diagId, long latencyMs)
    {
        return code switch
        {
            403 => new ServerStatus(ServerStatusKind.HttpError, code, "Access Restricted (HTTP 403)",
                "Access to the college administration server is restricted. Ensure you are on the approved campus network or VPN.", diagId, latencyMs),
            404 => new ServerStatus(ServerStatusKind.HttpError, code, "Endpoint Not Found (HTTP 404)",
                "The configured server path could not be found. Verify BaseUrl and HealthCheckPath configuration.", diagId, latencyMs),
            502 => new ServerStatus(ServerStatusKind.HttpError, code, "Bad Gateway (HTTP 502)",
                "The college web gateway is temporarily unavailable. Please wait a moment and retry.", diagId, latencyMs),
            503 => new ServerStatus(ServerStatusKind.HttpError, code, "Server Maintenance (HTTP 503)",
                "The college server is currently undergoing maintenance or storage is unavailable. Please retry shortly.", diagId, latencyMs),
            >= 500 => new ServerStatus(ServerStatusKind.HttpError, code, $"Server Error (HTTP {code})",
                "The college server encountered an internal error. Please contact your system administrator with the reference ID below.", diagId, latencyMs),
            _ => new ServerStatus(ServerStatusKind.HttpError, code, $"Unexpected Response (HTTP {code})",
                "The server returned an unexpected response while checking connectivity.", diagId, latencyMs)
        };
    }

    private static ServerStatus ClassifyNetworkException(HttpRequestException ex, string diagId, long latencyMs)
    {
        if (ex.InnerException is AuthenticationException ||
            ex.Message.Contains("SSL", StringComparison.OrdinalIgnoreCase) ||
            ex.Message.Contains("certificate", StringComparison.OrdinalIgnoreCase))
        {
            return new ServerStatus(
                ServerStatusKind.TlsCertificateError,
                null,
                "Secure Connection Error (TLS)",
                "The server's HTTPS security certificate could not be verified. Connection was blocked for your safety.",
                diagId,
                latencyMs);
        }

        if (ex.InnerException is SocketException sock &&
            (sock.SocketErrorCode == SocketError.HostNotFound || sock.SocketErrorCode == SocketError.TryAgain))
        {
            return new ServerStatus(
                ServerStatusKind.DnsFailure,
                null,
                "Server Address Not Found",
                "Could not resolve the college server hostname. Check your internet connection, DNS settings, or server address.",
                diagId,
                latencyMs);
        }

        if (!NetworkInterface.GetIsNetworkAvailable())
        {
            return new ServerStatus(
                ServerStatusKind.Offline,
                null,
                "No Network Connection",
                "Your computer appears to be offline. Connect to Wi-Fi or campus Ethernet and click Retry.",
                diagId,
                latencyMs);
        }

        return new ServerStatus(
            ServerStatusKind.Offline,
            null,
            "Unable to Reach College Server",
            "Unable to connect to the college server. Please verify the central server is online and try again.",
            diagId,
            latencyMs);
    }

    public void Dispose()
    {
        if (_ownsHttp)
        {
            _http.Dispose();
        }
    }
}
