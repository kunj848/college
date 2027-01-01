<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$root = dirname(__DIR__);
define('BASE_DIR', $root);
require_once $root . '/includes/storage-helper.php';
require_once $root . '/admin/includes/auth.php';

function compact_password_generate(): string
{
    $groups = [
        'ABCDEFGHJKLMNPQRSTUVWXYZ',
        'abcdefghijkmnopqrstuvwxyz',
        '23456789',
        '#$%+-_=',
    ];
    $chars = [];
    foreach ($groups as $group) {
        $chars[] = $group[random_int(0, strlen($group) - 1)];
    }
    $all = implode('', $groups);
    while (count($chars) < 16) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }
    for ($i = count($chars) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
    }
    return implode('', $chars);
}

$roleArg = '';
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--role=')) {
        $roleArg = strtolower(substr($arg, 7));
    }
}
if (!in_array($roleArg, ['bca', 'nursing', 'all'], true)) {
    fwrite(STDERR, "Usage: php tools/generate-admin-credentials.php --role=bca|nursing|all\n");
    exit(1);
}

$codes = $roleArg === 'all' ? ['bca', 'nursing'] : [$roleArg];
$store = nd_storage_read_json('admin.json');

foreach ($codes as $code) {
    $role = $code === 'bca' ? 'BCA Administrator' : 'Nursing Administrator';
    $username = $code === 'bca' ? 'BCA' : 'Nursing';
    $department = $code === 'bca' ? 'BCA' : 'Nursing';
    $password = compact_password_generate();
    $hashed = nd_admin_passphrase_hash($password);
    $now = gmdate('c');

    $mutation = nd_storage_mutate('admin.json', static function (array &$mutatingStore) use (
        $role,
        $username,
        $department,
        $hashed,
        $now,
        $code
    ): array {
        nd_admin_ensure_users_array($mutatingStore);
        $found = null;
        foreach ($mutatingStore['users'] as $index => $user) {
            if (nd_normalize_role((string) ($user['role'] ?? '')) === $role
                && strtolower(trim((string) ($user['department'] ?? ''))) === strtolower($department)) {
                $found = $index;
                break;
            }
        }
        if ($found === null) {
            $found = count($mutatingStore['users']);
            $mutatingStore['users'][] = [
                'id' => 'usr_' . $code,
                'username' => $username,
                'display_name' => $role,
                'email' => '',
                'password_hash' => '',
                'role' => $role,
                'department' => $department,
                'active' => true,
                'is_primary' => false,
                'recovery_keys' => [],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $mutatingStore['users'][$found]['username'] = $username;
        $mutatingStore['users'][$found]['display_name'] = $role;
        $mutatingStore['users'][$found]['department'] = $department;
        $mutatingStore['users'][$found]['role'] = $role;
        $mutatingStore['users'][$found]['active'] = true;
        $mutatingStore['users'][$found]['passphrase_hash'] = $hashed['hash'];
        $mutatingStore['users'][$found]['passphrase_algo'] = $hashed['algo'];
        $mutatingStore['users'][$found]['credential_version'] = (int) ($mutatingStore['users'][$found]['credential_version'] ?? 0) + 1;
        $mutatingStore['users'][$found]['passphrase_updated_at'] = $now;
        $mutatingStore['users'][$found]['password_changed_at'] = $now;
        $mutatingStore['users'][$found]['updated_at'] = $now;
        return ['ok' => true];
    });

    if (empty($mutation['ok'])) {
        fwrite(STDERR, "Failed to rotate {$role} credentials.\n");
        exit(1);
    }
    nd_admin_revoke_all_devices($username, false);
    nd_audit_log('credential_rotated', 'security', $username, [
        'status' => 'ok',
        'role' => $role,
        'generator' => 'generate-admin-credentials',
    ]);

    echo "ROLE={$role}\n";
    echo "USERNAME={$username}\n";
    echo "PASSWORD={$password}\n";
    echo "Display this once only, then clear the terminal.\n";
}
