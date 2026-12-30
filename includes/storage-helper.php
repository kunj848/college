<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Locked Atomic JSON Storage Engine
 * Handles syllabus.json, activities.json, admin.json, and rate_limits.json safely.
 */

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

if (!defined('ND_STORAGE_DIR')) {
    define('ND_STORAGE_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'storage');
}

function nd_storage_path(string $filename): string
{
    $safe = basename($filename);
    return ND_STORAGE_DIR . DIRECTORY_SEPARATOR . $safe;
}

function nd_storage_ensure_dir(): void
{
    if (!is_dir(ND_STORAGE_DIR)) {
        @mkdir(ND_STORAGE_DIR, 0750, true);
    }
}

function nd_generate_id(string $prefix = 'rec'): string
{
    $cleanPrefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'rec';
    return $cleanPrefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(5));
}

/**
 * Default payload structures when files do not exist yet.
 * Never overwrites existing files.
 */
function nd_storage_default_payload(string $filename): array
{
    $safe = basename($filename);
    $now = gmdate('c');
    if ($safe === 'admin.json') {
        return [
            'version' => 1,
            'username' => 'ND.NAKUM',
            'password_hash' => password_hash('nd nakum', PASSWORD_DEFAULT),
            'role' => 'Administrative',
            'must_change_password' => true,
            'created_at' => $now,
            'updated_at' => $now,
            'password_changed_at' => null,
        ];
    }
    if ($safe === 'rate_limits.json') {
        return ['version' => 1, 'buckets' => []];
    }
    if ($safe === 'trusted_devices.json') {
        return ['version' => 1, 'updated_at' => $now, 'devices' => []];
    }
    if ($safe === 'audit_logs.json') {
        return ['version' => 1, 'updated_at' => $now, 'logs' => []];
    }
    if ($safe === 'password_resets.json') {
        return ['version' => 1, 'updated_at' => $now, 'resets' => []];
    }
    if ($safe === 'sync_queue.json') {
        return [
            'version' => 1,
            'next_id' => 1,
            'latest_version' => 0,
            'updated_at' => $now,
            'jobs' => [],
        ];
    }
    if ($safe === 'sync_history.json') {
        return [
            'version' => 1,
            'updated_at' => $now,
            'entries' => [],
        ];
    }
    if ($safe === 'sync_state.json') {
        return [
            'version' => 1,
            'updated_at' => $now,
            'local_version' => 0,
            'published_version' => 0,
            'last_success_at' => null,
            'last_attempt_at' => null,
            'last_status' => 'IDLE',
            'last_message' => 'Not synchronized yet.',
            'last_error' => '',
            'last_uploaded_doc' => '',
            'live_verified' => false,
            'live_verify_note' => '',
            'remote_files' => [],
        ];
    }
    if ($safe === 'settings.json') {
        return [
            'version' => 1,
            'college_name' => 'N. D. Nakum Nursing & B.C.A. College',
            'software_name' => 'Nakum Admin Pro',
            'public_site_url' => '',
            'timezone' => 'Asia/Kolkata',
            'date_format' => 'd M Y',
            'academic_year_mode' => 'auto',
            'configured_academic_year' => '',
            'default_department' => 'all',
            'remember_me_days' => 30,
            'updated_at' => $now,
        ];
    }
    return ['version' => 1, 'updated_at' => $now, 'records' => []];
}

/**
 * Loads application settings with per-request caching.
 */
function nd_app_settings(bool $refresh = false): array
{
    static $cached = null;
    if ($cached !== null && !$refresh) {
        return $cached;
    }
    $defaults = nd_storage_default_payload('settings.json');
    $stored = nd_storage_read_json('settings.json');
    $cached = array_merge($defaults, is_array($stored) ? $stored : []);
    return $cached;
}

/**
 * Appends a scrubbed administrative or security event to storage/audit_logs.json (max 500 entries).
 * Never stores passwords, session tokens, CSRF tokens, or raw hashes.
 */
