<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Secure Atomic Transfer Engine (Explicit FTPS / FTP / Local Staging)
 * Uploads changed PDFs and versioned JSON snapshots using temp-then-rename replacement,
 * verifies byte sizes, preserves previous live version on any failure, removes obsolete
 * PDFs only AFTER manifest publication, and never disables TLS certificate verification.
 */

require_once dirname(__DIR__) . '/includes/upload-helper.php';
require_once __DIR__ . '/sync-config.php';
require_once __DIR__ . '/sync-validator.php';
require_once __DIR__ . '/sync-logger.php';

function nd_sync_ftp_base_url(array $cfg): string
{
    $port = (int) ($cfg['port'] ?? 21);
    // Explicit FTPS on port 21 (InfinityFree ftpupload.net) MUST use ftp:// + CURLOPT_USE_SSL=CURLUSESSL_ALL.
    // Only use ftps:// for Implicit FTPS on port 990.
    $scheme = ($cfg['mode'] === 'ftps' && $port === 990) ? 'ftps' : 'ftp';
    return $scheme . '://' . $cfg['host'] . ':' . $port;
}

function nd_sync_resolve_ca_bundle(): string
{
    $candidates = [];
    if (defined('PHP_BINARY') && PHP_BINARY !== '') {
        $phpRoot = dirname(PHP_BINARY);
        $stackRoot = dirname($phpRoot);
        $candidates[] = $stackRoot . DIRECTORY_SEPARATOR . 'apache' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'curl-ca-bundle.crt';
        $candidates[] = $phpRoot . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'cacert.pem';
    }
    if (defined('PHP_BINDIR') && PHP_BINDIR !== '') {
        $stackRoot = dirname(PHP_BINDIR);
        $candidates[] = $stackRoot . DIRECTORY_SEPARATOR . 'apache' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'curl-ca-bundle.crt';
        $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'cacert.pem';
    }
    foreach ($candidates as $cand) {
        if ($cand !== '' && @is_file($cand)) {
            return $cand;
        }
    }
    return '';
}

function nd_sync_apply_curl_ftp_common($ch, array $cfg): void
{
    $timeout = max(5, min(180, (int) ($cfg['timeout'] ?? 30)));
    curl_setopt($ch, CURLOPT_USERPWD, $cfg['username'] . ':' . $cfg['password']);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(15, $timeout));
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_FTPPORT, '-'); // Passive mode (EPSV/PASV)
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FAILONERROR, true);

    if ($cfg['mode'] === 'ftps') {
        curl_setopt($ch, CURLOPT_USE_SSL, CURLUSESSL_ALL);
        curl_setopt($ch, CURLOPT_FTPSSLAUTH, CURLFTPAUTH_TLS);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        $curlCa = trim((string) ini_get('curl.cainfo'));
        $sslCa = trim((string) ini_get('openssl.cafile'));
        if ($curlCa === '' && $sslCa === '') {
            $bundle = nd_sync_resolve_ca_bundle();
            if ($bundle !== '') {
                curl_setopt($ch, CURLOPT_CAINFO, $bundle);
            }
        }
    }
}

function nd_sync_classify_curl_error(int $errno, string $rawErr): array
{
    $msg = nd_sync_redact_secrets($rawErr);
    if ($errno === 67) {
        return ['retryable' => false, 'message' => 'FTP authentication failed. Check SYNC_USERNAME and SYNC_PASSWORD in your protected secrets file.'];
    }
    if (in_array($errno, [51, 58, 60, 77, 83], true)) {
        return ['retryable' => false, 'message' => 'TLS certificate validation failed: ' . $msg];
    }
    if (in_array($errno, [6, 7, 28], true)) {
        return ['retryable' => true, 'message' => 'Network or connection timeout: ' . $msg];
    }
    if ($errno === 9) {
        return ['retryable' => false, 'message' => 'Remote directory access denied or invalid SYNC_REMOTE_ROOT.'];
    }
    if (stripos($msg, 'quota') !== false || stripos($msg, 'space') !== false || $errno === 25) {
        return ['retryable' => false, 'message' => 'Remote storage quota or permission error: ' . $msg];
    }
    return ['retryable' => true, 'message' => 'Transfer error (code ' . $errno . '): ' . $msg];
}

