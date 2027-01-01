<?php
declare(strict_types=1);

/**
 * Nakum Admin Pro — Authentication, 5-Role RBAC, Remember Me Tokens,
 * Trusted Device Tracking, Rate Limiting & Audit Logging
 */

require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/storage-helper.php';
require_once dirname(__DIR__, 2) . '/includes/upload-helper.php';
require_once dirname(__DIR__, 2) . '/includes/dynamic-content.php';
require_once dirname(__DIR__, 2) . '/includes/faculty-functions.php';
require_once dirname(__DIR__, 2) . '/includes/faculty-validation.php';
require_once __DIR__ . '/csrf.php';

define('ND_ADMIN_SESSION_TTL', 1800);        // 30 minutes inactivity timeout
define('ND_ADMIN_IDLE_TTL', 900);
define('ND_ADMIN_ABSOLUTE_TTL', 28800);
define('ND_PASSPHRASE_MAX_LENGTH', 512);
define('ND_LOGIN_MAX_ATTEMPTS', 5);
define('ND_LOGIN_WINDOW_SECS', 600);         // 10 minutes rate-limit window
define('ND_RECOVERY_MAX_ATTEMPTS', 5);
define('ND_RECOVERY_WINDOW_SECS', 900);      // 15 minutes recovery rate-limit window
define('ND_RESET_CODE_TTL_SECS', 900);       // 15 minutes email OTP expiry
define('ND_REMEMBER_COOKIE', 'NDNAKUM_REMEMBER');
define('ND_REMEMBER_MAX_DAYS', 30);

/**
 * Canonical 5 RBAC roles supported by Nakum Admin Pro.
 */
function nd_admin_roles(): array
{
    return [
        'Super Administrator' => 'Full access across all departments, users, settings, reports, and audit logs.',
        'BCA Administrator' => 'Manage BCA syllabus records, subjects, and BCA/College-wide activities.',
        'Nursing Administrator' => 'Manage Nursing syllabus records, subjects, and Nursing/College-wide activities.',
        'Content Editor' => 'Create, edit, and publish syllabus and activity content across departments.',
        'Read-Only Viewer' => 'Read-only access to dashboard, syllabuses, activities, and reports.',
    ];
}

function nd_normalize_role(string $role): string
{
    $clean = trim($role);
    $low = strtolower($clean);
    if ($clean === '' || $low === 'administrative' || $low === 'super admin' || $low === 'super administrator') {
        return 'Super Administrator';
    }
    if (in_array($low, ['bca admin', 'bca department admin', 'bca administrator'], true)) {
        return 'BCA Administrator';
    }
    if (in_array($low, ['nursing admin', 'nursing department admin', 'nursing administrator'], true)) {
        return 'Nursing Administrator';
    }
    if (in_array($low, ['principal', 'principal / read-only viewer', 'read only staff', 'read-only staff', 'read-only viewer'], true)) {
        return 'Read-Only Viewer';
    }
    $valid = array_keys(nd_admin_roles());
    foreach ($valid as $v) {
        if (strcasecmp($clean, $v) === 0) {
            return $v;
        }
    }
    return 'Read-Only Viewer';
}

/**
 * Formats an ISO-8601 UTC or server timestamp in Asia/Kolkata (IST) for staff display.
 */
function nd_format_ist_timestamp(?string $iso): string
{
    $raw = trim((string) $iso);
    if ($raw === '') {
        return '—';
    }
    try {
        $dt = new DateTimeImmutable($raw);
        $ist = $dt->setTimezone(new DateTimeZone('Asia/Kolkata'));
        return $ist->format('d M Y, h:i A') . ' IST';
    } catch (Throwable $e) {
        return substr($raw, 0, 19);
    }
}

function nd_admin_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $isHttps = nd_is_https() && (nd_env_bool('SESSION_SECURE', false) || nd_is_production());
    @session_name('NDNAKUM_ADMINSESS');
    @session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    @session_start();
}

function nd_admin_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return page_url('admin/' . $clean);
}

/**
 * Backward-compatible reader returning the primary admin store record.
 */
function nd_admin_user(): array
{
    return nd_storage_read_json('admin.json');
}

/**
 * Returns all admin users normalized into a list (synthesizes primary legacy user if users[] missing).
 */
function nd_admin_users_all(): array
{
    $store = nd_storage_read_json('admin.json');
    if (isset($store['users']) && is_array($store['users']) && !empty($store['users'])) {
        $out = [];
        foreach ($store['users'] as $u) {
            if (!is_array($u) || empty($u['username'])) {
                continue;
            }
            $rawKeys = is_array($u['recovery_keys'] ?? null) ? $u['recovery_keys'] : [];
            $unusedKeyCount = 0;
            foreach ($rawKeys as $rk) {
                if (is_array($rk) && empty($rk['used_at']) && !empty($rk['hash'])) {
                    $unusedKeyCount++;
                }
            }
            $out[] = [
                'id' => (string) ($u['id'] ?? 'usr_primary'),
                'username' => (string) $u['username'],
                'display_name' => (string) ($u['display_name'] ?? $u['username']),
                'email' => (string) ($u['email'] ?? ''),
                'password_hash' => (string) ($u['password_hash'] ?? ''),
                'passphrase_hash' => (string) ($u['passphrase_hash'] ?? ''),
                'passphrase_algo' => (string) ($u['passphrase_algo'] ?? ''),
                'credential_version' => (int) ($u['credential_version'] ?? 0),
                'passphrase_updated_at' => (string) ($u['passphrase_updated_at'] ?? ''),
                'role' => nd_normalize_role((string) ($u['role'] ?? 'Super Administrator')),
                'department' => (string) ($u['department'] ?? 'All'),
                'active' => array_key_exists('active', $u) ? (bool) $u['active'] : true,
                'must_change_password' => !empty($u['must_change_password']),
                'is_primary' => !empty($u['is_primary']),
                'recovery_keys_remaining' => $unusedKeyCount,
                'created_at' => (string) ($u['created_at'] ?? ''),
                'updated_at' => (string) ($u['updated_at'] ?? ''),
                'password_changed_at' => $u['password_changed_at'] ?? null,
                'last_login_at' => $u['last_login_at'] ?? null,
            ];
        }
        return $out;
    }

    $topUsername = trim((string) ($store['username'] ?? ''));
    $topHash = (string) ($store['password_hash'] ?? '');
    if ($topUsername === '' || $topHash === '') {
        return [];
    }

    $topKeys = is_array($store['recovery_keys'] ?? null) ? $store['recovery_keys'] : [];
    $topUnused = 0;
    foreach ($topKeys as $rk) {
        if (is_array($rk) && empty($rk['used_at']) && !empty($rk['hash'])) {
            $topUnused++;
        }
    }

    return [[
        'id' => 'usr_primary',
        'username' => (string) ($store['username'] ?? 'nd.nakum'),
        'display_name' => (string) ($store['display_name'] ?? 'Primary Administrator'),
        'email' => (string) ($store['email'] ?? ''),
        'password_hash' => (string) ($store['password_hash'] ?? ''),
        'passphrase_hash' => (string) ($store['passphrase_hash'] ?? ''),
        'passphrase_algo' => (string) ($store['passphrase_algo'] ?? ''),
        'credential_version' => (int) ($store['credential_version'] ?? 0),
        'passphrase_updated_at' => (string) ($store['passphrase_updated_at'] ?? ''),
        'role' => nd_normalize_role((string) ($store['role'] ?? 'Administrative')),
        'department' => 'All',
        'active' => true,
        'must_change_password' => !empty($store['must_change_password']),
        'is_primary' => true,
        'recovery_keys_remaining' => $topUnused,
        'created_at' => (string) ($store['created_at'] ?? gmdate('c')),
        'updated_at' => (string) ($store['updated_at'] ?? gmdate('c')),
        'password_changed_at' => $store['password_changed_at'] ?? null,
        'last_login_at' => $store['last_login_at'] ?? null,
    ]];
}

function nd_admin_username_matches(string $storedUsername, string $providedUsername): bool
{
    $stored = trim($storedUsername);
    $provided = trim($providedUsername);
    return $stored !== '' && $provided !== '' && strcasecmp($stored, $provided) === 0;
}

