<?php
declare(strict_types=1);

/**
 * Protected Faculty Create Endpoint (admin/actions/faculty-store.php)
 */
require_once dirname(__DIR__) . '/includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}
$auth = nd_require_admin();

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_admin_flash_set('error', 'Security token expired. Please refresh and try again.');
    header('Location: ' . nd_admin_url('faculty/create.php'));
    exit;
}

$isDraft = ((string) ($_POST['submit_mode'] ?? '')) === 'draft';
$validation = nd_faculty_validate_payload($_POST, $isDraft);
if (empty($validation['ok'])) {
    nd_admin_flash_set('error', implode(' ', $validation['errors']));
    header('Location: ' . nd_admin_url('faculty/create.php'));
    exit;
}

$data = $validation['data'];
if (!nd_admin_can('manage_faculty', $data['department'])) {
    nd_admin_flash_set('error', 'You do not have permission to add faculty in the ' . $data['department'] . ' department.');
    header('Location: ' . nd_admin_url('faculty/index.php'));
    exit;
}

// Handle portrait image (either uploaded directly or pre-uploaded via AJAX cropper)
$photoMeta = null;
if (!empty($_POST['uploaded_photo_json'])) {
    $decodedPhoto = json_decode((string) $_POST['uploaded_photo_json'], true);
    if (is_array($decodedPhoto) && !empty($decodedPhoto['relative_path']) && nd_upload_resolve_safe($decodedPhoto['relative_path']) !== null) {
        $photoMeta = [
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
        header('Location: ' . nd_admin_url('faculty/create.php'));
        exit;
    }
    $photoMeta = $up;
}

$now = gmdate('c');
$actor = (string) ($auth['username'] ?? 'admin');
$createdId = '';
$createdCode = '';

$res = nd_storage_mutate('faculty.json', static function (array &$store) use ($data, $photoMeta, $now, $actor, &$createdId, &$createdCode): array {
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];
    $createdId = nd_generate_id('fac');
    $createdCode = nd_faculty_next_code($data['department'], $records);

    $record = array_merge($data, [
        'id' => $createdId,
        'faculty_code' => $createdCode,
        'photo' => $photoMeta,
        'archived_department_data' => null,
        'created_by' => $actor,
        'updated_by' => $actor,
        'created_at' => $now,
        'updated_at' => $now,
        'deleted_at' => null,
    ]);
    $records[] = $record;
    $store['records'] = array_values($records);
    return ['ok' => true];
});

if (empty($res['ok'])) {
    if ($photoMeta && !empty($photoMeta['relative_path'])) {
        nd_upload_delete_relative($photoMeta['relative_path']);
    }
    nd_admin_flash_set('error', (string) ($res['error'] ?? 'Unable to save faculty profile.'));
    header('Location: ' . nd_admin_url('faculty/create.php'));
    exit;
}

nd_audit_log('faculty_created', 'faculty', $data['display_name'] . ' (' . $createdCode . ')', [
    'department' => $data['department'],
    'status' => $data['publication_status'],
]);

require_once dirname(__DIR__, 2) . '/sync/sync-service.php';
$syncInfo = nd_sync_on_module_change('faculty', 'CREATE', $createdId, $data['display_name']);

nd_admin_flash_set(
    'success',
    ($isDraft
        ? 'Faculty draft "' . $data['display_name'] . '" (' . $createdCode . ') saved successfully.'
        : 'Faculty profile "' . $data['display_name'] . '" (' . $createdCode . ') saved and ' . ($data['publication_status'] === 'published' ? 'published to the website.' : 'saved as draft.'))
    . ' ' . ($syncInfo['message'] ?? '')
);
header('Location: ' . nd_admin_url('faculty/view.php?id=' . rawurlencode($createdId)));
exit;
