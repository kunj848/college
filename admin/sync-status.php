<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Protected Admin BCA Synchronization Status & Action API
 * Requires authenticated admin session with BCA department permission.
 * All POST actions enforce CSRF verification and manage_syllabus (BCA) permission.
 * Never returns credentials or secret values.
 */

require_once __DIR__ . '/includes/auth.php';
require_once dirname(__DIR__) . '/sync/sync-service.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$auth = nd_require_admin_json();
nd_require_permission('view_department', 'BCA', true);

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'GET') {
    $limit = max(1, min(100, (int) ($_GET['limit'] ?? 10)));
    $summary = nd_sync_get_status_summary();
    $history = nd_sync_get_history($limit);
    $jobs = nd_sync_get_queue_jobs(20);

    nd_admin_json_exit(200, [
        'ok' => true,
        'summary' => $summary,
        'history' => $history,
        'jobs' => $jobs,
    ]);
}

if ($method !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

nd_require_permission('manage_syllabus', 'BCA', true);

$csrf = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!nd_admin_verify_csrf($csrf)) {
    nd_admin_json_exit(403, ['ok' => false, 'message' => 'Security verification failed (CSRF). Please refresh and try again.']);
}

$action = strtolower(trim((string) ($_POST['action'] ?? '')));

if ($action === 'sync_now') {
    $res = nd_sync_trigger_sync_now(false);
    nd_audit_log('bca_sync_now', 'sync', 'manual', ['status' => !empty($res['ok']) ? 'ok' : 'error']);
    nd_admin_json_exit(200, [
        'ok' => !empty($res['ok']),
        'message' => (string) ($res['message'] ?? 'Sync completed.'),
        'result' => $res,
        'summary' => nd_sync_get_status_summary(),
    ]);
}

if ($action === 'full_sync') {
    $res = nd_sync_trigger_sync_now(true);
    nd_audit_log('bca_full_sync', 'sync', 'manual_full', ['status' => !empty($res['ok']) ? 'ok' : 'error']);
    nd_admin_json_exit(200, [
        'ok' => !empty($res['ok']),
        'message' => (string) ($res['message'] ?? 'Full sync completed.'),
        'result' => $res,
        'summary' => nd_sync_get_status_summary(),
    ]);
}

if ($action === 'retry_failed') {
    $requeue = nd_sync_requeue_failed_jobs();
    $run = nd_sync_run_worker_once(false, 5);
    $requeuedCount = (int) ($requeue['requeued'] ?? 0);
    nd_audit_log('bca_sync_retry', 'sync', 'retry_failed', ['requeued' => $requeuedCount, 'status' => !empty($run['ok']) ? 'ok' : 'error']);
    $msg = $requeuedCount > 0
        ? ('Retried ' . $requeuedCount . ' failed job(s). ' . (string) ($run['message'] ?? ''))
        : (string) ($run['message'] ?? 'No failed jobs to retry.');
    nd_admin_json_exit(200, [
        'ok' => !empty($run['ok']),
        'message' => trim($msg),
        'requeued' => $requeuedCount,
        'result' => $run,
        'summary' => nd_sync_get_status_summary(),
    ]);
}

if ($action === 'test_connection') {
    $res = nd_sync_test_connection();
    nd_audit_log('bca_sync_test_conn', 'sync', 'connection_test', ['status' => !empty($res['ok']) ? 'ok' : 'error']);
    nd_admin_json_exit(200, [
        'ok' => !empty($res['ok']),
        'message' => (string) ($res['message'] ?? 'Connection test completed.'),
        'result' => $res,
        'summary' => nd_sync_get_status_summary(),
    ]);
}

if ($action === 'history') {
    $limit = max(1, min(200, (int) ($_POST['limit'] ?? 50)));
    nd_admin_json_exit(200, [
        'ok' => true,
        'history' => nd_sync_get_history($limit),
        'jobs' => nd_sync_get_queue_jobs(50),
        'summary' => nd_sync_get_status_summary(),
    ]);
}

if ($action === 'preview_migration') {
    $preview = nd_sync_preview_initial_migration();
    nd_admin_json_exit(200, [
        'ok' => !empty($preview['ok']),
        'preview' => $preview,
        'message' => (string) ($preview['message'] ?? 'Migration preview ready.'),
        'summary' => nd_sync_get_status_summary(),
    ]);
}

if ($action === 'sync_changed') {
    $res = nd_sync_publish_site_release(false);
    nd_audit_log('site_sync_changed', 'sync', 'changed_content', ['status' => !empty($res['ok']) ? 'ok' : 'error']);
    nd_admin_json_exit(200, [
        'ok' => !empty($res['ok']),
        'message' => (string) ($res['message'] ?? 'Sync completed.'),
        'result' => $res,
        'summary' => nd_sync_get_status_summary(),
    ]);
}

if ($action === 'validate_files') {
    $val = nd_sync_validate_all_files();
    nd_admin_json_exit(200, [
        'ok' => !empty($val['ok']),
        'message' => (string) ($val['message'] ?? 'Validation completed.'),
        'validation' => $val,
        'summary' => nd_sync_get_status_summary(),
    ]);
}

if ($action === 'preview_deployment') {
    $val = nd_sync_validate_all_files();
    $exp = nd_sync_export_release();
    nd_admin_json_exit(200, [
        'ok' => !empty($exp['ok']),
        'message' => !empty($exp['ok'])
            ? ('Preview ready: release v' . (int) ($exp['version'] ?? 0) . ' with ' . count($exp['referenced_files'] ?? []) . ' public asset(s).')
            : (string) ($exp['error'] ?? 'Preview failed.'),
        'preview' => [
            'local_version' => (int) ($exp['version'] ?? 0),
            'remote_version' => (int) (nd_sync_get_status_summary()['published_version'] ?? 0),
            'to_upload' => array_column($exp['referenced_files'] ?? [], 'stored_filename'),
            'unchanged' => [],
            'production_only_files' => [],
            'validation_errors' => $val['errors'] ?? [],
            'message' => 'Changed modules: ' . implode(', ', $exp['changed_modules'] ?? []),
        ],
        'summary' => nd_sync_get_status_summary(),
    ]);
}

if ($action === 'rollback_previous') {
    $rb = nd_sync_rollback_previous_release(null);
    nd_audit_log('site_rollback', 'sync', 'rollback_previous', ['status' => !empty($rb['ok']) ? 'ok' : 'error']);
    nd_admin_json_exit(200, [
        'ok' => !empty($rb['ok']),
        'message' => (string) ($rb['message'] ?? 'Rollback finished.'),
        'result' => $rb,
        'summary' => nd_sync_get_status_summary(),
    ]);
}

nd_admin_json_exit(400, ['ok' => false, 'message' => 'Unsupported synchronization action.']);
