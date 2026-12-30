<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — Secure Upload & Path Containment Helper
 * Enforces strict PDF (20 MB) & Image (5 MB) server validation, finfo MIME + magic bytes,
 * randomized filenames, traversal prevention & rollback cleanup.
 */

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

define('ND_UPLOADS_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'uploads');
define('ND_PDF_MAX_BYTES', 20 * 1024 * 1024);   // 20 MB
define('ND_IMAGE_MAX_BYTES', 5 * 1024 * 1024);  // 5 MB

function nd_ini_bytes(string $val): int
{
    $val = trim($val);
    if ($val === '') {
        return 0;
    }
    $last = strtolower($val[strlen($val) - 1]);
    $num = (int) $val;
    if ($last === 'g') {
        return $num * 1024 * 1024 * 1024;
    }
    if ($last === 'm') {
        return $num * 1024 * 1024;
    }
    if ($last === 'k') {
        return $num * 1024;
    }
    return $num;
}

function nd_effective_limit(int $configuredMax): int
{
    $phpUpload = nd_ini_bytes((string) ini_get('upload_max_filesize'));
    $phpPost = nd_ini_bytes((string) ini_get('post_max_size'));
    $caps = array_filter([$configuredMax, $phpUpload, $phpPost], static fn(int $v): bool => $v > 0);
    return !empty($caps) ? min($caps) : $configuredMax;
}

function nd_format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

function nd_sanitize_original_filename(string $name): string
{
    $base = basename(str_replace('\\', '/', $name));
    $clean = preg_replace('/[^a-zA-Z0-9._\-\s]/', '_', $base) ?? 'document';
    $clean = trim($clean, " .\t\r\n");
    return $clean !== '' ? mb_substr($clean, 0, 120, 'UTF-8') : 'file';
}

function nd_detect_mime(string $tmpPath): string
{
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = @finfo_file($finfo, $tmpPath);
            @finfo_close($finfo);
            if (is_string($mime) && $mime !== '') {
                return strtolower($mime);
            }
        }
    }
    if (function_exists('mime_content_type')) {
        $mime = @mime_content_type($tmpPath);
        if (is_string($mime)) {
            return strtolower($mime);
        }
    }
    return '';
}

function nd_has_suspicious_name(string $origName): bool
{
    return (bool) preg_match('/\.(php\d*|phtml|phar|cgi|pl|py|sh|exe|bat|cmd|js|mjs|html?|svg)$/i', $origName);
}

/**
 * Validates and moves a PDF file into uploads/syllabus/{bca|nursing}/.
 */
function nd_upload_pdf(array $file, string $wing, bool $allowNonUploaded = false): array
{
    $wingClean = ($wing === 'nursing') ? 'nursing' : 'bca';
    $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Please select a PDF file to upload.'];
    }
    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'File size exceeds the allowed server upload limit.'];
    }
    if ($errCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed (error code ' . $errCode . ').'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_file($tmpPath) || (!$allowNonUploaded && !is_uploaded_file($tmpPath))) {
        return ['ok' => false, 'error' => 'Invalid upload source detected.'];
    }

    $origName = nd_sanitize_original_filename((string) ($file['name'] ?? 'syllabus.pdf'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext !== 'pdf' || nd_has_suspicious_name($origName)) {
        return ['ok' => false, 'error' => 'Invalid file format. Only PDF documents are allowed.'];
    }

    $size = (int) filesize($tmpPath);
    $maxAllowed = nd_effective_limit(ND_PDF_MAX_BYTES);
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'Uploaded PDF file is empty.'];
    }
    if ($size > $maxAllowed) {
        return ['ok' => false, 'error' => 'File size exceeds the allowed limit (' . nd_format_bytes($maxAllowed) . ').'];
    }

    // Verify MIME via finfo & magic signature %PDF-
    $mime = nd_detect_mime($tmpPath);
    if ($mime !== '' && !in_array($mime, ['application/pdf', 'application/x-pdf', 'application/acrobat'], true)) {
        return ['ok' => false, 'error' => 'Invalid file MIME type. Only verified PDF files are permitted.'];
    }

    $fh = @fopen($tmpPath, 'rb');
    $header = $fh ? @fread($fh, 8) : '';
    if ($fh) {
        @fclose($fh);
    }
    if (!is_string($header) || strncmp(ltrim($header), '%PDF-', 5) !== 0) {
        return ['ok' => false, 'error' => 'Invalid PDF signature. File is not a valid PDF document.'];
    }

    $relDir = 'uploads/syllabus/' . $wingClean;
    $absDir = BASE_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
    if (!is_dir($absDir)) {
        @mkdir($absDir, 0750, true);
    }

    $storedName = 'syl_' . date('YmdHis') . '_' . bin2hex(random_bytes(12)) . '.pdf';
    $relPath = $relDir . '/' . $storedName;
    $destPath = $absDir . DIRECTORY_SEPARATOR . $storedName;

    $moved = $allowNonUploaded ? @copy($tmpPath, $destPath) : @move_uploaded_file($tmpPath, $destPath);
    if (!$moved || !is_file($destPath)) {
        return ['ok' => false, 'error' => 'Unable to store PDF document securely on disk.'];
    }

    return [
        'ok' => true,
        'original_filename' => $origName,
        'stored_filename' => $storedName,
        'relative_path' => $relPath,
        'file_size' => $size,
        'file_size_label' => nd_format_bytes($size),
    ];
}