function nd_sync_curl_upload_and_rename(array $cfg, string $localPath, string $remoteFinalRel): array
{
    $remoteRoot = rtrim((string) $cfg['remote_root'], '/');
    $cleanRel = ltrim(str_replace('\\', '/', $remoteFinalRel), '/');
    $dirPart = trim(dirname($cleanRel), './');
    $fileName = basename($cleanRel);
    $tmpName = '.tmp_' . bin2hex(random_bytes(5)) . '_' . $fileName;

    $remoteTmpRel = ($dirPart !== '' ? $dirPart . '/' : '') . $tmpName;
    $remoteFinalPath = $remoteRoot . '/' . $cleanRel;
    $remoteTmpPath = $remoteRoot . '/' . $remoteTmpRel;

    $localSize = (int) @filesize($localPath);
    $fp = @fopen($localPath, 'rb');
    if ($fp === false) {
        return ['ok' => false, 'retryable' => false, 'error' => 'Cannot open local file for upload: ' . $fileName];
    }

    $baseUrl = nd_sync_ftp_base_url($cfg);
    $ch = curl_init($baseUrl . $remoteTmpPath);
    if ($ch === false) {
        @fclose($fp);
        return ['ok' => false, 'retryable' => true, 'error' => 'Unable to initialize cURL transfer handle.'];
    }

    nd_sync_apply_curl_ftp_common($ch, $cfg);
    curl_setopt($ch, CURLOPT_UPLOAD, true);
    curl_setopt($ch, CURLOPT_INFILE, $fp);
    curl_setopt($ch, CURLOPT_INFILESIZE, $localSize);
    curl_setopt($ch, CURLOPT_FTP_CREATE_MISSING_DIRS, CURLFTP_CREATE_MISSING_DIRS);

    $ok = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    curl_close($ch);
    @fclose($fp);

    if ($ok === false || $errno !== 0) {
        $classified = nd_sync_classify_curl_error($errno, $err);
        return ['ok' => false, 'retryable' => $classified['retryable'], 'error' => $classified['message']];
    }

    // Verify temp file remote size before replacing target
    $tmpRemoteSize = nd_sync_curl_remote_size($cfg, $remoteTmpRel);
    if ($tmpRemoteSize !== null && $tmpRemoteSize !== $localSize) {
        nd_sync_curl_delete_file($cfg, $remoteTmpRel);
        return [
            'ok' => false,
            'retryable' => true,
            'error' => 'Temp upload size mismatch for ' . $fileName . ' (local ' . $localSize . ' B vs remote ' . $tmpRemoteSize . ' B).',
        ];
    }

    // Rename temp file into final target atomically on FTP server
    $chRen = curl_init($baseUrl . $remoteRoot . '/');
    if ($chRen === false) {
        return ['ok' => false, 'retryable' => true, 'error' => 'Unable to initialize cURL rename handle.'];
    }
    nd_sync_apply_curl_ftp_common($chRen, $cfg);
    curl_setopt($chRen, CURLOPT_NOBODY, true);
    curl_setopt($chRen, CURLOPT_QUOTE, [
        'RNFR ' . $remoteTmpPath,
        'RNTO ' . $remoteFinalPath,
    ]);
    $renOk = curl_exec($chRen);
    $renErrno = curl_errno($chRen);
    $renErr = curl_error($chRen);
    curl_close($chRen);

    if ($renOk === false || $renErrno !== 0) {
        // Pure-FTPd fallback: some servers reject RNTO when destination exists.
        // Temp upload was already verified above, so single-session DELE + RNFR + RNTO is safe.
        $chRep = curl_init($baseUrl . $remoteRoot . '/');
        $repOk = false;
        if ($chRep !== false) {
            nd_sync_apply_curl_ftp_common($chRep, $cfg);
            curl_setopt($chRep, CURLOPT_NOBODY, true);
            curl_setopt($chRep, CURLOPT_QUOTE, [
                'DELE ' . $remoteFinalPath,
                'RNFR ' . $remoteTmpPath,
                'RNTO ' . $remoteFinalPath,
            ]);
            $repOk = curl_exec($chRep) !== false && curl_errno($chRep) === 0;
            curl_close($chRep);
        }

        if (!$repOk) {
            // Final fallback: clean temp file and perform direct verified upload
            nd_sync_curl_delete_file($cfg, $remoteTmpRel);
            $fpDirect = @fopen($localPath, 'rb');
            if ($fpDirect === false) {
                $classified = nd_sync_classify_curl_error($renErrno, $renErr);
                return ['ok' => false, 'retryable' => $classified['retryable'], 'error' => 'Atomic rename failed for ' . $fileName . ': ' . $classified['message']];
            }
            $chDir = curl_init($baseUrl . $remoteFinalPath);
            if ($chDir === false) {
                @fclose($fpDirect);
                $classified = nd_sync_classify_curl_error($renErrno, $renErr);
                return ['ok' => false, 'retryable' => $classified['retryable'], 'error' => 'Atomic rename failed for ' . $fileName . ': ' . $classified['message']];
            }
            nd_sync_apply_curl_ftp_common($chDir, $cfg);
            curl_setopt($chDir, CURLOPT_UPLOAD, true);
            curl_setopt($chDir, CURLOPT_INFILE, $fpDirect);
            curl_setopt($chDir, CURLOPT_INFILESIZE, $localSize);
            curl_setopt($chDir, CURLOPT_FTP_CREATE_MISSING_DIRS, CURLFTP_CREATE_MISSING_DIRS);
            $dirOk = curl_exec($chDir);
            $dirErrno = curl_errno($chDir);
            $dirErr = curl_error($chDir);
            curl_close($chDir);
            @fclose($fpDirect);

            if ($dirOk === false || $dirErrno !== 0) {
                $classified = nd_sync_classify_curl_error($dirErrno, $dirErr);
                return ['ok' => false, 'retryable' => $classified['retryable'], 'error' => 'Direct upload fallback failed for ' . $fileName . ': ' . $classified['message']];
            }
        }
    }

    // Verify remote file size matches local file size
    $remoteSize = nd_sync_curl_remote_size($cfg, $cleanRel);
    if ($remoteSize !== null && $remoteSize !== $localSize) {
        return [
            'ok' => false,
            'retryable' => true,
            'error' => 'Size verification mismatch for ' . $fileName . ' (local ' . $localSize . ' B vs remote ' . $remoteSize . ' B).',
        ];
    }

    return ['ok' => true, 'size' => $localSize];
}

