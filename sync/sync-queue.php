<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Transactional Synchronization Queue & History Engine
 * Persists job queue, history ledger, and published state atomically in storage/*.json.
 */

require_once dirname(__DIR__) . '/includes/storage-helper.php';
require_once __DIR__ . '/sync-config.php';
require_once __DIR__ . '/sync-retry.php';

function nd_sync_uuid_v4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

function nd_sync_enqueue_job(
    string $operationType,
    string $recordId = '',
    string $moduleName = 'bca_repository',
    ?int $contentVersion = null
): array {
    $allowedOps = ['CREATE', 'UPDATE', 'DELETE', 'PUBLISH', 'UNPUBLISH', 'UPLOAD', 'REPLACE', 'REORDER', 'FULL_SYNC'];
    $op = strtoupper(trim($operationType));
    if (!in_array($op, $allowedOps, true)) {
        $op = 'UPDATE';
    }

    $cfg = nd_sync_config();
    $maxRetries = (int) ($cfg['retry_limit'] ?? 5);
    $now = gmdate('c');

    $stateSnap = nd_storage_read_json('sync_state.json');
    $floorVer = max((int) ($stateSnap['local_version'] ?? 0), (int) ($stateSnap['published_version'] ?? 0));

    $createdJob = null;
    $coalesced = false;

    $res = nd_storage_mutate('sync_queue.json', static function (array &$store) use (
        $op,
        $recordId,
        $moduleName,
        $contentVersion,
        $maxRetries,
        $now,
        $floorVer,
        &$createdJob,
        &$coalesced
    ): array {
        if (!isset($store['jobs']) || !is_array($store['jobs'])) {
            $store['jobs'] = [];
        }
        $nextId = max(1, (int) ($store['next_id'] ?? 1));
        $currentMaxVer = max((int) ($store['latest_version'] ?? 0), $floorVer);
        $targetVer = ($contentVersion !== null && $contentVersion > $currentMaxVer)
            ? $contentVersion
            : ($contentVersion !== null && $contentVersion > 0 ? max($contentVersion, $currentMaxVer) : ($currentMaxVer + 1));

        // Coalesce into an existing unlocked PENDING job for the same module to avoid duplicate uploads
        foreach ($store['jobs'] as &$existing) {
            if (!is_array($existing)) {
                continue;
            }
            if (($existing['module_name'] ?? '') === $moduleName && ($existing['status'] ?? '') === 'PENDING' && empty($existing['locked_at'])) {
                $existing['content_version'] = max((int) ($existing['content_version'] ?? 0), $targetVer);
                if (($existing['operation_type'] ?? '') !== 'FULL_SYNC') {
                    $existing['operation_type'] = $op;
                }
                if ($recordId !== '') {
                    $existing['record_id'] = $recordId;
                }
                $existing['updated_at'] = $now;
                $store['latest_version'] = max((int) ($store['latest_version'] ?? 0), (int) $existing['content_version']);
                $createdJob = $existing;
                $coalesced = true;
                return ['ok' => true];
            }
        }
        unset($existing);

        $job = [
            'id' => $nextId,
            'event_uuid' => nd_sync_uuid_v4(),
            'module_name' => $moduleName,
            'record_id' => mb_substr($recordId, 0, 100, 'UTF-8'),
            'operation_type' => $op,
            'content_version' => $targetVer,
            'status' => 'PENDING',
            'retry_count' => 0,
            'max_retries' => $maxRetries,
            'next_retry_at' => null,
            'locked_at' => null,
            'last_error' => '',
            'created_at' => $now,
            'updated_at' => $now,
            'completed_at' => null,
        ];

        $store['jobs'][] = $job;
        $store['next_id'] = $nextId + 1;
        $store['latest_version'] = max((int) ($store['latest_version'] ?? 0), $targetVer);

        // Trim completed history jobs older than newest 120 entries while keeping all active jobs
        if (count($store['jobs']) > 150) {
            $active = [];
            $done = [];
            foreach ($store['jobs'] as $j) {
                if (is_array($j) && in_array($j['status'] ?? '', ['PENDING', 'PROCESSING', 'RETRYING', 'FAILED'], true)) {
                    $active[] = $j;
                } else {
                    $done[] = $j;
                }
            }
            if (count($done) > 80) {
                $done = array_slice($done, -80);
            }
            $store['jobs'] = array_merge($done, $active);
        }

        $createdJob = $job;
        return ['ok' => true];
    });

    if (empty($res['ok']) || !is_array($createdJob)) {
        return ['ok' => false, 'error' => (string) ($res['error'] ?? 'Unable to enqueue sync event.')];
    }

    $localVer = (int) $createdJob['content_version'];
    nd_storage_mutate('sync_state.json', static function (array &$state) use ($localVer, $now): array {
        $state['local_version'] = max((int) ($state['local_version'] ?? 0), $localVer);
        if ((int) ($state['local_version'] ?? 0) > (int) ($state['published_version'] ?? 0)) {
            $state['last_status'] = 'PENDING';
            $state['last_message'] = 'Saved locally. Synchronization pending.';
        }
        $state['updated_at'] = $now;
        return ['ok' => true];
    });

    return [
        'ok' => true,
        'coalesced' => $coalesced,
        'job' => $createdJob,
    ];
}

