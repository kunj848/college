<?php
declare(strict_types=1);

/**
 * Protected Faculty Soft-Delete & Permanent Delete Endpoint (admin/actions/faculty-delete.php)
 */
require_once dirname(__DIR__) . '/includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}
$auth = nd_require_admin();

$redirect = (string) ($_POST['redirect'] ?? nd_admin_url('faculty/list.php'));
if (strpos($redirect, nd_admin_url('')) !== 0) {
    $redirect = nd_admin_url('faculty/list.php');
}

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_admin_flash_set('error', 'Security token expired. Please refresh and try again.');
    header('Location: ' . $redirect);
    exit;
}

$id = trim((string) ($_POST['id'] ?? ''));
$mode = ((string) ($_POST['delete_mode'] ?? 'soft')) === 'permanent' ? 'permanent' : 'soft';
$existing = $id !== '' ? nd_faculty_find($id) : null;
if (!$existing) {
    nd_admin_flash_set('error', 'Faculty profile not found.');
    header('Location: ' . $redirect);
    exit;
}

if (!nd_admin_can('manage_faculty', (string) ($existing['department'] ?? ''))) {
    nd_admin_flash_set('error', 'You do not have permission to delete this faculty profile.');
    header('Location: ' . $redirect);
    exit;
}

$now = gmdate('c');
$actor = (string) ($auth['username'] ?? 'admin');
$photoToDelete = null;
$name = (string) ($existing['display_name'] ?? '');

$res = nd_storage_mutate('faculty.json', static function (array &$store) use ($id, $mode, $now, $actor, &$photoToDelete): array {
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];
    $found = false;
    $keep = [];
    foreach ($records as $rec) {
        if (!is_array($rec)) {
            continue;
        }
        if (($rec['id'] ?? '') === $id) {
            $found = true;
            if ($mode === 'permanent') {
                if (is_array($rec['photo'] ?? null) && !empty($rec['photo']['relative_path'])) {
                    $photoToDelete = (string) $rec['photo']['relative_path'];
                }
                continue;
            }
            $rec['deleted_at'] = $now;
            $rec['updated_by'] = $actor;
            $rec['updated_at'] = $now;
        }
        $keep[] = $rec;
    }
    if (!$found) {
        return ['ok' => false, 'error' => 'Profile not found.'];
    }
    $store['records'] = array_values($keep);
    return ['ok' => true];
});

if (empty($res['ok'])) {
    nd_admin_flash_set('error', 'Unable to delete faculty profile.');
    header('Location: ' . $redirect);
    exit;
}

if ($mode === 'permanent' && $photoToDelete !== null) {
    nd_upload_delete_relative($photoToDelete);
}

nd_audit_log($mode === 'permanent' ? 'faculty_deleted_permanent' : 'faculty_trashed', 'faculty', $name);
require_once dirname(__DIR__, 2) . '/sync/sync-service.php';
$syncInfo = nd_sync_on_module_change('faculty', 'DELETE', $id, $name);
nd_admin_flash_set('success', ($mode === 'permanent' ? '"' . $name . '" permanently removed.' : '"' . $name . '" moved to Recycle Bin.') . ' ' . ($syncInfo['message'] ?? ''));
header('Location: ' . $redirect);
exit;
