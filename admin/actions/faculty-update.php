<?php
declare(strict_types=1);

/**
 * Protected Faculty Update Endpoint (admin/actions/faculty-update.php)
 * Archives previous department-specific fields safely if department changes.
 */
require_once dirname(__DIR__) . '/includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}
$auth = nd_require_admin();

$id = trim((string) ($_POST['id'] ?? ''));
if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_admin_flash_set('error', 'Security token expired. Please refresh and try again.');
    header('Location: ' . nd_admin_url('faculty/edit.php?id=' . rawurlencode($id)));
    exit;
}

$existing = $id !== '' ? nd_faculty_find($id) : null;
if (!$existing) {
    nd_admin_flash_set('error', 'Faculty profile not found.');
    header('Location: ' . nd_admin_url('faculty/list.php'));
    exit;
}

$isDraft = ((string) ($_POST['submit_mode'] ?? '')) === 'draft';
$validation = nd_faculty_validate_payload($_POST, $isDraft);
if (empty($validation['ok'])) {
    nd_admin_flash_set('error', implode(' ', $validation['errors']));
    header('Location: ' . nd_admin_url('faculty/edit.php?id=' . rawurlencode($id)));
    exit;
}

$data = $validation['data'];
if (!nd_admin_can('manage_faculty', (string) ($existing['department'] ?? '')) || !nd_admin_can('manage_faculty', $data['department'])) {
    nd_admin_flash_set('error', 'You do not have permission to update this faculty department.');
    header('Location: ' . nd_admin_url('faculty/index.php'));
    exit;
}

$newPhoto = null;
$removePhoto = ((string) ($_POST['remove_photo'] ?? '')) === '1';

if (!empty($_POST['uploaded_photo_json'])) {
    $decodedPhoto = json_decode((string) $_POST['uploaded_photo_json'], true);
    if (is_array($decodedPhoto) && !empty($decodedPhoto['relative_path']) && nd_upload_resolve_safe($decodedPhoto['relative_path']) !== null) {
        $newPhoto = [
            'original_filename' => (string) ($decodedPhoto['original_filename'] ?? 'portrait.webp'),
            'stored_filename' => basename((string) $decodedPhoto['stored_filename']),
            'relative_path' => (string) $decodedPhoto['relative_path'],
            'mime_type' => (string) ($decodedPhoto['mime_type'] ?? 'image/webp'),
            'width' => (int) ($decodedPhoto['width'] ?? 800),
            'height' => (int) ($decodedPhoto['height'] ?? 1000),
            'file_size' => (int) ($decodedPhoto['file_size'] ?? 0),
            'file_size_label' => (string) ($decodedPhoto['file_size_label'] ?? ''),
        ];
    }
} elseif (isset($_FILES['faculty_photo']) && ((int) ($_FILES['faculty_photo']['error'] ?? UPLOAD_ERR_NO_FILE)) !== UPLOAD_ERR_NO_FILE) {
    $up = nd_upload_faculty_photo($_FILES['faculty_photo'], [
        'zoom' => (float) ($_POST['photo_zoom'] ?? 1.0),
        'rotate' => (int) ($_POST['photo_rotate'] ?? 0),
    ]);
    if (empty($up['ok'])) {
        nd_admin_flash_set('error', (string) ($up['error'] ?? 'Portrait upload failed.'));
        header('Location: ' . nd_admin_url('faculty/edit.php?id=' . rawurlencode($id)));
        exit;
    }
    $newPhoto = $up;
}

$oldRelToDelete = null;
$now = gmdate('c');
$actor = (string) ($auth['username'] ?? 'admin');
$facultyCode = (string) ($existing['faculty_code'] ?? '');

$res = nd_storage_mutate('faculty.json', static function (array &$store) use ($id, $data, $newPhoto, $removePhoto, $now, $actor, &$oldRelToDelete): array {
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];
    $found = false;
    foreach ($records as &$rec) {
        if (!is_array($rec) || ($rec['id'] ?? '') !== $id) {
            continue;
        }
        $found = true;
        $prevDept = (string) ($rec['department'] ?? '');
        $archived = is_array($rec['archived_department_data'] ?? null) ? $rec['archived_department_data'] : [];
        if ($prevDept !== '' && $prevDept !== $data['department']) {
            // Preserve recoverable copy of previous department-specific fields
            $archived[$prevDept] = [
                'archived_at' => $now,
                'bca_data' => $rec['bca_data'] ?? [],
                'nursing_data' => $rec['nursing_data'] ?? [],
            ];
        }

        $existingPhoto = is_array($rec['photo'] ?? null) ? $rec['photo'] : null;
        $finalPhoto = $existingPhoto;
        if ($newPhoto !== null) {
            if ($existingPhoto && !empty($existingPhoto['relative_path']) && $existingPhoto['relative_path'] !== $newPhoto['relative_path']) {
                $oldRelToDelete = (string) $existingPhoto['relative_path'];
            }
            $finalPhoto = $newPhoto;
        } elseif ($removePhoto) {
            if ($existingPhoto && !empty($existingPhoto['relative_path'])) {
                $oldRelToDelete = (string) $existingPhoto['relative_path'];
            }
            $finalPhoto = null;
        }

        foreach ($data as $k => $v) {
            $rec[$k] = $v;
        }
        $rec['photo'] = $finalPhoto;
        $rec['archived_department_data'] = !empty($archived) ? $archived : null;
        $rec['updated_by'] = $actor;
        $rec['updated_at'] = $now;
        break;
    }
    unset($rec);
    if (!$found) {
        return ['ok' => false, 'error' => 'Faculty record not found.'];
    }
    $store['records'] = array_values($records);
    return ['ok' => true];
});

if (empty($res['ok'])) {
    nd_admin_flash_set('error', (string) ($res['error'] ?? 'Failed to update faculty profile.'));
    header('Location: ' . nd_admin_url('faculty/edit.php?id=' . rawurlencode($id)));
    exit;
}

if ($oldRelToDelete !== null) {
    nd_upload_delete_relative($oldRelToDelete);
}

nd_audit_log('faculty_updated', 'faculty', $data['display_name'] . ' (' . $facultyCode . ')', [
    'department' => $data['department'],
    'status' => $data['publication_status'],
]);

require_once dirname(__DIR__, 2) . '/sync/sync-service.php';
$syncInfo = nd_sync_on_module_change('faculty', 'UPDATE', $id, $data['display_name']);

nd_admin_flash_set('success', 'Faculty profile "' . $data['display_name'] . '" updated successfully. ' . ($syncInfo['message'] ?? ''));
header('Location: ' . nd_admin_url('faculty/view.php?id=' . rawurlencode($id)));
exit;
