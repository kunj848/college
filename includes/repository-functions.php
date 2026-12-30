<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Public BCA Repository Snapshot Builder & Writer
 * Exports ONLY publicly approved (published) BCA syllabus records into
 * versioned JSON snapshots (data/bca/repository-v<N>.json) + manifest.json.
 * Never exports credentials, password hashes, drafts, or local filesystem paths.
 */

require_once __DIR__ . '/storage-helper.php';
require_once __DIR__ . '/upload-helper.php';
require_once __DIR__ . '/dynamic-content.php';

function nd_bca_repo_dir(): string
{
    return BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca';
}

function nd_bca_repo_ensure_dir(): void
{
    $dir = nd_bca_repo_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

function nd_bca_next_version_number(): int
{
    $dir = nd_bca_repo_dir();
    $max = 0;

    $manifestPath = $dir . DIRECTORY_SEPARATOR . 'manifest.json';
    if (is_file($manifestPath)) {
        $m = json_decode((string) @file_get_contents($manifestPath), true);
        if (is_array($m) && isset($m['version'])) {
            $max = max($max, (int) $m['version']);
        }
    }

    if (function_exists('nd_storage_read_json')) {
        $q = nd_storage_read_json('sync_queue.json');
        $max = max($max, (int) ($q['latest_version'] ?? 0));
        $st = nd_storage_read_json('sync_state.json');
        $max = max($max, (int) ($st['local_version'] ?? 0), (int) ($st['published_version'] ?? 0));
    }

    return $max + 1;
}

/**
 * Sanitizes a syllabus PDF path strictly to uploads/syllabus/bca/<safe_filename>.
 */
function nd_bca_sanitize_pdf_rel_path(string $rawRel): string
{
    $norm = str_replace('\\', '/', trim($rawRel));
    $norm = ltrim($norm, '/');
    if ($norm === '' || strpos($norm, '..') !== false) {
        return '';
    }
    if (!preg_match('#^uploads/syllabus/bca/([A-Za-z0-9._\-]+\.pdf)$#i', $norm, $m)) {
        return '';
    }
    return 'uploads/syllabus/bca/' . $m[1];
}

/**
 * Builds the sanitized public BCA repository snapshot array from storage/syllabus.json.
 */
function nd_bca_build_public_snapshot(int $version = 0): array
{
    $semMap = nd_bca_semesters();
    $rawRecords = nd_syllabus_records('BCA', true);

    $grouped = [];
    foreach ($semMap as $semKey => $semLabel) {
        $grouped[$semKey] = [];
    }

    $referencedFiles = [];
    $totalDocs = 0;

    foreach ($rawRecords as $rec) {
        if (($rec['status'] ?? '') !== 'published') {
            continue;
        }
        $doc = nd_enrich_syllabus_record($rec);
        $semKey = trim((string) ($doc['semester'] ?? ''));
        if (!isset($grouped[$semKey])) {
            continue;
        }

        $safeRel = nd_bca_sanitize_pdf_rel_path((string) ($doc['relative_path'] ?? ''));
        $fileSha = '';
        $fileHashShort = '';
        $fileSize = (int) ($doc['file_size'] ?? 0);
        if ($safeRel !== '') {
            $abs = nd_upload_resolve_safe($safeRel);
            if ($abs !== null && is_file($abs)) {
                $fileSha = (string) @hash_file('sha256', $abs);
                $fileHashShort = substr($fileSha, 0, 8);
                $fileSize = (int) @filesize($abs);
                $referencedFiles[$safeRel] = [
                    'relative_path' => $safeRel,
                    'stored_filename' => basename($safeRel),
                    'local_path' => $abs,
                    'size' => $fileSize,
                    'sha256' => $fileSha,
                    'file_hash' => $fileHashShort,
                ];
            }
        }

        $unitsOut = [];
        foreach ((array) ($doc['units'] ?? []) as $u) {
            if (!is_array($u)) {
                continue;
            }
            $unitsOut[] = [
                'unit_number' => (string) ($u['unit_number'] ?? ''),
                'unit_title' => (string) ($u['unit_title'] ?? ''),
                'topics' => (string) ($u['topics'] ?? ''),
                'teaching_hours' => (string) ($u['teaching_hours'] ?? ''),
                'weightage' => (string) ($u['weightage'] ?? ''),
            ];
        }

        $outcomesOut = [];
        foreach ((array) ($doc['learning_outcomes'] ?? []) as $lo) {
            $loStr = trim((string) $lo);
            if ($loStr !== '') {
                $outcomesOut[] = $loStr;
            }
        }

        $subDesc = !empty($doc['subject_description'])
            ? (string) $doc['subject_description']
            : (string) ($doc['description'] ?? '');

        $grouped[$semKey][] = [
            'id' => (string) ($doc['id'] ?? ''),
            'semester' => $semKey,
            'period_label' => (string) ($doc['period_label'] ?? $semMap[$semKey]),
            'academic_year' => (string) ($doc['academic_year'] ?? ''),
            'authority_short' => (string) ($doc['authority_short'] ?? 'MKBU'),
            'syllabus_title' => (string) ($doc['syllabus_title'] ?? ''),
            'subject_name' => (string) ($doc['subject_name'] ?? ''),
            'subject_code' => (string) ($doc['subject_code'] ?? ''),
            'subject_category' => (string) ($doc['subject_category'] ?? ''),
            'delivery_mode' => (string) ($doc['delivery_mode'] ?? ''),
            'credits' => (string) ($doc['credits'] ?? ''),
            'total_marks' => (string) ($doc['total_marks'] ?? ''),
            'teaching_hours' => (string) ($doc['teaching_hours'] ?? ''),
            'description' => $subDesc,
            'units' => $unitsOut,
            'learning_outcomes' => $outcomesOut,
            'original_filename' => (string) ($doc['original_filename'] ?? 'syllabus.pdf'),
            'stored_filename' => $safeRel !== '' ? basename($safeRel) : '',
            'relative_path' => $safeRel,
            'file_size' => $fileSize,
            'file_size_label' => (string) ($doc['file_size_label'] ?? nd_format_bytes($fileSize)),
            'file_hash' => $fileHashShort,
            'page_start' => isset($doc['page_start']) ? (int) $doc['page_start'] : null,
            'page_end' => isset($doc['page_end']) ? (int) $doc['page_end'] : null,
            'updated_at' => (string) ($doc['updated_at'] ?? $doc['uploaded_at'] ?? ''),
        ];
        $totalDocs++;
    }

    $semestersList = [];
    foreach ($semMap as $semKey => $semLabel) {
        $semestersList[] = [
            'key' => $semKey,
            'name' => $semLabel,
            'count' => count($grouped[$semKey]),
            'documents' => $grouped[$semKey],
        ];
    }

    $canonicalJson = json_encode($semestersList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    $contentHash = substr(hash('sha256', (string) $canonicalJson), 0, 16);

    $snapshot = [
        'version' => $version,
        'updated_at' => date('c'),
        'department' => 'BCA',
        'total_documents' => $totalDocs,
        'content_hash' => $contentHash,
        'semesters' => $semestersList,
    ];

    return [
        'snapshot' => $snapshot,
        'referenced_files' => array_values($referencedFiles),
    ];
}

/**
 * Writes versioned data/bca/repository-v<N>.json and atomically swaps manifest.json.
 */
function nd_bca_write_local_snapshot(?int $forcedVersion = null, int $pollIntervalSec = 30): array
{
    nd_bca_repo_ensure_dir();
    $version = ($forcedVersion !== null && $forcedVersion > 0) ? $forcedVersion : nd_bca_next_version_number();
    $built = nd_bca_build_public_snapshot($version);
    $snapshot = $built['snapshot'];
    $repoFile = 'repository-v' . $version . '.json';
    $repoPath = nd_bca_repo_dir() . DIRECTORY_SEPARATOR . $repoFile;

    $repoJson = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($repoJson === false) {
        return ['ok' => false, 'error' => 'Unable to encode BCA repository snapshot JSON.'];
    }

    if (!nd_storage_write_atomic($repoPath, $snapshot)) {
        return ['ok' => false, 'error' => 'Unable to write versioned BCA repository snapshot file.'];
    }

    $manifest = [
        'version' => $version,
        'repository_file' => $repoFile,
        'updated_at' => (string) $snapshot['updated_at'],
        'department' => 'BCA',
        'total_documents' => (int) $snapshot['total_documents'],
        'content_hash' => (string) $snapshot['content_hash'],
        'poll_interval' => max(10, min(300, $pollIntervalSec)),
    ];

    $manifestPath = nd_bca_repo_dir() . DIRECTORY_SEPARATOR . 'manifest.json';
    if (!nd_storage_write_atomic($manifestPath, $manifest)) {
        return ['ok' => false, 'error' => 'Unable to update local manifest.json.'];
    }

    // Keep only the newest 5 local snapshot versions to avoid bloat
    $existing = glob(nd_bca_repo_dir() . DIRECTORY_SEPARATOR . 'repository-v*.json') ?: [];
    if (count($existing) > 5) {
        usort($existing, static function (string $a, string $b): int {
            preg_match('/repository-v(\d+)\.json$/', $a, $ma);
            preg_match('/repository-v(\d+)\.json$/', $b, $mb);
            return ((int) ($mb[1] ?? 0)) <=> ((int) ($ma[1] ?? 0));
        });
        foreach (array_slice($existing, 5) as $stale) {
            if (basename($stale) !== $repoFile) {
                @unlink($stale);
            }
        }
    }

    return [
        'ok' => true,
        'version' => $version,
        'repository_file' => $repoFile,
        'repository_path' => $repoPath,
        'manifest_path' => $manifestPath,
        'manifest' => $manifest,
        'snapshot' => $snapshot,
        'referenced_files' => $built['referenced_files'],
    ];
}