function nd_admin_find_user_by_username(string $username): ?array
{
    $matchedUser = null;
    foreach (nd_admin_users_all() as $u) {
        if (!nd_admin_username_matches((string) $u['username'], $username)) {
            continue;
        }
        if ($matchedUser !== null) {
            return null;
        }
        $matchedUser = $u;
    }
    return $matchedUser;
}

/**
 * Ensures multi-user array exists inside $store before mutating user records.
 */
function nd_admin_ensure_users_array(array &$store): void
{
    if (!isset($store['users']) || !is_array($store['users']) || empty($store['users'])) {
        $topUsername = trim((string) ($store['username'] ?? ''));
        $topHash = (string) ($store['password_hash'] ?? '');
        if ($topUsername === '' || $topHash === '') {
            $store['users'] = [];
            return;
        }
        $store['users'] = [[
            'id' => 'usr_primary',
            'username' => (string) ($store['username'] ?? 'nd.nakum'),
            'display_name' => (string) ($store['display_name'] ?? 'Primary Administrator'),
            'email' => (string) ($store['email'] ?? ''),
            'password_hash' => (string) ($store['password_hash'] ?? ''),
            'role' => nd_normalize_role((string) ($store['role'] ?? 'Administrative')),
            'department' => 'All',
            'active' => true,
            'must_change_password' => !empty($store['must_change_password']),
            'is_primary' => true,
            'recovery_keys' => is_array($store['recovery_keys'] ?? null) ? $store['recovery_keys'] : [],
            'created_at' => (string) ($store['created_at'] ?? gmdate('c')),
            'updated_at' => (string) ($store['updated_at'] ?? gmdate('c')),
            'password_changed_at' => $store['password_changed_at'] ?? null,
            'last_login_at' => $store['last_login_at'] ?? null,
        ]];
    }
}

/**
 * Updates password hash for a user (and keeps top-level admin.json synced for primary user).
 */
function nd_admin_update_user_password(string $username, string $newPassword, bool $mustChange = false): array
{
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $now = gmdate('c');
    return nd_storage_mutate('admin.json', static function (array &$store) use ($username, $newHash, $mustChange, $now): array {
        nd_admin_ensure_users_array($store);
        $found = false;
        foreach ($store['users'] as &$u) {
            if (nd_admin_username_matches((string) ($u['username'] ?? ''), $username)) {
                $u['password_hash'] = $newHash;
                $u['must_change_password'] = $mustChange;
                $u['password_changed_at'] = $now;
                $u['updated_at'] = $now;
                if (!empty($u['is_primary']) || nd_admin_username_matches((string) ($store['username'] ?? ''), $username)) {
                    $store['password_hash'] = $newHash;
                    $store['must_change_password'] = $mustChange;
                    $store['password_changed_at'] = $now;
                }
                $found = true;
                break;
            }
        }
        unset($u);
        return $found ? ['ok' => true] : ['ok' => false, 'error' => 'Account not found.'];
    });
}

function nd_admin_current_role(): string
{
    nd_admin_start_session();
    $auth = $_SESSION['nd_admin_auth'] ?? [];
    return nd_normalize_role((string) ($auth['role'] ?? 'Read-Only Viewer'));
}

/**
 * Enforces server-side RBAC permission checks for views and mutation endpoints.
 */
function nd_admin_can(string $permission, ?string $department = null): bool
{
    nd_admin_start_session();
    $auth = $_SESSION['nd_admin_auth'] ?? null;
    if (!is_array($auth) || empty($auth['logged_in'])) {
        return false;
    }
    $role = nd_normalize_role((string) ($auth['role'] ?? ''));
    if ($role === 'Super Administrator') {
        return true;
    }

    $deptNorm = $department !== null ? strtoupper(trim($department)) : '';

    if ($permission === 'view' || $permission === 'view_reports') {
        return true;
    }
    if ($permission === 'view_department') {
        if ($role === 'BCA Administrator') {
            return $deptNorm === '' || $deptNorm === 'BCA';
        }
        if ($role === 'Nursing Administrator') {
            return $deptNorm === '' || $deptNorm === 'NURSING';
        }
        // Super Admin, Content Editor, and Principal/Read-Only Viewer may view both departments
        return true;
    }
    if ($permission === 'manage_users' || $permission === 'manage_settings') {
        return false;
    }
    if ($role === 'Read-Only Viewer') {
        return false;
    }
    if ($role === 'Content Editor') {
        return in_array($permission, ['manage_syllabus', 'manage_activities', 'manage_subjects', 'manage_faculty'], true);
    }
    if ($role === 'BCA Administrator') {
        if ($permission === 'manage_syllabus' || $permission === 'manage_subjects' || $permission === 'manage_faculty') {
            return $deptNorm === '' || $deptNorm === 'BCA';
        }
        if ($permission === 'manage_activities') {
            return $deptNorm === '' || $deptNorm === 'BCA' || $deptNorm === 'COLLEGE-WIDE';
        }
        return false;
    }
    if ($role === 'Nursing Administrator') {
        if ($permission === 'manage_syllabus' || $permission === 'manage_subjects' || $permission === 'manage_faculty') {
            return $deptNorm === '' || $deptNorm === 'NURSING';
        }
        if ($permission === 'manage_activities') {
            return $deptNorm === '' || $deptNorm === 'NURSING' || $deptNorm === 'COLLEGE-WIDE';
        }
        return false;
    }

    return false;
}

function nd_require_permission(string $permission, ?string $department = null, bool $isAjax = false, string $redirect = 'dashboard.php'): void
{
    if (nd_admin_can($permission, $department)) {
        return;
    }
    nd_audit_log('permission_denied', 'security', $permission . ($department ? ':' . $department : ''), ['status' => 'denied']);
    $msg = 'Your account role does not have permission to perform this action.';
    if ($isAjax) {
        nd_admin_json_exit(403, ['ok' => false, 'code' => 'FORBIDDEN', 'message' => $msg]);
    }
    http_response_code(403);
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    exit;
}

function nd_parse_user_agent(string $ua): array
{
    $browser = 'Browser';
    if (stripos($ua, 'NakumAdminDesktop') !== false) {
        $browser = 'Desktop App';
    } elseif (stripos($ua, 'Edg/') !== false || stripos($ua, 'Edge/') !== false) {
        $browser = 'Microsoft Edge';
    } elseif (stripos($ua, 'Chrome/') !== false && stripos($ua, 'Chromium') === false) {
        $browser = 'Google Chrome';
    } elseif (stripos($ua, 'Firefox/') !== false) {
        $browser = 'Mozilla Firefox';
    } elseif (stripos($ua, 'Safari/') !== false) {
        $browser = 'Safari';
    } elseif (stripos($ua, 'python') !== false || stripos($ua, 'curl') !== false) {
        $browser = 'Automated Client';
    }

    $os = 'Unknown OS';
    if (stripos($ua, 'Windows') !== false) {
        $os = 'Windows';
    } elseif (stripos($ua, 'Android') !== false) {
        $os = 'Android';
    } elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
        $os = 'iOS';
    } elseif (stripos($ua, 'Mac OS X') !== false || stripos($ua, 'Macintosh') !== false) {
        $os = 'macOS';
    } elseif (stripos($ua, 'Linux') !== false) {
        $os = 'Linux';
    }

    return [
        'browser' => $browser,
        'os' => $os,
        'device_name' => $browser . ' on ' . $os,
    ];
}

