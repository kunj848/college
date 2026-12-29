using Microsoft.Web.WebView2.Core;

namespace NakumCampusAdmin.Services;

public sealed class DownloadService
{
    private readonly LoggingService _logger;
    private readonly Action<string> _statusCallback;

    public DownloadService(LoggingService logger, Action<string> statusCallback)
    {
        _logger = logger;
        _statusCallback = statusCallback;
    }

    public void HandleDownloadStarting(object? sender, CoreWebView2DownloadStartingEventArgs e)
    {
        try
        {
            var suggestedName = Path.GetFileName(e.ResultFilePath);
            if (string.IsNullOrWhiteSpace(suggestedName))
            {
                suggestedName = "document.pdf";
            }

            var downloadsFolder = Path.Combine(
                Environment.GetFolderPath(Environment.SpecialFolder.UserProfile),
                "Downloads");
            if (!Directory.Exists(downloadsFolder))
            {
                Directory.CreateDirectory(downloadsFolder);
            }

            using var sfd = new SaveFileDialog
            {
                Title = "Save Downloaded File",
                FileName = suggestedName,
                InitialDirectory = downloadsFolder,
                Filter = "PDF Documents (*.pdf)|*.pdf|CSV Reports (*.csv)|*.csv|Images (*.png;*.jpg;*.jpeg;*.webp)|*.png;*.jpg;*.jpeg;*.webp|All Files (*.*)|*.*",
                OverwritePrompt = true
            };

            if (sfd.ShowDialog() != DialogResult.OK)
            {
                e.Cancel = true;
                _statusCallback("Download cancelled.");
                return;
            }

            e.ResultFilePath = sfd.FileName;
            e.Handled = true;

            var op = e.DownloadOperation;
            _statusCallback($"Downloading {Path.GetFileName(sfd.FileName)}...");
            _logger.Info("download_started", "File download initiated.", new() { ["file"] = Path.GetFileName(sfd.FileName) });

            op.BytesReceivedChanged += (_, _) =>
            {
                var total = op.TotalBytesToReceive;
                if (total.HasValue && total.Value > 0)
                {
                    var pct = (int)Math.Min(100, (op.BytesReceived * 100L) / (long)total.Value);
                    _statusCallback($"Downloading {Path.GetFileName(sfd.FileName)} ({pct}%)...");
                }
            };

            op.StateChanged += (_, _) =>
            {
                if (op.State == CoreWebView2DownloadState.Completed)
                {
                    _statusCallback($"Saved: {Path.GetFileName(sfd.FileName)}");
                    _logger.Info("download_completed", "File download completed.", new() { ["file"] = Path.GetFileName(sfd.FileName) });
                }
                else if (op.State == CoreWebView2DownloadState.Interrupted)
                {
                    _statusCallback($"Download interrupted ({op.InterruptReason}).");
                    _logger.Warn("download_interrupted", "File download interrupted.", new() { ["reason"] = op.InterruptReason.ToString() });
                }
            };
        }
        catch (Exception ex)
        {
            e.Cancel = true;
            _statusCallback("Unable to save download.");
            _logger.Error("download_error", "Download handler failed.", ex);
        }
    }
}
