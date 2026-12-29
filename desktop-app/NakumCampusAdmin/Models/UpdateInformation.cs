namespace NakumCampusAdmin.Models;

public sealed record UpdateInformation(
    string CurrentVersion,
    string AvailableVersion,
    bool IsUpdateAvailable,
    string ReleaseNotes,
    string DownloadPageUrl,
    string ExpectedSha256,
    string Message
);
