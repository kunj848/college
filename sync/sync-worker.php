<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — CLI-Only Background Synchronization Worker
 * Invoked by Windows Task Scheduler or detached popen() after BCA CRUD changes.
 * Strictly refuses HTTP requests.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI execution only.');
}

@set_time_limit(180);

require_once dirname(__DIR__) . '/includes/env.php';
require_once __DIR__ . '/sync-service.php';

$forceFull = in_array('--full', $argv ?? [], true);
$result = nd_sync_run_worker_once($forceFull, 5);

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;

$status = (string) ($result['status'] ?? '');
$ok = !empty($result['ok']) || in_array($status, ['IDLE', 'BUSY', 'DISABLED'], true);
exit($ok ? 0 : 1);
