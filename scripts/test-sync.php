<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Isolated End-to-End BCA Auto-Sync Verification Suite
 * Safely backs up existing storage files & data/bca/, runs simulated staging
 * tests (CRUD, PDF upload/replace/delete, visibility, offline recovery, auth
 * error redaction, interrupted upload rollback, rapid coalescing, Gujarati UTF-8,
 * localhost hygiene, security rejection), and ALWAYS restores original state.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = realpath(dirname(__DIR__));
if ($root === false) {
    fwrite(STDERR, "Project root not found.\n");
    exit(1);
}
define('BASE_DIR', $root);

// Create isolated temporary staging directory & protected test sync.env
$tempBase = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ndnakum_sync_test_' . bin2hex(random_bytes(5));
$stageDir = $tempBase . DIRECTORY_SEPARATOR . 'staging_htdocs';
$envFile  = $tempBase . DIRECTORY_SEPARATOR . 'sync.env';
@mkdir($stageDir, 0750, true);

$fakePassword = 'TEST_SECRET_DO_NOT_LEAK_' . bin2hex(random_bytes(4));

function write_test_env(string $envFile, bool $enabled, string $stageDir, string $fakePassword, string $mode = 'local_staging'): void
{
    $lines = [
        'SYNC_ENABLED=' . ($enabled ? 'true' : 'false'),
        'SYNC_MODE=' . $mode,
        'SYNC_HOST=ftpupload.net',
        'SYNC_PORT=21',
        'SYNC_USERNAME=test_user_if0',
        'SYNC_PASSWORD=' . $fakePassword,
        'SYNC_REMOTE_ROOT=/htdocs',
        'SYNC_PUBLIC_URL=https://ndnakumcollege.rf.gd',
        'SYNC_TIMEOUT=15',
        'SYNC_RETRY_LIMIT=3',
        'SYNC_POLL_INTERVAL=30',
        'SYNC_LOCAL_STAGING_DIR=' . $stageDir,
    ];
    file_put_contents($envFile, implode("\n", $lines) . "\n");
    putenv('NDNAKUM_SYNC_ENV_FILE=' . $envFile);
}

write_test_env($envFile, true, $stageDir, $fakePassword);

// Back up real local storage files before testing
$backupDir = $root . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'sync-test-backup-' . date('YmdHis');
@mkdir($backupDir, 0750, true);
$trackedStorageFiles = ['syllabus.json', 'sync_queue.json', 'sync_history.json', 'sync_state.json'];
$origExisted = [];
$origHashes = [];

foreach ($trackedStorageFiles as $sf) {
    $src = $root . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . $sf;
    if (is_file($src)) {
        $origExisted[$sf] = true;
        $origHashes[$sf] = hash_file('sha256', $src);
        copy($src, $backupDir . DIRECTORY_SEPARATOR . $sf);
    } else {
        $origExisted[$sf] = false;
    }
}

$origBcaDataFiles = [];
$bcaDataDir = $root . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca';
if (is_dir($bcaDataDir)) {
    foreach (glob($bcaDataDir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $jf) {
        $origBcaDataFiles[basename($jf)] = (string) file_get_contents($jf);
    }
}

$createdTestPdfs = [];

require_once $root . '/includes/config.php';
require_once $root . '/includes/repository-reader.php';
require_once $root . '/includes/repository-renderer.php';
require_once $root . '/sync/sync-service.php';

$origSyllabusSnapshot = nd_storage_read_json('syllabus.json');
$origNursingIds = [];
foreach (($origSyllabusSnapshot['records'] ?? []) as $r) {
    if (($r['department'] ?? '') === 'Nursing') {
        $origNursingIds[] = (string) ($r['id'] ?? '');
    }
}

$results = [];
function record_test(array &$results, string $id, string $name, bool $pass, string $detail = ''): void
{
    $results[] = ['id' => $id, 'name' => $name, 'status' => $pass ? 'PASS' : 'FAIL', 'detail' => $detail];
    echo sprintf("[%s] %s: %s%s\n", $pass ? 'PASS' : 'FAIL', $id, $name, $detail !== '' ? " — {$detail}" : '');
}

function make_temp_pdf(string $label, array &$createdTestPdfs): array
{
    $dir = BASE_DIR . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'syllabus' . DIRECTORY_SEPARATOR . 'bca';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $stored = 'syl_test_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.pdf';
    $abs = $dir . DIRECTORY_SEPARATOR . $stored;
    $content = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n% " . $label . "\n%%EOF\n";
    file_put_contents($abs, $content);
    $createdTestPdfs[] = $abs;
    return [
        'stored_filename' => $stored,
        'relative_path' => 'uploads/syllabus/bca/' . $stored,
        'abs_path' => $abs,
        'size' => filesize($abs),
        'sha256' => hash_file('sha256', $abs),
    ];
}

function remove_dir_recursive(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) {
        if ($item->isDir()) {
            @rmdir($item->getPathname());
        } else {
            @unlink($item->getPathname());
        }
    }
    @rmdir($dir);
}