/**
 * Validates and moves an activity image (JPG/JPEG/PNG/WebP, max 5 MB) into uploads/activities/.
 */
function nd_upload_activity_image(array $file, bool $allowNonUploaded = false): array
{
    $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Please choose an image file.'];
    }
    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Image file size exceeds the allowed limit.'];
    }
    if ($errCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed (code ' . $errCode . ').'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_file($tmpPath) || (!$allowNonUploaded && !is_uploaded_file($tmpPath))) {
        return ['ok' => false, 'error' => 'Invalid image upload source.'];
    }

    $origName = nd_sanitize_original_filename((string) ($file['name'] ?? 'activity.jpg'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExts, true) || nd_has_suspicious_name($origName)) {
        return ['ok' => false, 'error' => 'Invalid file format. Allowed image formats: JPG, JPEG, PNG, WebP.'];
    }

    $size = (int) filesize($tmpPath);
    $maxAllowed = nd_effective_limit(ND_IMAGE_MAX_BYTES);
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'Uploaded image file is empty.'];
    }
    if ($size > $maxAllowed) {
        return ['ok' => false, 'error' => 'File size exceeds the allowed limit (' . nd_format_bytes($maxAllowed) . ').'];
    }

    $mime = nd_detect_mime($tmpPath);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!array_key_exists($mime, $allowedMimes)) {
        return ['ok' => false, 'error' => 'Invalid image file content detected. Only JPG, PNG, and WebP are permitted.'];
    }

    $imgInfo = @getimagesize($tmpPath);
    if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
        return ['ok' => false, 'error' => 'Unable to read valid image dimensions.'];
    }
    $width = (int) $imgInfo[0];
    $height = (int) $imgInfo[1];
    if ($width < 32 || $height < 32 || $width > 12000 || $height > 12000) {
        return ['ok' => false, 'error' => 'Image dimensions must be between 32x32 and 12000x12000 pixels.'];
    }

    $canonicalExt = $allowedMimes[$mime];
    $relDir = 'uploads/activities';
    $absDir = BASE_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
    if (!is_dir($absDir)) {
        @mkdir($absDir, 0750, true);
    }

    $storedName = 'act_' . date('YmdHis') . '_' . bin2hex(random_bytes(12)) . '.' . $canonicalExt;
    $relPath = $relDir . '/' . $storedName;
    $destPath = $absDir . DIRECTORY_SEPARATOR . $storedName;

    $moved = $allowNonUploaded ? @copy($tmpPath, $destPath) : @move_uploaded_file($tmpPath, $destPath);
    if (!$moved || !is_file($destPath)) {
        return ['ok' => false, 'error' => 'Unable to store uploaded activity image securely.'];
    }

    return [
        'ok' => true,
        'original_filename' => $origName,
        'stored_filename' => $storedName,
        'relative_path' => $relPath,
        'mime_type' => $mime,
        'width' => $width,
        'height' => $height,
        'file_size' => $size,
        'file_size_label' => nd_format_bytes($size),
    ];
}

