using Microsoft.Web.WebView2.Core;

namespace NakumCampusAdmin.Services;

public sealed class SessionService
{
    private readonly LoggingService _logger;

    public SessionService(LoggingService logger)
    {
        _logger = logger;
    }

    public async Task ClearAuthenticatedStateAsync(CoreWebView2? core)
    {
        if (core == null)
        {
            return;
        }

        try
        {
            core.CookieManager.DeleteAllCookies();
            await core.Profile.ClearBrowsingDataAsync(
                CoreWebView2BrowsingDataKinds.Cookies |
                CoreWebView2BrowsingDataKinds.LocalStorage |
                CoreWebView2BrowsingDataKinds.AllDomStorage).ConfigureAwait(true);
            _logger.Info("session_cleared", "WebView2 session cookies and storage cleared.");
        }
        catch (Exception ex)
        {
            _logger.Warn("session_clear_failed", "Could not fully clear WebView2 session data.", new() { ["detail"] = ex.Message });
        }
    }
}
