<?php
declare(strict_types=1);

/**
 * Protected Faculty Active Toggle, Bulk Actions & CSV Export (admin/actions/faculty-status.php)
 */
require_once dirname(__DIR__) . '/includes/auth.php';

$auth = nd_require_admin();

// CSV Export (GET with export=csv)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && ((string) ($_GET['export'] ?? '')) === 'csv') {
    $rows = nd_faculty_all([
        'dept' => (string) ($_GET['dept'] ?? ''),
        'status' => (string) ($_GET['status'] ?? ''),
        'search' => (string) ($_GET['q'] ?? ''),
        'deleted' => 'exclude',
    ]);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="nd-nakum-faculty-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Faculty ID', 'Display Name', 'Department', 'Designation', 'Employment Type', 'Highest Qualification', 'Total Experience', 'Official Email', 'Status', 'Active', 'Order']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['faculty_code'] ?? '',
            $r['display_name'] ?? '',
            $r['department'] ?? '',
            $r['designation'] ?? '',
            $r['employment_type'] ?? '',
            $r['qualification_summary'] ?? '',
            $r['experience_summary'] ?? '',
            $r['official_email'] ?? '',
            $r['publication_status'] ?? 'draft',
            !empty($r['is_active']) ? 'Active' : 'Inactive',
            $r['display_order'] ?? 100,
        ]);
    }
    fclose($out);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$redirect = (string) ($_POST['redirect'] ?? nd_admin_url('faculty/list.php'));
if (strpos($redirect, nd_admin_url('')) !== 0) {
    $redirect = nd_admin_url('faculty/list.php');
}

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_admin_flash_set('error', 'Security token expired.');
    header('Location: ' . $redirect);
    exit;
}

$actor = (string) ($auth['username'] ?? 'admin');
$now = gmdate('c');

// Single Active/Inactive toggle
if (isset($_POST['id']) && !isset($_POST['bulk_action'])) {
    $id = trim((string) $_POST['id']);
    $active = ((string) ($_POST['is_active'] ?? '1')) === '1';
    $existing = $id !== '' ? nd_faculty_find($id) : null;
    if (!$existing || !nd_admin_can('manage_faculty', (string) ($existing['department'] ?? ''))) {
        nd_admin_flash_set('error', 'Faculty profile not found or unauthorized.');
        header('Location: ' . $redirect);
        exit;
    }
    nd_storage_mutate('faculty.json', static function (array &$store) use ($id, $active, $actor, $now): array {
        $records = is_array($store['records'] ?? null) ? $store['records'] : [];
        foreach ($records as &$rec) {
            if (is_array($rec) && ($rec['id'] ?? '') === $id) {
                $rec['is_active'] = $active;
                $rec['updated_by'] = $actor;
                $rec['updated_at'] = $now;
                $store['records'] = array_values($records);
                return ['ok' => true];
            }
        }
        return ['ok' => false, 'error' => 'Not found.'];
    });
    nd_audit_log($active ? 'faculty_activated' : 'faculty_deactivated', 'faculty', (string) ($existing['display_name'] ?? ''));
    require_once dirname(__DIR__, 2) . '/sync/sync-service.php';
    $syncInfo = nd_sync_on_module_change('faculty', 'UPDATE', $id, (string) ($existing['display_name'] ?? ''));
    nd_admin_flash_set('success', '"' . ($existing['display_name'] ?? '') . '" marked as ' . ($active ? 'Active.' : 'Inactive.') . ' ' . ($syncInfo['message'] ?? ''));
    header('Location: ' . $redirect);
    exit;
}

// Bulk Actions
$bulkAction = trim((string) ($_POST['bulk_action'] ?? ''));
$ids = is_array($_POST['selected_ids'] ?? null) ? array_map('strval', $_POST['selected_ids']) : [];
$ids = array_values(array_filter(array_map('trim', $ids)));
if ($bulkAction === '' || empty($ids)) {
    nd_admin_flash_set('error', 'Please select at least one faculty profile and a bulk action.');
    header('Location: ' . $redirect);
    exit;
}

$updatedCount = 0;
nd_storage_mutate('faculty.json', static function (array &$store) use ($bulkAction, $ids, $actor, $now, &$updatedCount): array {
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];
    foreach ($records as &$rec) {
        if (!is_array($rec) || !in_array((string) ($rec['id'] ?? ''), $ids, true)) {
            continue;
        }
        if (!nd_admin_can('manage_faculty', (string) ($rec['department'] ?? ''))) {
            continue;
        }
        if ($bulkAction === 'publish') {
            $rec['publication_status'] = 'published';
        } elseif ($bulkAction === 'unpublish') {
            $rec['publication_status'] = 'draft';
        } elseif ($bulkAction === 'activate') {
            $rec['is_active'] = true;
        } elseif ($bulkAction === 'deactivate') {
            $rec['is_active'] = false;
        } elseif ($bulkAction === 'delete') {
            $rec['deleted_at'] = $now;
        } else {
            continue;
        }
        $rec['updated_by'] = $actor;
        $rec['updated_at'] = $now;
        $updatedCount++;
    }
    unset($rec);
    $store['records'] = array_values($records);
    return ['ok' => true];
});

nd_audit_log('faculty_bulk_' . $bulkAction, 'faculty', $updatedCount . ' profile(s)');
require_once dirname(__DIR__, 2) . '/sync/sync-service.php';
$syncInfo = nd_sync_on_module_change('faculty', $bulkAction === 'delete' ? 'DELETE' : 'UPDATE', 'bulk', $updatedCount . ' profile(s)');
nd_admin_flash_set('success', 'Bulk action "' . ucfirst($bulkAction) . '" applied to ' . $updatedCount . ' faculty profile(s). ' . ($syncInfo['message'] ?? ''));
header('Location: ' . $redirect);
exit;
