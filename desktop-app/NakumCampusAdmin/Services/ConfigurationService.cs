using System.Net;
using System.Text.Json;
using NakumCampusAdmin.Models;

namespace NakumCampusAdmin.Services;

public sealed class ConfigurationService
{
    private static readonly JsonSerializerOptions JsonOptions = new()
    {
        PropertyNameCaseInsensitive = true,
        ReadCommentHandling = JsonCommentHandling.Skip,
        AllowTrailingCommas = true
    };

    public AppConfiguration Load(string[]? args = null, string? configDirectory = null, string? overrideFilePath = null)
    {
        var baseDir = configDirectory ?? Path.Combine(AppContext.BaseDirectory, "Configuration");
        var envName = ResolveEnvironmentName(args);

        var config = new AppConfiguration();
        ApplyJsonFile(config, Path.Combine(baseDir, "appsettings.json"));
        ApplyJsonFile(config, Path.Combine(baseDir, $"appsettings.{envName}.json"));

        // Optional IT-managed override in ProgramData (protected system directory on shared PCs)
        var pdOverride = overrideFilePath ?? Path.Combine(
            Environment.GetFolderPath(Environment.SpecialFolder.CommonApplicationData),
            "NDNakumCampusAdmin",
            "appsettings.override.json");
        ApplyJsonFile(config, pdOverride);

        if (string.IsNullOrWhiteSpace(config.Environment))
        {
            config.Environment = envName;
        }

        return config;
    }

    public static string ResolveEnvironmentName(string[]? args = null)
    {
        if (args != null)
        {
            for (var i = 0; i < args.Length; i++)
            {
                if (string.Equals(args[i], "--env", StringComparison.OrdinalIgnoreCase) && i + 1 < args.Length)
                {
                    var cliEnv = args[i + 1].Trim();
                    if (!string.IsNullOrEmpty(cliEnv))
                    {
                        return NormalizeEnvName(cliEnv);
                    }
                }
            }
        }

        var envVar = Environment.GetEnvironmentVariable("NAKUM_ENV");
        if (!string.IsNullOrWhiteSpace(envVar))
        {
            return NormalizeEnvName(envVar.Trim());
        }

#if DEBUG
        return "Development";
#else
        return "Production";
#endif
    }

    private static string NormalizeEnvName(string raw)
    {
        if (raw.Equals("dev", StringComparison.OrdinalIgnoreCase) || raw.Equals("development", StringComparison.OrdinalIgnoreCase))
        {
            return "Development";
        }
        if (raw.Equals("lan", StringComparison.OrdinalIgnoreCase) || raw.Equals("campus", StringComparison.OrdinalIgnoreCase))
        {
            return "Lan";
        }
        return "Production";
    }

    private static void ApplyJsonFile(AppConfiguration target, string path)
    {
        if (!File.Exists(path))
        {
            return;
        }

        try
        {
            var raw = File.ReadAllText(path);
            using var doc = JsonDocument.Parse(raw, new JsonDocumentOptions
            {
                CommentHandling = JsonCommentHandling.Skip,
                AllowTrailingCommas = true
            });

            var root = doc.RootElement;
            if (root.ValueKind != JsonValueKind.Object)
            {
                return;
            }

            if (TryGetString(root, "ApplicationName", out var appName)) target.ApplicationName = appName;
            if (TryGetString(root, "ApplicationVersion", out var appVer)) target.ApplicationVersion = appVer;
            if (TryGetString(root, "Environment", out var env)) target.Environment = NormalizeEnvName(env);
            if (TryGetString(root, "BaseUrl", out var baseUrl)) target.BaseUrl = baseUrl;
            if (TryGetString(root, "LoginPath", out var loginPath)) target.LoginPath = loginPath;
            if (TryGetString(root, "DashboardPath", out var dashPath)) target.DashboardPath = dashPath;
            if (TryGetString(root, "LogoutPath", out var logoutPath)) target.LogoutPath = logoutPath;
            if (TryGetString(root, "HealthCheckPath", out var healthPath)) target.HealthCheckPath = healthPath;
            if (TryGetString(root, "UpdateManifestUrl", out var updateUrl)) target.UpdateManifestUrl = updateUrl;
            if (TryGetString(root, "SupportContact", out var support)) target.SupportContact = support;

            if (TryGetInt(root, "RequestTimeoutSeconds", out var timeout)) target.RequestTimeoutSeconds = Math.Clamp(timeout, 5, 120);
            if (TryGetInt(root, "RetryCount", out var retries)) target.RetryCount = Math.Clamp(retries, 0, 5);
            if (TryGetInt(root, "RetryIntervalMs", out var retryMs)) target.RetryIntervalMs = Math.Clamp(retryMs, 250, 10000);

            if (TryGetBool(root, "EnableDeveloperTools", out var devTools)) target.EnableDeveloperTools = devTools;
            if (TryGetBool(root, "EnableLogging", out var logging)) target.EnableLogging = logging;
            if (TryGetBool(root, "ClearSessionOnExit", out var clearExit)) target.ClearSessionOnExit = clearExit;

            if (root.TryGetProperty("AllowedOrigins", out var originsEl) && originsEl.ValueKind == JsonValueKind.Array)
            {
                var list = new List<string>();
                foreach (var item in originsEl.EnumerateArray())
                {
                    if (item.ValueKind == JsonValueKind.String && !string.IsNullOrWhiteSpace(item.GetString()))
                    {
                        list.Add(item.GetString()!.Trim());
                    }
                }
                target.AllowedOrigins = list;
            }

            if (root.TryGetProperty("AllowedExternalDomains", out var extEl) && extEl.ValueKind == JsonValueKind.Array)
            {
                var list = new List<string>();
                foreach (var item in extEl.EnumerateArray())
                {
                    if (item.ValueKind == JsonValueKind.String && !string.IsNullOrWhiteSpace(item.GetString()))
                    {
                        list.Add(item.GetString()!.Trim().ToLowerInvariant());
                    }
                }
                target.AllowedExternalDomains = list;
            }
        }
        catch
        {
            // Invalid JSON leaves target unchanged; Validate() reports missing/invalid BaseUrl cleanly.
        }
    }

