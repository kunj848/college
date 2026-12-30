<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * CLI Release Rollback Helper
 * Usage: php deployment/rollback.php [--version=N]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = realpath(dirname(__DIR__));
if ($root === false) {
    exit(1);
}
if (!defined('BASE_DIR')) {
    define('BASE_DIR', $root);
}

require_once $root . '/sync/publisher.php';

$target = null;
foreach (($argv ?? []) as $arg) {
    if (preg_match('/^--version=(\d+)$/', $arg, $m)) {
        $target = (int) $m[1];
    }
}

$res = nd_sync_rollback_release($target);
echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit(!empty($res['ok']) ? 0 : 1);
