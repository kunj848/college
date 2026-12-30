<?php
declare(strict_types=1);

/**
 * Protected Faculty Publish / Unpublish Endpoint (admin/actions/faculty-publish.php)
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
    nd_admin_flash_set('error', 'Security token expired.');
    header('Location: ' . $redirect);
    exit;
}

$id = trim((string) ($_POST['id'] ?? ''));
$target = ((string) ($_POST['publication_status'] ?? 'published')) === 'published' ? 'published' : 'draft';
$existing = $id !== '' ? nd_faculty_find($id) : null;
if (!$existing || !nd_admin_can('manage_faculty', (string) ($existing['department'] ?? ''))) {
    nd_admin_flash_set('error', 'Faculty profile not found or unauthorized.');
    header('Location: ' . $redirect);
    exit;
}

$actor = (string) ($auth['username'] ?? 'admin');
$now = gmdate('c');
$name = (string) ($existing['display_name'] ?? '');

nd_storage_mutate('faculty.json', static function (array &$store) use ($id, $target, $actor, $now): array {
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];
    foreach ($records as &$rec) {
        if (is_array($rec) && ($rec['id'] ?? '') === $id) {
            $rec['publication_status'] = $target;
            $rec['updated_by'] = $actor;
            $rec['updated_at'] = $now;
            $store['records'] = array_values($records);
            return ['ok' => true];
        }
    }
    return ['ok' => false, 'error' => 'Not found.'];
});

nd_audit_log($target === 'published' ? 'faculty_published' : 'faculty_unpublished', 'faculty', $name, ['status' => $target]);
require_once dirname(__DIR__, 2) . '/sync/sync-service.php';
$syncInfo = nd_sync_on_module_change('faculty', $target === 'published' ? 'PUBLISH' : 'UNPUBLISH', $id, $name);
nd_admin_flash_set('success', '"' . $name . '" is now ' . ($target === 'published' ? 'Published on the public website.' : 'saved as Draft (hidden publicly).') . ' ' . ($syncInfo['message'] ?? ''));
header('Location: ' . $redirect);
exit;