    public ConfigurationValidationResult Validate(AppConfiguration config)
    {
        var errors = new List<string>();
        var env = NormalizeEnvName(config.Environment);
        var isProduction = env.Equals("Production", StringComparison.OrdinalIgnoreCase);
        var isLan = env.Equals("Lan", StringComparison.OrdinalIgnoreCase);

        if (string.IsNullOrWhiteSpace(config.BaseUrl))
        {
            errors.Add($"Server BaseUrl is not configured for {env} mode. Set BaseUrl in Configuration/appsettings.{env}.json or ask your college IT administrator to configure appsettings.override.json.");
            return Fail(errors);
        }

        var normalizedBase = config.BaseUrl.Trim();
        if (!normalizedBase.EndsWith('/'))
        {
            normalizedBase += "/";
        }

        if (!Uri.TryCreate(normalizedBase, UriKind.Absolute, out var baseUri))
        {
            errors.Add($"BaseUrl '{config.BaseUrl}' is not a valid absolute URL.");
            return Fail(errors);
        }

        if (baseUri.Scheme != Uri.UriSchemeHttp && baseUri.Scheme != Uri.UriSchemeHttps)
        {
            errors.Add($"BaseUrl scheme '{baseUri.Scheme}' is not allowed. Use HTTPS (or HTTP only in Development mode).");
            return Fail(errors);
        }

        if (isProduction)
        {
            if (baseUri.Scheme != Uri.UriSchemeHttps)
            {
                errors.Add("Production mode strictly requires an HTTPS BaseUrl.");
            }
            if (IsLoopbackOrLocalHost(baseUri.Host) || IsPrivateIpv4(baseUri.Host))
            {
                errors.Add($"Production mode forbids localhost, loopback, .local, or private IP hosts ('{baseUri.Host}').");
            }
        }
        else if (isLan)
        {
            if (baseUri.Scheme != Uri.UriSchemeHttps)
            {
                errors.Add("College LAN mode strictly requires HTTPS to protect staff credentials on the network.");
            }
            if (IsLoopbackOrLocalHost(baseUri.Host))
            {
                errors.Add($"College LAN mode forbids localhost/loopback hosts ('{baseUri.Host}').");
            }
        }

        var baseOrigin = BuildOriginKey(baseUri);
        var normalizedOrigins = new HashSet<string>(StringComparer.OrdinalIgnoreCase);
        foreach (var rawOrigin in config.AllowedOrigins)
        {
            if (Uri.TryCreate(rawOrigin.Trim(), UriKind.Absolute, out var originUri) &&
                (originUri.Scheme == Uri.UriSchemeHttp || originUri.Scheme == Uri.UriSchemeHttps))
            {
                if (isProduction && (originUri.Scheme != Uri.UriSchemeHttps || IsLoopbackOrLocalHost(originUri.Host)))
                {
                    errors.Add($"AllowedOrigins entry '{rawOrigin}' is not permitted in Production mode.");
                    continue;
                }
                normalizedOrigins.Add(BuildOriginKey(originUri));
            }
            else
            {
                errors.Add($"AllowedOrigins entry '{rawOrigin}' is not a valid absolute origin URL.");
            }
        }

        if (isProduction && normalizedOrigins.Count == 0)
        {
            errors.Add("Production mode requires at least one trusted HTTPS entry in AllowedOrigins.");
        }
        if (normalizedOrigins.Count > 0 && !normalizedOrigins.Contains(baseOrigin))
        {
            errors.Add($"AllowedOrigins must explicitly include the BaseUrl origin '{baseOrigin}'.");
        }
        else if (normalizedOrigins.Count == 0 && !isProduction)
        {
            normalizedOrigins.Add(baseOrigin);
        }

        if (!string.IsNullOrWhiteSpace(config.UpdateManifestUrl))
        {
            if (!Uri.TryCreate(config.UpdateManifestUrl.Trim(), UriKind.Absolute, out var updateUri) ||
                updateUri.Scheme != Uri.UriSchemeHttps)
            {
                errors.Add("UpdateManifestUrl must use HTTPS.");
            }
        }

        var loginUri = ResolveRelative(baseUri, config.LoginPath, "login.php");
        var dashboardUri = ResolveRelative(baseUri, config.DashboardPath, "dashboard.php");
        var logoutUri = ResolveRelative(baseUri, config.LogoutPath, "logout.php");
        var healthUri = ResolveRelative(baseUri, config.HealthCheckPath, "api/health.php");

        return new ConfigurationValidationResult(
            errors.Count == 0,
            errors,
            baseUri,
            loginUri,
            dashboardUri,
            logoutUri,
            healthUri,
            normalizedOrigins.ToList());
    }

