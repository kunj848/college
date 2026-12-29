namespace NakumCampusAdmin.Models;

public enum ServerStatusKind
{
    Healthy,
    Offline,
    DnsFailure,
    Timeout,
    TlsCertificateError,
    HttpError,
    InvalidConfiguration,
    WebViewRuntimeMissing,
    WebViewProcessFailed
}

public sealed record ServerStatus(
    ServerStatusKind Kind,
    int? StatusCode,
    string Title,
    string UserMessage,
    string DiagnosticId,
    long LatencyMs
)
{
    public bool IsHealthy => Kind == ServerStatusKind.Healthy;
}
