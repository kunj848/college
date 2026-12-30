<?php
declare(strict_types=1);

/**
 * Protected College Activity & Multi-Photo Gallery Mutation Endpoint
 * Enforces session auth, CSRF verification, multi-image validation, cover/order updates & rollback.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/sync/sync-service.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$isAjax = (stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);
$auth = $isAjax ? nd_require_admin_json() : nd_require_admin();

$returnTo = 'activities.php';

function nd_act_respond(bool $ok, string $message, bool $isAjax, int $status = 200, string $querySuffix = ''): void
{
    if ($isAjax) {
        nd_admin_json_exit($status, ['ok' => $ok, 'message' => $message]);
    }
    nd_admin_flash_set($ok ? 'success' : 'error', $message);
    header('Location: ' . nd_admin_url('activities.php' . $querySuffix));
    exit;
}

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_act_respond(false, 'Security token expired. Please refresh and try again.', $isAjax, 403);
}

$action = trim((string) ($_POST['action'] ?? ''));
nd_require_permission('manage_activities', null, $isAjax, 'activities.php');

if ($action === 'save_activity') {
    $editId = trim((string) ($_POST['id'] ?? ''));
    $title = trim((string) ($_POST['title'] ?? ''));
    $department = trim((string) ($_POST['department'] ?? ''));
    $nursingCourse = trim((string) ($_POST['nursing_course'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));
    $activityDate = trim((string) ($_POST['activity_date'] ?? ''));
    $academicYear = trim((string) ($_POST['academic_year'] ?? ''));
    $location = trim((string) ($_POST['location'] ?? ''));
    if (mb_strlen($location, 'UTF-8') > 120) {
        $location = mb_substr($location, 0, 120, 'UTF-8');
    }
    $shortDesc = trim((string) ($_POST['short_description'] ?? ''));
    $detailDesc = trim((string) ($_POST['detailed_description'] ?? ''));
    $status = ((string) ($_POST['status'] ?? 'draft')) === 'published' ? 'published' : 'draft';

    if ($title === '' || mb_strlen($title, 'UTF-8') > 160) {
        nd_act_respond(false, 'Please provide an activity title (max 160 characters).', $isAjax, 422);
    }
    if (!in_array($department, nd_activity_departments(), true)) {
        nd_act_respond(false, 'Please select a valid department (BCA, Nursing, or College-wide).', $isAjax, 422);
    }
    nd_require_permission('manage_activities', $department, $isAjax, 'activities.php');
    if ($department === 'Nursing') {
        $validCourses = array_keys(nd_nursing_course_catalog());
        if ($nursingCourse !== '' && !in_array($nursingCourse, $validCourses, true)) {
            nd_act_respond(false, 'Invalid nursing course selected.', $isAjax, 422);
        }
    } else {
        $nursingCourse = '';
    }

    if (!in_array($category, nd_activity_categories(), true)) {
        nd_act_respond(false, 'Please select a valid activity category.', $isAjax, 422);
    }
    if ($activityDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $activityDate)) {
        nd_act_respond(false, 'Please provide a valid activity date.', $isAjax, 422);
    }
    $existingSavedYear = null;
    if ($editId !== '') {
        $existingActForYear = nd_activity_find($editId);
        if ($existingActForYear !== null) {
            $existingSavedYear = (string) ($existingActForYear['academic_year'] ?? '');
        }
    }
    $actYearCheck = nd_validate_academic_session($academicYear, $existingSavedYear);
    if (!$actYearCheck['ok']) {
        nd_act_respond(false, (string) ($actYearCheck['error'] ?? 'Please select a valid Academic Year.'), $isAjax, 422);
    }
    $academicYear = (string) $actYearCheck['academic_year'];
    if ($shortDesc === '' || mb_strlen($shortDesc, 'UTF-8') > 320) {
        nd_act_respond(false, 'Short description is required (max 320 characters).', $isAjax, 422);
    }
    if (mb_strlen($detailDesc, 'UTF-8') > 2400) {
        nd_act_respond(false, 'Detailed description must be 2400 characters or fewer.', $isAjax, 422);
    }

    // Optional multi-image upload processing with full rollback if any image fails
    $filesList = nd_normalize_files_array($_FILES['activity_images'] ?? null);
    $uploadedImages = [];
    foreach ($filesList as $fItem) {
        $up = nd_upload_activity_image($fItem);
        if (!$up['ok']) {
            foreach ($uploadedImages as $prev) {
                nd_upload_delete_relative($prev['relative_path']);
            }
            nd_act_respond(false, (string) ($up['error'] ?? 'Activity image upload failed.'), $isAjax, 422);
        }
        $uploadedImages[] = [
            'original_filename' => $up['original_filename'],
            'stored_filename' => $up['stored_filename'],
            'relative_path' => $up['relative_path'],
            'mime_type' => $up['mime_type'],
            'width' => $up['width'],
            'height' => $up['height'],
            'file_size' => $up['file_size'],
            'file_size_label' => $up['file_size_label'],
            'uploaded_at' => gmdate('c'),
        ];
    }

    if ($editId === '' && empty($uploadedImages)) {
        nd_act_respond(false, 'Please upload at least one activity photograph (JPG, PNG, or WebP).', $isAjax, 422);
    }

    $coverIndex = isset($_POST['cover_index']) ? (int) $_POST['cover_index'] : 0;
    $now = gmdate('c');

    $res = nd_storage_mutate('activities.json', static function (array &$store) use (
        $editId,
        $title,
        $department,
        $nursingCourse,
        $category,
        $activityDate,
        $academicYear,
        $location,
        $shortDesc,
        $detailDesc,
        $status,
        $uploadedImages,
        $coverIndex,
        $now
    ): array {
        if (!isset($store['records']) || !is_array($store['records'])) {
            $store['records'] = [];
        }

        if ($editId !== '') {
            $idx = null;
            foreach ($store['records'] as $i => $r) {
                if (($r['id'] ?? '') === $editId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) {
                return ['ok' => false, 'error' => 'Activity record not found.'];
            }
            $existing = $store['records'][$idx];
            $mergedImages = array_merge(is_array($existing['images'] ?? null) ? $existing['images'] : [], $uploadedImages);
            $coverFile = (string) ($existing['cover_image'] ?? '');
            if ($coverFile === '' && !empty($mergedImages)) {
                $coverFile = $mergedImages[0]['stored_filename'];
            }

            $store['records'][$idx] = array_merge($existing, [
                'title' => $title,
                'department' => $department,
                'nursing_course' => $nursingCourse,
                'category' => $category,
                'activity_date' => $activityDate,
                'academic_year' => $academicYear,
                'location' => $location,
                'short_description' => $shortDesc,
                'detailed_description' => $detailDesc,
                'images' => $mergedImages,
                'cover_image' => $coverFile,
                'status' => $status,
                'updated_at' => $now,
            ]);
            return ['ok' => true, 'mode' => 'updated', 'id' => $editId];
        }

        $safeCoverIdx = (isset($uploadedImages[$coverIndex])) ? $coverIndex : 0;
        $newId = nd_generate_id('act');
        $store['records'][] = [
            'id' => $newId,
            'title' => $title,
            'department' => $department,
            'nursing_course' => $nursingCourse,
            'category' => $category,
            'activity_date' => $activityDate,
            'academic_year' => $academicYear,
            'location' => $location,
            'short_description' => $shortDesc,
            'detailed_description' => $detailDesc,
            'images' => $uploadedImages,
            'cover_image' => $uploadedImages[$safeCoverIdx]['stored_filename'],
            'status' => $status,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        return ['ok' => true, 'mode' => 'created', 'id' => $newId];
    });

    if (!$res['ok']) {
        foreach ($uploadedImages as $uImg) {
            nd_upload_delete_relative($uImg['relative_path']);
        }
        nd_act_respond(false, (string) ($res['error'] ?? 'Failed to save activity.'), $isAjax, 500);
    }

    $msg = ($res['mode'] ?? '') === 'updated'
        ? 'Activity updated successfully.'
        : 'Activity created successfully.';
    nd_audit_log('activity_saved', 'activities', $title, ['mode' => (string) ($res['mode'] ?? ''), 'department' => $department]);
    $syncInfo = nd_sync_on_module_change('activities', ($res['mode'] ?? '') === 'updated' ? 'UPDATE' : 'CREATE', (string) ($res['id'] ?? ''), $title);
    nd_act_respond(true, $msg . ' ' . ($syncInfo['message'] ?? ''), $isAjax, 200, ($res['mode'] === 'updated' ? '?edit=' . rawurlencode((string) $res['id']) : ''));
}

if ($action === 'toggle_publish') {
    $id = trim((string) ($_POST['id'] ?? ''));
    $newStatus = '';
    $res = nd_storage_mutate('activities.json', static function (array &$store) use ($id, &$newStatus): array {
        foreach ($store['records'] as &$rec) {
            if (($rec['id'] ?? '') === $id) {
                $newStatus = (($rec['status'] ?? '') === 'published') ? 'draft' : 'published';
                $rec['status'] = $newStatus;
                $rec['updated_at'] = gmdate('c');
                return ['ok' => true];
            }
        }
        return ['ok' => false, 'error' => 'Activity record not found.'];
    });
    if (!$res['ok']) {
        nd_act_respond(false, (string) ($res['error'] ?? 'Failed to update activity status.'), $isAjax, 404);
    }
    $syncInfo = nd_sync_on_module_change('activities', $newStatus === 'published' ? 'PUBLISH' : 'UNPUBLISH', $id, $id);
    nd_act_respond(true, ($newStatus === 'published' ? 'Activity published successfully.' : 'Activity unpublished.') . ' ' . ($syncInfo['message'] ?? ''), $isAjax, 200);
}

if ($action === 'set_cover') {
    $id = trim((string) ($_POST['id'] ?? ''));
    $stored = basename(trim((string) ($_POST['stored_filename'] ?? '')));
    $res = nd_storage_mutate('activities.json', static function (array &$store) use ($id, $stored): array {
        foreach ($store['records'] as &$rec) {
            if (($rec['id'] ?? '') === $id) {
                foreach (($rec['images'] ?? []) as $img) {
                    if (($img['stored_filename'] ?? '') === $stored) {
                        $rec['cover_image'] = $stored;
                        $rec['updated_at'] = gmdate('c');
                        return ['ok' => true];
                    }
                }
                return ['ok' => false, 'error' => 'Selected cover image does not belong to this activity.'];
            }
        }
        return ['ok' => false, 'error' => 'Activity record not found.'];
    });
    if ($res['ok']) {
        nd_sync_on_module_change('activities', 'REORDER', $id, $stored);
    }
    nd_act_respond((bool) $res['ok'], $res['ok'] ? 'Cover image updated successfully.' : (string) ($res['error'] ?? 'Unable to set cover image.'), $isAjax, $res['ok'] ? 200 : 400, '?edit=' . rawurlencode($id));
}

if ($action === 'move_image') {
    $id = trim((string) ($_POST['id'] ?? ''));
    $stored = basename(trim((string) ($_POST['stored_filename'] ?? '')));
    $dir = ((string) ($_POST['direction'] ?? 'up')) === 'down' ? 1 : -1;

    $res = nd_storage_mutate('activities.json', static function (array &$store) use ($id, $stored, $dir): array {
        foreach ($store['records'] as &$rec) {
            if (($rec['id'] ?? '') === $id) {
                $imgs = is_array($rec['images'] ?? null) ? array_values($rec['images']) : [];
                $pos = null;
                foreach ($imgs as $idx => $img) {
                    if (($img['stored_filename'] ?? '') === $stored) {
                        $pos = $idx;
                        break;
                    }
                }
                if ($pos === null) {
                    return ['ok' => false, 'error' => 'Image not found in activity.'];
                }
                $swapPos = $pos + $dir;
                if (isset($imgs[$swapPos])) {
                    $tmp = $imgs[$swapPos];
                    $imgs[$swapPos] = $imgs[$pos];
                    $imgs[$pos] = $tmp;
                    $rec['images'] = $imgs;
                    $rec['updated_at'] = gmdate('c');
                }
                return ['ok' => true];
            }
        }
        return ['ok' => false, 'error' => 'Activity record not found.'];
    });
    if ($res['ok']) {
        nd_sync_on_module_change('activities', 'REORDER', $id, $stored);
    }
    nd_act_respond((bool) $res['ok'], $res['ok'] ? 'Image order updated.' : (string) ($res['error'] ?? 'Unable to reorder image.'), $isAjax, $res['ok'] ? 200 : 400, '?edit=' . rawurlencode($id));
}

if ($action === 'remove_image') {
    $id = trim((string) ($_POST['id'] ?? ''));
    $stored = basename(trim((string) ($_POST['stored_filename'] ?? '')));
    $removedRel = null;

    $res = nd_storage_mutate('activities.json', static function (array &$store) use ($id, $stored, &$removedRel): array {
        foreach ($store['records'] as &$rec) {
            if (($rec['id'] ?? '') === $id) {
                $imgs = is_array($rec['images'] ?? null) ? $rec['images'] : [];
                if (count($imgs) <= 1) {
                    return ['ok' => false, 'error' => 'At least one image must remain unless deleting the activity. Upload a replacement first.'];
                }
                $kept = [];
                foreach ($imgs as $img) {
                    if (($img['stored_filename'] ?? '') === $stored) {
                        $removedRel = (string) ($img['relative_path'] ?? '');
                        continue;
                    }
                    $kept[] = $img;
                }
                if ($removedRel === null) {
                    return ['ok' => false, 'error' => 'Image not found in activity.'];
                }
                $rec['images'] = array_values($kept);
                if (($rec['cover_image'] ?? '') === $stored && !empty($rec['images'])) {
                    $rec['cover_image'] = $rec['images'][0]['stored_filename'];
                }
                $rec['updated_at'] = gmdate('c');
                return ['ok' => true];
            }
        }
        return ['ok' => false, 'error' => 'Activity record not found.'];
    });

    if ($res['ok'] && $removedRel !== null && $removedRel !== '') {
        nd_upload_delete_relative($removedRel);
        nd_sync_on_module_change('activities', 'UPDATE', $id, $stored);
    }
    nd_act_respond((bool) $res['ok'], $res['ok'] ? 'Activity image removed successfully.' : (string) ($res['error'] ?? 'Unable to remove image.'), $isAjax, $res['ok'] ? 200 : 400, '?edit=' . rawurlencode($id));
}

if ($action === 'delete') {
    $id = trim((string) ($_POST['id'] ?? ''));
    $pathsToDelete = [];
    $res = nd_storage_mutate('activities.json', static function (array &$store) use ($id, &$pathsToDelete): array {
        $kept = [];
        $found = false;
        foreach ($store['records'] as $rec) {
            if (($rec['id'] ?? '') === $id) {
                $found = true;
                foreach (($rec['images'] ?? []) as $img) {
                    if (!empty($img['relative_path'])) {
                        $pathsToDelete[] = (string) $img['relative_path'];
                    }
                }
                continue;
            }
            $kept[] = $rec;
        }
        if (!$found) {
            return ['ok' => false, 'error' => 'Activity record not found.'];
        }
        $store['records'] = $kept;
        return ['ok' => true];
    });
    if ($res['ok']) {
        foreach ($pathsToDelete as $p) {
            nd_upload_delete_relative($p);
        }
        nd_audit_log('activity_deleted', 'activities', $id, ['status' => 'deleted']);
        nd_sync_on_module_change('activities', 'DELETE', $id, $id);
    }
    nd_act_respond((bool) $res['ok'], $res['ok'] ? 'Activity deleted permanently.' : (string) ($res['error'] ?? 'Unable to delete activity.'), $isAjax, $res['ok'] ? 200 : 404);
}

nd_act_respond(false, 'Unsupported activity action.', $isAjax, 400);
