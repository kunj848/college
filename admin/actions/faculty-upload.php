<?php
declare(strict_types=1);

/**
 * Protected AJAX Faculty Portrait Upload Endpoint (admin/actions/faculty-upload.php)
 * Validates, rotates, crops & re-encodes portrait to 800x1000 WebP/JPEG via PHP GD.
 */
require_once dirname(__DIR__) . '/includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}
$auth = nd_require_admin_json();

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_admin_json_exit(403, ['ok' => false, 'message' => 'Security token expired.']);
}
if (!nd_admin_can('manage_faculty')) {
    nd_admin_json_exit(403, ['ok' => false, 'message' => 'Unauthorized to upload faculty portraits.']);
}

if (!isset($_FILES['faculty_photo'])) {
    nd_admin_json_exit(422, ['ok' => false, 'message' => 'No image file received.']);
}

$res = nd_upload_faculty_photo($_FILES['faculty_photo'], [
    'zoom' => (float) ($_POST['photo_zoom'] ?? 1.0),
    'rotate' => (int) ($_POST['photo_rotate'] ?? 0),
]);

if (empty($res['ok'])) {
    nd_admin_json_exit(422, ['ok' => false, 'message' => (string) ($res['error'] ?? 'Upload failed.')]);
}

nd_admin_json_exit(200, ['ok' => true, 'photo' => $res]);