/**
 * Validates and moves a Principal's Desk portrait image into uploads/principal/.
 */
function nd_upload_principal_image(array $file, bool $allowNonUploaded = false): array
{
    $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Please choose an image file.'];
    }
    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Image file size exceeds the allowed limit.'];
    }
    if ($errCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed (code ' . $errCode . ').'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_file($tmpPath) || (!$allowNonUploaded && !is_uploaded_file($tmpPath))) {
        return ['ok' => false, 'error' => 'Invalid image upload source.'];
    }

    $origName = nd_sanitize_original_filename((string) ($file['name'] ?? 'principal.jpg'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExts, true) || nd_has_suspicious_name($origName)) {
        return ['ok' => false, 'error' => 'Invalid file format. Allowed image formats: JPG, JPEG, PNG, WebP.'];
    }

    $size = (int) filesize($tmpPath);
    $maxAllowed = nd_effective_limit(ND_IMAGE_MAX_BYTES);
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'Uploaded image file is empty.'];
    }
    if ($size > $maxAllowed) {
        return ['ok' => false, 'error' => 'File size exceeds the allowed limit (' . nd_format_bytes($maxAllowed) . ').'];
    }

    $mime = nd_detect_mime($tmpPath);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!array_key_exists($mime, $allowedMimes)) {
        return ['ok' => false, 'error' => 'Invalid image content detected. Only JPG, PNG, and WebP are permitted.'];
    }

    $imgInfo = @getimagesize($tmpPath);
    if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
        return ['ok' => false, 'error' => 'Unable to read valid image dimensions.'];
    }
    $width = (int) $imgInfo[0];
    $height = (int) $imgInfo[1];
    if ($width < 32 || $height < 32 || $width > 12000 || $height > 12000) {
        return ['ok' => false, 'error' => 'Image dimensions must be between 32x32 and 12000x12000 pixels.'];
    }

    $canonicalExt = $allowedMimes[$mime];
    $relDir = 'uploads/principal';
    $absDir = BASE_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
    if (!is_dir($absDir)) {
        @mkdir($absDir, 0750, true);
    }

    $storedName = 'prin_' . date('YmdHis') . '_' . bin2hex(random_bytes(12)) . '.' . $canonicalExt;
    $relPath = $relDir . '/' . $storedName;
    $destPath = $absDir . DIRECTORY_SEPARATOR . $storedName;

    $moved = $allowNonUploaded ? @copy($tmpPath, $destPath) : @move_uploaded_file($tmpPath, $destPath);
    if (!$moved || !is_file($destPath)) {
        return ['ok' => false, 'error' => 'Unable to store uploaded portrait image securely.'];
    }

    return [
        'ok' => true,
        'original_filename' => $origName,
        'stored_filename' => $storedName,
        'relative_path' => $relPath,
        'mime_type' => $mime,
        'width' => $width,
        'height' => $height,
        'file_size' => $size,
        'file_size_label' => nd_format_bytes($size),
    ];
}

/**
 * Validates, rotates/crops & re-encodes a Faculty portrait image (JPG/JPEG/PNG/WebP, max 5 MB)
 * into a safe 800x1000 (4:5) image inside uploads/faculty/.
 */