function nd_admin_set_remember_cookie(string $value, int $expiresAt): void
{
    $isHttps = nd_is_https() && (nd_env_bool('SESSION_SECURE', false) || nd_is_production());
    @setcookie(ND_REMEMBER_COOKIE, $value, [
        'expires' => $expiresAt,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function nd_admin_clear_remember_cookie(): void
{
    $isHttps = nd_is_https() && (nd_env_bool('SESSION_SECURE', false) || nd_is_production());
    @setcookie(ND_REMEMBER_COOKIE, '', [
        'expires' => time() - 42000,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[ND_REMEMBER_COOKIE]);
}

function nd_admin_register_device(array $user, bool $rememberMe): array
{
    $settings = nd_app_settings();
    $maxDays = max(1, min(ND_REMEMBER_MAX_DAYS, (int) ($settings['remember_me_days'] ?? 30)));
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'cli');
    $parsed = nd_parse_user_agent($ua);
    $now = time();
    $deviceId = nd_generate_id('dev');
    $expiresAt = $rememberMe ? ($now + ($maxDays * 86400)) : ($now + ND_ADMIN_SESSION_TTL);

    $selector = '';
    $validator = '';
    $validatorHash = '';
    if ($rememberMe) {
        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));
        $validatorHash = hash('sha256', $validator);
    }

    $entry = [
        'device_id' => $deviceId,
        'username' => (string) $user['username'],
        'role' => nd_normalize_role((string) $user['role']),
        'device_name' => $parsed['device_name'],
        'browser' => $parsed['browser'],
        'os' => $parsed['os'],
        'ua_hash' => hash('sha256', $ua),
        'is_persistent' => $rememberMe,
        'selector' => $selector,
        'validator_hash' => $validatorHash,
        'created_at' => gmdate('c', $now),
        'last_active_at' => gmdate('c', $now),
        'last_active_ts' => $now,
        'expires_at' => $expiresAt,
        'revoked' => false,
    ];

    nd_storage_mutate('trusted_devices.json', static function (array &$store) use ($entry, $now): array {
        $devices = is_array($store['devices'] ?? null) ? $store['devices'] : [];
        // Prune expired or revoked records older than 24h cleanly
        $devices = array_values(array_filter($devices, static function ($d) use ($now): bool {
            if (!is_array($d)) {
                return false;
            }
            if (!empty($d['revoked'])) {
                return false;
            }
            return (int) ($d['expires_at'] ?? 0) > $now;
        }));
        array_unshift($devices, $entry);
        if (count($devices) > 60) {
            $devices = array_slice($devices, 0, 60);
        }
        $store['devices'] = $devices;
        return ['ok' => true];
    });

    if ($rememberMe && $selector !== '' && $validator !== '') {
        nd_admin_set_remember_cookie($selector . ':' . $validator, $expiresAt);
    }

    return ['device_id' => $deviceId, 'expires_at' => $expiresAt];
}

function nd_admin_devices_for_user(string $username, bool $isSuper = false): array
{
    $store = nd_storage_read_json('trusted_devices.json');
    $now = time();
    $devices = is_array($store['devices'] ?? null) ? $store['devices'] : [];
    $out = [];
    foreach ($devices as $d) {
        if (!is_array($d) || !empty($d['revoked']) || (int) ($d['expires_at'] ?? 0) <= $now) {
            continue;
        }
        if (!$isSuper && !nd_admin_username_matches((string) ($d['username'] ?? ''), $username)) {
            continue;
        }
        $safe = $d;
        unset($safe['validator_hash'], $safe['selector'], $safe['ua_hash']);
        $out[] = $safe;
    }
    return $out;
}

function nd_admin_revoke_device(string $deviceId, string $actorUsername, bool $isSuper = false): bool
{
    $revoked = false;
    nd_storage_mutate('trusted_devices.json', static function (array &$store) use ($deviceId, $actorUsername, $isSuper, &$revoked): array {
        $devices = is_array($store['devices'] ?? null) ? $store['devices'] : [];
        $kept = [];
        foreach ($devices as $d) {
            if (!is_array($d)) {
                continue;
            }
            $matches = (($d['device_id'] ?? '') === $deviceId);
            if ($matches && ($isSuper || nd_admin_username_matches((string) ($d['username'] ?? ''), $actorUsername))) {
                $revoked = true;
                continue;
            }
            $kept[] = $d;
        }
        $store['devices'] = $kept;
        return ['ok' => true];
    });
    return $revoked;
}

function nd_admin_revoke_all_devices(string $username, bool $keepCurrent = false): int
{
    $curDevId = (string) ($_SESSION['nd_admin_auth']['device_id'] ?? '');
    $removed = 0;
    $res = nd_storage_mutate('trusted_devices.json', static function (array &$store) use ($username, $keepCurrent, $curDevId, &$removed): array {
        $devices = is_array($store['devices'] ?? null) ? $store['devices'] : [];
        $kept = [];
        foreach ($devices as $d) {
            if (!is_array($d)) {
                continue;
            }
            $sameUser = nd_admin_username_matches((string) ($d['username'] ?? ''), $username);
            $isCur = ($curDevId !== '' && ($d['device_id'] ?? '') === $curDevId);
            if ($sameUser && (!$keepCurrent || !$isCur)) {
                $removed++;
                continue;
            }
            $kept[] = $d;
        }
        $store['devices'] = $kept;
        return ['ok' => true];
    });
    if (!$keepCurrent) {
        nd_admin_clear_remember_cookie();
    }
    return empty($res['ok']) ? -1 : $removed;
}

function nd_admin_try_remember_login(): bool
{
    $cookie = trim((string) ($_COOKIE[ND_REMEMBER_COOKIE] ?? ''));
    if ($cookie === '' || strpos($cookie, ':') === false) {
        return false;
    }
    [$selector, $validator] = explode(':', $cookie, 2);
    if ($selector === '' || $validator === '' || !ctype_xdigit($selector) || !ctype_xdigit($validator)) {
        nd_admin_clear_remember_cookie();
        return false;
    }

    $now = time();
    $matchedUser = null;
    $newValidator = bin2hex(random_bytes(32));
    $newHash = hash('sha256', $newValidator);
    $matchedDeviceId = '';
    $expiresAt = 0;

    nd_storage_mutate('trusted_devices.json', static function (array &$store) use ($selector, $validator, $now, $newHash, &$matchedUser, &$matchedDeviceId, &$expiresAt): array {
        $devices = is_array($store['devices'] ?? null) ? $store['devices'] : [];
        foreach ($devices as &$d) {
            if (!is_array($d) || empty($d['is_persistent']) || !empty($d['revoked'])) {
                continue;
            }
            if (($d['selector'] ?? '') !== $selector) {
                continue;
            }
            if ((int) ($d['expires_at'] ?? 0) <= $now) {
                $d['revoked'] = true;
                return ['ok' => true];
            }
            $calcHash = hash('sha256', $validator);
            if (!hash_equals((string) ($d['validator_hash'] ?? ''), $calcHash)) {
                // Token mismatch: revoke suspected compromised selector immediately
                $d['revoked'] = true;
                return ['ok' => true];
            }
            $userRec = nd_admin_find_user_by_username((string) ($d['username'] ?? ''));
            if ($userRec === null || empty($userRec['active'])) {
                $d['revoked'] = true;
                return ['ok' => true];
            }
            $passwordChangedAt = strtotime((string) ($userRec['password_changed_at'] ?? ''));
            $deviceCreatedAt = strtotime((string) ($d['created_at'] ?? ''));
            if ($passwordChangedAt !== false && $passwordChangedAt > 0
                && $deviceCreatedAt !== false && $deviceCreatedAt > 0
                && $deviceCreatedAt < $passwordChangedAt) {
                $d['revoked'] = true;
                return ['ok' => true];
            }
            // Rotate token on successful remember-me restore
            $d['validator_hash'] = $newHash;
            $d['last_active_at'] = gmdate('c', $now);
            $d['last_active_ts'] = $now;
            $matchedUser = $userRec;
            $matchedDeviceId = (string) ($d['device_id'] ?? '');
            $expiresAt = (int) ($d['expires_at'] ?? ($now + 86400));
            return ['ok' => true];
        }
        unset($d);
        return ['ok' => false];
    });

    if ($matchedUser === null) {
        nd_admin_clear_remember_cookie();
        return false;
    }

    nd_admin_set_remember_cookie($selector . ':' . $newValidator, $expiresAt);
    @session_regenerate_id(true);
    $_SESSION['nd_admin_csrf'] = bin2hex(random_bytes(32));
    $_SESSION['nd_admin_auth'] = [
        'logged_in' => true,
        'user_id' => $matchedUser['id'],
        'username' => $matchedUser['username'],
        'display_name' => $matchedUser['display_name'],
        'role' => $matchedUser['role'],
        'department' => $matchedUser['department'],
        'device_id' => $matchedDeviceId,
        'logged_in_at' => $now,
        'last_activity' => $now,
        'ua_hash' => hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'cli')),
    ];
    nd_audit_log('remember_login', 'auth', $matchedUser['username'], ['status' => 'ok', 'device_id' => $matchedDeviceId]);
    return true;
}

