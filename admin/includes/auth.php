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
require_once __DIR__ . '/csrf.php';

define('ND_ADMIN_SESSION_TTL', 1800);        // 30 minutes inactivity timeout
define('ND_LOGIN_MAX_ATTEMPTS', 5);
define('ND_LOGIN_WINDOW_SECS', 600);         // 10 minutes rate-limit window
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
            $out[] = [
                'id' => (string) ($u['id'] ?? 'usr_primary'),
                'username' => (string) $u['username'],
                'display_name' => (string) ($u['display_name'] ?? $u['username']),
                'email' => (string) ($u['email'] ?? ''),
                'password_hash' => (string) ($u['password_hash'] ?? ''),
                'role' => nd_normalize_role((string) ($u['role'] ?? 'Super Administrator')),
                'department' => (string) ($u['department'] ?? 'All'),
                'active' => array_key_exists('active', $u) ? (bool) $u['active'] : true,
                'must_change_password' => !empty($u['must_change_password']),
                'is_primary' => !empty($u['is_primary']),
                'created_at' => (string) ($u['created_at'] ?? ''),
                'updated_at' => (string) ($u['updated_at'] ?? ''),
                'password_changed_at' => $u['password_changed_at'] ?? null,
                'last_login_at' => $u['last_login_at'] ?? null,
            ];
        }
        return $out;
    }

    return [[
        'id' => 'usr_primary',
        'username' => (string) ($store['username'] ?? 'ND.NAKUM'),
        'display_name' => (string) ($store['display_name'] ?? 'Primary Administrator'),
        'email' => (string) ($store['email'] ?? ''),
        'password_hash' => (string) ($store['password_hash'] ?? ''),
        'role' => nd_normalize_role((string) ($store['role'] ?? 'Administrative')),
        'department' => 'All',
        'active' => true,
        'must_change_password' => !empty($store['must_change_password']),
        'is_primary' => true,
        'created_at' => (string) ($store['created_at'] ?? gmdate('c')),
        'updated_at' => (string) ($store['updated_at'] ?? gmdate('c')),
        'password_changed_at' => $store['password_changed_at'] ?? null,
        'last_login_at' => $store['last_login_at'] ?? null,
    ]];
}

function nd_admin_find_user_by_username(string $username): ?array
{
    foreach (nd_admin_users_all() as $u) {
        if (strcmp($u['username'], $username) === 0) {
            return $u;
        }
    }
    return null;
}

/**
 * Ensures multi-user array exists inside $store before mutating user records.
 */
function nd_admin_ensure_users_array(array &$store): void
{
    if (!isset($store['users']) || !is_array($store['users']) || empty($store['users'])) {
        $store['users'] = [[
            'id' => 'usr_primary',
            'username' => (string) ($store['username'] ?? 'ND.NAKUM'),
            'display_name' => (string) ($store['display_name'] ?? 'Primary Administrator'),
            'email' => (string) ($store['email'] ?? ''),
            'password_hash' => (string) ($store['password_hash'] ?? ''),
            'role' => nd_normalize_role((string) ($store['role'] ?? 'Administrative')),
            'department' => 'All',
            'active' => true,
            'must_change_password' => !empty($store['must_change_password']),
            'is_primary' => true,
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
            if (strcmp((string) ($u['username'] ?? ''), $username) === 0) {
                $u['password_hash'] = $newHash;
                $u['must_change_password'] = $mustChange;
                $u['password_changed_at'] = $now;
                $u['updated_at'] = $now;
                if (!empty($u['is_primary']) || strcmp((string) ($store['username'] ?? ''), $username) === 0) {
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
        return in_array($permission, ['manage_syllabus', 'manage_activities', 'manage_subjects'], true);
    }
    if ($role === 'BCA Administrator') {
        if ($permission === 'manage_syllabus' || $permission === 'manage_subjects') {
            return $deptNorm === '' || $deptNorm === 'BCA';
        }
        if ($permission === 'manage_activities') {
            return $deptNorm === '' || $deptNorm === 'BCA' || $deptNorm === 'COLLEGE-WIDE';
        }
        return false;
    }
    if ($role === 'Nursing Administrator') {
        if ($permission === 'manage_syllabus' || $permission === 'manage_subjects') {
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
    nd_admin_flash_set('error', $msg);
    header('Location: ' . nd_admin_url($redirect));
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
        if (!$isSuper && strcmp((string) ($d['username'] ?? ''), $username) !== 0) {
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
            if ($matches && ($isSuper || strcmp((string) ($d['username'] ?? ''), $actorUsername) === 0)) {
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
    nd_storage_mutate('trusted_devices.json', static function (array &$store) use ($username, $keepCurrent, $curDevId, &$removed): array {
        $devices = is_array($store['devices'] ?? null) ? $store['devices'] : [];
        $kept = [];
        foreach ($devices as $d) {
            if (!is_array($d)) {
                continue;
            }
            $sameUser = strcmp((string) ($d['username'] ?? ''), $username) === 0;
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
    return $removed;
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

function nd_admin_is_authenticated(): bool
{
    nd_admin_start_session();
    $auth = $_SESSION['nd_admin_auth'] ?? null;
    if (!is_array($auth) || empty($auth['logged_in']) || empty($auth['username'])) {
        return nd_admin_try_remember_login();
    }

    $lastActive = (int) ($auth['last_activity'] ?? 0);
    if ($lastActive <= 0 || (time() - $lastActive) > ND_ADMIN_SESSION_TTL) {
        nd_admin_destroy_session(false);
        return nd_admin_try_remember_login();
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

function nd_admin_attempt_login(string $username, string $password, bool $rememberMe = false): array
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
        return ['ok' => false, 'error' => 'Invalid username or password. Credentials are case-sensitive.'];
    }

    // Transparently upgrade password hash algorithm/cost if PHP defaults advance
    $nowIso = gmdate('c');
    $rehashed = password_needs_rehash($storedHash, PASSWORD_DEFAULT) ? password_hash($password, PASSWORD_DEFAULT) : null;
    nd_storage_mutate('admin.json', static function (array &$store) use ($cleanUser, $nowIso, $rehashed): array {
        nd_admin_ensure_users_array($store);
        foreach ($store['users'] as &$u) {
            if (strcmp((string) ($u['username'] ?? ''), $cleanUser) === 0) {
                $u['last_login_at'] = $nowIso;
                $u['updated_at'] = $nowIso;
                if ($rehashed !== null) {
                    $u['password_hash'] = $rehashed;
                }
                if (!empty($u['is_primary']) || strcmp((string) ($store['username'] ?? ''), $cleanUser) === 0) {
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