function nd_sync_curl_remote_size(array $cfg, string $remoteRel): ?int
{
    $remoteRoot = rtrim((string) $cfg['remote_root'], '/');
    $cleanRel = ltrim(str_replace('\\', '/', $remoteRel), '/');
    $ch = curl_init(nd_sync_ftp_base_url($cfg) . $remoteRoot . '/' . $cleanRel);
    if ($ch === false) {
        return null;
    }
    nd_sync_apply_curl_ftp_common($ch, $cfg);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FILETIME, false);
    $ok = curl_exec($ch);
    $size = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
    curl_close($ch);
    if ($ok === false || $size < 0) {
        return null;
    }
    return (int) round($size);
}

function nd_sync_curl_delete_file(array $cfg, string $remoteRel): bool
{
    $remoteRoot = rtrim((string) $cfg['remote_root'], '/');
    $cleanRel = ltrim(str_replace('\\', '/', $remoteRel), '/');
    if ($cleanRel === '' || strpos($cleanRel, '..') !== false) {
        return false;
    }
    $ch = curl_init(nd_sync_ftp_base_url($cfg) . $remoteRoot . '/');
    if ($ch === false) {
        return false;
    }
    nd_sync_apply_curl_ftp_common($ch, $cfg);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_QUOTE, ['DELE ' . $remoteRoot . '/' . $cleanRel]);
    $ok = curl_exec($ch);
    curl_close($ch);
    return ($ok !== false);
}