function nd_sync_claim_next_job(): ?array
{
    nd_sync_recover_stale_jobs(300);
    $nowTs = time();
    $now = gmdate('c', $nowTs);
    $claimed = null;

    nd_storage_mutate('sync_queue.json', static function (array &$store) use ($nowTs, $now, &$claimed): array {
        $jobs = is_array($store['jobs'] ?? null) ? $store['jobs'] : [];
        $candidateIdx = null;
        $bestVer = -1;

        foreach ($jobs as $idx => $job) {
            if (!is_array($job)) {
                continue;
            }
            $st = (string) ($job['status'] ?? '');
            if ($st === 'PENDING') {
                $ver = (int) ($job['content_version'] ?? 0);
                if ($candidateIdx === null || $ver >= $bestVer) {
                    $candidateIdx = $idx;
                    $bestVer = $ver;
                }
            } elseif ($st === 'RETRYING') {
                $retryAt = (string) ($job['next_retry_at'] ?? '');
                $retryTs = $retryAt !== '' ? (strtotime($retryAt) ?: 0) : 0;
                if ($retryTs <= $nowTs) {
                    $ver = (int) ($job['content_version'] ?? 0);
                    if ($candidateIdx === null || $ver >= $bestVer) {
                        $candidateIdx = $idx;
                        $bestVer = $ver;
                    }
                }
            }
        }

        if ($candidateIdx === null) {
            return ['ok' => true];
        }

        $jobs[$candidateIdx]['status'] = 'PROCESSING';
        $jobs[$candidateIdx]['locked_at'] = $now;
        $jobs[$candidateIdx]['updated_at'] = $now;
        $store['jobs'] = $jobs;
        $claimed = $jobs[$candidateIdx];
        return ['ok' => true];
    });

    return $claimed;
}

function nd_sync_append_history(array $entry): void
{
    $now = gmdate('c');
    nd_storage_mutate('sync_history.json', static function (array &$hist) use ($entry, $now): array {
        $entries = is_array($hist['entries'] ?? null) ? $hist['entries'] : [];
        array_unshift($entries, array_merge([
            'id' => nd_generate_id('sh'),
            'created_at' => $now,
        ], $entry));
        if (count($entries) > 200) {
            $entries = array_slice($entries, 0, 200);
        }
        $hist['entries'] = $entries;
        return ['ok' => true];
    });
}

