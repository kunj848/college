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
$authPath = dirname(__DIR__) . '/admin/includes/auth.php';
if (@is_file($authPath)) {
    require_once $authPath;
}

$type = (string) ($_GET['type'] ?? '');
$id = trim((string) ($_GET['id'] ?? ''));
$isAdmin = function_exists('nd_admin_is_authenticated') ? nd_admin_is_authenticated() : false;

if ($type === 'syllabus') {
    require_once dirname(__DIR__) . '/includes/repository-reader.php';
    $hasPublishedBca = nd_bca_repo_has_published_manifest();
    $pubBcaDoc = $id !== '' ? nd_bca_repo_find_published_doc($id) : null;
    $localRec = $id !== '' ? nd_syllabus_find($id) : null;

    $rec = null;
    $fromPublishedSnapshot = false;
    $isDraftOrAdminOnly = false;

    if ($pubBcaDoc !== null && (!$isAdmin || $localRec === null)) {
        $rec = array_merge($pubBcaDoc, ['status' => 'published']);
        $fromPublishedSnapshot = true;
    } elseif ($localRec !== null) {
        $localDept = strtoupper((string) ($localRec['department'] ?? ''));
        $isLocalPublished = (($localRec['status'] ?? '') === 'published');
        // Block deleted/unpublished BCA documents for public visitors when a published manifest is active
        if (!$isAdmin && $localDept === 'BCA' && $hasPublishedBca && $pubBcaDoc === null) {
            http_response_code(404);
            exit('Document not found.');
        }
        if (!$isLocalPublished && !$isAdmin) {
            http_response_code(403);
            exit('Unauthorized document access.');
        }
        $rec = $localRec;
        $isDraftOrAdminOnly = !$isLocalPublished;
    }

    if (!$rec && $id !== '' && function_exists('nd_content_read_module')) {
        $nMod = nd_content_read_module('nursing');
        foreach (($nMod['courses'] ?? []) as $cGroup) {
            foreach (($cGroup['documents'] ?? []) as $nDoc) {
                if (($nDoc['id'] ?? '') === $id) {
                    $rec = array_merge($nDoc, ['status' => 'published']);
                    $fromPublishedSnapshot = true;
                    break 2;
                }
            }
        }
    }

    if (!$rec) {
        http_response_code(404);
        exit('Document not found.');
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

    $vParam = strtolower(trim((string) ($_GET['v'] ?? '')));
    $actualShortHash = substr((string) @hash_file('sha256', $absPath), 0, 8);
    $etag = '"' . $actualShortHash . '-' . (string) filesize($absPath) . '"';
    $isImmutable = (!$isAdmin && !$isDraftOrAdminOnly && $vParam !== '' && preg_match('/^[a-f0-9]{8}$/', $vParam) && hash_equals($actualShortHash, $vParam));

    header('Content-Type: application/pdf');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . (string) filesize($absPath));
    header('Content-Disposition: ' . $mode . '; filename="' . str_replace('"', '', $dlName) . '"');
    header('ETag: ' . $etag);
    if ($isAdmin && !$fromPublishedSnapshot || $isDraftOrAdminOnly) {
        header('Cache-Control: no-store, private');
    } elseif ($isImmutable) {
        header('Cache-Control: public, max-age=31536000, immutable');
    } else {
        header('Cache-Control: public, max-age=60, must-revalidate');
    }
    readfile($absPath);
    exit;
}

if ($type === 'activity') {
    $fileParam = basename((string) ($_GET['file'] ?? ''));
    $act = $id !== '' ? nd_activity_find($id) : null;
    if (!$act && $id !== '' && function_exists('nd_content_read_module')) {
        $aMod = nd_content_read_module('activities');
        foreach (($aMod['records'] ?? []) as $pubAct) {
            if (($pubAct['id'] ?? '') === $id) {
                $act = array_merge($pubAct, ['status' => 'published']);
                break;
            }
        }
    }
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

if ($type === 'principal') {
    $fileParam = basename((string) ($_GET['file'] ?? ''));
    $rec = $id !== '' ? nd_principal_find($id) : null;
    if (!$rec && $id !== '' && function_exists('nd_content_read_module')) {
        $pMod = nd_content_read_module('principal');
        foreach (($pMod['records'] ?? []) as $pubPrin) {
            if (($pubPrin['id'] ?? '') === $id) {
                $rec = array_merge($pubPrin, ['status' => 'published']);
                break;
            }
        }
    }
    if (!$rec || $fileParam === '') {
        http_response_code(404);
        exit('Image not found.');
    }
    if (($rec['status'] ?? '') !== 'published' && !$isAdmin) {
        http_response_code(403);
        exit('Unauthorized image access.');
    }

    $img = is_array($rec['image'] ?? null) ? $rec['image'] : null;
    if (!$img || ($img['stored_filename'] ?? '') !== $fileParam) {
        http_response_code(404);
        exit('Image record not found.');
    }

    $absPath = nd_upload_resolve_safe($img['relative_path'] ?? '');
    if ($absPath === null) {
        http_response_code(404);
        exit('Image file not found on disk.');
    }

    $mime = (string) ($img['mime_type'] ?? nd_detect_mime($absPath));
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        $mime = 'image/jpeg';
    }

    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . (string) filesize($absPath));
    header('Cache-Control: ' . ($isAdmin || ($rec['status'] ?? '') !== 'published' ? 'no-store, private' : 'public, max-age=600'));
    readfile($absPath);
    exit;
}

if ($type === 'faculty') {
    require_once dirname(__DIR__) . '/includes/faculty-functions.php';
    $fileParam = basename((string) ($_GET['file'] ?? ''));
    $rec = $id !== '' ? nd_faculty_find($id) : null;
    $fromFacSnapshot = false;
    if (!$rec && $id !== '' && function_exists('nd_content_read_module')) {
        $fMod = nd_content_read_module('faculty');
        foreach (($fMod['records'] ?? []) as $pubFac) {
            if (($pubFac['id'] ?? '') === $id) {
                $rec = [
                    'id' => $pubFac['id'],
                    'publication_status' => 'published',
                    'is_active' => true,
                    'deleted_at' => null,
                    'photo' => [
                        'stored_filename' => (string) ($pubFac['photo_stored_filename'] ?? ''),
                        'relative_path' => (string) ($pubFac['photo_relative_path'] ?? ''),
                    ],
                ];
                $fromFacSnapshot = true;
                break;
            }
        }
    }
    if (!$rec || $fileParam === '') {
        http_response_code(404);
        exit('Image not found.');
    }
    $isPublic = (($rec['publication_status'] ?? '') === 'published') && !empty($rec['is_active']) && empty($rec['deleted_at']);
    if (!$isPublic && !$isAdmin) {
        http_response_code(403);
        exit('Unauthorized image access.');
    }

    $photo = is_array($rec['photo'] ?? null) ? $rec['photo'] : null;
    if (!$photo || ($photo['stored_filename'] ?? '') !== $fileParam) {
        http_response_code(404);
        exit('Image record not found.');
    }

    $absPath = nd_upload_resolve_safe($photo['relative_path'] ?? '');
    if ($absPath === null) {
        http_response_code(404);
        exit('Image file not found on disk.');
    }

    $mime = (string) ($photo['mime_type'] ?? nd_detect_mime($absPath));
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        $mime = 'image/webp';
    }

    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . (string) filesize($absPath));
    header('Cache-Control: ' . ($isAdmin || !$isPublic ? 'no-store, private' : 'public, max-age=600'));
    readfile($absPath);
    exit;
}

http_response_code(400);
exit('Invalid media request.');
