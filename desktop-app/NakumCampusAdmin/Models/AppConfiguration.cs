namespace NakumCampusAdmin.Models;

public sealed class AppConfiguration
{
    public string ApplicationName { get; set; } = "N.D. Nakum Campus Admin";
    public string ApplicationVersion { get; set; } = "1.0.0";
    public string Environment { get; set; } = "Production";
    public string BaseUrl { get; set; } = string.Empty;
    public string LoginPath { get; set; } = "login.php";
    public string DashboardPath { get; set; } = "dashboard.php";
    public string LogoutPath { get; set; } = "logout.php";
    public string HealthCheckPath { get; set; } = "api/health.php";
    public List<string> AllowedOrigins { get; set; } = new();
    public List<string> AllowedExternalDomains { get; set; } = new();
    public int RequestTimeoutSeconds { get; set; } = 15;
    public int RetryCount { get; set; } = 3;
    public int RetryIntervalMs { get; set; } = 1000;
    public bool EnableDeveloperTools { get; set; }
    public bool EnableLogging { get; set; } = true;
    public bool ClearSessionOnExit { get; set; } = true;
    public string UpdateManifestUrl { get; set; } = string.Empty;
    public string SupportContact { get; set; } = "IT & Administration Office, N. D. Nakum Nursing & B.C.A. College";
}

public sealed record ConfigurationValidationResult(
    bool IsValid,
    IReadOnlyList<string> Errors,
    Uri? ResolvedAdminUri,
    Uri? ResolvedLoginUri,
    Uri? ResolvedDashboardUri,
    Uri? ResolvedLogoutUri,
    Uri? ResolvedHealthUri,
    IReadOnlyList<string> NormalizedAllowedOrigins
);
