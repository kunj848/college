using System.Text.Json;
using NakumCampusAdmin.Models;

namespace NakumCampusAdmin.Services;

public sealed class UpdateService : IDisposable
{
    private const string TrustedGitHubRepoReleasesPrefix = "/kunj848/college/releases";
    private readonly HttpClient _http;
    private readonly LoggingService _logger;

    public UpdateService(LoggingService logger, HttpMessageHandler? customHandler = null)
    {
        _logger = logger;
        _http = new HttpClient(customHandler ?? new HttpClientHandler { UseCookies = false })
        {
            Timeout = TimeSpan.FromSeconds(10)
        };
        _http.DefaultRequestHeaders.UserAgent.ParseAdd("NakumCampusAdmin/1.0.0");
        _http.DefaultRequestHeaders.Accept.ParseAdd("application/vnd.github+json");
    }

    /// <summary>
    /// Checks an HTTPS-only GitHub Releases API endpoint or JSON version manifest.
    /// NEVER downloads or executes unsigned binaries automatically.
    /// </summary>
    public async Task<UpdateInformation> CheckForUpdatesAsync(AppConfiguration config, CancellationToken ct = default)
    {
        var current = config.ApplicationVersion?.Trim() ?? "1.0.0";
        if (string.IsNullOrWhiteSpace(config.UpdateManifestUrl))
        {
            return new UpdateInformation(current, current, false, string.Empty, string.Empty, string.Empty,
                "Automatic update checking is not configured. Web/PHP updates apply automatically from the central server.");
        }

        if (!Uri.TryCreate(config.UpdateManifestUrl.Trim(), UriKind.Absolute, out var manifestUri) ||
            manifestUri.Scheme != Uri.UriSchemeHttps)
        {
            _logger.Warn("update_manifest_rejected", "Insecure or invalid UpdateManifestUrl ignored.");
            return new UpdateInformation(current, current, false, string.Empty, string.Empty, string.Empty,
                "Update manifest URL must use HTTPS.");
        }

        try
        {
            var json = await _http.GetStringAsync(manifestUri, ct).ConfigureAwait(false);
            using var doc = JsonDocument.Parse(json);
            var root = doc.RootElement;

            string latest;
            string notes;
            string pageUrl;
            string sha256 = string.Empty;

            if (root.TryGetProperty("tag_name", out var tagEl))
            {
                // GitHub Releases API format (/repos/kunj848/college/releases/latest)
                latest = (tagEl.GetString() ?? current).Trim();
                notes = root.TryGetProperty("body", out var bodyEl) ? (bodyEl.GetString() ?? string.Empty).Trim() : string.Empty;
                pageUrl = root.TryGetProperty("html_url", out var htmlEl) ? (htmlEl.GetString() ?? string.Empty).Trim() : string.Empty;
            }
            else
            {
                // Custom JSON manifest format
                latest = root.TryGetProperty("version", out var vEl) ? (vEl.GetString() ?? current).Trim() : current;
                notes = root.TryGetProperty("releaseNotes", out var nEl) ? (nEl.GetString() ?? string.Empty).Trim() : string.Empty;
                pageUrl = root.TryGetProperty("downloadPageUrl", out var uEl) ? (uEl.GetString() ?? string.Empty).Trim() : string.Empty;
                sha256 = root.TryGetProperty("sha256", out var sEl) ? (sEl.GetString() ?? string.Empty).Trim() : string.Empty;
            }

            if (!IsTrustedDownloadPageUrl(pageUrl, manifestUri))
            {
                pageUrl = string.Empty;
            }

            var hasUpdate = IsNewerVersion(current, latest);
            return new UpdateInformation(
                current,
                latest,
                hasUpdate,
                notes,
                pageUrl,
                sha256,
                hasUpdate
                    ? $"Version {latest} is available. Download the verified installer from the official release page."
                    : $"You are running the latest version ({current}).");
        }
        catch (Exception ex)
        {
            _logger.Warn("update_check_failed", "Could not check update manifest.", new() { ["detail"] = ex.Message });
            return new UpdateInformation(current, current, false, string.Empty, string.Empty, string.Empty,
                "Could not verify desktop updates right now.");
        }
    }

    private static bool IsTrustedDownloadPageUrl(string rawUrl, Uri manifestUri)
    {
        if (string.IsNullOrWhiteSpace(rawUrl)) return false;
        if (!Uri.TryCreate(rawUrl.Trim(), UriKind.Absolute, out var uri)) return false;
        if (uri.Scheme != Uri.UriSchemeHttps) return false;

        if (string.Equals(uri.Host, "github.com", StringComparison.OrdinalIgnoreCase) &&
            uri.AbsolutePath.StartsWith(TrustedGitHubRepoReleasesPrefix, StringComparison.OrdinalIgnoreCase))
        {
            return true;
        }

        if (string.Equals(uri.Host, manifestUri.Host, StringComparison.OrdinalIgnoreCase))
        {
            return true;
        }

        return false;
    }

    public static bool IsNewerVersion(string currentRaw, string candidateRaw)
    {
        if (Version.TryParse(NormalizeVersion(currentRaw), out var cur) &&
            Version.TryParse(NormalizeVersion(candidateRaw), out var cand))
        {
            return cand > cur;
        }
        return false;
    }

    private static string NormalizeVersion(string v)
    {
        var clean = v.Trim().TrimStart('v', 'V');
        var dash = clean.IndexOf('-');
        if (dash > 0) clean = clean[..dash];
        var parts = clean.Split('.');
        if (parts.Length == 2) return clean + ".0";
        return clean;
    }

    public void Dispose() => _http.Dispose();
}
