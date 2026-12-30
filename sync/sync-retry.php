<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Sync Retry Backoff, Stale Lock Recovery & Network Check
 */

require_once dirname(__DIR__) . '/includes/storage-helper.php';
require_once __DIR__ . '/sync-config.php';

function nd_sync_backoff_seconds(int $retryCount): int
{
    $schedule = [30, 60, 180, 600, 1800];
    $idx = max(0, min(count($schedule) - 1, $retryCount - 1));
    return $schedule[$idx];
}

function nd_sync_recover_stale_jobs(int $staleSeconds = 300): int
{
    $recovered = 0;
    $nowTs = time();

    nd_storage_mutate('sync_queue.json', static function (array &$store) use ($staleSeconds, $nowTs, &$recovered): array {
        $jobs = is_array($store['jobs'] ?? null) ? $store['jobs'] : [];
        $changed = false;
        foreach ($jobs as &$job) {
            if (!is_array($job) || ($job['status'] ?? '') !== 'PROCESSING') {
                continue;
            }
            $lockedAt = (string) ($job['locked_at'] ?? '');
            $lockedTs = $lockedAt !== '' ? (strtotime($lockedAt) ?: 0) : 0;
            if ($lockedTs === 0 || ($nowTs - $lockedTs) >= $staleSeconds) {
                $job['status'] = 'RETRYING';
                $job['locked_at'] = null;
                $job['next_retry_at'] = gmdate('c', $nowTs);
                $job['last_error'] = 'Recovered abandoned processing job after timeout.';
                $job['updated_at'] = gmdate('c', $nowTs);
                $recovered++;
                $changed = true;
            }
        }
        unset($job);
        if ($changed) {
            $store['jobs'] = $jobs;
        }
        return ['ok' => true];
    });

    return $recovered;
}

function nd_sync_requeue_failed_jobs(): array
{
    $requeued = 0;
    $now = gmdate('c');

    $res = nd_storage_mutate('sync_queue.json', static function (array &$store) use ($now, &$requeued): array {
        $jobs = is_array($store['jobs'] ?? null) ? $store['jobs'] : [];
        foreach ($jobs as &$job) {
            if (!is_array($job)) {
                continue;
            }
            $st = (string) ($job['status'] ?? '');
            if (in_array($st, ['FAILED', 'RETRYING'], true)) {
                $job['status'] = 'PENDING';
                $job['retry_count'] = 0;
                $job['next_retry_at'] = null;
                $job['locked_at'] = null;
                $job['updated_at'] = $now;
                $requeued++;
            }
        }
        unset($job);
        $store['jobs'] = $jobs;
        return ['ok' => true];
    });

    if (empty($res['ok'])) {
        return ['ok' => false, 'requeued' => 0, 'error' => (string) ($res['error'] ?? 'Failed to requeue jobs.')];
    }

    return ['ok' => true, 'requeued' => $requeued];
}

function nd_sync_dir_is_writable(string $dir): bool
{
    if ($dir === '' || !@is_dir($dir)) {
        return false;
    }
    $probe = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '.nd_probe_' . bin2hex(random_bytes(4));
    $written = @file_put_contents($probe, '1');
    if ($written === false) {
        return false;
    }
    @unlink($probe);
    return true;
}

function nd_sync_check_network(array $cfg): array
{
    $mode = (string) ($cfg['mode'] ?? 'ftps');
    if ($mode === 'local_staging') {
        $dir = (string) ($cfg['local_staging_dir'] ?? '');
        if ($dir === '') {
            return ['reachable' => false, 'status' => 'unconfigured', 'message' => 'SYNC_LOCAL_STAGING_DIR is not configured.'];
        }
        if (!@is_dir($dir)) {
            if (!@mkdir($dir, 0750, true)) {
                return ['reachable' => false, 'status' => 'unreachable', 'message' => 'Unable to create local staging directory.'];
            }
        }
        if (!nd_sync_dir_is_writable($dir)) {
            return ['reachable' => false, 'status' => 'unreachable', 'message' => 'Local staging directory is not writable.'];
        }
        return ['reachable' => true, 'status' => 'staging_ready', 'message' => 'Local staging target is ready.'];
    }

    $host = trim((string) ($cfg['host'] ?? ''));
    $port = (int) ($cfg['port'] ?? 21);
    if ($host === '') {
        return ['reachable' => false, 'status' => 'unconfigured', 'message' => 'SYNC_HOST is not configured.'];
    }

    // Check TCP reachability with short timeout
    $errno = 0;
    $errstr = '';
    $fp = @fsockopen($host, $port, $errno, $errstr, 5.0);
    if ($fp === false) {
        $cleanErr = nd_sync_redact_secrets(trim($errstr !== '' ? $errstr : 'Connection failed (code ' . $errno . ')'));
        return [
            'reachable' => false,
            'status' => 'offline',
            'message' => 'Remote host unreachable: ' . $cleanErr,
        ];
    }
    @fclose($fp);

    return ['reachable' => true, 'status' => 'online', 'message' => 'Remote server reachable on port ' . $port . '.'];
}
