<?php
declare(strict_types=1);

/**
 * Protected Faculty Restore Endpoint (admin/actions/faculty-restore.php)
 */
require_once dirname(__DIR__) . '/includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}
$auth = nd_require_admin();

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_admin_flash_set('error', 'Security token expired.');
    header('Location: ' . nd_admin_url('faculty/recycle-bin.php'));
    exit;
}

$id = trim((string) ($_POST['id'] ?? ''));
$existing = $id !== '' ? nd_faculty_find($id) : null;
if (!$existing || !nd_admin_can('manage_faculty', (string) ($existing['department'] ?? ''))) {
    nd_admin_flash_set('error', 'Faculty profile not found or unauthorized.');
    header('Location: ' . nd_admin_url('faculty/recycle-bin.php'));
    exit;
}

$actor = (string) ($auth['username'] ?? 'admin');
$now = gmdate('c');
$name = (string) ($existing['display_name'] ?? '');

$res = nd_storage_mutate('faculty.json', static function (array &$store) use ($id, $actor, $now): array {
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];
    foreach ($records as &$rec) {
        if (is_array($rec) && ($rec['id'] ?? '') === $id) {
            $rec['deleted_at'] = null;
            $rec['updated_by'] = $actor;
            $rec['updated_at'] = $now;
            $store['records'] = array_values($records);
            return ['ok' => true];
        }
    }
    return ['ok' => false, 'error' => 'Not found.'];
});

if (!empty($res['ok'])) {
    nd_audit_log('faculty_restored', 'faculty', $name);
    require_once dirname(__DIR__, 2) . '/sync/sync-service.php';
    $syncInfo = nd_sync_on_module_change('faculty', 'UPDATE', $id, $name);
    nd_admin_flash_set('success', '"' . $name . '" restored from Recycle Bin. ' . ($syncInfo['message'] ?? ''));
} else {
    nd_admin_flash_set('error', 'Unable to restore faculty profile.');
}
header('Location: ' . nd_admin_url('faculty/recycle-bin.php'));
exit;
