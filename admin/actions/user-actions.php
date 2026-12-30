<?php
declare(strict_types=1);

/**
 * Super Administrator User & Role CRUD Endpoint
 */
require_once dirname(__DIR__) . '/includes/auth.php';

$auth = nd_require_admin();
nd_require_permission('manage_users', null, false, 'dashboard.php');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . nd_admin_url('users.php'));
    exit;
}

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_admin_flash_set('error', 'Security verification failed. Please refresh and try again.');
    header('Location: ' . nd_admin_url('users.php'));
    exit;
}

$action = trim((string) ($_POST['action'] ?? ''));
$validRoles = array_keys(nd_admin_roles());
$validDepts = ['All', 'BCA', 'Nursing'];

if ($action === 'create_user') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $displayName = trim((string) ($_POST['display_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $role = nd_normalize_role((string) ($_POST['role'] ?? 'Read-Only Viewer'));
    $dept = trim((string) ($_POST['department'] ?? 'All'));
    $password = (string) ($_POST['password'] ?? '');

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        nd_admin_flash_set('error', 'Please enter a valid recovery email address.');
        header('Location: ' . nd_admin_url('users.php'));
        exit;
    }

    if ($username === '' || !preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username)) {
        nd_admin_flash_set('error', 'Username must be 3–40 characters (letters, numbers, dot, underscore, hyphen).');
        header('Location: ' . nd_admin_url('users.php'));
        exit;
    }
    if (!in_array($dept, $validDepts, true)) {
        $dept = 'All';
    }
    if ($role === 'BCA Administrator') {
        $dept = 'BCA';
    } elseif ($role === 'Nursing Administrator') {
        $dept = 'Nursing';
    } elseif ($role === 'Super Administrator') {
        $dept = 'All';
    }
    if (!in_array($role, $validRoles, true)) {
        $role = 'Read-Only Viewer';
    }
    $pwLen = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);
    if ($pwLen < 8 || $pwLen > 128) {
        nd_admin_flash_set('error', 'Initial password must be between 8 and 128 characters.');
        header('Location: ' . nd_admin_url('users.php'));
        exit;
    }

    $now = gmdate('c');
    $newUser = [
        'id' => nd_generate_id('usr'),
        'username' => $username,
        'display_name' => $displayName !== '' ? $displayName : $username,
        'email' => $email,
        'role' => $role,
        'department' => $dept,
        'active' => true,
        'is_primary' => false,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'must_change_password' => true,
        'created_at' => $now,
        'updated_at' => $now,
        'password_changed_at' => '',
        'last_login_at' => '',
    ];

    $res = nd_storage_mutate('admin.json', static function (array &$store) use ($newUser, $username): array {
        nd_admin_ensure_users_array($store);
        foreach ($store['users'] as $u) {
            if (strcasecmp((string) ($u['username'] ?? ''), $username) === 0) {
                return ['ok' => false, 'error' => 'A user with that username already exists.'];
            }
        }
        $store['users'][] = $newUser;
        return ['ok' => true];
    });

    if (!$res['ok']) {
        nd_admin_flash_set('error', (string) ($res['error'] ?? 'Could not create user.'));
    } else {
        nd_audit_log('user_created', 'users', $username, ['role' => $role, 'department' => $dept]);
        nd_admin_flash_set('success', 'Admin user "' . $username . '" created as ' . $role . '.');
    }
    header('Location: ' . nd_admin_url('users.php'));
    exit;
}