function nd_sync_complete_job(string $eventUuid, array $result): void
{
    $now = gmdate('c');
    $publishedVersion = (int) ($result['version'] ?? 0);
    $liveVerified = !empty($result['live_verified']);
    $jobSnapshot = null;

    nd_storage_mutate('sync_queue.json', static function (array &$store) use ($eventUuid, $publishedVersion, $now, &$jobSnapshot): array {
        $jobs = is_array($store['jobs'] ?? null) ? $store['jobs'] : [];
        foreach ($jobs as &$job) {
            if (!is_array($job)) {
                continue;
            }
            if (($job['event_uuid'] ?? '') === $eventUuid) {
                $job['status'] = 'SUCCESS';
                $job['locked_at'] = null;
                $job['next_retry_at'] = null;
                $job['last_error'] = '';
                $job['completed_at'] = $now;
                $job['updated_at'] = $now;
                if ($publishedVersion > 0) {
                    $job['content_version'] = max((int) ($job['content_version'] ?? 0), $publishedVersion);
                }
                $jobSnapshot = $job;
            } elseif (
                in_array($job['status'] ?? '', ['PENDING', 'RETRYING'], true)
                && $publishedVersion > 0
                && (int) ($job['content_version'] ?? 0) <= $publishedVersion
            ) {
                // Supersede older queued jobs covered by this newer atomic snapshot
                $job['status'] = 'SUCCESS';
                $job['locked_at'] = null;
                $job['next_retry_at'] = null;
                $job['last_error'] = '';
                $job['completed_at'] = $now;
                $job['updated_at'] = $now;
            }
        }
        unset($job);
        $store['jobs'] = $jobs;
        return ['ok' => true];
    });

    $statusText = $liveVerified ? 'SUCCESS' : 'UNVERIFIED';
    $message = (string) ($result['message'] ?? ($liveVerified ? 'Repository published successfully.' : 'Published files uploaded. Live verification pending.'));

    nd_storage_mutate('sync_state.json', static function (array &$state) use ($publishedVersion, $liveVerified, $result, $statusText, $message, $now): array {
        // Guard against older versions overwriting newer published state
        if ($publishedVersion >= (int) ($state['published_version'] ?? 0)) {
            $state['published_version'] = $publishedVersion;
            $state['local_version'] = max((int) ($state['local_version'] ?? 0), $publishedVersion);
            if (isset($result['remote_files']) && is_array($result['remote_files'])) {
                $state['remote_files'] = $result['remote_files'];
            }
        }
        $state['last_success_at'] = $now;
        $state['last_attempt_at'] = $now;
        $state['last_status'] = $statusText;
        $state['last_message'] = $message;
        $state['last_error'] = '';
        $state['live_verified'] = $liveVerified;
        $state['live_verify_note'] = (string) ($result['live_verify_note'] ?? '');
        if (!empty($result['last_uploaded_doc'])) {
            $state['last_uploaded_doc'] = (string) $result['last_uploaded_doc'];
        }
        $state['updated_at'] = $now;
        return ['ok' => true];
    });

    nd_sync_append_history([
        'event_uuid' => $eventUuid,
        'module_name' => (string) ($jobSnapshot['module_name'] ?? 'bca_repository'),
        'operation_type' => (string) ($jobSnapshot['operation_type'] ?? 'UPDATE'),
        'content_version' => $publishedVersion,
        'status' => 'SUCCESS',
        'files_uploaded' => (int) ($result['files_uploaded'] ?? 0),
        'files_skipped' => (int) ($result['files_skipped'] ?? 0),
        'files_deleted' => (int) ($result['files_deleted'] ?? 0),
        'live_verified' => $liveVerified,
        'message' => $message,
        'error_detail' => '',
    ]);
}