function nd_admin_client_key(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
    return hash('sha256', $ip . '|ndnakum_admin');
}

function nd_admin_check_rate_limit(): array
{
    $key = nd_admin_client_key();
    $store = nd_storage_read_json('rate_limits.json');
    $now = time();
    $entries = array_values(array_filter(
        is_array($store['buckets'][$key] ?? null) ? $store['buckets'][$key] : [],
        static fn($ts): bool => is_int($ts) && ($now - $ts) < ND_LOGIN_WINDOW_SECS
    ));
    if (count($entries) >= ND_LOGIN_MAX_ATTEMPTS) {
        $retryAfter = max(1, ND_LOGIN_WINDOW_SECS - ($now - $entries[0]));
        return ['allowed' => false, 'retry_after' => $retryAfter];
    }
    return ['allowed' => true, 'remaining' => ND_LOGIN_MAX_ATTEMPTS - count($entries)];
}

function nd_admin_record_failed_attempt(): void
{
    $key = nd_admin_client_key();
    $now = time();
    nd_storage_mutate('rate_limits.json', static function (array &$store) use ($key, $now): array {
        $list = array_values(array_filter(
            is_array($store['buckets'][$key] ?? null) ? $store['buckets'][$key] : [],
            static fn($ts): bool => is_int($ts) && ($now - $ts) < ND_LOGIN_WINDOW_SECS
        ));
        $list[] = $now;
        $store['buckets'][$key] = $list;
        return ['ok' => true];
    });
}

function nd_admin_clear_failed_attempts(): void
{
    $key = nd_admin_client_key();
    nd_storage_mutate('rate_limits.json', static function (array &$store) use ($key): array {
        if (isset($store['buckets'][$key])) {
            unset($store['buckets'][$key]);
        }
        return ['ok' => true];
    });
}

function nd_admin_is_local_loopback(): bool
{
    if (nd_is_production()) {
        return false;
    }
    $remote = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
        return false;
    }
    $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
    if (strpos($host, '[') === 0) {
        $endBracket = strpos($host, ']');
        $hostOnly = $endBracket !== false ? substr($host, 0, $endBracket + 1) : $host;
    } else {
        $hostOnly = explode(':', $host)[0];
    }
    return in_array($hostOnly, ['localhost', '127.0.0.1', '[::1]'], true);
}

function nd_admin_recovery_client_key(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
    return hash('sha256', $ip . '|ndnakum_recovery');
}

function nd_admin_recovery_check_rate_limit(): array
{
    $key = nd_admin_recovery_client_key();
    $store = nd_storage_read_json('rate_limits.json');
    $now = time();
    $entries = array_values(array_filter(
        is_array($store['buckets'][$key] ?? null) ? $store['buckets'][$key] : [],
        static fn($ts): bool => is_int($ts) && ($now - $ts) < ND_RECOVERY_WINDOW_SECS
    ));
    if (count($entries) >= ND_RECOVERY_MAX_ATTEMPTS) {
        $retryAfter = max(1, ND_RECOVERY_WINDOW_SECS - ($now - $entries[0]));
        return ['allowed' => false, 'retry_after' => $retryAfter];
    }
    return ['allowed' => true, 'remaining' => ND_RECOVERY_MAX_ATTEMPTS - count($entries)];
}

function nd_admin_recovery_record_attempt(): void
{
    $key = nd_admin_recovery_client_key();
    $now = time();
    nd_storage_mutate('rate_limits.json', static function (array &$store) use ($key, $now): array {
        $list = array_values(array_filter(
            is_array($store['buckets'][$key] ?? null) ? $store['buckets'][$key] : [],
            static fn($ts): bool => is_int($ts) && ($now - $ts) < ND_RECOVERY_WINDOW_SECS
        ));
        $list[] = $now;
        $store['buckets'][$key] = $list;
        return ['ok' => true];
    });
}

function nd_admin_recovery_clear_attempts(): void
{
    $key = nd_admin_recovery_client_key();
    nd_storage_mutate('rate_limits.json', static function (array &$store) use ($key): array {
        if (isset($store['buckets'][$key])) {
            unset($store['buckets'][$key]);
        }
        return ['ok' => true];
    });
}

function nd_admin_update_user_email(string $username, string $email): array
{
    $cleanUser = trim($username);
    $cleanEmail = trim($email);
    if ($cleanEmail !== '' && filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'error' => 'Please enter a valid email address.'];
    }
    $now = gmdate('c');
    return nd_storage_mutate('admin.json', static function (array &$store) use ($cleanUser, $cleanEmail, $now): array {
        nd_admin_ensure_users_array($store);
        $found = false;
        foreach ($store['users'] as &$u) {
            if (nd_admin_username_matches((string) ($u['username'] ?? ''), $cleanUser)) {
                $u['email'] = $cleanEmail;
                $u['updated_at'] = $now;
                if (!empty($u['is_primary']) || nd_admin_username_matches((string) ($store['username'] ?? ''), $cleanUser)) {
                    $store['email'] = $cleanEmail;
                }
                $found = true;
                break;
            }
        }
        unset($u);
        return $found ? ['ok' => true] : ['ok' => false, 'error' => 'Account not found.'];
    });
}

function nd_admin_count_unused_recovery_keys(string $username): int
{
    $cleanUser = trim($username);
    if ($cleanUser === '') {
        return 0;
    }
    $store = nd_storage_read_json('admin.json');
    $list = is_array($store['users'] ?? null) ? $store['users'] : [];
    foreach ($list as $u) {
        if (is_array($u) && nd_admin_username_matches((string) ($u['username'] ?? ''), $cleanUser)) {
            $keys = is_array($u['recovery_keys'] ?? null) ? $u['recovery_keys'] : [];
            $count = 0;
            foreach ($keys as $k) {
                if (is_array($k) && empty($k['used_at']) && !empty($k['hash'])) {
                    $count++;
                }
            }
            return $count;
        }
    }
    if (nd_admin_username_matches((string) ($store['username'] ?? ''), $cleanUser)) {
        $keys = is_array($store['recovery_keys'] ?? null) ? $store['recovery_keys'] : [];
        $count = 0;
        foreach ($keys as $k) {
            if (is_array($k) && empty($k['used_at']) && !empty($k['hash'])) {
                $count++;
            }
        }
        return $count;
    }
    return 0;
}

function nd_admin_recovery_keys_list(string $username): array
{
    $cleanUser = trim($username);
    $store = nd_storage_read_json('admin.json');
    $keys = [];
    $list = is_array($store['users'] ?? null) ? $store['users'] : [];
    $found = false;
    foreach ($list as $u) {
        if (is_array($u) && nd_admin_username_matches((string) ($u['username'] ?? ''), $cleanUser)) {
            $keys = is_array($u['recovery_keys'] ?? null) ? $u['recovery_keys'] : [];
            $found = true;
            break;
        }
    }
    if (!$found && nd_admin_username_matches((string) ($store['username'] ?? ''), $cleanUser)) {
        $keys = is_array($store['recovery_keys'] ?? null) ? $store['recovery_keys'] : [];
    }
    $out = [];
    $idx = 1;
    foreach ($keys as $k) {
        if (!is_array($k)) {
            continue;
        }
        $hint = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) ($k['hint'] ?? '')));
        $masked = strlen($hint) === 4 ? ('NDK-••••-••••-' . $hint) : 'NDK-••••-••••-••••';
        $usedAt = !empty($k['used_at']) ? (string) $k['used_at'] : null;
        $out[] = [
            'slot' => $idx++,
            'id' => (string) ($k['id'] ?? ''),
            'masked_key' => $masked,
            'status' => ($usedAt !== null || empty($k['hash'])) ? 'used' : 'available',
            'created_at' => (string) ($k['created_at'] ?? ''),
            'used_at' => $usedAt,
        ];
    }
    return $out;
}

