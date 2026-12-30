<?php
declare(strict_types=1);

/**
 * Persist General System Settings (settings.json)
 */
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/sync/sync-service.php';

$auth = nd_require_admin();
nd_require_permission('manage_settings', null, false, 'settings.php');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . nd_admin_url('settings.php'));
    exit;
}

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_admin_flash_set('error', 'Security verification failed. Please refresh and try again.');
    header('Location: ' . nd_admin_url('settings.php'));
    exit;
}

$collegeName = trim((string) ($_POST['college_name'] ?? 'N. D. Nakum Nursing & B.C.A. College'));
$appName = trim((string) ($_POST['app_name'] ?? 'Nakum Admin Pro'));
$supportEmail = trim((string) ($_POST['support_email'] ?? ''));
$defaultTheme = strtolower(trim((string) ($_POST['default_theme'] ?? 'dark')));
$ayMode = strtolower(trim((string) ($_POST['academic_year_mode'] ?? 'auto')));
$configuredAy = trim((string) ($_POST['configured_academic_year'] ?? ''));
$rememberDays = max(1, min(30, (int) ($_POST['remember_me_days'] ?? 30)));

if ($collegeName === '') {
    $collegeName = 'N. D. Nakum Nursing & B.C.A. College';
}
if ($appName === '') {
    $appName = 'Nakum Admin Pro';
}
if (!in_array($defaultTheme, ['dark', 'light', 'system'], true)) {
    $defaultTheme = 'dark';
}
if (!in_array($ayMode, ['auto', 'manual'], true)) {
    $ayMode = 'auto';
}
if ($ayMode === 'manual' && !preg_match('/^\d{4}-\d{4}$/', $configuredAy)) {
    nd_admin_flash_set('error', 'Manual academic year must use YYYY-YYYY format (e.g., 2026-2027).');
    header('Location: ' . nd_admin_url('settings.php'));
    exit;
}
if ($supportEmail !== '' && !filter_var($supportEmail, FILTER_VALIDATE_EMAIL)) {
    nd_admin_flash_set('error', 'Please enter a valid support email address or leave it blank.');
    header('Location: ' . nd_admin_url('settings.php'));
    exit;
}

nd_storage_mutate('settings.json', static function (array &$store) use ($collegeName, $appName, $supportEmail, $defaultTheme, $ayMode, $configuredAy, $rememberDays): array {
    $store['college_name'] = $collegeName;
    $store['app_name'] = $appName;
    $store['support_email'] = $supportEmail;
    $store['default_theme'] = $defaultTheme;
    $store['academic_year_mode'] = $ayMode;
    $store['configured_academic_year'] = $ayMode === 'manual' ? $configuredAy : '';
    $store['remember_me_days'] = $rememberDays;
    $store['updated_at'] = gmdate('c');
    return ['ok' => true];
});

nd_audit_log('settings_updated', 'settings', 'settings.json', [
    'default_theme' => $defaultTheme,
    'academic_year_mode' => $ayMode,
]);
$syncInfo = nd_sync_on_module_change('settings', 'UPDATE', 'settings.json', 'System settings');
nd_admin_flash_set('success', 'System settings saved successfully. ' . ($syncInfo['message'] ?? ''));
header('Location: ' . nd_admin_url('settings.php'));
exit;
