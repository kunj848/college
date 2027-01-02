<?php
declare(strict_types=1);

/**
 * Protected Administrative Account Actions
 * Supports change_password, save_recovery_email, generate_recovery_keys, revoke_device, and logout_all_devices.
 */
require_once dirname(__DIR__) . '/includes/auth.php';

$auth = nd_require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . nd_admin_url('settings.php'));
    exit;
}

$returnTo = basename((string) ($_POST['return_to'] ?? 'settings.php'));
if (!in_array($returnTo, ['settings.php', 'security.php'], true)) {
    $returnTo = 'settings.php';
}

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_admin_flash_set('error', 'Security verification failed. Please refresh and try again.');
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

$action = trim((string) ($_POST['action'] ?? ''));
$curUsername = (string) ($auth['username'] ?? '');
$isSuper = (nd_admin_current_role() === 'Super Administrator');

if ($action === 'revoke_device') {
    $deviceId = trim((string) ($_POST['device_id'] ?? ''));
    if ($deviceId === '') {
        nd_admin_flash_set('error', 'Missing device identifier.');
        header('Location: ' . nd_admin_url($returnTo));
        exit;
    }
    $ok = nd_admin_revoke_device($deviceId, $curUsername, $isSuper);
    nd_audit_log('device_revoked', 'security', $deviceId, ['status' => $ok ? 'ok' : 'not_found']);
    nd_admin_flash_set($ok ? 'success' : 'error', $ok ? 'Trusted device session revoked.' : 'Device session not found.');
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

if ($action === 'logout_all_devices') {
    $keepCurrent = !empty($_POST['keep_current']);
    $removed = nd_admin_revoke_all_devices($curUsername, $keepCurrent);
    nd_audit_log('logout_all_devices', 'security', $curUsername, ['removed' => $removed, 'keep_current' => $keepCurrent]);
    if ($keepCurrent) {
        nd_admin_flash_set('success', 'Signed out ' . $removed . ' other device session(s).');
        header('Location: ' . nd_admin_url($returnTo));
        exit;
    }
    nd_admin_destroy_session(true);
    if (nd_admin_is_local_autologin_active()) {
        header('Location: ' . nd_admin_url('dashboard.php'));
    } else {
        header('Location: ' . nd_admin_url('login.php?logged_out=1'));
    }
    exit;
}

if ($action === 'save_recovery_email') {
    $email = trim((string) ($_POST['recovery_email'] ?? ''));
    $res = nd_admin_update_user_email($curUsername, $email);
    if (!empty($res['ok'])) {
        nd_audit_log('recovery_email_updated', 'security', $curUsername, ['has_email' => $email !== '', 'status' => 'ok']);
        nd_admin_flash_set('success', $email !== '' ? 'Recovery email saved for password resets.' : 'Recovery email cleared.');
    } else {
        nd_admin_flash_set('error', (string) ($res['error'] ?? 'Could not update recovery email.'));
    }
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

if ($action === 'generate_recovery_keys') {
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $userRec = nd_admin_find_user_by_username($curUsername);
    $curHash = $userRec ? (string) ($userRec['password_hash'] ?? '') : '';
    if ($currentPassword === '' || $curHash === '' || !password_verify($currentPassword, $curHash)) {
        nd_audit_log('recovery_keys_failed', 'security', $curUsername, ['reason' => 'wrong_current']);
        nd_admin_flash_set('error', 'Current password is required and must match to generate new recovery keys.');
        header('Location: ' . nd_admin_url($returnTo));
        exit;
    }
    $res = nd_admin_generate_recovery_keys($curUsername, 6);
    if (!empty($res['ok']) && !empty($res['keys'])) {
        $_SESSION['nd_admin_fresh_recovery_keys'] = $res['keys'];
        nd_admin_flash_set('success', 'Generated 6 new one-time recovery keys. Copy and store them safely now — they will only be shown once.');
    } else {
        nd_admin_flash_set('error', (string) ($res['error'] ?? 'Could not generate recovery keys.'));
    }
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

if ($action !== 'change_password') {
    nd_admin_flash_set('error', 'Unsupported account action.');
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

// Preserve exact password characters (spaces allowed!)
$currentPassword = (string) ($_POST['current_password'] ?? '');
$newPassword = (string) ($_POST['new_password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');

if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
    nd_admin_flash_set('error', 'Please fill in current password, new password, and confirmation.');
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

$len = function_exists('mb_strlen') ? mb_strlen($newPassword, 'UTF-8') : strlen($newPassword);
if ($len < 8 || $len > 128) {
    nd_admin_flash_set('error', 'New password must be between 8 and 128 characters.');
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

if (strcmp($newPassword, $confirmPassword) !== 0) {
    nd_admin_flash_set('error', 'New password and confirmation do not match.');
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

$userRec = nd_admin_find_user_by_username($curUsername);
$curHash = $userRec ? (string) ($userRec['password_hash'] ?? '') : '';
if ($curHash === '' || !password_verify($currentPassword, $curHash)) {
    nd_audit_log('password_change_failed', 'security', $curUsername, ['reason' => 'wrong_current']);
    nd_admin_flash_set('error', 'Current password is incorrect.');
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

if (strcmp($currentPassword, $newPassword) === 0) {
    nd_admin_flash_set('error', 'Please choose a new password different from the current password.');
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

$res = nd_admin_update_user_password($curUsername, $newPassword, false);
if (!$res['ok']) {
    nd_admin_flash_set('error', (string) ($res['error'] ?? 'Unable to update password.'));
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

nd_admin_revoke_all_devices($curUsername, true);
@session_regenerate_id(true);
$_SESSION['nd_admin_csrf'] = bin2hex(random_bytes(32));
nd_audit_log('password_changed', 'security', $curUsername, ['status' => 'ok']);
nd_admin_flash_set('success', 'Password updated successfully. Other active devices were signed out.');
header('Location: ' . nd_admin_url($returnTo));
exit;
