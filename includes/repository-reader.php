<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Production-Safe BCA Repository Reader
 * Reads the latest atomically published data/bca/manifest.json + repository-v<N>.json.
 * Falls back cleanly to storage/syllabus.json when no published snapshot exists yet.
 */

require_once __DIR__ . '/storage-helper.php';
require_once __DIR__ . '/dynamic-content.php';

function nd_bca_repo_read_published(): array
{
    $semMap = nd_bca_semesters();
    $dir = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca';
    $manifestPath = $dir . DIRECTORY_SEPARATOR . 'manifest.json';

    if (is_file($manifestPath)) {
        $manifestRaw = @file_get_contents($manifestPath);
        $manifest = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
        if (is_array($manifest)) {
            $repoFile = (string) ($manifest['repository_file'] ?? '');
            // Strictly validate versioned filename to prevent path traversal
            if (preg_match('/^repository-v[0-9]+\.json$/', $repoFile)) {
                $repoPath = $dir . DIRECTORY_SEPARATOR . $repoFile;
                if (is_file($repoPath)) {
                    $repoRaw = @file_get_contents($repoPath);
                    $repo = is_string($repoRaw) ? json_decode($repoRaw, true) : null;
                    if (is_array($repo) && isset($repo['semesters']) && is_array($repo['semesters'])) {
                        $docsById = [];
                        $semestersOut = [];
                        foreach ($repo['semesters'] as $sem) {
                            if (!is_array($sem)) {
                                continue;
                            }
                            $sKey = (string) ($sem['key'] ?? '');
                            if ($sKey === '' || !isset($semMap[$sKey])) {
                                continue;
                            }
                            $docs = is_array($sem['documents'] ?? null) ? $sem['documents'] : [];
                            $cleanDocs = [];
                            foreach ($docs as $d) {
                                if (!is_array($d) || empty($d['id'])) {
                                    continue;
                                }
                                $docsById[(string) $d['id']] = $d;
                                $cleanDocs[] = $d;
                            }
                            $semestersOut[] = [
                                'key' => $sKey,
                                'name' => (string) ($sem['name'] ?? $semMap[$sKey]),
                                'count' => count($cleanDocs),
                                'documents' => $cleanDocs,
                            ];
                        }
                        if (!empty($semestersOut)) {
                            return [
                                'source' => 'published_snapshot',
                                'version' => (int) ($repo['version'] ?? $manifest['version'] ?? 0),
                                'updated_at' => (string) ($repo['updated_at'] ?? $manifest['updated_at'] ?? ''),
                                'content_hash' => (string) ($repo['content_hash'] ?? $manifest['content_hash'] ?? ''),
                                'poll_interval' => max(10, min(300, (int) ($manifest['poll_interval'] ?? 30))),
                                'semesters' => $semestersOut,
                                'docs_by_id' => $docsById,
                            ];
                        }
                    }
                }
            }
        }
    }

    // Fallback to local storage/syllabus.json (read-only) if snapshot is absent or invalid
    $allPublished = nd_get_published_bca_syllabus(null);
    $grouped = [];
    foreach ($semMap as $sk => $slbl) {
        $grouped[$sk] = [];
    }
    $docsById = [];
    foreach ($allPublished as $doc) {
        $sKey = (string) ($doc['semester'] ?? '');
        if (!isset($grouped[$sKey]) || empty($doc['id'])) {
            continue;
        }
        $normalized = [
            'id' => (string) $doc['id'],
            'semester' => $sKey,
            'period_label' => (string) ($doc['period_label'] ?? $semMap[$sKey]),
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
            'description' => !empty($doc['subject_description']) ? (string) $doc['subject_description'] : (string) ($doc['description'] ?? ''),
            'units' => is_array($doc['units'] ?? null) ? $doc['units'] : [],
            'learning_outcomes' => is_array($doc['learning_outcomes'] ?? null) ? $doc['learning_outcomes'] : [],
            'original_filename' => (string) ($doc['original_filename'] ?? 'syllabus.pdf'),
            'stored_filename' => (string) ($doc['stored_filename'] ?? ''),
            'relative_path' => (string) ($doc['relative_path'] ?? ''),
            'file_size' => (int) ($doc['file_size'] ?? 0),
            'file_size_label' => (string) ($doc['file_size_label'] ?? ''),
            'file_hash' => '',
            'page_start' => isset($doc['page_start']) ? (int) $doc['page_start'] : null,
            'page_end' => isset($doc['page_end']) ? (int) $doc['page_end'] : null,
            'updated_at' => (string) ($doc['updated_at'] ?? $doc['uploaded_at'] ?? ''),
        ];
        $grouped[$sKey][] = $normalized;
        $docsById[$normalized['id']] = $normalized;
    }

    $semestersOut = [];
    foreach ($semMap as $sk => $slbl) {
        $semestersOut[] = [
            'key' => $sk,
            'name' => $slbl,
            'count' => count($grouped[$sk]),
            'documents' => $grouped[$sk],
        ];
    }

    return [
        'source' => 'storage_fallback',
        'version' => 0,
        'updated_at' => '',
        'content_hash' => '',
        'poll_interval' => 30,
        'semesters' => $semestersOut,
        'docs_by_id' => $docsById,
    ];
}

function nd_bca_repo_has_published_manifest(): bool
{
    $dir = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca';
    $manifestPath = $dir . DIRECTORY_SEPARATOR . 'manifest.json';
    if (!is_file($manifestPath)) {
        return false;
    }
    $manifestRaw = @file_get_contents($manifestPath);
    $manifest = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
    if (!is_array($manifest)) {
        return false;
    }
    $repoFile = (string) ($manifest['repository_file'] ?? '');
    if (!preg_match('/^repository-v[0-9]+\.json$/', $repoFile)) {
        return false;
    }
    return is_file($dir . DIRECTORY_SEPARATOR . $repoFile);
}

function nd_bca_repo_find_published_doc(string $id): ?array
{
    $cleanId = trim($id);
    if ($cleanId === '') {
        return null;
    }
    $data = nd_bca_repo_read_published();
    return isset($data['docs_by_id'][$cleanId]) && is_array($data['docs_by_id'][$cleanId])
        ? $data['docs_by_id'][$cleanId]
        : null;
}