function nd_upload_faculty_photo(array $file, array $cropMeta = [], bool $allowNonUploaded = false): array
{
    $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Please choose a faculty portrait image.'];
    }
    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Portrait image exceeds the allowed server upload limit.'];
    }
    if ($errCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Portrait upload failed (code ' . $errCode . ').'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_file($tmpPath) || (!$allowNonUploaded && !is_uploaded_file($tmpPath))) {
        return ['ok' => false, 'error' => 'Invalid portrait upload source.'];
    }

    $origName = nd_sanitize_original_filename((string) ($file['name'] ?? 'faculty.jpg'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || nd_has_suspicious_name($origName)) {
        return ['ok' => false, 'error' => 'Invalid file format. Allowed formats: JPG, JPEG, PNG, WebP.'];
    }

    $size = (int) filesize($tmpPath);
    $maxAllowed = nd_effective_limit(ND_IMAGE_MAX_BYTES);
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'Uploaded portrait file is empty.'];
    }
    if ($size > $maxAllowed) {
        return ['ok' => false, 'error' => 'Portrait file exceeds the allowed limit (' . nd_format_bytes($maxAllowed) . ').'];
    }

    $mime = nd_detect_mime($tmpPath);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!array_key_exists($mime, $allowedMimes)) {
        return ['ok' => false, 'error' => 'Invalid image content detected. Only JPG, PNG, and WebP are permitted.'];
    }

    $imgInfo = @getimagesize($tmpPath);
    if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
        return ['ok' => false, 'error' => 'Unable to read valid image dimensions.'];
    }
    $origW = (int) $imgInfo[0];
    $origH = (int) $imgInfo[1];
    if ($origW < 64 || $origH < 64 || $origW > 12000 || $origH > 12000) {
        return ['ok' => false, 'error' => 'Portrait dimensions must be between 64x64 and 12000x12000 pixels.'];
    }

    $relDir = 'uploads/faculty';
    $absDir = BASE_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
    if (!is_dir($absDir)) {
        @mkdir($absDir, 0750, true);
    }

    // Re-encode through GD into 800x1000 (4:5) safe WebP (fallback JPEG) stripping metadata/payloads
    $reencoded = false;
    $outMime = $mime;
    $outExt = $allowedMimes[$mime];
    $outW = $origW;
    $outH = $origH;
    $storedName = 'fac_' . date('YmdHis') . '_' . bin2hex(random_bytes(10));
    $destPath = '';

    if (extension_loaded('gd')) {
        $srcImg = null;
        if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
            $srcImg = @imagecreatefromjpeg($tmpPath);
        } elseif ($mime === 'image/png') {
            $srcImg = @imagecreatefrompng($tmpPath);
        } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $srcImg = @imagecreatefromwebp($tmpPath);
        }

        if ($srcImg) {
            $rotateDeg = (int) ($cropMeta['rotate'] ?? 0) % 360;
            if ($rotateDeg !== 0 && function_exists('imagerotate')) {
                $bg = imagecolorallocate($srcImg, 248, 247, 242);
                $rot = @imagerotate($srcImg, -$rotateDeg, $bg);
                if ($rot) {
                    imagedestroy($srcImg);
                    $srcImg = $rot;
                }
            }

            $sw = imagesx($srcImg);
            $sh = imagesy($srcImg);
            $tw = 800;
            $th = 1000;
            $targetRatio = $tw / $th;
            $srcRatio = $sw / max(1, $sh);

            if ($srcRatio > $targetRatio) {
                $cropH = $sh;
                $cropW = (int) round($sh * $targetRatio);
            } else {
                $cropW = $sw;
                $cropH = (int) round($sw / $targetRatio);
            }

            $zoom = (float) ($cropMeta['zoom'] ?? 1.0);
            if ($zoom < 1.0) {
                $zoom = 1.0;
            }
            if ($zoom > 3.0) {
                $zoom = 3.0;
            }
            $cropW = max(32, (int) round($cropW / $zoom));
            $cropH = max(40, (int) round($cropH / $zoom));

            $srcX = max(0, (int) round(($sw - $cropW) * 0.5));
            // Slight upward bias so faces aren't cropped on tall portraits
            $srcY = max(0, (int) round(($sh - $cropH) * 0.25));

            $dstImg = imagecreatetruecolor($tw, $th);
            $white = imagecolorallocate($dstImg, 248, 247, 242);
            imagefill($dstImg, 0, 0, $white);
            imagecopyresampled($dstImg, $srcImg, 0, 0, $srcX, $srcY, $tw, $th, $cropW, $cropH);

            if (function_exists('imagewebp')) {
                $outExt = 'webp';
                $outMime = 'image/webp';
                $storedName .= '.webp';
                $destPath = $absDir . DIRECTORY_SEPARATOR . $storedName;
                $reencoded = @imagewebp($dstImg, $destPath, 88);
            } else {
                $outExt = 'jpg';
                $outMime = 'image/jpeg';
                $storedName .= '.jpg';
                $destPath = $absDir . DIRECTORY_SEPARATOR . $storedName;
                $reencoded = @imagejpeg($dstImg, $destPath, 90);
            }
            $outW = $tw;
            $outH = $th;
            imagedestroy($dstImg);
            imagedestroy($srcImg);
        }
    }

    if (!$reencoded) {
        $storedName = 'fac_' . date('YmdHis') . '_' . bin2hex(random_bytes(10)) . '.' . $outExt;
        $destPath = $absDir . DIRECTORY_SEPARATOR . $storedName;
        $moved = $allowNonUploaded ? @copy($tmpPath, $destPath) : @move_uploaded_file($tmpPath, $destPath);
        if (!$moved || !is_file($destPath)) {
            return ['ok' => false, 'error' => 'Unable to store faculty portrait securely on disk.'];
        }
    }

    $finalSize = (int) filesize($destPath);
    return [
        'ok' => true,
        'original_filename' => $origName,
        'stored_filename' => $storedName,
        'relative_path' => $relDir . '/' . $storedName,
        'mime_type' => $outMime,
        'width' => $outW,
        'height' => $outH,
        'file_size' => $finalSize,
        'file_size_label' => nd_format_bytes($finalSize),
        'reencoded' => $reencoded,
    ];
}

