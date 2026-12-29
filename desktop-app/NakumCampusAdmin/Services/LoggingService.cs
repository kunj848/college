using System.Security.Cryptography;
using System.Text.Json;
using System.Text.RegularExpressions;

namespace NakumCampusAdmin.Services;

public sealed class LoggingService : IDisposable
{
    private static readonly Regex SecretKeyRegex = new(
        "pass|token|secret|cookie|csrf|authorization|session|otp|key",
        RegexOptions.IgnoreCase | RegexOptions.Compiled);

    private static readonly Regex SecretInlineRegex = new(
        "(?i)(password|passwd|pwd|token|secret|cookie|csrf|authorization)\\s*[:=]\\s*[^\\s,;&]+",
        RegexOptions.Compiled);

    private readonly object _lock = new();
    private readonly bool _enabled;
    private readonly string _logDirectory;

    public string LogDirectory => _logDirectory;

    public LoggingService(bool enabled = true, string? customLogDirectory = null)
    {
        _enabled = enabled;
        _logDirectory = string.IsNullOrWhiteSpace(customLogDirectory)
            ? Path.Combine(
                Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),
                "NDNakumCampusAdmin",
                "Logs")
            : customLogDirectory;

        if (_enabled)
        {
            try
            {
                Directory.CreateDirectory(_logDirectory);
                CleanupOldLogs(14);
            }
            catch
            {
                // Logging must never crash startup if disk is momentarily restricted.
            }
        }
    }

    public static string GenerateDiagnosticId()
    {
        var bytes = RandomNumberGenerator.GetBytes(3);
        return $"ND-{DateTime.UtcNow:yyyyMMdd}-{Convert.ToHexString(bytes)}";
    }

    public void Info(string eventName, string message, Dictionary<string, object?>? data = null)
        => Write("INFO", eventName, message, null, data);

    public void Warn(string eventName, string message, Dictionary<string, object?>? data = null)
        => Write("WARN", eventName, message, null, data);

    public void Error(string eventName, string message, Exception? ex = null, Dictionary<string, object?>? data = null)
        => Write("ERROR", eventName, message, ex, data);

    private void Write(string level, string eventName, string message, Exception? ex, Dictionary<string, object?>? data)
    {
        if (!_enabled)
        {
            return;
        }

        try
        {
            var scrubbedData = new Dictionary<string, object?>();
            if (data != null)
            {
                foreach (var kv in data)
                {
                    if (SecretKeyRegex.IsMatch(kv.Key))
                    {
                        scrubbedData[kv.Key] = "[REDACTED]";
                    }
                    else if (kv.Value is string s)
                    {
                        scrubbedData[kv.Key] = ScrubString(s);
                    }
                    else
                    {
                        scrubbedData[kv.Key] = kv.Value;
                    }
                }
            }

            var entry = new Dictionary<string, object?>
            {
                ["ts"] = DateTimeOffset.UtcNow.ToString("O"),
                ["level"] = level,
                ["event"] = ScrubString(eventName),
                ["message"] = ScrubString(message),
                ["pid"] = Environment.ProcessId
            };

            if (ex != null)
            {
                entry["errorType"] = ex.GetType().Name;
                entry["errorMessage"] = ScrubString(ex.Message);
            }

            if (scrubbedData.Count > 0)
            {
                entry["data"] = scrubbedData;
            }

            var line = JsonSerializer.Serialize(entry) + Environment.NewLine;
            var filePath = Path.Combine(_logDirectory, $"app-{DateTime.UtcNow:yyyyMMdd}.log");

            lock (_lock)
            {
                Directory.CreateDirectory(_logDirectory);
                File.AppendAllText(filePath, line);
            }
        }
        catch
        {
            // Never throw from logging.
        }
    }

    public static string ScrubString(string input)
    {
        if (string.IsNullOrEmpty(input))
        {
            return string.Empty;
        }
        var scrubbed = SecretInlineRegex.Replace(input, "$1=[REDACTED]");
        return scrubbed.Length > 1000 ? scrubbed[..1000] : scrubbed;
    }

    private void CleanupOldLogs(int retentionDays)
    {
        var cutoff = DateTime.UtcNow.AddDays(-retentionDays);
        foreach (var file in Directory.EnumerateFiles(_logDirectory, "app-*.log"))
        {
            try
            {
                if (File.GetLastWriteTimeUtc(file) < cutoff)
                {
                    File.Delete(file);
                }
            }
            catch
            {
                // Ignore locked log files.
            }
        }
    }

    public void Dispose()
    {
        // Stateless file appender; no unmanaged handles retained.
    }
}