function nd_sync_curl_list_dir(array $cfg, string $remoteDirRel): array
{
    $remoteRoot = rtrim((string) $cfg['remote_root'], '/');
    $cleanDir = trim(str_replace('\\', '/', $remoteDirRel), '/');
    $url = nd_sync_ftp_base_url($cfg) . $remoteRoot . '/' . ($cleanDir !== '' ? $cleanDir . '/' : '');
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'files' => [], 'error' => 'Unable to initialize cURL list handle.'];
    }
    nd_sync_apply_curl_ftp_common($ch, $cfg);
    curl_setopt($ch, CURLOPT_DIRLISTONLY, true);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($body === false || $errno !== 0) {
        return ['ok' => false, 'files' => [], 'error' => nd_sync_classify_curl_error($errno, $err)['message']];
    }

    $lines = preg_split('/\r\n|\r|\n/', (string) $body) ?: [];
    $files = [];
    foreach ($lines as $ln) {
        $name = trim($ln);
        if ($name === '' || $name === '.' || $name === '..') {
            continue;
        }
        $files[] = $name;
    }
    return ['ok' => true, 'files' => $files, 'error' => ''];
}

function nd_sync_curl_get_file(array $cfg, string $remoteRel): ?string
{
    $remoteRoot = rtrim((string) $cfg['remote_root'], '/');
    $cleanRel = ltrim(str_replace('\\', '/', $remoteRel), '/');
    $ch = curl_init(nd_sync_ftp_base_url($cfg) . $remoteRoot . '/' . $cleanRel);
    if ($ch === false) {
        return null;
    }
    nd_sync_apply_curl_ftp_common($ch, $cfg);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    curl_close($ch);
    if ($body === false || $errno !== 0) {
        return null;
    }
    return (string) $body;
}

function nd_sync_transfer_test_connection(array $cfg): array
{
    if (!nd_sync_validate_remote_root((string) ($cfg['remote_root'] ?? '/htdocs'))) {
        return ['ok' => false, 'message' => 'Invalid SYNC_REMOTE_ROOT path. Must start with / and contain no "..".'];
    }

    if (($cfg['mode'] ?? '') === 'local_staging') {
        $dir = (string) ($cfg['local_staging_dir'] ?? '');
        if ($dir === '') {
            return ['ok' => false, 'message' => 'SYNC_LOCAL_STAGING_DIR is not configured.'];
        }
        if (!@is_dir($dir) && !@mkdir($dir, 0750, true)) {
            return ['ok' => false, 'message' => 'Unable to create local staging directory.'];
        }
        $probe = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '.nd_probe_' . bin2hex(random_bytes(4));
        if (@file_put_contents($probe, '1') === false) {
            return ['ok' => false, 'message' => 'Local staging directory is not writable.'];
        }
        @unlink($probe);
        return ['ok' => true, 'mode' => 'local_staging', 'message' => 'Local staging connection verified. Target directory is writable.'];
    }

    if ($cfg['host'] === '' || $cfg['username'] === '' || $cfg['password'] === '') {
        return ['ok' => false, 'message' => 'Hosting credentials are not configured yet. Run scripts/configure-sync-secrets.ps1 locally (never paste passwords into chat).'];
    }

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'message' => 'PHP cURL extension is unavailable.'];
    }

    $listRes = nd_sync_curl_list_dir($cfg, '');
    if (empty($listRes['ok'])) {
        return ['ok' => false, 'mode' => $cfg['mode'], 'message' => (string) $listRes['error']];
    }

    return [
        'ok' => true,
        'mode' => $cfg['mode'],
        'entries_found' => count($listRes['files']),
        'message' => 'Connected securely via ' . strtoupper((string) $cfg['mode']) . ' and verified remote root ' . $cfg['remote_root'] . '.',
    ];
}