function nd_admin_generate_recovery_keys(string $username, int $count = 6): array
{
    $cleanUser = trim($username);
    $count = max(1, min(12, $count));
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $alphaLen = strlen($alphabet);
    $now = gmdate('c');
    $plainKeys = [];
    $hashedEntries = [];

    for ($i = 0; $i < $count; $i++) {
        $raw = '';
        for ($j = 0; $j < 12; $j++) {
            $raw .= $alphabet[random_int(0, $alphaLen - 1)];
        }
        $formatted = 'NDK-' . substr($raw, 0, 4) . '-' . substr($raw, 4, 4) . '-' . substr($raw, 8, 4);
        $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $formatted));
        $plainKeys[] = $formatted;
        $hashedEntries[] = [
            'id' => nd_generate_id('rkey'),
            'hint' => substr($raw, -4),
            'hash' => password_hash($normalized, PASSWORD_DEFAULT),
            'created_at' => $now,
            'used_at' => null,
        ];
    }

    $res = nd_storage_mutate('admin.json', static function (array &$store) use ($cleanUser, $hashedEntries, $now): array {
        nd_admin_ensure_users_array($store);
        $found = false;
        foreach ($store['users'] as &$u) {
            if (nd_admin_username_matches((string) ($u['username'] ?? ''), $cleanUser)) {
                $u['recovery_keys'] = $hashedEntries;
                $u['updated_at'] = $now;
                if (!empty($u['is_primary']) || nd_admin_username_matches((string) ($store['username'] ?? ''), $cleanUser)) {
                    $store['recovery_keys'] = $hashedEntries;
                }
                $found = true;
                break;
            }
        }
        unset($u);
        return $found ? ['ok' => true] : ['ok' => false, 'error' => 'Account not found.'];
    });

    if (!$res['ok']) {
        return ['ok' => false, 'error' => (string) ($res['error'] ?? 'Could not generate recovery keys.')];
    }

    nd_audit_log('recovery_keys_generated', 'security', $cleanUser, ['count' => $count, 'status' => 'ok']);
    return ['ok' => true, 'keys' => $plainKeys];
}

function nd_admin_reset_password_with_recovery_key(string $username, string $recoveryKey, string $newPassword): array
{
    $rate = nd_admin_recovery_check_rate_limit();
    if (!$rate['allowed']) {
        $mins = (int) ceil($rate['retry_after'] / 60);
        return [
            'ok' => false,
            'error' => 'Too many recovery attempts. Please wait approximately ' . $mins . ' minute(s) before trying again.',
        ];
    }

    $cleanUser = trim($username);
    $normalizedKey = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $recoveryKey));
    if ($cleanUser === '' || strlen($normalizedKey) < 12) {
        nd_admin_recovery_record_attempt();
        return ['ok' => false, 'error' => 'Invalid username or recovery key.'];
    }

    $pwLen = function_exists('mb_strlen') ? mb_strlen($newPassword, 'UTF-8') : strlen($newPassword);
    if ($pwLen < 8 || $pwLen > 128) {
        return ['ok' => false, 'error' => 'New password must be between 8 and 128 characters.'];
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $now = gmdate('c');
    $matched = false;

    $res = nd_storage_mutate('admin.json', static function (array &$store) use ($cleanUser, $normalizedKey, $newHash, $now, &$matched): array {
        nd_admin_ensure_users_array($store);
        $matchingUsers = 0;
        foreach ($store['users'] as $candidate) {
            if (is_array($candidate) && nd_admin_username_matches((string) ($candidate['username'] ?? ''), $cleanUser)) {
                $matchingUsers++;
            }
        }
        if ($matchingUsers !== 1) {
            return ['ok' => false, 'error' => 'Invalid username or recovery key.'];
        }
        foreach ($store['users'] as &$u) {
            if (!nd_admin_username_matches((string) ($u['username'] ?? ''), $cleanUser)) {
                continue;
            }
            if (array_key_exists('active', $u) && empty($u['active'])) {
                return ['ok' => false, 'error' => 'Invalid username or recovery key.'];
            }
            $keys = is_array($u['recovery_keys'] ?? null) ? $u['recovery_keys'] : [];
            foreach ($keys as &$k) {
                if (!is_array($k) || !empty($k['used_at']) || empty($k['hash'])) {
                    continue;
                }
                if (password_verify($normalizedKey, (string) $k['hash'])) {
                    $k['used_at'] = $now;
                    $k['hash'] = '';
                    $u['recovery_keys'] = $keys;
                    $u['password_hash'] = $newHash;
                    $u['must_change_password'] = false;
                    $u['password_changed_at'] = $now;
                    $u['updated_at'] = $now;
                    if (!empty($u['is_primary']) || nd_admin_username_matches((string) ($store['username'] ?? ''), $cleanUser)) {
                        $store['password_hash'] = $newHash;
                        $store['must_change_password'] = false;
                        $store['password_changed_at'] = $now;
                        $store['recovery_keys'] = $keys;
                    }
                    $matched = true;
                    return ['ok' => true];
                }
            }
            unset($k);
            break;
        }
        unset($u);
        return ['ok' => false, 'error' => 'Invalid username or recovery key.'];
    });

    if (!$matched || empty($res['ok'])) {
        nd_admin_recovery_record_attempt();
        nd_audit_log('password_recovery_failed', 'security', $cleanUser, ['method' => 'recovery_key', 'status' => 'failed'], $cleanUser, 'Guest');
        $storageErrorCodes = ['storage_lock_unavailable', 'storage_busy', 'storage_corrupt', 'storage_write_failed'];
        if (in_array((string) ($res['error_code'] ?? ''), $storageErrorCodes, true)) {
            nd_audit_log('password_recovery_storage_failed', 'security', $cleanUser, ['method' => 'recovery_key', 'status' => 'storage_error'], $cleanUser, 'Guest');
            return [
                'ok' => false,
                'error' => 'Account recovery is temporarily unavailable. Please try again later or contact the administrator.',
            ];
        }
        return ['ok' => false, 'error' => 'Invalid username or recovery key.'];
    }

    nd_admin_revoke_all_devices($cleanUser, false);
    nd_admin_clear_failed_attempts();
    nd_admin_recovery_clear_attempts();
    nd_audit_log('password_recovered_key', 'security', $cleanUser, ['status' => 'ok'], $cleanUser, 'Guest');
    return ['ok' => true];
}