/**
 * Safely deletes a stored file strictly inside uploads/ after verifying canonical path containment.
 */
function nd_upload_delete_relative(?string $relPath): bool
{
    if (!is_string($relPath) || trim($relPath) === '') {
        return false;
    }
    $cleanRel = ltrim(str_replace('\\', '/', $relPath), '/');
    if (strpos($cleanRel, 'uploads/') !== 0 || strpos($cleanRel, '..') !== false) {
        return false;
    }

    $uploadsRoot = realpath(ND_UPLOADS_DIR);
    $candidate = BASE_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel);
    $realCandidate = realpath($candidate);
    if ($uploadsRoot === false || $realCandidate === false) {
        return false;
    }
    if (strpos($realCandidate, $uploadsRoot . DIRECTORY_SEPARATOR) !== 0) {
        return false;
    }
    return is_file($realCandidate) ? @unlink($realCandidate) : false;
}

/**
 * Resolves a stored relative path strictly inside uploads/ for controlled reading in api/media.php.
 */
function nd_upload_resolve_safe(?string $relPath): ?string
{
    if (!is_string($relPath) || trim($relPath) === '') {
        return null;
    }
    $cleanRel = ltrim(str_replace('\\', '/', $relPath), '/');
    if (strpos($cleanRel, 'uploads/') !== 0 || strpos($cleanRel, '..') !== false) {
        return null;
    }
    $uploadsRoot = realpath(ND_UPLOADS_DIR);
    $realFile = realpath(BASE_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel));
    if ($uploadsRoot === false || $realFile === false) {
        return null;
    }
    if (strpos($realFile, $uploadsRoot . DIRECTORY_SEPARATOR) !== 0 || !is_file($realFile)) {
        return null;
    }
    return $realFile;
}

/**
 * Normalizes PHP's $_FILES multi-upload array structure into a flat list of single file arrays.
 */
function nd_normalize_files_array(?array $filesInput): array
{
    if (!is_array($filesInput) || !isset($filesInput['name'])) {
        return [];
    }
    if (!is_array($filesInput['name'])) {
        return [$filesInput];
    }
    $out = [];
    $count = count($filesInput['name']);
    for ($i = 0; $i < $count; $i++) {
        if ((int) ($filesInput['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = [
            'name' => $filesInput['name'][$i] ?? '',
            'type' => $filesInput['type'][$i] ?? '',
            'tmp_name' => $filesInput['tmp_name'][$i] ?? '',
            'error' => $filesInput['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $filesInput['size'][$i] ?? 0,
        ];
    }
    return $out;
}