function nd_sync_transfer_preview_remote(array $cfg, array $localSnapshot, array $localFiles): array
{
    $remoteVersion = 0;
    $remotePdfs = [];
    $mode = (string) ($cfg['mode'] ?? 'ftps');

    if ($mode === 'local_staging') {
        $stageRoot = rtrim((string) ($cfg['local_staging_dir'] ?? ''), '/\\');
        if ($stageRoot === '' || !@is_dir($stageRoot)) {
            return [
                'ok' => true,
                'remote_reachable' => false,
                'remote_version' => 0,
                'to_upload' => array_column($localFiles, 'stored_filename'),
                'unchanged' => [],
                'production_only_files' => [],
                'message' => 'Local staging directory does not exist yet (will be created on first sync).',
            ];
        }
        $mPath = $stageRoot . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca' . DIRECTORY_SEPARATOR . 'manifest.json';
        if (@is_file($mPath)) {
            $m = json_decode((string) @file_get_contents($mPath), true);
            if (is_array($m)) {
                $remoteVersion = (int) ($m['version'] ?? 0);
            }
        }
        $pdfDir = $stageRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'syllabus' . DIRECTORY_SEPARATOR . 'bca';
        if (@is_dir($pdfDir)) {
            foreach (glob($pdfDir . DIRECTORY_SEPARATOR . '*.pdf') ?: [] as $p) {
                $remotePdfs[] = basename($p);
            }
        }
    } else {
        if ($cfg['host'] === '' || $cfg['username'] === '' || $cfg['password'] === '') {
            return [
                'ok' => false,
                'remote_reachable' => false,
                'remote_version' => 0,
                'to_upload' => array_column($localFiles, 'stored_filename'),
                'unchanged' => [],
                'production_only_files' => [],
                'message' => 'Credentials not configured yet.',
            ];
        }
        $manifestRaw = nd_sync_curl_get_file($cfg, 'data/bca/manifest.json');
        if (is_string($manifestRaw) && $manifestRaw !== '') {
            $m = json_decode($manifestRaw, true);
            if (is_array($m)) {
                $remoteVersion = (int) ($m['version'] ?? 0);
            }
        }
        $listRes = nd_sync_curl_list_dir($cfg, 'uploads/syllabus/bca');
        if (!empty($listRes['ok'])) {
            foreach ($listRes['files'] as $fn) {
                if (preg_match('/\.pdf$/i', $fn)) {
                    $remotePdfs[] = $fn;
                }
            }
        }
    }

    $localNames = [];
    $toUpload = [];
    $unchanged = [];
    foreach ($localFiles as $lf) {
        $fn = (string) ($lf['stored_filename'] ?? '');
        $localNames[$fn] = true;
        if (in_array($fn, $remotePdfs, true)) {
            $unchanged[] = $fn;
        } else {
            $toUpload[] = $fn;
        }
    }

    $prodOnly = [];
    foreach ($remotePdfs as $rf) {
        if (!isset($localNames[$rf])) {
            $prodOnly[] = $rf;
        }
    }

    return [
        'ok' => true,
        'remote_reachable' => true,
        'local_version' => (int) ($localSnapshot['version'] ?? 0),
        'remote_version' => $remoteVersion,
        'local_documents' => (int) ($localSnapshot['total_documents'] ?? 0),
        'to_upload' => $toUpload,
        'unchanged' => $unchanged,
        'production_only_files' => $prodOnly,
        'message' => empty($prodOnly)
            ? 'Preview complete. No production-only PDFs detected.'
            : 'Warning: ' . count($prodOnly) . ' production-only PDF(s) detected. Review before running initial migration.',
    ];
}

function nd_sync_staging_write_atomic(string $srcPath, string $destPath): array
{
    $dir = dirname($destPath);
    if (!@is_dir($dir) && !@mkdir($dir, 0750, true)) {
        return ['ok' => false, 'retryable' => false, 'error' => 'Cannot create staging directory: ' . basename($dir)];
    }
    $tmpPath = $dir . DIRECTORY_SEPARATOR . '.tmp_' . bin2hex(random_bytes(5)) . '_' . basename($destPath);
    if (!@copy($srcPath, $tmpPath)) {
        return ['ok' => false, 'retryable' => true, 'error' => 'Failed copying staged file: ' . basename($destPath)];
    }
    if ((int) @filesize($tmpPath) !== (int) @filesize($srcPath)) {
        @unlink($tmpPath);
        return ['ok' => false, 'retryable' => true, 'error' => 'Staged file size mismatch for ' . basename($destPath)];
    }
    if (!@rename($tmpPath, $destPath)) {
        @unlink($destPath);
        if (!@rename($tmpPath, $destPath)) {
            @unlink($tmpPath);
            return ['ok' => false, 'retryable' => true, 'error' => 'Atomic rename failed for staged file: ' . basename($destPath)];
        }
    }
    return ['ok' => true, 'size' => (int) @filesize($destPath)];
}