function nd_admin_request_email_reset_code(string $username, string $email): array
{
    $rate = nd_admin_recovery_check_rate_limit();
    if (!$rate['allowed']) {
        $mins = (int) ceil($rate['retry_after'] / 60);
        return [
            'ok' => false,
            'error' => 'Too many recovery attempts. Please wait approximately ' . $mins . ' minute(s) before trying again.',
        ];
    }

    nd_admin_recovery_record_attempt();

    $cleanUser = trim($username);
    $cleanEmail = trim($email);
    if ($cleanUser === '' || $cleanEmail === '' || filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'error' => 'Please enter both your username and a valid recovery email address.'];
    }

    $genericMsg = 'If the username and recovery email match an active account, a 6-digit verification code has been issued (valid for 15 minutes).';
    $userRec = nd_admin_find_user_by_username($cleanUser);
    if ($userRec === null || empty($userRec['active'])) {
        return ['ok' => true, 'message' => $genericMsg];
    }

    $resolvedEmail = trim((string) ($userRec['email'] ?? ''));
    if ($resolvedEmail === '' && !empty($userRec['is_primary'])) {
        $settings = nd_app_settings();
        $resolvedEmail = trim((string) ($settings['support_email'] ?? ''));
    }

    if ($resolvedEmail === '' || strcasecmp($resolvedEmail, $cleanEmail) !== 0) {
        nd_audit_log('password_recovery_failed', 'security', $cleanUser, ['method' => 'email_request', 'status' => 'failed'], $cleanUser, 'Guest');
        return ['ok' => true, 'message' => $genericMsg];
    }

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $codeHash = password_hash($code, PASSWORD_DEFAULT);
    $now = time();
    $nowIso = gmdate('c', $now);
    $expiresAt = $now + ND_RESET_CODE_TTL_SECS;

    $resetWrite = nd_storage_mutate('password_resets.json', static function (array &$store) use ($cleanUser, $codeHash, $now, $nowIso, $expiresAt): array {
        $resets = is_array($store['resets'] ?? null) ? $store['resets'] : [];
        $kept = [];
        foreach ($resets as $r) {
            if (!is_array($r)) {
                continue;
            }
            if (!empty($r['used']) || (int) ($r['expires_at'] ?? 0) <= $now) {
                continue;
            }
            if (nd_admin_username_matches((string) ($r['username'] ?? ''), $cleanUser)) {
                continue;
            }
            $kept[] = $r;
        }
        $kept[] = [
            'id' => nd_generate_id('rst'),
            'username' => $cleanUser,
            'code_hash' => $codeHash,
            'created_at' => $nowIso,
            'expires_at' => $expiresAt,
            'attempts' => 0,
            'used' => false,
            'used_at' => null,
        ];
        $store['resets'] = $kept;
        return ['ok' => true];
    });
    if (empty($resetWrite['ok'])) {
        return [
            'ok' => false,
            'error' => 'Account recovery is temporarily unavailable. Please try again later or contact the administrator.',
        ];
    }

    $settings = nd_app_settings();
    $collegeName = (string) ($settings['college_name'] ?? 'N. D. Nakum Nursing & B.C.A. College');
    $rawHost = (string) ($_SERVER['HTTP_HOST'] ?? 'ndnakuminstitute.ct.ws');
    $hostOnly = preg_replace('/[^A-Za-z0-9.\-]/', '', explode(':', $rawHost)[0]);
    if ($hostOnly === '' || strpos($hostOnly, '.') === false) {
        $hostOnly = 'ndnakuminstitute.ct.ws';
    }
    $subject = 'Nakum Admin Pro — Password Reset Verification Code';
    $body = "Hello,\r\n\r\n"
        . "A password reset was requested for the administrative account '{$cleanUser}' at {$collegeName}.\r\n\r\n"
        . "Your 6-digit verification code is: {$code}\r\n\r\n"
        . "This code expires in 15 minutes and can only be used once.\r\n"
        . "If you did not request this reset, you can safely ignore this message.\r\n";
    $headers = "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "From: Nakum Admin Pro <no-reply@{$hostOnly}>\r\n";

    $mailSent = false;
    if (function_exists('mail') && !nd_admin_is_local_loopback()) {
        $mailSent = @mail($resolvedEmail, $subject, $body, $headers);
    }

    nd_audit_log('password_reset_code_requested', 'security', $cleanUser, ['mail_dispatched' => $mailSent, 'status' => 'ok'], $cleanUser, 'Guest');

    $out = ['ok' => true, 'message' => $genericMsg];
    if (nd_admin_is_local_loopback() && !$mailSent) {
        $out['local_dev_code'] = $code;
    }
    return $out;
}

function nd_admin_reset_password_with_email_code(string $username, string $code, string $newPassword): array
{
    $rate = nd_admin_recovery_check_rate_limit();
    if (!$rate['allowed']) {
        $mins = (int) ceil($rate['retry_after'] / 60);
        return [
            'ok' => false,
            'error' => 'Too many recovery attempts. Please wait approximately ' . $mins . ' minute(s) before trying again.',
        ];
    }

    $cleanUser = trim($username);
    $cleanCode = (string) preg_replace('/\D+/', '', $code);
    if ($cleanUser === '' || strlen($cleanCode) !== 6) {
        nd_admin_recovery_record_attempt();
        return ['ok' => false, 'error' => 'Invalid or expired verification code.'];
    }

    $pwLen = function_exists('mb_strlen') ? mb_strlen($newPassword, 'UTF-8') : strlen($newPassword);
    if ($pwLen < 8 || $pwLen > 128) {
        return ['ok' => false, 'error' => 'New password must be between 8 and 128 characters.'];
    }

    $userRec = nd_admin_find_user_by_username($cleanUser);
    if ($userRec === null || empty($userRec['active'])) {
        nd_admin_recovery_record_attempt();
        nd_audit_log('password_recovery_failed', 'security', $cleanUser, ['method' => 'email_code', 'status' => 'failed'], $cleanUser, 'Guest');
        return ['ok' => false, 'error' => 'Invalid or expired verification code.'];
    }

    $now = time();
    $nowIso = gmdate('c', $now);
    $verified = false;

    $otpVerify = nd_storage_mutate('password_resets.json', static function (array &$store) use ($cleanUser, $cleanCode, $now, $nowIso, &$verified): array {
        $resets = is_array($store['resets'] ?? null) ? $store['resets'] : [];
        for ($i = count($resets) - 1; $i >= 0; $i--) {
            $r = $resets[$i];
            if (!is_array($r) || !nd_admin_username_matches((string) ($r['username'] ?? ''), $cleanUser)) {
                continue;
            }
            if (!empty($r['used']) || (int) ($r['expires_at'] ?? 0) <= $now || empty($r['code_hash'])) {
                continue;
            }
            $attempts = (int) ($r['attempts'] ?? 0);
            if ($attempts >= 5) {
                $resets[$i]['used'] = true;
                $resets[$i]['code_hash'] = '';
                break;
            }
            if (password_verify($cleanCode, (string) $r['code_hash'])) {
                $resets[$i]['used'] = true;
                $resets[$i]['used_at'] = $nowIso;
                $resets[$i]['code_hash'] = '';
                $verified = true;
            } else {
                $attempts++;
                $resets[$i]['attempts'] = $attempts;
                if ($attempts >= 5) {
                    $resets[$i]['used'] = true;
                    $resets[$i]['code_hash'] = '';
                }
            }
            break;
        }
        $store['resets'] = $resets;
        return ['ok' => true];
    });

    if (empty($otpVerify['ok'])) {
        return [
            'ok' => false,
            'error' => 'Account recovery is temporarily unavailable. Please try again later or contact the administrator.',
        ];
    }

    if (!$verified) {
        nd_admin_recovery_record_attempt();
        nd_audit_log('password_recovery_failed', 'security', $cleanUser, ['method' => 'email_code', 'status' => 'failed'], $cleanUser, 'Guest');
        return ['ok' => false, 'error' => 'Invalid or expired verification code.'];
    }

    $upd = nd_admin_update_user_password($cleanUser, $newPassword, false);
    if (empty($upd['ok'])) {
        if (in_array((string) ($upd['error_code'] ?? ''), ['storage_lock_unavailable', 'storage_busy', 'storage_corrupt', 'storage_write_failed'], true)) {
            return [
                'ok' => false,
                'error' => 'Account recovery is temporarily unavailable. Please try again later or contact the administrator.',
            ];
        }
        return ['ok' => false, 'error' => (string) ($upd['error'] ?? 'Unable to update password.')];
    }

    nd_admin_revoke_all_devices($cleanUser, false);
    nd_admin_clear_failed_attempts();
    nd_admin_recovery_clear_attempts();
    nd_audit_log('password_recovered_email', 'security', $cleanUser, ['status' => 'ok'], $cleanUser, 'Guest');
    return ['ok' => true];
}