function nd_sync_fail_job(string $eventUuid, string $error, bool $retryable = true): array
{
    $nowTs = time();
    $now = gmdate('c', $nowTs);
    $safeError = nd_sync_redact_secrets($error);
    $finalStatus = 'FAILED';
    $nextRetryAt = null;
    $jobSnapshot = null;

    nd_storage_mutate('sync_queue.json', static function (array &$store) use (
        $eventUuid,
        $safeError,
        $retryable,
        $nowTs,
        $now,
        &$finalStatus,
        &$nextRetryAt,
        &$jobSnapshot
    ): array {
        $jobs = is_array($store['jobs'] ?? null) ? $store['jobs'] : [];
        foreach ($jobs as &$job) {
            if (!is_array($job) || ($job['event_uuid'] ?? '') !== $eventUuid) {
                continue;
            }
            $retryCount = ((int) ($job['retry_count'] ?? 0)) + 1;
            $maxRetries = max(1, (int) ($job['max_retries'] ?? 5));
            $job['retry_count'] = $retryCount;
            $job['locked_at'] = null;
            $job['last_error'] = mb_substr($safeError, 0, 500, 'UTF-8');
            $job['updated_at'] = $now;

            if ($retryable && $retryCount < $maxRetries) {
                $delay = nd_sync_backoff_seconds($retryCount);
                $finalStatus = 'RETRYING';
                $nextRetryAt = gmdate('c', $nowTs + $delay);
                $job['status'] = 'RETRYING';
                $job['next_retry_at'] = $nextRetryAt;
            } else {
                $finalStatus = 'FAILED';
                $nextRetryAt = null;
                $job['status'] = 'FAILED';
                $job['next_retry_at'] = null;
            }
            $jobSnapshot = $job;
            break;
        }
        unset($job);
        $store['jobs'] = $jobs;
        return ['ok' => true];
    });

    $msg = $finalStatus === 'RETRYING'
        ? 'Upload failed. Automatic retry scheduled.'
        : 'Synchronization failed. Manual attention or retry required.';

    nd_storage_mutate('sync_state.json', static function (array &$state) use ($finalStatus, $msg, $safeError, $now): array {
        $state['last_attempt_at'] = $now;
        $state['last_status'] = $finalStatus;
        $state['last_message'] = $msg;
        $state['last_error'] = mb_substr($safeError, 0, 500, 'UTF-8');
        $state['updated_at'] = $now;
        return ['ok' => true];
    });

    nd_sync_append_history([
        'event_uuid' => $eventUuid,
        'module_name' => (string) ($jobSnapshot['module_name'] ?? 'bca_repository'),
        'operation_type' => (string) ($jobSnapshot['operation_type'] ?? 'UPDATE'),
        'content_version' => (int) ($jobSnapshot['content_version'] ?? 0),
        'status' => $finalStatus,
        'files_uploaded' => 0,
        'files_skipped' => 0,
        'files_deleted' => 0,
        'live_verified' => false,
        'message' => $msg,
        'error_detail' => mb_substr($safeError, 0, 500, 'UTF-8'),
    ]);

    return [
        'status' => $finalStatus,
        'next_retry_at' => $nextRetryAt,
        'error' => $safeError,
        'message' => $msg,
    ];
}

function nd_sync_queue_counts(): array
{
    $store = nd_storage_read_json('sync_queue.json');
    $jobs = is_array($store['jobs'] ?? null) ? $store['jobs'] : [];

    $pending = 0;
    $processing = 0;
    $retrying = 0;
    $failed = 0;
    $nextRetryAt = null;

    foreach ($jobs as $job) {
        if (!is_array($job)) {
            continue;
        }
        $st = (string) ($job['status'] ?? '');
        if ($st === 'PENDING') {
            $pending++;
        } elseif ($st === 'PROCESSING') {
            $processing++;
        } elseif ($st === 'RETRYING') {
            $retrying++;
            $nr = (string) ($job['next_retry_at'] ?? '');
            if ($nr !== '' && ($nextRetryAt === null || strcmp($nr, $nextRetryAt) < 0)) {
                $nextRetryAt = $nr;
            }
        } elseif ($st === 'FAILED') {
            $failed++;
        }
    }

    return [
        'pending' => $pending,
        'processing' => $processing,
        'retrying' => $retrying,
        'failed' => $failed,
        'next_retry_at' => $nextRetryAt,
        'latest_version' => (int) ($store['latest_version'] ?? 0),
    ];
}

function nd_sync_get_history_entries(int $limit = 50): array
{
    $hist = nd_storage_read_json('sync_history.json');
    $entries = is_array($hist['entries'] ?? null) ? $hist['entries'] : [];
    return array_slice($entries, 0, max(1, min(200, $limit)));
}

function nd_sync_get_queue_jobs(int $limit = 50): array
{
    $store = nd_storage_read_json('sync_queue.json');
    $jobs = is_array($store['jobs'] ?? null) ? $store['jobs'] : [];
    usort($jobs, static function ($a, $b): int {
        return strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? ''));
    });
    return array_slice($jobs, 0, max(1, min(200, $limit)));
}
