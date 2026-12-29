<?php
declare(strict_types=1);

/**
 * Controlled Media & Syllabus Delivery Endpoint
 * Blocks direct access to unpublished records unless requester holds a verified admin session.
 * Prevents path traversal and enforces strict Content-Type + nosniff headers.
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/storage-helper.php';
require_once dirname(__DIR__) . '/includes/upload-helper.php';
require_once dirname(__DIR__) . '/admin/includes/auth.php';

$type = (string) ($_GET['type'] ?? '');
$id = trim((string) ($_GET['id'] ?? ''));
$isAdmin = nd_admin_is_authenticated();

if ($type === 'syllabus') {
    $rec = $id !== '' ? nd_syllabus_find($id) : null;
    if (!$rec) {
        http_response_code(404);
        exit('Document not found.');
    }
    if (($rec['status'] ?? '') !== 'published' && !$isAdmin) {
        http_response_code(403);
        exit('Unauthorized document access.');
    }

    $absPath = nd_upload_resolve_safe($rec['relative_path'] ?? '');
    if ($absPath === null) {
        http_response_code(404);
        exit('Stored PDF file could not be found.');
    }

    $mode = ((string) ($_GET['mode'] ?? 'preview')) === 'download' ? 'attachment' : 'inline';
    $dlName = nd_sanitize_original_filename((string) ($rec['original_filename'] ?? 'syllabus.pdf'));
    if (strtolower(pathinfo($dlName, PATHINFO_EXTENSION)) !== 'pdf') {
        $dlName .= '.pdf';
    }

    header('Content-Type: application/pdf');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . (string) filesize($absPath));
    header('Content-Disposition: ' . $mode . '; filename="' . str_replace('"', '', $dlName) . '"');
    header('Cache-Control: ' . ($isAdmin || ($rec['status'] ?? '') !== 'published' ? 'no-store, private' : 'public, max-age=300'));
    readfile($absPath);
    exit;
}

if ($type === 'activity') {
    $fileParam = basename((string) ($_GET['file'] ?? ''));
    $act = $id !== '' ? nd_activity_find($id) : null;
    if (!$act || $fileParam === '') {
        http_response_code(404);
        exit('Image not found.');
    }
    if (($act['status'] ?? '') !== 'published' && !$isAdmin) {
        http_response_code(403);
        exit('Unauthorized image access.');
    }

    $matched = null;
    foreach (($act['images'] ?? []) as $img) {
        if (($img['stored_filename'] ?? '') === $fileParam) {
            $matched = $img;
            break;
        }
    }
    if (!$matched) {
        http_response_code(404);
        exit('Image record not found.');
    }

    $absPath = nd_upload_resolve_safe($matched['relative_path'] ?? '');
    if ($absPath === null) {
        http_response_code(404);
        exit('Image file not found on disk.');
    }

    $mime = (string) ($matched['mime_type'] ?? nd_detect_mime($absPath));
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        $mime = 'image/jpeg';
    }

    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . (string) filesize($absPath));
    header('Cache-Control: ' . ($isAdmin || ($act['status'] ?? '') !== 'published' ? 'no-store, private' : 'public, max-age=600'));
    readfile($absPath);
    exit;
}

http_response_code(400);
exit('Invalid media request.');