function nd_admin_is_authenticated(): bool
{
    nd_admin_start_session();
    $auth = $_SESSION['nd_admin_auth'] ?? null;
    if (!is_array($auth) || empty($auth['logged_in']) || empty($auth['username'])) {
        return false;
    }

    $lastActive = (int) ($auth['last_activity'] ?? 0);
    $absoluteExpires = (int) ($auth['absolute_expires_at'] ?? 0);
    $now = time();
    if ($lastActive <= 0 || ($now - $lastActive) > ND_ADMIN_IDLE_TTL
        || ($absoluteExpires > 0 && $now >= $absoluteExpires)) {
        nd_admin_destroy_session(false);
        return false;
    }

    $uaHash = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'cli'));
    if (!hash_equals((string) ($auth['ua_hash'] ?? ''), $uaHash)) {
        nd_admin_destroy_session(false);
        return false;
    }

    // Verify account is still active and device has not been remotely revoked
    $userRec = nd_admin_find_user_by_username((string) $auth['username']);
    if ($userRec === null || empty($userRec['active'])) {
        nd_admin_destroy_session(false);
        return false;
    }
    $sessionCredentialVersion = (int) ($auth['credential_version'] ?? -1);
    $currentCredentialVersion = (int) ($userRec['credential_version'] ?? 0);
    if ($sessionCredentialVersion !== $currentCredentialVersion) {
        nd_admin_destroy_session(false);
        return false;
    }

    $passwordChangedAt = strtotime((string) ($userRec['password_changed_at'] ?? ''));
    $loggedInAt = (int) ($auth['logged_in_at'] ?? 0);
    if ($passwordChangedAt !== false && $passwordChangedAt > 0 && $loggedInAt > 0 && $loggedInAt < $passwordChangedAt) {
        nd_admin_destroy_session(false);
        return false;
    }

    $deviceId = (string) ($auth['device_id'] ?? '');
    if ($deviceId !== '') {
        $devStore = nd_storage_read_json('trusted_devices.json');
        $devices = is_array($devStore['devices'] ?? null) ? $devStore['devices'] : [];
        $found = false;
        $needsTouch = false;
        $now = time();
        foreach ($devices as $d) {
            if (is_array($d) && ($d['device_id'] ?? '') === $deviceId && empty($d['revoked'])) {
                $found = true;
                if (($now - (int) ($d['last_active_ts'] ?? 0)) >= 60) {
                    $needsTouch = true;
                }
                break;
            }
        }
        if (!$found) {
            nd_admin_destroy_session(false);
            return false;
        }
        if ($needsTouch) {
            nd_storage_mutate('trusted_devices.json', static function (array &$store) use ($deviceId, $now): array {
                foreach ($store['devices'] as &$d) {
                    if (is_array($d) && ($d['device_id'] ?? '') === $deviceId) {
                        $d['last_active_at'] = gmdate('c', $now);
                        $d['last_active_ts'] = $now;
                        if (empty($d['is_persistent'])) {
                            $d['expires_at'] = $now + ND_ADMIN_SESSION_TTL;
                        }
                        break;
                    }
                }
                unset($d);
                return ['ok' => true];
            });
        }
    }

    $_SESSION['nd_admin_auth']['role'] = $userRec['role'];
    $_SESSION['nd_admin_auth']['display_name'] = $userRec['display_name'];
    $_SESSION['nd_admin_auth']['department'] = $userRec['department'];
    $_SESSION['nd_admin_auth']['last_activity'] = time();
    return true;
}

function nd_admin_passphrase_hash(string $passphrase): array
{
    $algo = defined('PASSWORD_ARGON2ID') ? 'argon2id' : 'bcrypt';
    if ($algo === 'argon2id') {
        return [
            'hash' => password_hash($passphrase, PASSWORD_ARGON2ID),
            'algo' => 'argon2id',
        ];
    }
    $bcryptInput = base64_encode(hash('sha384', $passphrase, true));
    return [
        'hash' => password_hash($bcryptInput, PASSWORD_BCRYPT),
        'algo' => 'bcrypt_sha384',
    ];
}

function nd_admin_passphrase_verify(string $passphrase, string $hash, string $algo): bool
{
    if ($hash === '') {
        return false;
    }
    if ($algo === 'bcrypt_sha384') {
        return password_verify(base64_encode(hash('sha384', $passphrase, true)), $hash);
    }
    return password_verify($passphrase, $hash);
}

function nd_admin_passphrase_role(string $accountRole): string
{
    $role = nd_normalize_role($accountRole);
    if ($role === 'BCA Administrator') {
        return 'BCA Admin';
    }
    if ($role === 'Nursing Administrator') {
        return 'Nursing Admin';
    }
    if ($role === 'Super Administrator') {
        return 'Super Admin';
    }
    return '';
}

