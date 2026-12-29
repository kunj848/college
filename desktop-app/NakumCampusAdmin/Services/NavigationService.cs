using NakumCampusAdmin.Models;

namespace NakumCampusAdmin.Services;

public enum NavigationDecision
{
    AllowInApp,
    OpenExternalBrowser,
    Block
}

public sealed class NavigationService
{
    public NavigationDecision ClassifyNavigation(string rawUri, AppConfiguration config, IReadOnlyList<string> normalizedAllowedOrigins)
    {
        if (string.IsNullOrWhiteSpace(rawUri))
        {
            return NavigationDecision.Block;
        }

        if (!Uri.TryCreate(rawUri.Trim(), UriKind.Absolute, out var uri))
        {
            return NavigationDecision.Block;
        }

        return ClassifyNavigation(uri, config, normalizedAllowedOrigins);
    }

    public NavigationDecision ClassifyNavigation(Uri uri, AppConfiguration config, IReadOnlyList<string> normalizedAllowedOrigins)
    {
        var scheme = uri.Scheme.ToLowerInvariant();

        // Allow internal PDF previews / printing blobs and about:blank
        if (scheme is "about" or "blob" or "data")
        {
            return NavigationDecision.AllowInApp;
        }

        // Strictly reject dangerous local/script schemes
        if (scheme is not ("http" or "https"))
        {
            return NavigationDecision.Block;
        }

        var originKey = ConfigurationService.BuildOriginKey(uri);
        foreach (var allowed in normalizedAllowedOrigins)
        {
            if (string.Equals(originKey, allowed, StringComparison.OrdinalIgnoreCase))
            {
                return NavigationDecision.AllowInApp;
            }
        }

        // Allow approved official institutional external links to open safely in the system browser
        if (scheme == "https" && IsAllowedExternalHost(uri.Host, config.AllowedExternalDomains))
        {
            return NavigationDecision.OpenExternalBrowser;
        }

        return NavigationDecision.Block;
    }

    public bool IsTrustedOrigin(Uri uri, IReadOnlyList<string> normalizedAllowedOrigins)
    {
        if (uri.Scheme is not ("http" or "https"))
        {
            return false;
        }
        var originKey = ConfigurationService.BuildOriginKey(uri);
        return normalizedAllowedOrigins.Any(a => string.Equals(a, originKey, StringComparison.OrdinalIgnoreCase));
    }

    private static bool IsAllowedExternalHost(string host, IReadOnlyList<string> allowedDomains)
    {
        var h = host.Trim().ToLowerInvariant();
        foreach (var raw in allowedDomains)
        {
            var d = raw.Trim().ToLowerInvariant();
            if (string.IsNullOrEmpty(d)) continue;
            if (h == d || h.EndsWith("." + d, StringComparison.Ordinal))
            {
                return true;
            }
        }
        return false;
    }
}
