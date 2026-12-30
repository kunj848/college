<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * CLI-Only Persistent / One-Shot Synchronization Worker
 * Supports: --once (default), --full, --daemon
 * Never executable via HTTP requests.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI execution only.');
}

@set_time_limit(0);

require_once dirname(__DIR__) . '/includes/env.php';
require_once __DIR__ . '/sync-service.php';
require_once __DIR__ . '/publisher.php';

$args = $argv ?? [];
$isFull = in_array('--full', $args, true);
$isDaemon = in_array('--daemon', $args, true);
$stopFlag = nd_storage_path('sync_worker.stop');

if (!$isDaemon) {
    $res = nd_sync_run_worker_once($isFull, 5);
    $whRetry = nd_sync_retry_pending_webhook();
    if (($whRetry['status'] ?? '') !== 'NONE') {
        $res['webhook_retry'] = $whRetry;
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    $status = (string) ($res['status'] ?? '');
    $ok = !empty($res['ok']) || in_array($status, ['IDLE', 'BUSY', 'DISABLED'], true);
    exit($ok ? 0 : 1);
}

// Daemon mode: runs cleanly until sync_worker.stop appears
if (@is_file($stopFlag)) {
    @unlink($stopFlag);
}

$pidFile = nd_storage_path('sync_worker.pid');
@file_put_contents($pidFile, (string) getmypid());
nd_sync_log('INFO', 'worker_start', 'Persistent sync worker daemon started.', ['pid' => (int) getmypid()]);

try {
    while (true) {
        if (@is_file($stopFlag)) {
            @unlink($stopFlag);
            nd_sync_log('INFO', 'worker_stop', 'Stop flag detected; exiting daemon cleanly.');
            break;
        }

        $cfg = nd_sync_config(true);
        if (!empty($cfg['enabled'])) {
            $counts = nd_sync_queue_counts();
            if ($counts['pending'] > 0 || $counts['retrying'] > 0) {
                nd_sync_run_worker_once(false, 5);
            }
            nd_sync_retry_pending_webhook();
        }

        $sleepSec = max(1, min(60, (int) ($cfg['worker_interval'] ?? 3)));
        sleep($sleepSec);
    }
} finally {
    if (@is_file($pidFile)) {
        @unlink($pidFile);
    }
}
exit(0);