function nd_admin_passphrase_rate_limit(): array
{
    $key = 'passphrase|' . hash('sha256', ((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli')) . '|nakum');
    $store = nd_storage_read_json('rate_limits.json');
    $now = time();
    $entries = is_array($store['buckets'][$key] ?? null) ? $store['buckets'][$key] : [];
    $entries = array_values(array_filter($entries, static fn($ts): bool => is_int($ts) && ($now - (int) $ts) < 900));
    if (count($entries) >= 5) {
        return ['allowed' => false, 'retry_after' => max(1, 900 - ($now - (int) $entries[0]))];
    }
    return ['allowed' => true];
}

function nd_admin_passphrase_record_failure(): void
{
    $key = 'passphrase|' . hash('sha256', ((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli')) . '|nakum');
    $now = time();
    nd_storage_mutate('rate_limits.json', static function (array &$store) use ($key, $now): array {
        $entries = is_array($store['buckets'][$key] ?? null) ? $store['buckets'][$key] : [];
        $entries = array_values(array_filter($entries, static fn($ts): bool => is_int($ts) && ($now - (int) $ts) < 900));
        $entries[] = $now;
        $store['buckets'][$key] = $entries;
        return ['ok' => true];
    });
}

function nd_admin_passphrase_clear_failures(): void
{
    $key = 'passphrase|' . hash('sha256', ((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli')) . '|nakum');
    nd_storage_mutate('rate_limits.json', static function (array &$store) use ($key): array {
        unset($store['buckets'][$key]);
        return ['ok' => true];
    });
}

function nd_admin_dashboard_route(string $role): string
{
    $normalized = nd_normalize_role($role);
    if ($normalized === 'BCA Administrator') {
        return 'bca-dashboard.php';
    }
    if ($normalized === 'Nursing Administrator') {
        return 'nursing-dashboard.php';
    }
    return 'dashboard.php';
}

function nd_admin_attempt_passphrase(string $passphrase, string $selectedRole = '', string $accountIdentifier = ''): array
{
    nd_admin_start_session();
    $rate = nd_admin_passphrase_rate_limit();
    if (!$rate['allowed']) {
        return ['ok' => false, 'error' => 'Too many attempts. Please try again later.', 'rate_limited' => true];
    }
    $length = function_exists('mb_strlen') ? mb_strlen($passphrase, 'UTF-8') : strlen($passphrase);
    if ($passphrase === '') {
        nd_admin_passphrase_record_failure();
        return ['ok' => false, 'error' => 'Please enter your passphrase.'];
    }
    if ($length > ND_PASSPHRASE_MAX_LENGTH) {
        nd_admin_passphrase_record_failure();
        return ['ok' => false, 'error' => 'Unable to sign in. Please check your passphrase.'];
    }

    $selectedRole = strtolower(trim($selectedRole));
    if ($selectedRole !== '' && !in_array($selectedRole, ['bca', 'nursing'], true)) {
        nd_admin_passphrase_record_failure();
        return ['ok' => false, 'error' => 'Invalid department selection.'];
    }
    if ($selectedRole !== '' && trim($accountIdentifier) === '') {
        nd_admin_passphrase_record_failure();
        return ['ok' => false, 'error' => 'Select a department account before signing in.'];
    }

    $matched = null;
    $matchCount = 0;
    $users = nd_admin_users_all();
    foreach ($users as $user) {
        if (empty($user['active'])) {
            continue;
        }
        $accountRole = nd_normalize_role((string) ($user['role'] ?? ''));
        $department = strtolower(trim((string) ($user['department'] ?? '')));
        $username = trim((string) ($user['username'] ?? ''));
        if ($selectedRole !== '') {
            if ($selectedRole === 'bca' && ($accountRole !== 'BCA Administrator' || $department !== 'bca')) {
                continue;
            }
            if ($selectedRole === 'nursing' && ($accountRole !== 'Nursing Administrator' || $department !== 'nursing')) {
                continue;
            }
            $identifierMatches = strcasecmp($accountIdentifier, $username) === 0;
            if (!$identifierMatches) {
                $identifierMatches = ($selectedRole === 'bca' && strcasecmp($accountIdentifier, 'BCA') === 0)
                    || ($selectedRole === 'nursing' && strcasecmp($accountIdentifier, 'Nursing') === 0);
            }
            if (!$identifierMatches) {
                continue;
            }
        } else {
            if ($accountIdentifier !== '' && strcasecmp($accountIdentifier, $username) !== 0) {
                continue;
            }
        }

        $passphraseHash = (string) ($user['passphrase_hash'] ?? '');
        $passphraseAlgo = (string) ($user['passphrase_algo'] ?? '');
        if ($passphraseHash !== '') {
            $verified = nd_admin_passphrase_verify($passphrase, $passphraseHash, $passphraseAlgo);
        } else {
            $verified = (string) ($user['password_hash'] ?? '') !== ''
                && password_verify($passphrase, (string) $user['password_hash']);
        }
        if (!$verified) {
            continue;
        }
        $matchCount++;
        $matched = $user;
    }
    if ($matchCount !== 1 || $matched === null) {
        nd_admin_passphrase_record_failure();
        nd_audit_log('passphrase_login_failed', 'auth', 'Guest', ['status' => 'failed']);
        return ['ok' => false, 'error' => 'Unable to sign in. Please check your passphrase.'];
    }

    nd_admin_passphrase_clear_failures();
    nd_admin_clear_failed_attempts();
    @session_regenerate_id(true);
    $_SESSION['nd_admin_csrf'] = bin2hex(random_bytes(32));
    $_SESSION['nd_admin_auth'] = [
        'logged_in' => true,
        'user_id' => $matched['id'],
        'username' => $matched['username'],
        'display_name' => $matched['display_name'],
        'role' => $matched['role'],
        'department' => $matched['department'],
        'credential_version' => (int) ($matched['credential_version'] ?? 0),
        'device_id' => '',
        'logged_in_at' => time(),
        'absolute_expires_at' => time() + ND_ADMIN_ABSOLUTE_TTL,
        'last_activity' => time(),
        'ua_hash' => hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'cli')),
    ];
    nd_audit_log('passphrase_login_success', 'auth', (string) $matched['username'], ['status' => 'ok'], (string) $matched['username'], (string) $matched['role']);
    return ['ok' => true, 'role' => (string) $matched['role']];
}

function nd_admin_attempt_login_legacy_disabled(string $username, string $password, bool $rememberMe = false): array
{
    nd_admin_start_session();

    $rate = nd_admin_check_rate_limit();
    if (!$rate['allowed']) {
        $mins = (int) ceil($rate['retry_after'] / 60);
        return [
            'ok' => false,
            'error' => 'Too many failed login attempts. Please wait approximately ' . $mins . ' minute(s) before trying again.',
        ];
    }

    // Trim accidental outer whitespace on username ONLY; never alter password characters!
    $cleanUser = trim($username);
    if ($cleanUser === '' || $password === '') {
        return ['ok' => false, 'error' => 'Please enter both username and password.'];
    }

    $matchedUser = nd_admin_find_user_by_username($cleanUser);
    $storedHash = $matchedUser ? (string) ($matchedUser['password_hash'] ?? '') : '';
    $passMatch = ($matchedUser !== null && !empty($matchedUser['active']) && $storedHash !== '' && password_verify($password, $storedHash));

    if (!$passMatch) {
        nd_admin_record_failed_attempt();
        nd_audit_log('login_failed', 'auth', $cleanUser, ['status' => 'failed'], $cleanUser, 'Guest');
        return ['ok' => false, 'error' => 'Invalid username or password. Passwords are case-sensitive.'];
    }

    // Transparently upgrade password hash algorithm/cost if PHP defaults advance
    $nowIso = gmdate('c');
    $rehashed = password_needs_rehash($storedHash, PASSWORD_DEFAULT) ? password_hash($password, PASSWORD_DEFAULT) : null;
    nd_storage_mutate('admin.json', static function (array &$store) use ($cleanUser, $nowIso, $rehashed): array {
        nd_admin_ensure_users_array($store);
        foreach ($store['users'] as &$u) {
            if (nd_admin_username_matches((string) ($u['username'] ?? ''), $cleanUser)) {
                $u['last_login_at'] = $nowIso;
                $u['updated_at'] = $nowIso;
                if ($rehashed !== null) {
                    $u['password_hash'] = $rehashed;
                }
                if (!empty($u['is_primary']) || nd_admin_username_matches((string) ($store['username'] ?? ''), $cleanUser)) {
                    $store['last_login_at'] = $nowIso;
                    if ($rehashed !== null) {
                        $store['password_hash'] = $rehashed;
                    }
                }
                break;
            }
        }
        unset($u);
        return ['ok' => true];
    });

    nd_admin_clear_failed_attempts();
    $deviceInfo = nd_admin_register_device($matchedUser, $rememberMe);

    @session_regenerate_id(true);
    $_SESSION['nd_admin_csrf'] = bin2hex(random_bytes(32));
    $_SESSION['nd_admin_auth'] = [
        'logged_in' => true,
        'user_id' => $matchedUser['id'],
        'username' => $matchedUser['username'],
        'display_name' => $matchedUser['display_name'],
        'role' => $matchedUser['role'],
        'department' => $matchedUser['department'],
        'device_id' => $deviceInfo['device_id'],
        'logged_in_at' => time(),
        'last_activity' => time(),
        'ua_hash' => hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'cli')),
    ];

    nd_audit_log('login_success', 'auth', $matchedUser['username'], [
        'status' => 'ok',
        'remember_me' => $rememberMe,
    ], $matchedUser['username'], $matchedUser['role']);

    return ['ok' => true, 'must_change_password' => !empty($matchedUser['must_change_password'])];
}

function nd_admin_destroy_session(bool $logEvent = true): void
{
    nd_admin_start_session();
    $auth = is_array($_SESSION['nd_admin_auth'] ?? null) ? $_SESSION['nd_admin_auth'] : [];
    $devId = (string) ($auth['device_id'] ?? '');
    $uname = (string) ($auth['username'] ?? '');
    $urole = (string) ($auth['role'] ?? 'Administrative');

    if ($devId !== '' && $uname !== '') {
        nd_admin_revoke_device($devId, $uname, true);
    }
    if ($logEvent && $uname !== '') {
        nd_audit_log('logout', 'auth', $uname, ['status' => 'ok'], $uname, $urole);
    }

    nd_admin_clear_remember_cookie();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        @setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool) ($params['secure'] ?? false),
            (bool) ($params['httponly'] ?? true)
        );
    }
    @session_destroy();
}

function nd_require_admin(): array
{
    nd_admin_start_session();
    $hadSession = !empty($_SESSION['nd_admin_auth']['logged_in']);
    if (!nd_admin_is_authenticated()) {
        $flag = $hadSession ? 'expired=1' : 'auth=required';
        header('Location: ' . nd_admin_url('login.php?' . $flag));
        exit;
    }
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
    }
    return $_SESSION['nd_admin_auth'];
}

function nd_require_admin_json(): array
{
    nd_admin_start_session();
    if (!nd_admin_is_authenticated()) {
        nd_admin_json_exit(401, ['ok' => false, 'code' => 'UNAUTHORIZED', 'message' => 'Unauthorized access. Please sign in again.']);
    }
    return $_SESSION['nd_admin_auth'];
}

function nd_admin_json_exit(int $status, array $payload): void
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        http_response_code(500);
        echo '{"ok":false,"code":"JSON_ENCODE_ERROR","message":"Server could not encode JSON response safely."}';
        exit;
    }
    echo $json;
    exit;
}

function nd_admin_flash_set(string $type, string $message): void
{
    nd_admin_start_session();
    $_SESSION['nd_admin_flash'] = ['type' => $type, 'message' => $message];
}

function nd_admin_flash_pop(): ?array
{
    nd_admin_start_session();
    $f = $_SESSION['nd_admin_flash'] ?? null;
    unset($_SESSION['nd_admin_flash']);
    return is_array($f) ? $f : null;
}