if ($action === 'update_user') {
    $userId = trim((string) ($_POST['user_id'] ?? ''));
    $displayName = trim((string) ($_POST['display_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $role = nd_normalize_role((string) ($_POST['role'] ?? 'Read-Only Viewer'));
    $dept = trim((string) ($_POST['department'] ?? 'All'));
    $active = !empty($_POST['active']);

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        nd_admin_flash_set('error', 'Please enter a valid recovery email address.');
        header('Location: ' . nd_admin_url('users.php'));
        exit;
    }

    if (!in_array($dept, $validDepts, true)) {
        $dept = 'All';
    }
    if ($role === 'BCA Administrator') {
        $dept = 'BCA';
    } elseif ($role === 'Nursing Administrator') {
        $dept = 'Nursing';
    } elseif ($role === 'Super Administrator') {
        $dept = 'All';
    }

    $targetUsername = '';
    $res = nd_storage_mutate('admin.json', static function (array &$store) use ($userId, $displayName, $email, $role, $dept, $active, &$targetUsername): array {
        nd_admin_ensure_users_array($store);
        $superActiveCount = 0;
        $targetIdx = null;
        foreach ($store['users'] as $idx => $u) {
            if (!empty($u['active']) && nd_normalize_role((string) ($u['role'] ?? '')) === 'Super Administrator') {
                $superActiveCount++;
            }
            if (($u['id'] ?? '') === $userId) {
                $targetIdx = $idx;
            }
        }
        if ($targetIdx === null) {
            return ['ok' => false, 'error' => 'User record not found.'];
        }
        $wasActiveSuper = !empty($store['users'][$targetIdx]['active']) && nd_normalize_role((string) ($store['users'][$targetIdx]['role'] ?? '')) === 'Super Administrator';
        $willBeActiveSuper = $active && ($role === 'Super Administrator');
        if ($wasActiveSuper && !$willBeActiveSuper && $superActiveCount <= 1) {
            return ['ok' => false, 'error' => 'Cannot deactivate or demote the last active Super Administrator.'];
        }

        $targetUsername = (string) ($store['users'][$targetIdx]['username'] ?? '');
        $store['users'][$targetIdx]['display_name'] = $displayName !== '' ? $displayName : $targetUsername;
        $store['users'][$targetIdx]['email'] = $email;
        $store['users'][$targetIdx]['role'] = $role;
        $store['users'][$targetIdx]['department'] = $dept;
        $store['users'][$targetIdx]['active'] = $active;
        $store['users'][$targetIdx]['updated_at'] = gmdate('c');
        if (!empty($store['users'][$targetIdx]['is_primary'])) {
            $store['role'] = $role;
            $store['email'] = $email;
        }
        return ['ok' => true];
    });

    if (!$res['ok']) {
        nd_admin_flash_set('error', (string) ($res['error'] ?? 'Could not update user.'));
    } else {
        if (!$active && $targetUsername !== '') {
            nd_admin_revoke_all_devices($targetUsername, false);
        }
        nd_audit_log('user_updated', 'users', $targetUsername, ['role' => $role, 'department' => $dept, 'active' => $active]);
        nd_admin_flash_set('success', 'User "' . $targetUsername . '" updated.');
    }
    header('Location: ' . nd_admin_url('users.php'));
    exit;
}

if ($action === 'reset_password') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $pwLen = function_exists('mb_strlen') ? mb_strlen($newPassword, 'UTF-8') : strlen($newPassword);
    if ($username === '' || $pwLen < 8 || $pwLen > 128) {
        nd_admin_flash_set('error', 'New password must be between 8 and 128 characters.');
        header('Location: ' . nd_admin_url('users.php'));
        exit;
    }
    $res = nd_admin_update_user_password($username, $newPassword, true);
    if (!$res['ok']) {
        nd_admin_flash_set('error', (string) ($res['error'] ?? 'Could not reset password.'));
    } else {
        nd_admin_revoke_all_devices($username, strcmp($username, (string) ($auth['username'] ?? '')) === 0);
        nd_audit_log('user_password_reset', 'users', $username, ['status' => 'ok']);
        nd_admin_flash_set('success', 'Password reset for "' . $username . '". Active sessions revoked.');
    }
    header('Location: ' . nd_admin_url('users.php'));
    exit;
}

if ($action === 'revoke_user_devices') {
    $username = trim((string) ($_POST['username'] ?? ''));
    if ($username !== '') {
        $removed = nd_admin_revoke_all_devices($username, strcmp($username, (string) ($auth['username'] ?? '')) === 0);
        nd_audit_log('user_devices_revoked', 'security', $username, ['removed' => $removed]);
        nd_admin_flash_set('success', 'Revoked ' . $removed . ' session(s) for "' . $username . '".');
    }
    header('Location: ' . nd_admin_url('users.php'));
    exit;
}

nd_admin_flash_set('error', 'Unsupported user action.');
header('Location: ' . nd_admin_url('users.php'));
exit;