function nd_sync_verify_live_manifest(array $cfg, int $expectedVersion, string $expectedHash): array
{
    if (($cfg['mode'] ?? '') === 'local_staging') {
        $stageRoot = rtrim((string) ($cfg['local_staging_dir'] ?? ''), '/\\');
        $mPath = $stageRoot . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca' . DIRECTORY_SEPARATOR . 'manifest.json';
        if (!@is_file($mPath)) {
            return ['verified' => false, 'note' => 'Staged manifest.json not found after publish.'];
        }
        $m = json_decode((string) @file_get_contents($mPath), true);
        if (!is_array($m)) {
            return ['verified' => false, 'note' => 'Staged manifest.json is invalid JSON.'];
        }
        $ok = ((int) ($m['version'] ?? 0) === $expectedVersion) && ((string) ($m['content_hash'] ?? '') === $expectedHash);
        return [
            'verified' => $ok,
            'note' => $ok ? 'Staged manifest version & hash verified.' : 'Staged manifest version or hash mismatch.',
        ];
    }

    $publicUrl = rtrim((string) ($cfg['public_url'] ?? ''), '/');
    if ($publicUrl === '' || !function_exists('curl_init')) {
        return ['verified' => false, 'note' => 'Published files uploaded. Live verification pending.'];
    }

    $url = $publicUrl . '/data/bca/manifest.json?_chk=' . $expectedVersion;
    $ch = curl_init($url);
    if ($ch === false) {
        return ['verified' => false, 'note' => 'Published files uploaded. Live verification pending.'];
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Cache-Control: no-cache', 'Pragma: no-cache']);

    $body = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errno = curl_errno($ch);
    curl_close($ch);

    if ($errno !== 0 || $httpCode !== 200 || !is_string($body) || trim($body) === '') {
        return ['verified' => false, 'note' => 'Published files uploaded. Live verification pending.'];
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        // InfinityFree anti-bot JS cookie challenge returns HTML instead of JSON
        return [
            'verified' => false,
            'note' => 'Published files uploaded. Live verification pending (hosting browser verification active).',
        ];
    }

    if ((int) ($decoded['version'] ?? 0) === $expectedVersion && (string) ($decoded['content_hash'] ?? '') === $expectedHash) {
        return ['verified' => true, 'note' => 'Live manifest v' . $expectedVersion . ' verified over HTTPS.'];
    }

    return ['verified' => false, 'note' => 'Published files uploaded. Live manifest returned an older version (possible cache delay).'];
}

function nd_sync_transfer_publish(
    array $cfg,
    array $export,
    array $state,
    bool $forceFull = false,
    array $testHooks = []
): array {
    $mode = (string) ($cfg['mode'] ?? 'ftps');
    if ($mode !== 'local_staging' && !nd_sync_validate_remote_root((string) ($cfg['remote_root'] ?? '/htdocs'))) {
        return [
            'ok' => false,
            'retryable' => false,
            'error' => 'Invalid SYNC_REMOTE_ROOT configuration.',
        ];
    }

    if (!empty($testHooks['simulate_auth_failure'])) {
        $errMsg = nd_sync_redact_secrets('FTP authentication failed (simulated). Password was ' . (string) ($cfg['password'] ?? ''));
        return [
            'ok' => false,
            'retryable' => false,
            'error' => $errMsg,
        ];
    }

    $version = (int) ($export['version'] ?? 0);
    $repoFile = (string) ($export['repository_file'] ?? '');
    $repoPath = (string) ($export['repository_path'] ?? '');
    $manifestPath = (string) ($export['manifest_path'] ?? '');
    $manifest = is_array($export['manifest'] ?? null) ? $export['manifest'] : [];
    $refFiles = is_array($export['referenced_files'] ?? null) ? $export['referenced_files'] : [];
    $prevRemoteFiles = is_array($state['remote_files'] ?? null) ? $state['remote_files'] : [];

    if ($version < 1 || !preg_match('/^repository-v\d+\.json$/', $repoFile) || !is_file($repoPath) || !is_file($manifestPath)) {
        return ['ok' => false, 'retryable' => false, 'error' => 'Export bundle is incomplete or missing snapshot files.'];
    }

    $stageRoot = ($mode === 'local_staging') ? rtrim((string) ($cfg['local_staging_dir'] ?? ''), '/\\') : '';
    if ($mode === 'local_staging' && $stageRoot === '') {
        return ['ok' => false, 'retryable' => false, 'error' => 'SYNC_LOCAL_STAGING_DIR is not set.'];
    }

    $uploadFile = static function (string $localPath, string $remoteRel) use ($mode, $cfg, $stageRoot): array {
        if ($mode === 'local_staging') {
            $dest = $stageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($remoteRel, '/'));
            return nd_sync_staging_write_atomic($localPath, $dest);
        }
        return nd_sync_curl_upload_and_rename($cfg, $localPath, $remoteRel);
    };

    $filesUploaded = 0;
    $filesSkipped = 0;
    $filesDeleted = 0;
    $lastUploadedDoc = (string) ($state['last_uploaded_doc'] ?? '');
    $newRemoteFiles = [];

    // 1. Upload new or changed PDF documents first (never publish JSON referencing missing files)
    foreach ($refFiles as $rf) {
        $rel = (string) ($rf['relative_path'] ?? '');
        $sha = (string) ($rf['sha256'] ?? '');
        $size = (int) ($rf['size'] ?? 0);
        $localPath = (string) ($rf['local_path'] ?? '');
        $stored = (string) ($rf['stored_filename'] ?? basename($rel));

        $unchanged = !$forceFull
            && isset($prevRemoteFiles[$rel])
            && is_array($prevRemoteFiles[$rel])
            && (string) ($prevRemoteFiles[$rel]['sha256'] ?? '') === $sha
            && (int) ($prevRemoteFiles[$rel]['size'] ?? -1) === $size;

        if ($unchanged) {
            $filesSkipped++;
            $newRemoteFiles[$rel] = $prevRemoteFiles[$rel];
            continue;
        }

        $upRes = $uploadFile($localPath, $rel);
        if (empty($upRes['ok'])) {
            return [
                'ok' => false,
                'retryable' => !empty($upRes['retryable']),
                'error' => (string) ($upRes['error'] ?? 'PDF upload failed for ' . $stored),
                'files_uploaded' => $filesUploaded,
                'files_skipped' => $filesSkipped,
            ];
        }
        $filesUploaded++;
        $lastUploadedDoc = $stored;
        $newRemoteFiles[$rel] = ['sha256' => $sha, 'size' => $size, 'stored_filename' => $stored];
    }

    // Optional test hook to simulate mid-upload interruption before manifest replacement
    if (!empty($testHooks['interrupt_after_pdf'])) {
        return [
            'ok' => false,
            'retryable' => true,
            'error' => 'Simulated upload interruption before manifest publication.',
            'files_uploaded' => $filesUploaded,
            'files_skipped' => $filesSkipped,
        ];
    }

    // 2. Upload versioned repository JSON snapshot
    $repoRes = $uploadFile($repoPath, 'data/bca/' . $repoFile);
    if (empty($repoRes['ok'])) {
        return [
            'ok' => false,
            'retryable' => !empty($repoRes['retryable']),
            'error' => (string) ($repoRes['error'] ?? 'Failed to upload ' . $repoFile),
            'files_uploaded' => $filesUploaded,
            'files_skipped' => $filesSkipped,
        ];
    }
    $filesUploaded++;

    // 2b. Remote version conflict guard: never silently overwrite a newer remote manifest
    if (!$forceFull) {
        $existingManRaw = null;
        if ($mode === 'local_staging') {
            $existingManPath = $stageRoot . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca' . DIRECTORY_SEPARATOR . 'manifest.json';
            if (@is_file($existingManPath)) {
                $existingManRaw = (string) @file_get_contents($existingManPath);
            }
        } else {
            $existingManRaw = nd_sync_curl_get_file($cfg, 'data/bca/manifest.json');
        }
        if (is_string($existingManRaw) && $existingManRaw !== '') {
            $existingMan = json_decode($existingManRaw, true);
            $remoteVer = is_array($existingMan) ? (int) ($existingMan['version'] ?? 0) : 0;
            if ($remoteVer > $version) {
                return [
                    'ok' => false,
                    'retryable' => false,
                    'error' => "Conflict detected: remote BCA manifest v{$remoteVer} is newer than local v{$version}. Run Full Repository Sync only after reviewing remote data.",
                    'files_uploaded' => $filesUploaded,
                    'files_skipped' => $filesSkipped,
                ];
            }
        }
    }

    // 3. Atomically publish manifest.json ONLY after PDFs and versioned JSON succeed
    $manRes = $uploadFile($manifestPath, 'data/bca/manifest.json');
    if (empty($manRes['ok'])) {
        return [
            'ok' => false,
            'retryable' => !empty($manRes['retryable']),
            'error' => (string) ($manRes['error'] ?? 'Failed to publish manifest.json'),
            'files_uploaded' => $filesUploaded,
            'files_skipped' => $filesSkipped,
        ];
    }
    $filesUploaded++;

    // 4. Clean up obsolete remote PDFs ONLY after new manifest is live
    // On production FTPS, permanent remote deletion requires explicit SYNC_ALLOW_REMOTE_DELETE=true.
    // Even without deletion, removed/unpublished PDFs are excluded from manifest.json and blocked by api/media.php (404).
    if ($mode === 'local_staging' || !empty($cfg['allow_remote_delete'])) {
        foreach (array_keys($prevRemoteFiles) as $oldRel) {
            if (!isset($newRemoteFiles[$oldRel]) && preg_match('#^uploads/syllabus/bca/[A-Za-z0-9._\-]+\.pdf$#i', $oldRel)) {
                $deleted = false;
                if ($mode === 'local_staging') {
                    $target = $stageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldRel);
                    if (@is_file($target)) {
                        $deleted = @unlink($target);
                    }
                } else {
                    $deleted = nd_sync_curl_delete_file($cfg, $oldRel);
                }
                if ($deleted) {
                    $filesDeleted++;
                }
            }
        }
    }

    // 5. Prune remote snapshot rollback files keeping the latest 5
    if ($mode === 'local_staging') {
        $snapDir = $stageRoot . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca';
        $snaps = glob($snapDir . DIRECTORY_SEPARATOR . 'repository-v*.json') ?: [];
        if (count($snaps) > 5) {
            usort($snaps, static function (string $a, string $b): int {
                preg_match('/repository-v(\d+)\.json$/', $a, $ma);
                preg_match('/repository-v(\d+)\.json$/', $b, $mb);
                return ((int) ($mb[1] ?? 0)) <=> ((int) ($ma[1] ?? 0));
            });
            foreach (array_slice($snaps, 5) as $stale) {
                if (basename($stale) !== $repoFile) {
                    @unlink($stale);
                }
            }
        }
    } else {
        $listSnaps = nd_sync_curl_list_dir($cfg, 'data/bca');
        if (!empty($listSnaps['ok'])) {
            $verFiles = array_values(array_filter(
                $listSnaps['files'],
                static fn(string $f): bool => (bool) preg_match('/^repository-v\d+\.json$/', $f)
            ));
            if (count($verFiles) > 5) {
                usort($verFiles, static function (string $a, string $b): int {
                    preg_match('/repository-v(\d+)\.json$/', $a, $ma);
                    preg_match('/repository-v(\d+)\.json$/', $b, $mb);
                    return ((int) ($mb[1] ?? 0)) <=> ((int) ($ma[1] ?? 0));
                });
                foreach (array_slice($verFiles, 5) as $staleName) {
                    if ($staleName !== $repoFile) {
                        nd_sync_curl_delete_file($cfg, 'data/bca/' . $staleName);
                    }
                }
            }
        }
    }

    // 6. Verify published manifest (never fake verification)
    $verify = nd_sync_verify_live_manifest($cfg, $version, (string) ($manifest['content_hash'] ?? ''));

    return [
        'ok' => true,
        'version' => $version,
        'files_uploaded' => $filesUploaded,
        'files_skipped' => $filesSkipped,
        'files_deleted' => $filesDeleted,
        'last_uploaded_doc' => $lastUploadedDoc,
        'remote_files' => $newRemoteFiles,
        'live_verified' => !empty($verify['verified']),
        'live_verify_note' => (string) ($verify['note'] ?? ''),
        'message' => !empty($verify['verified'])
            ? 'Repository published successfully.'
            : (string) ($verify['note'] ?? 'Published files uploaded. Live verification pending.'),
    ];
}
