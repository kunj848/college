<?php
declare(strict_types=1);

/**
 * Protected Principal's Desk Mutation Endpoint
 * Enforces session auth, CSRF verification, write permission, safe image upload & atomic JSON updates.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/sync/sync-service.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$isAjax = (stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);
$auth = $isAjax ? nd_require_admin_json() : nd_require_admin();

function nd_prin_respond(bool $ok, string $message, bool $isAjax, int $status = 200): void
{
    if ($isAjax) {
        nd_admin_json_exit($status, ['ok' => $ok, 'message' => $message]);
    }
    nd_admin_flash_set($ok ? 'success' : 'error', $message);
    header('Location: ' . nd_admin_url('principal-desk.php'));
    exit;
}

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_prin_respond(false, 'Security token expired. Please refresh and try again.', $isAjax, 403);
}

// Block Read-Only Viewer role from modifying Principal's Desk
$userRole = nd_normalize_role((string) ($auth['role'] ?? ''));
if ($userRole === 'Read-Only Viewer') {
    nd_prin_respond(false, 'Read-Only Viewer accounts cannot modify Principal\'s Desk.', $isAjax, 403);
}

$action = trim((string) ($_POST['action'] ?? ''));

if ($action === 'save_principal') {
    $editId = trim((string) ($_POST['id'] ?? ''));
    $name = trim((string) ($_POST['name'] ?? ''));
    $designation = trim((string) ($_POST['designation'] ?? ''));
    $experience = trim((string) ($_POST['experience'] ?? ''));
    $department = trim((string) ($_POST['department'] ?? ''));
    $qualification = trim((string) ($_POST['qualification'] ?? ''));
    $highlightQuote = trim((string) ($_POST['highlight_quote'] ?? ''));
    $salutation = trim((string) ($_POST['salutation'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    $signatureNote = trim((string) ($_POST['signature_note'] ?? ''));
    $status = ((string) ($_POST['status'] ?? 'published')) === 'draft' ? 'draft' : 'published';
    $removeImage = ((string) ($_POST['remove_image'] ?? '')) === '1';

    if ($name === '' || mb_strlen($name, 'UTF-8') > 140) {
        nd_prin_respond(false, 'Please enter the Principal\'s full name (max 140 characters).', $isAjax, 422);
    }
    if ($designation === '' || mb_strlen($designation, 'UTF-8') > 160) {
        nd_prin_respond(false, 'Please enter a valid designation (max 160 characters).', $isAjax, 422);
    }
    if ($experience === '' || mb_strlen($experience, 'UTF-8') > 120) {
        nd_prin_respond(false, 'Please enter experience details (max 120 characters).', $isAjax, 422);
    }
    if (!in_array($department, nd_principal_departments(), true)) {
        nd_prin_respond(false, 'Please select a valid department.', $isAjax, 422);
    }

    $uploadedImage = null;
    if (isset($_FILES['principal_image']) && ((int) ($_FILES['principal_image']['error'] ?? UPLOAD_ERR_NO_FILE)) !== UPLOAD_ERR_NO_FILE) {
        $up = nd_upload_principal_image($_FILES['principal_image']);
        if (empty($up['ok'])) {
            nd_prin_respond(false, (string) ($up['error'] ?? 'Portrait image upload failed.'), $isAjax, 422);
        }
        $uploadedImage = [
            'original_filename' => $up['original_filename'],
            'stored_filename' => $up['stored_filename'],
            'relative_path' => $up['relative_path'],
            'mime_type' => $up['mime_type'],
            'width' => $up['width'],
            'height' => $up['height'],
            'file_size' => $up['file_size'],
            'file_size_label' => $up['file_size_label'],
        ];
    }

    $oldRelPathToDelete = null;
    $notFound = false;
    $now = gmdate('c');

    $saved = nd_storage_mutate('principal.json', static function (array &$store) use (
        $editId, $name, $designation, $experience, $department, $qualification,
        $highlightQuote, $salutation, $message, $signatureNote, $status,
        $removeImage, $uploadedImage, $now, &$oldRelPathToDelete, &$notFound
    ): array {
        $records = is_array($store['records'] ?? null) ? $store['records'] : [];

        if ($editId !== '') {
            $found = false;
            foreach ($records as &$rec) {
                if (is_array($rec) && ($rec['id'] ?? '') === $editId) {
                    $found = true;
                    $existingImg = is_array($rec['image'] ?? null) ? $rec['image'] : null;
                    $finalImg = $existingImg;

                    if ($uploadedImage !== null) {
                        if ($existingImg && !empty($existingImg['relative_path'])) {
                            $oldRelPathToDelete = (string) $existingImg['relative_path'];
                        }
                        $finalImg = $uploadedImage;
                    } elseif ($removeImage) {
                        if ($existingImg && !empty($existingImg['relative_path'])) {
                            $oldRelPathToDelete = (string) $existingImg['relative_path'];
                        }
                        $finalImg = null;
                    }

                    $rec['name'] = $name;
                    $rec['designation'] = $designation;
                    $rec['experience'] = $experience;
                    $rec['department'] = $department;
                    $rec['qualification'] = $qualification;
                    $rec['highlight_quote'] = $highlightQuote;
                    $rec['salutation'] = $salutation;
                    $rec['message'] = $message;
                    $rec['signature_note'] = $signatureNote;
                    $rec['status'] = $status;
                    $rec['image'] = $finalImg;
                    $rec['updated_at'] = $now;
                    break;
                }
            }
            unset($rec);
            if (!$found) {
                $notFound = true;
                return ['ok' => false, 'error' => 'Principal profile not found.'];
            }
        } else {
            $records[] = [
                'id' => nd_generate_id('prin'),
                'name' => $name,
                'designation' => $designation,
                'experience' => $experience,
                'department' => $department,
                'qualification' => $qualification,
                'highlight_quote' => $highlightQuote,
                'salutation' => $salutation,
                'message' => $message,
                'signature_note' => $signatureNote,
                'status' => $status,
                'image' => $uploadedImage,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $store['records'] = array_values($records);
        $store['updated_at'] = $now;
        return ['ok' => true];
    });

    if (empty($saved['ok']) || $notFound) {
        if ($uploadedImage !== null) {
            nd_upload_delete_relative($uploadedImage['relative_path']);
        }
        nd_prin_respond(false, $notFound ? 'Principal profile not found.' : 'Unable to save Principal profile.', $isAjax, $notFound ? 404 : 500);
    }

    if ($oldRelPathToDelete !== null) {
        nd_upload_delete_relative($oldRelPathToDelete);
    }

    nd_audit_log(
        $editId !== '' ? 'principal_updated' : 'principal_created',
        'principal',
        $name,
        ['department' => $department, 'status' => $status]
    );
    $syncInfo = nd_sync_on_module_change('principal', $editId !== '' ? 'UPDATE' : 'CREATE', $editId, $name);
    nd_prin_respond(true, ($editId !== '' ? "Principal's Desk profile updated successfully." : "Principal's Desk profile added successfully.") . ' ' . ($syncInfo['message'] ?? ''), $isAjax);
}

if ($action === 'toggle_status') {
    $id = trim((string) ($_POST['id'] ?? ''));
    if ($id === '') {
        nd_prin_respond(false, 'Missing profile ID.', $isAjax, 422);
    }
    $newStatus = '';
    $targetName = '';
    $ok = nd_storage_mutate('principal.json', static function (array &$store) use ($id, &$newStatus, &$targetName): array {
        $records = is_array($store['records'] ?? null) ? $store['records'] : [];
        foreach ($records as &$rec) {
            if (is_array($rec) && ($rec['id'] ?? '') === $id) {
                $newStatus = (($rec['status'] ?? 'draft') === 'published') ? 'draft' : 'published';
                $targetName = (string) ($rec['name'] ?? '');
                $rec['status'] = $newStatus;
                $rec['updated_at'] = gmdate('c');
                break;
            }
        }
        unset($rec);
        $store['records'] = $records;
        $store['updated_at'] = gmdate('c');
        return $newStatus !== '' ? ['ok' => true] : ['ok' => false, 'error' => 'Profile not found.'];
    });
    if (empty($ok['ok']) || $newStatus === '') {
        nd_prin_respond(false, 'Profile not found or could not be updated.', $isAjax, 404);
    }
    nd_audit_log('principal_status_toggled', 'principal', $targetName, ['status' => $newStatus]);
    $syncInfo = nd_sync_on_module_change('principal', $newStatus === 'published' ? 'PUBLISH' : 'UNPUBLISH', $id, $targetName);
    nd_prin_respond(true, 'Profile status changed to ' . ucfirst($newStatus) . '. ' . ($syncInfo['message'] ?? ''), $isAjax);
}

if ($action === 'delete') {
    $id = trim((string) ($_POST['id'] ?? ''));
    if ($id === '') {
        nd_prin_respond(false, 'Missing profile ID.', $isAjax, 422);
    }
    $deleteRelPath = null;
    $deletedName = '';
    $ok = nd_storage_mutate('principal.json', static function (array &$store) use ($id, &$deleteRelPath, &$deletedName): array {
        $records = is_array($store['records'] ?? null) ? $store['records'] : [];
        $keep = [];
        foreach ($records as $rec) {
            if (is_array($rec) && ($rec['id'] ?? '') === $id) {
                $deletedName = (string) ($rec['name'] ?? '');
                if (is_array($rec['image'] ?? null) && !empty($rec['image']['relative_path'])) {
                    $deleteRelPath = (string) $rec['image']['relative_path'];
                }
                continue;
            }
            $keep[] = $rec;
        }
        $store['records'] = $keep;
        $store['updated_at'] = gmdate('c');
        return $deletedName !== '' ? ['ok' => true] : ['ok' => false, 'error' => 'Profile not found.'];
    });
    if (empty($ok['ok']) || $deletedName === '') {
        nd_prin_respond(false, 'Profile not found or could not be deleted.', $isAjax, 404);
    }
    if ($deleteRelPath !== null) {
        nd_upload_delete_relative($deleteRelPath);
    }
    nd_audit_log('principal_deleted', 'principal', $deletedName);
    $syncInfo = nd_sync_on_module_change('principal', 'DELETE', $id, $deletedName);
    nd_prin_respond(true, "Principal's Desk profile deleted. " . ($syncInfo['message'] ?? ''), $isAjax);
}

nd_prin_respond(false, 'Unsupported action requested.', $isAjax, 400);