function nd_audit_log(string $action, string $module, string $recordLabel = '', array $meta = [], ?string $actorUser = null, ?string $actorRole = null): void
{
    $scrubbed = [];
    foreach ($meta as $k => $v) {
        $keyStr = strtolower((string) $k);
        if (preg_match('/pass|token|secret|csrf|hash|cookie|validator/i', $keyStr)) {
            continue;
        }
        if (is_scalar($v) || $v === null) {
            $scrubbed[(string) $k] = is_string($v) ? mb_substr($v, 0, 180, 'UTF-8') : $v;
        }
    }

    $sessionAuth = (isset($_SESSION) && is_array($_SESSION['nd_admin_auth'] ?? null)) ? $_SESSION['nd_admin_auth'] : [];
    $username = $actorUser !== null ? $actorUser : (string) ($sessionAuth['username'] ?? 'system');
    $role = $actorRole !== null ? $actorRole : (string) ($sessionAuth['role'] ?? 'System');
    $ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli') . '|nakum_audit');

    $entry = [
        'id' => nd_generate_id('log'),
        'timestamp' => gmdate('c'),
        'username' => mb_substr($username, 0, 80, 'UTF-8'),
        'role' => mb_substr($role, 0, 50, 'UTF-8'),
        'action' => mb_substr($action, 0, 60, 'UTF-8'),
        'module' => mb_substr($module, 0, 50, 'UTF-8'),
        'record' => mb_substr($recordLabel, 0, 160, 'UTF-8'),
        'status' => isset($scrubbed['status']) ? (string) $scrubbed['status'] : 'ok',
        'ip_hash' => substr($ipHash, 0, 16),
        'meta' => $scrubbed,
    ];

    nd_storage_mutate('audit_logs.json', static function (array &$store) use ($entry): array {
        $logs = is_array($store['logs'] ?? null) ? $store['logs'] : [];
        array_unshift($logs, $entry);
        if (count($logs) > 500) {
            $logs = array_slice($logs, 0, 500);
        }
        $store['logs'] = $logs;
        return ['ok' => true];
    });
}

/**
 * Computes total byte size of a directory recursively (safe if missing).
 */
function nd_storage_dir_bytes(string $dirPath): int
{
    if (!is_dir($dirPath)) {
        return 0;
    }
    $bytes = 0;
    try {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dirPath, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $fileInfo) {
            if ($fileInfo->isFile()) {
                $bytes += (int) $fileInfo->getSize();
            }
        }
    } catch (Throwable $e) {
        return $bytes;
    }
    return $bytes;
}

function nd_storage_write_atomic(string $path, array $data): bool
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        return false;
    }

    $dir = dirname($path);
    $tmp = $dir . DIRECTORY_SEPARATOR . '.' . basename($path) . '.tmp.' . bin2hex(random_bytes(6));
    $bytes = @file_put_contents($tmp, $json, LOCK_EX);
    if ($bytes === false) {
        @unlink($tmp);
        return false;
    }

    if (@rename($tmp, $path)) {
        return true;
    }

    // Fallback for Windows handles before giving up
    @unlink($path);
    if (@rename($tmp, $path)) {
        return true;
    }
    @unlink($tmp);
    return false;
}

/**
 * Safely reads a JSON file under shared lock; initializes only when file is truly missing.
 * If existing JSON is malformed, creates a corrupt backup before returning an error flag or safe empty state.
 */
function nd_storage_read_json(string $filename): array
{
    nd_storage_ensure_dir();
    $path = nd_storage_path($filename);

    if (!is_file($path)) {
        $default = nd_storage_default_payload($filename);
        nd_storage_write_atomic($path, $default);
        return $default;
    }

    $fp = @fopen($path, 'rb');
    if ($fp === false) {
        return nd_storage_default_payload($filename);
    }

    @flock($fp, LOCK_SH);
    $raw = stream_get_contents($fp);
    @flock($fp, LOCK_UN);
    @fclose($fp);

    if ($raw === false || trim($raw) === '') {
        // Preserve empty file only if admin/storage missing? Keep safe fallback without clobbering disk blindly
        return nd_storage_default_payload($filename);
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        // Snapshot malformed file so no data is silently destroyed
        $corruptBak = $path . '.corrupt.' . date('YmdHis') . '.bak';
        if (!is_file($corruptBak)) {
            @copy($path, $corruptBak);
        }
        return nd_storage_default_payload($filename);
    }

    return $decoded;
}

