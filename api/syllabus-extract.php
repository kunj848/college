<?php
declare(strict_types=1);

/**
 * Protected PDF Syllabus Extraction API Endpoint
 * Enforces Admin authentication, CSRF check, PDF binary safety, pure-PHP fallback text parsing,
 * and deterministic structuring of browser PDF.js / Tesseract.js OCR page extracts.
 */

require_once dirname(__DIR__) . '/admin/includes/auth.php';
require_once dirname(__DIR__) . '/includes/pdf-syllabus-parser.php';
@ini_set('display_errors', '0');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$auth = nd_require_admin_json();

$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
$postData = $_POST;
if (strpos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input', false, null, 0, 2 * 1024 * 1024);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if (is_array($decoded)) {
        $postData = $decoded;
    }
}

$csrfToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($postData['csrf_token'] ?? ''));
if (!nd_admin_verify_csrf($csrfToken)) {
    nd_admin_json_exit(403, ['ok' => false, 'message' => 'Security session expired (CSRF). Please refresh and retry.']);
}

$department = trim((string) ($postData['department'] ?? ''));
$course = trim((string) ($postData['course'] ?? ''));
$period = trim((string) ($postData['year_semester'] ?? $postData['semester'] ?? ''));
$sessionYear = trim((string) ($postData['academic_year'] ?? ''));
$useAi = !empty($postData['use_ai']) && $postData['use_ai'] !== '0' && $postData['use_ai'] !== 'false';

$pdfMeta = [
    'title' => trim((string) ($postData['pdf_title'] ?? '')),
    'total_pages' => (int) ($postData['total_pages'] ?? 0),
];
$pages = [];

// Accept per-page text/OCR output produced in browser worker (PDF.js / Tesseract.js)
$pagesJson = $postData['pages_json'] ?? null;
if (is_string($pagesJson) && $pagesJson !== '') {
    $decodedPages = json_decode($pagesJson, true);
    if (is_array($decodedPages)) {
        foreach ($decodedPages as $p) {
            if (is_array($p)) {
                $pages[] = [
                    'page' => max(1, (int) ($p['page'] ?? 1)),
                    'text' => (string) ($p['text'] ?? ''),
                    'source' => (string) ($p['source'] ?? 'pdf_text'),
                    'confidence' => isset($p['confidence']) && is_numeric($p['confidence']) ? (float) $p['confidence'] : null,
                ];
            }
        }
    }
} elseif (is_array($pagesJson)) {
    $pages = $pagesJson;
}

// If an uploaded PDF file accompanied the analyze request, validate binary & use PHP stream fallback if needed
$hasFile = isset($_FILES['pdf_file']) && (int) ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
if ($hasFile) {
    $errCode = (int) ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        nd_admin_json_exit(422, ['ok' => false, 'code' => 'TOO_LARGE', 'message' => 'Uploaded PDF exceeds maximum server size limit.']);
    }
    $tmpPath = (string) ($_FILES['pdf_file']['tmp_name'] ?? '');
    $origName = nd_sanitize_original_filename((string) ($_FILES['pdf_file']['name'] ?? 'document.pdf'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if ($ext !== 'pdf' || nd_has_suspicious_name($origName)) {
        nd_admin_json_exit(422, ['ok' => false, 'code' => 'INVALID_FORMAT', 'message' => 'Invalid file format. Only valid PDF files are accepted.']);
    }
    $inspect = nd_pdf_inspect_binary($tmpPath);
    if (!$inspect['ok']) {
        nd_admin_json_exit(422, [
            'ok' => false,
            'code' => $inspect['code'] ?? 'PDF_ERROR',
            'encrypted' => !empty($inspect['encrypted']),
            'message' => $inspect['error'] ?? 'PDF document inspection failed.',
        ]);
    }
    $pdfMeta['title'] = $pdfMeta['title'] ?: ($inspect['metadata']['title'] ?? $origName);
    $pdfMeta['author'] = $inspect['metadata']['author'] ?? '';
    $pdfMeta['producer'] = $inspect['metadata']['producer'] ?? '';
    $pdfMeta['total_pages'] = max($pdfMeta['total_pages'], (int) ($inspect['total_pages'] ?? 1));
    if (empty($pages)) {
        $pages = $inspect['pages'] ?? [];
    }
}

if (empty($pages)) {
    nd_admin_json_exit(422, [
        'ok' => false,
        'code' => 'NO_CONTENT',
        'message' => 'No PDF file or extracted text pages supplied for analysis.',
    ]);
}

$structured = nd_extract_structured_syllabus($pages, $pdfMeta, [
    'department' => $department,
    'course' => $course,
    'period' => $period,
    'academic_session' => $sessionYear,
    'use_ai' => $useAi,
]);

// Optional external FastAPI AI microservice hook (env-gated, 8s timeout, seamless fallback)
$aiServiceUrl = rtrim(trim((string) nd_env('AI_SERVICE_URL', '')), '/');
if ($useAi && $hasFile && $aiServiceUrl !== '' && function_exists('curl_init') && !empty($_FILES['pdf_file']['tmp_name'])) {
    $aiEndpoint = $aiServiceUrl . '/extract-syllabus';
    $ch = curl_init($aiEndpoint);
    if ($ch !== false) {
        $headers = [];
        $aiKey = trim((string) nd_env('AI_SERVICE_API_KEY', ''));
        if ($aiKey !== '') {
            $headers[] = 'X-API-Key: ' . $aiKey;
        }
        $cFile = new CURLFile((string) $_FILES['pdf_file']['tmp_name'], 'application/pdf', 'syllabus.pdf');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => ['file' => $cFile],
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        $aiRaw = curl_exec($ch);
        $aiCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (is_string($aiRaw) && $aiCode >= 200 && $aiCode < 300) {
            $aiJson = json_decode($aiRaw, true);
            if (is_array($aiJson) && !empty($aiJson['ok'])) {
                $structured['ai_service'] = [
                    'used' => true,
                    'subjects_hint' => is_array($aiJson['subjects'] ?? null) ? $aiJson['subjects'] : [],
                ];
            }
        }
    }
}

nd_admin_json_exit(200, [
    'ok' => true,
    'data' => $structured,
]);
