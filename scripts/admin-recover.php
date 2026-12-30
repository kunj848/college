<?php
declare(strict_types=1);

/**
 * CLI-Only Owner-Authorized Admin Recovery & Diagnostics Utility
 * Blocks all web HTTP requests with HTTP 403.
 *
 * Usage:
 *   php scripts/admin-recover.php --status
 *   php scripts/admin-recover.php --unlock-rate-limits
 *   php scripts/admin-recover.php --reset-password <username> <new_password>
 *   php scripts/admin-recover.php --gen-recovery-keys <username>
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI access only.');
}

$root = dirname(__DIR__);
require_once $root . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'storage-helper.php';
require_once $root . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';

$args = array_slice($argv ?? [], 1);
$cmd = $args[0] ?? '--status';

if ($cmd === '--status') {
    $users = nd_admin_users_all();
    echo "Nakum Admin Pro — Account Status\n";
    foreach ($users as $u) {
        echo sprintf(
            "- username=%s role=%s dept=%s active=%s must_change=%s last_login=%s\n",
            (string) ($u['username'] ?? ''),
            (string) ($u['role'] ?? ''),
            (string) ($u['department'] ?? 'All'),
            !empty($u['active']) ? 'true' : 'false',
            !empty($u['must_change_password']) ? 'true' : 'false',
            (string) ($u['last_login_at'] ?? 'never')
        );
    }
    $rl = nd_storage_read_json('rate_limits.json');
    $buckets = is_array($rl['buckets'] ?? null) ? $rl['buckets'] : [];
    echo "rate_limit_buckets=" . count($buckets) . "\n";
    exit(0);
}

if ($cmd === '--unlock-rate-limits') {
    $res = nd_storage_mutate('rate_limits.json', static function (array &$store): array {
        $store['buckets'] = [];
        return ['ok' => true];
    });
    echo $res['ok'] ? "RATE_LIMITS_CLEARED\n" : "FAILED: " . ($res['error'] ?? 'unknown') . "\n";
    exit($res['ok'] ? 0 : 1);
}

if ($cmd === '--reset-password') {
    $targetUser = trim((string) ($args[1] ?? ''));
    $newPass = (string) ($args[2] ?? '');
    if ($targetUser === '' || mb_strlen($newPass, 'UTF-8') < 8) {
        fwrite(STDERR, "Usage: php scripts/admin-recover.php --reset-password <username> <min-8-char-password>\n");
        exit(1);
    }
    $res = nd_admin_update_user_password($targetUser, $newPass, false);
    if (!$res['ok']) {
        fwrite(STDERR, "ERROR: " . ($res['error'] ?? 'Unable to reset password') . "\n");
        exit(1);
    }
    nd_admin_revoke_all_devices($targetUser, false);
    nd_audit_log('password_reset_cli', 'security', $targetUser, ['status' => 'ok'], 'cli-owner', 'System');
    echo "PASSWORD_RESET_OK for {$targetUser}\n";
    exit(0);
}

if ($cmd === '--gen-recovery-keys') {
    $targetUser = trim((string) ($args[1] ?? ''));
    if ($targetUser === '') {
        fwrite(STDERR, "Usage: php scripts/admin-recover.php --gen-recovery-keys <username>\n");
        exit(1);
    }
    $res = nd_admin_generate_recovery_keys($targetUser, 6);
    if (empty($res['ok']) || empty($res['keys'])) {
        fwrite(STDERR, "ERROR: " . ($res['error'] ?? 'Unable to generate recovery keys') . "\n");
        exit(1);
    }
    echo "RECOVERY_KEYS_GENERATED for {$targetUser} (save these now; shown once only):\n";
    foreach ($res['keys'] as $k) {
        echo "  {$k}\n";
    }
    exit(0);
}

fwrite(STDERR, "Unknown command: {$cmd}\nUse --status, --unlock-rate-limits, --reset-password, or --gen-recovery-keys\n");
exit(1);