/**
 * Performs an exclusive-locked read-modify-write transaction on a JSON file.
 * Callback receives &$data (array) and may return ['ok' => bool, ...] or false to abort write.
 */
function nd_storage_mutate(string $filename, callable $mutator): array
{
    nd_storage_ensure_dir();
    $path = nd_storage_path($filename);
    $lockPath = $path . '.lock';

    $lockFp = @fopen($lockPath, 'c+b');
    if ($lockFp === false) {
        return ['ok' => false, 'error' => 'Unable to acquire storage lock.'];
    }

    if (!@flock($lockFp, LOCK_EX)) {
        @fclose($lockFp);
        return ['ok' => false, 'error' => 'Storage is currently busy. Please retry.'];
    }

    try {
        $data = null;
        if (!is_file($path)) {
            $data = nd_storage_default_payload($filename);
        } else {
            $raw = @file_get_contents($path);
            if ($raw === false || trim($raw) === '') {
                $data = nd_storage_default_payload($filename);
            } else {
                $decoded = json_decode($raw, true);
                if (!is_array($decoded)) {
                    $corruptBak = $path . '.corrupt.' . date('YmdHis') . '.bak';
                    @copy($path, $corruptBak);
                    return ['ok' => false, 'error' => 'Corrupt JSON detected; backup saved without overwriting existing file.'];
                }
                $data = $decoded;
            }
        }

        $result = $mutator($data);
        if (is_array($result) && empty($result['ok'])) {
            return $result;
        }
        if ($result === false) {
            return ['ok' => false, 'error' => 'Mutation cancelled.'];
        }

        $data['updated_at'] = gmdate('c');
        if (!nd_storage_write_atomic($path, $data)) {
            return ['ok' => false, 'error' => 'Failed to persist updated records cleanly.'];
        }

        return is_array($result) ? $result : ['ok' => true, 'data' => $data];
    } finally {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }
}

function nd_syllabus_records(?string $department = null, bool $publishedOnly = false): array
{
    $store = nd_storage_read_json('syllabus.json');
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];

    $filtered = array_filter($records, static function ($rec) use ($department, $publishedOnly): bool {
        if (!is_array($rec)) {
            return false;
        }
        if ($department !== null && ($rec['department'] ?? '') !== $department) {
            return false;
        }
        if ($publishedOnly && ($rec['status'] ?? '') !== 'published') {
            return false;
        }
        return true;
    });

    usort($filtered, static function (array $a, array $b): int {
        return strcmp((string) ($b['updated_at'] ?? $b['uploaded_at'] ?? ''), (string) ($a['updated_at'] ?? $a['uploaded_at'] ?? ''));
    });

    return array_values($filtered);
}

function nd_syllabus_find(string $id): ?array
{
    $records = nd_syllabus_records();
    foreach ($records as $rec) {
        if (($rec['id'] ?? '') === $id) {
            return $rec;
        }
    }
    return null;
}

/**
 * Checks for duplicate syllabus records using canonical course, period, session, subject code/title & specialization.
 */