    public static string BuildOriginKey(Uri uri)
    {
        var port = uri.IsDefaultPort ? (uri.Scheme == Uri.UriSchemeHttps ? 443 : 80) : uri.Port;
        return $"{uri.Scheme.ToLowerInvariant()}://{uri.Host.ToLowerInvariant()}:{port}";
    }

    public static bool IsLoopbackOrLocalHost(string host)
    {
        var h = host.Trim().Trim('[', ']').ToLowerInvariant();
        if (h is "localhost" or "127.0.0.1" or "::1" or "0.0.0.0")
        {
            return true;
        }
        if (h.EndsWith(".localhost", StringComparison.Ordinal) || h.EndsWith(".local", StringComparison.Ordinal))
        {
            return true;
        }
        if (IPAddress.TryParse(h, out var ip) && IPAddress.IsLoopback(ip))
        {
            return true;
        }
        return false;
    }

    public static bool IsPrivateIpv4(string host)
    {
        if (!IPAddress.TryParse(host.Trim().Trim('[', ']'), out var ip))
        {
            return false;
        }
        if (ip.AddressFamily != System.Net.Sockets.AddressFamily.InterNetwork)
        {
            return false;
        }
        var b = ip.GetAddressBytes();
        return b[0] == 10
            || (b[0] == 172 && b[1] >= 16 && b[1] <= 31)
            || (b[0] == 192 && b[1] == 168);
    }

    private static Uri ResolveRelative(Uri baseUri, string relative, string fallback)
    {
        var clean = string.IsNullOrWhiteSpace(relative) ? fallback : relative.Trim().TrimStart('/');
        return new Uri(baseUri, clean);
    }

    private static ConfigurationValidationResult Fail(List<string> errors)
        => new(false, errors, null, null, null, null, null, Array.Empty<string>());

    private static bool TryGetString(JsonElement root, string name, out string value)
    {
        value = string.Empty;
        if (root.TryGetProperty(name, out var el) && el.ValueKind == JsonValueKind.String)
        {
            value = el.GetString() ?? string.Empty;
            return true;
        }
        return false;
    }

    private static bool TryGetInt(JsonElement root, string name, out int value)
    {
        value = 0;
        return root.TryGetProperty(name, out var el) && el.ValueKind == JsonValueKind.Number && el.TryGetInt32(out value);
    }

    private static bool TryGetBool(JsonElement root, string name, out bool value)
    {
        value = false;
        if (root.TryGetProperty(name, out var el) && (el.ValueKind == JsonValueKind.True || el.ValueKind == JsonValueKind.False))
        {
            value = el.GetBoolean();
            return true;
        }
        return false;
    }
}