try {
    // Clean queue/state/history for isolated test run
    nd_storage_write_atomic(nd_storage_path('sync_queue.json'), nd_storage_default_payload('sync_queue.json'));
    nd_storage_write_atomic(nd_storage_path('sync_history.json'), nd_storage_default_payload('sync_history.json'));
    nd_storage_write_atomic(nd_storage_path('sync_state.json'), nd_storage_default_payload('sync_state.json'));

    // TEST 01 & TEST 03 & TEST 16: Add BCA subject with PDF + Gujarati UTF-8 text
    $pdf1 = make_temp_pdf('BCA TEST DOC V1', $createdTestPdfs);
    $testId = 'syl_test_bca_001';
    $testRecord = [
        'id' => $testId,
        'uploaded_at' => gmdate('c'),
        'updated_at' => gmdate('c'),
        'revision' => 1,
        'department' => 'BCA',
        'course' => 'BCA',
        'course_id' => 'bca',
        'course_code' => 'BCA',
        'course_name' => 'Bachelor of Computer Applications',
        'course_display' => 'BCA',
        'duration' => '3 Years',
        'authority_type' => 'University',
        'authority_full' => 'Maharaja Krishnakumarsinhji Bhavnagar University',
        'authority_short' => 'MKBU',
        'authority_display' => 'Maharaja Krishnakumarsinhji Bhavnagar University (MKBU)',
        'semester' => 'sem-1',
        'year_semester' => '',
        'period_label' => 'Semester 1',
        'academic_year' => '2026-2027',
        'syllabus_title' => 'Programming in C — પ્રોગ્રામિંગ ઇન સી',
        'subject_name' => 'Programming in C',
        'subject_code' => 'BCA101',
        'description' => 'ગુજરાતી અને English UTF-8 syllabus verification note.',
        'status' => 'published',
        'original_filename' => 'c-programming-v1.pdf',
        'stored_filename' => $pdf1['stored_filename'],
        'relative_path' => $pdf1['relative_path'],
        'file_size' => $pdf1['size'],
        'file_size_label' => nd_format_bytes((int) $pdf1['size']),
    ];

    nd_storage_mutate('syllabus.json', static function (array &$s) use ($testRecord): array {
        $s['records'][] = $testRecord;
        return ['ok' => true];
    });
    nd_sync_enqueue_bca_event('UPLOAD', $testId);
    $run1 = nd_sync_run_worker_once(false, 5);
    $stagedManifestPath = $stageDir . '/data/bca/manifest.json';
    $stagedManifest = is_file($stagedManifestPath) ? json_decode((string) file_get_contents($stagedManifestPath), true) : null;
    $stagedRepo = (is_array($stagedManifest) && !empty($stagedManifest['repository_file']))
        ? json_decode((string) file_get_contents($stageDir . '/data/bca/' . $stagedManifest['repository_file']), true)
        : null;
    $stagedPdf1 = $stageDir . '/' . $pdf1['relative_path'];
    $foundTitle1 = '';
    foreach (($stagedRepo['semesters'][0]['documents'] ?? []) as $d) {
        if (($d['id'] ?? '') === $testId) {
            $foundTitle1 = (string) ($d['syllabus_title'] ?? '');
        }
    }

    record_test($results, 'TEST-01', 'Add BCA subject syncs to staged snapshot', !empty($run1['ok']) && $foundTitle1 !== '', 'v' . ($stagedManifest['version'] ?? 0));
    record_test($results, 'TEST-03', 'Upload PDF synced & SHA-256 verified', is_file($stagedPdf1) && hash_file('sha256', $stagedPdf1) === $pdf1['sha256']);
    record_test($results, 'TEST-16', 'Gujarati & English UTF-8 preserved', strpos($foundTitle1, 'પ્રોગ્રામિંગ') !== false && strpos($foundTitle1, 'Programming in C') !== false);

    // TEST 17: Verify zero localhost/XAMPP paths in published JSON & rendered HTML
    $repoRaw = (string) json_encode($stagedRepo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    ob_start();
    nd_render_bca_repository_inner(nd_bca_repo_read_published(), 'sem-1');
    $renderedHtml = (string) ob_get_clean();
    $cleanUrls = !preg_match('#localhost|127\.0\.0\.1|[CD]:\\\\xampp#i', $repoRaw . ' ' . $renderedHtml);
    record_test($results, 'TEST-17', 'Zero localhost/XAMPP paths in JSON & HTML', $cleanUrls);

    // TEST 02 & TEST 04: Update subject title & replace PDF
    $pdf2 = make_temp_pdf('BCA TEST DOC V2 REPLACED', $createdTestPdfs);
    $v1Version = (int) ($stagedManifest['version'] ?? 0);
    nd_storage_mutate('syllabus.json', static function (array &$s) use ($testId, $pdf2): array {
        foreach ($s['records'] as &$r) {
            if (($r['id'] ?? '') === $testId) {
                $r['syllabus_title'] = 'Programming in C (Updated v2)';
                $r['original_filename'] = 'c-programming-v2.pdf';
                $r['stored_filename'] = $pdf2['stored_filename'];
                $r['relative_path'] = $pdf2['relative_path'];
                $r['file_size'] = $pdf2['size'];
                $r['file_size_label'] = nd_format_bytes((int) $pdf2['size']);
                $r['updated_at'] = gmdate('c');
            }
        }
        return ['ok' => true];
    });
    nd_sync_enqueue_bca_event('REPLACE', $testId);
    $run2 = nd_sync_run_worker_once(false, 5);
    $stagedManifest2 = json_decode((string) file_get_contents($stagedManifestPath), true);
    $stagedRepo2 = json_decode((string) file_get_contents($stageDir . '/data/bca/' . $stagedManifest2['repository_file']), true);
    $foundTitle2 = (string) ($stagedRepo2['semesters'][0]['documents'][0]['syllabus_title'] ?? '');
    $stagedPdf2 = $stageDir . '/' . $pdf2['relative_path'];

    record_test($results, 'TEST-02', 'Update subject title reflects in new snapshot', !empty($run2['ok']) && $foundTitle2 === 'Programming in C (Updated v2)' && (int) $stagedManifest2['version'] > $v1Version);
    record_test($results, 'TEST-04', 'Replace PDF publishes new file & removes old PDF', is_file($stagedPdf2) && !is_file($stagedPdf1));

    // TEST 10: Simulated interrupted upload preserves previous working manifest & PDF
    $pdf3 = make_temp_pdf('BCA TEST DOC V3 INTERRUPTED', $createdTestPdfs);
    $verBeforeInterrupt = (int) $stagedManifest2['version'];
    nd_storage_mutate('syllabus.json', static function (array &$s) use ($testId, $pdf3): array {
        foreach ($s['records'] as &$r) {
            if (($r['id'] ?? '') === $testId) {
                $r['stored_filename'] = $pdf3['stored_filename'];
                $r['relative_path'] = $pdf3['relative_path'];
                $r['file_size'] = $pdf3['size'];
            }
        }
        return ['ok' => true];
    });
    nd_sync_enqueue_bca_event('REPLACE', $testId);
    $runInterrupt = nd_sync_run_worker_once(false, 5, ['interrupt_after_pdf' => true]);
    $manAfterInterrupt = json_decode((string) file_get_contents($stagedManifestPath), true);
    record_test($results, 'TEST-10', 'Interrupted upload keeps previous manifest live', empty($runInterrupt['ok']) && (int) $manAfterInterrupt['version'] === $verBeforeInterrupt && is_file($stagedPdf2));

    // TEST 06: Change visibility to draft -> disappears from public snapshot
    nd_storage_mutate('syllabus.json', static function (array &$s) use ($testId): array {
        foreach ($s['records'] as &$r) {
            if (($r['id'] ?? '') === $testId) {
                $r['status'] = 'draft';
            }
        }
        return ['ok' => true];
    });
    nd_sync_requeue_failed_jobs();
    nd_sync_enqueue_bca_event('UPDATE', $testId);
    $runDraft = nd_sync_run_worker_once(false, 5);
    $manDraft = json_decode((string) file_get_contents($stagedManifestPath), true);
    $repoDraft = json_decode((string) file_get_contents($stageDir . '/data/bca/' . $manDraft['repository_file']), true);
    $docStillPublic = false;
    foreach (($repoDraft['semesters'] ?? []) as $sem) {
        foreach (($sem['documents'] ?? []) as $d) {
            if (($d['id'] ?? '') === $testId) {
                $docStillPublic = true;
            }
        }
    }
    record_test($results, 'TEST-06', 'Unpublishing hides record & removes staged PDF', !empty($runDraft['ok']) && !$docStillPublic && !is_file($stagedPdf2));

    // TEST 07 & TEST 08: Disabled/offline save preserved & recovers on re-enable
    write_test_env($envFile, false, $stageDir, $fakePassword);
    nd_sync_config(true);
    nd_storage_mutate('syllabus.json', static function (array &$s) use ($testId): array {
        foreach ($s['records'] as &$r) {
            if (($r['id'] ?? '') === $testId) {
                $r['status'] = 'published';
            }
        }
        return ['ok' => true];
    });
    $enqOffline = nd_sync_enqueue_bca_event('UPDATE', $testId);
    $runOffline = nd_sync_run_worker_once(false, 5);
    $qOffline = nd_sync_queue_counts();
    record_test($results, 'TEST-07', 'Offline/disabled save preserved in queue', !empty($enqOffline['ok']) && empty($runOffline['ok']) && $qOffline['pending'] >= 1);

    write_test_env($envFile, true, $stageDir, $fakePassword);
    nd_sync_config(true);
    $runRecover = nd_sync_run_worker_once(false, 5);
    $qAfterRecover = nd_sync_queue_counts();
    record_test($results, 'TEST-08', 'Recovery flushes queued changes automatically', !empty($runRecover['ok']) && $qAfterRecover['pending'] === 0);

    // TEST 09: Simulated auth failure reports error & redacts password
    nd_sync_enqueue_bca_event('UPDATE', $testId);
    $runAuthFail = nd_sync_run_worker_once(false, 5, ['simulate_auth_failure' => true]);
    $statusAfterFail = nd_sync_get_status_summary();
    $noSecretLeak = (strpos(json_encode($runAuthFail) . json_encode($statusAfterFail), $fakePassword) === false);
    record_test($results, 'TEST-09', 'Auth failure reported cleanly with secret redacted', empty($runAuthFail['ok']) && $noSecretLeak && $statusAfterFail['last_error'] !== '');

    // TEST 11: Rapid consecutive CRUD operations coalesce cleanly
    nd_sync_requeue_failed_jobs();
    for ($i = 1; $i <= 5; $i++) {
        nd_sync_enqueue_bca_event('UPDATE', $testId);
    }
    $qRapid = nd_sync_queue_counts();
    $runRapid = nd_sync_run_worker_once(false, 5);
    $qRapidAfter = nd_sync_queue_counts();
    record_test($results, 'TEST-11', 'Rapid CRUD ops coalesce & sync without loss', $qRapid['pending'] === 1 && !empty($runRapid['ok']) && $qRapidAfter['pending'] === 0);

    // TEST 05: Delete test document removes it from public snapshot & staged PDFs
    nd_storage_mutate('syllabus.json', static function (array &$s) use ($testId): array {
        $s['records'] = array_values(array_filter($s['records'], static fn($r): bool => ($r['id'] ?? '') !== $testId));
        return ['ok' => true];
    });
    nd_sync_enqueue_bca_event('DELETE', $testId);
    $runDel = nd_sync_run_worker_once(false, 5);
    $manDel = json_decode((string) file_get_contents($stagedManifestPath), true);
    $repoDel = json_decode((string) file_get_contents($stageDir . '/data/bca/' . $manDel['repository_file']), true);
    $testDocStillPresent = false;
    foreach (($repoDel['semesters'] ?? []) as $sem) {
        foreach (($sem['documents'] ?? []) as $d) {
            if (($d['id'] ?? '') === $testId) {
                $testDocStillPresent = true;
            }
        }
    }
    record_test($results, 'TEST-05', 'Deleted doc removed from public snapshot & staging', !empty($runDel['ok']) && !$testDocStillPresent && !is_file($stageDir . '/' . $pdf3['relative_path']));

    // TEST 18: CLI guard on sync-worker.php & admin/sync-status.php requires auth
    $syncStatusSrc = (string) file_get_contents($root . '/admin/sync-status.php');
    $workerSrc = (string) file_get_contents($root . '/sync/sync-worker.php');
    $secOk = (strpos($syncStatusSrc, 'nd_require_admin_json') !== false)
        && (strpos($syncStatusSrc, 'nd_admin_verify_csrf') !== false)
        && (strpos($syncStatusSrc, 'nd_require_permission') !== false)
        && (strpos($workerSrc, "PHP_SAPI !== 'cli'") !== false);
    record_test($results, 'TEST-18', 'Auth, RBAC, CSRF & CLI-only guards verified', $secOk);

    // TEST 20: Existing Nursing records untouched
    $afterSyl = nd_storage_read_json('syllabus.json');
    $afterNursingIds = [];
    foreach (($afterSyl['records'] ?? []) as $r) {
        if (($r['department'] ?? '') === 'Nursing') {
            $afterNursingIds[] = (string) ($r['id'] ?? '');
        }
    }
    record_test($results, 'TEST-20', 'Existing Nursing records untouched', $origNursingIds === $afterNursingIds);
} finally {
    // Restore original storage files cleanly
    foreach ($trackedStorageFiles as $sf) {
        $dst = $root . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . $sf;
        $bak = $backupDir . DIRECTORY_SEPARATOR . $sf;
        if (!empty($origExisted[$sf]) && is_file($bak)) {
            copy($bak, $dst);
        } elseif (empty($origExisted[$sf]) && is_file($dst)) {
            @unlink($dst);
        }
    }

    // Restore original data/bca/*.json files
    foreach (glob($bcaDataDir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $jf) {
        $bn = basename($jf);
        if (!array_key_exists($bn, $origBcaDataFiles)) {
            @unlink($jf);
        }
    }
    foreach ($origBcaDataFiles as $bn => $content) {
        file_put_contents($bcaDataDir . DIRECTORY_SEPARATOR . $bn, $content);
    }

    // Remove temporary test PDFs & isolated staging directory
    foreach ($createdTestPdfs as $pdfPath) {
        if (is_file($pdfPath)) {
            @unlink($pdfPath);
        }
    }
    remove_dir_recursive($tempBase);
}

$failedCount = count(array_filter($results, static fn($t): bool => $t['status'] !== 'PASS'));
echo "\n--- SUMMARY ---\n";
echo "Total: " . count($results) . " | Passed: " . (count($results) - $failedCount) . " | Failed: {$failedCount}\n";
echo "Backup saved at: {$backupDir}\n";

exit($failedCount === 0 ? 0 : 1);