function nd_syllabus_find_duplicate(
    string $courseId,
    string $periodKey,
    string $academicSession,
    string $subjectCode = '',
    string $subjectName = '',
    string $curriculumVersion = '',
    string $specialization = '',
    string $excludeId = ''
): ?array {
    $records = nd_syllabus_records();
    $normCode = strtoupper(preg_replace('/\s+/', ' ', trim($subjectCode)) ?? '');
    $normName = strtolower(preg_replace('/\s+/', ' ', trim($subjectName)) ?? '');
    $normSess = strtolower(trim($academicSession));
    $normVer = strtolower(trim($curriculumVersion));
    $normSpec = strtolower(trim($specialization));

    foreach ($records as $rec) {
        if ($excludeId !== '' && ($rec['id'] ?? '') === $excludeId) {
            continue;
        }
        $recCourse = strtolower((string) ($rec['course_id'] ?? $rec['course'] ?? ''));
        if ($recCourse !== strtolower($courseId)) {
            continue;
        }
        $recPeriod = (string) (($rec['department'] ?? '') === 'BCA'
            ? ($rec['semester'] ?? '')
            : ($rec['year_semester'] ?? ''));
        if ($recPeriod !== $periodKey) {
            continue;
        }
        if (strtolower(trim((string) ($rec['academic_year'] ?? ''))) !== $normSess) {
            continue;
        }
        if ($normSpec !== '' && strtolower(trim((string) ($rec['specialization'] ?? ''))) !== $normSpec) {
            continue;
        }
        if ($normVer !== '' && strtolower(trim((string) ($rec['curriculum_version'] ?? ''))) !== $normVer) {
            continue;
        }

        $recCode = strtoupper(preg_replace('/\s+/', ' ', trim((string) ($rec['subject_code'] ?? ''))) ?? '');
        $recName = strtolower(preg_replace('/\s+/', ' ', trim((string) ($rec['subject_name'] ?? $rec['syllabus_title'] ?? ''))) ?? '');

        if ($normCode !== '' && $recCode !== '' && $normCode === $recCode) {
            return $rec;
        }
        if ($normCode === '' && $normName !== '' && $recName === $normName) {
            return $rec;
        }
    }
    return null;
}

function nd_activity_records(?string $department = null, ?string $nursingCourse = null, bool $publishedOnly = false): array
{
    $store = nd_storage_read_json('activities.json');
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];

    $filtered = array_filter($records, static function ($rec) use ($department, $nursingCourse, $publishedOnly): bool {
        if (!is_array($rec)) {
            return false;
        }
        if ($publishedOnly && ($rec['status'] ?? '') !== 'published') {
            return false;
        }
        if ($department !== null && $department !== '' && $department !== 'all') {
            $recDept = (string) ($rec['department'] ?? '');
            if ($recDept !== $department && $recDept !== 'College-wide') {
                return false;
            }
        }
        if ($nursingCourse !== null && $nursingCourse !== '') {
            $recCourse = (string) ($rec['nursing_course'] ?? '');
            if ($recCourse !== $nursingCourse && $recCourse !== '') {
                return false;
            }
        }
        return true;
    });

    usort($filtered, static function (array $a, array $b): int {
        $dateCmp = strcmp((string) ($b['activity_date'] ?? ''), (string) ($a['activity_date'] ?? ''));
        if ($dateCmp !== 0) {
            return $dateCmp;
        }
        return strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? ''));
    });

    return array_values($filtered);
}

function nd_activity_find(string $id): ?array
{
    $store = nd_storage_read_json('activities.json');
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];
    foreach ($records as $rec) {
        if (is_array($rec) && ($rec['id'] ?? '') === $id) {
            return $rec;
        }
    }
    return null;
}

function nd_principal_records(bool $publishedOnly = false): array
{
    $store = nd_storage_read_json('principal.json');
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];

    $filtered = array_filter($records, static function ($rec) use ($publishedOnly): bool {
        if (!is_array($rec)) {
            return false;
        }
        if ($publishedOnly && ($rec['status'] ?? '') !== 'published') {
            return false;
        }
        return true;
    });

    usort($filtered, static function (array $a, array $b): int {
        $bothCmp = ((($b['department'] ?? '') === 'Nursing & B.C.A. (Both Wings)') ? 1 : 0)
                 - ((($a['department'] ?? '') === 'Nursing & B.C.A. (Both Wings)') ? 1 : 0);
        if ($bothCmp !== 0) {
            return $bothCmp;
        }
        return strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? ''));
    });

    return array_values($filtered);
}

function nd_principal_find(string $id): ?array
{
    $store = nd_storage_read_json('principal.json');
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];
    foreach ($records as $rec) {
        if (is_array($rec) && ($rec['id'] ?? '') === $id) {
            return $rec;
        }
    }
    return null;
}
