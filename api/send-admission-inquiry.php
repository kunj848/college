<?php
declare(strict_types=1);

/**
 * N.D. Nakum Nursing & B.C.A. College
 * WhatsApp Business Cloud API Admission Inquiry Endpoint
 * - Database-free JSON AJAX handler
 * - CSRF, honeypot, rate-limit, duplicate guard, server validation & cURL Meta Graph POST
 */

require_once dirname(__DIR__) . '/includes/admission-config.php';
@ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function nd_json_exit(int $statusCode, array $payload): void
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_json_exit(405, [
        'ok' => false,
        'code' => 'METHOD_NOT_ALLOWED',
        'message' => 'Invalid request method.',
    ]);
}

// Guard request payload size (max 8 KB)
$contentLen = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLen > 8192) {
    nd_json_exit(413, [
        'ok' => false,
        'code' => 'PAYLOAD_TOO_LARGE',
        'message' => 'Request payload exceeds allowed size.',
    ]);
}

$rawBody = file_get_contents('php://input', false, null, 0, 8193);
if ($rawBody === false || strlen($rawBody) > 8192) {
    nd_json_exit(400, [
        'ok' => false,
        'code' => 'INVALID_BODY',
        'message' => 'Unable to read request body.',
    ]);
}

$decoded = json_decode($rawBody, true);
if (!is_array($decoded)) {
    nd_json_exit(400, [
        'ok' => false,
        'code' => 'INVALID_JSON',
        'message' => 'Invalid JSON request format.',
    ]);
}

// Honeypot spam trap
if (!empty($decoded['website_url'])) {
    nd_json_exit(400, [
        'ok' => false,
        'code' => 'SPAM_REJECTED',
        'message' => 'Submission could not be processed.',
    ]);
}

// CSRF verification
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($decoded['csrf_token'] ?? '');
if (!nd_admission_verify_csrf(is_string($csrfToken) ? $csrfToken : '')) {
    nd_json_exit(403, [
        'ok' => false,
        'code' => 'CSRF_INVALID',
        'fallback' => true,
        'message' => 'Your security session expired. Please refresh the page or continue through WhatsApp manually.',
    ]);
}

// Privacy-preserving rate limit (max 5 requests per 10 minutes per hashed IP)
$ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . ADMISSION_BASE_DIR);
$rateFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'nd_adm_rl_' . substr($ipHash, 0, 24) . '.json';
$now = time();
$timestamps = [];
if (is_file($rateFile)) {
    $stored = @json_decode((string) @file_get_contents($rateFile), true);
    if (is_array($stored)) {
        foreach ($stored as $ts) {
            if (is_int($ts) && ($now - $ts) < 600) {
                $timestamps[] = $ts;
            }
        }
    }
}
if (count($timestamps) >= 5) {
    nd_json_exit(429, [
        'ok' => false,
        'code' => 'RATE_LIMITED',
        'fallback' => true,
        'message' => 'Too many inquiry attempts. Please wait a few minutes or continue through WhatsApp manually.',
    ]);
}
$timestamps[] = $now;
@file_put_contents($rateFile, json_encode($timestamps), LOCK_EX);

// Server-side validation (English + Gujarati UTF-8 + allowlists)
$validation = nd_admission_validate_payload($decoded);
if (!$validation['ok']) {
    nd_json_exit(422, [
        'ok' => false,
        'code' => 'VALIDATION_FAILED',
        'message' => 'Please complete all required fields.',
        'errors' => $validation['errors'],
    ]);
}
$clean = $validation['data'];

// Duplicate submission guard (same normalized payload within 30s in session)
$payloadFingerprint = hash('sha256', json_encode($clean));
if (
    isset($_SESSION['nd_adm_last_hash'], $_SESSION['nd_adm_last_time'])
    && hash_equals((string) $_SESSION['nd_adm_last_hash'], $payloadFingerprint)
    && ($now - (int) $_SESSION['nd_adm_last_time']) < 30
) {
    nd_json_exit(429, [
        'ok' => false,
        'code' => 'DUPLICATE_SUBMISSION',
        'message' => 'This inquiry was just submitted. Please wait 30 seconds before sending again.',
    ]);
}

// Verify Cloud API configuration before calling Meta Graph API
if (!nd_admission_is_api_configured()) {
    nd_json_exit(503, [
        'ok' => false,
        'code' => 'API_NOT_CONFIGURED',
        'fallback' => true,
        'message' => 'Automatic WhatsApp API is not configured. Please continue through WhatsApp manually.',
    ]);
}

if (!function_exists('curl_init')) {
    nd_json_exit(500, [
        'ok' => false,
        'code' => 'CURL_MISSING',
        'fallback' => true,
        'message' => 'We could not confirm your submission. Please continue through WhatsApp manually.',
    ]);
}

$env = nd_admission_env();
$endpoint = sprintf(
    'https://graph.facebook.com/%s/%s/messages',
    rawurlencode($env['version']),
    rawurlencode($env['phone_id'])
);
$cloudBody = nd_admission_build_cloud_payload($clean, $env);
$jsonBody = json_encode($cloudBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$ch = curl_init($endpoint);
if ($ch === false) {
    nd_json_exit(502, [
        'ok' => false,
        'code' => 'WA_API_FAILED',
        'fallback' => true,
        'message' => 'We could not confirm your submission. Please continue through WhatsApp manually.',
    ]);
}

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $env['token'],
        'Content-Type: application/json',
        'Accept: application/json',
    ],
    CURLOPT_POSTFIELDS => $jsonBody,
    CURLOPT_CONNECTTIMEOUT => 6,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
]);

$responseRaw = curl_exec($ch);
$curlErrNo = curl_errno($ch);
$httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($curlErrNo !== 0 || $responseRaw === false || $httpStatus < 200 || $httpStatus >= 300) {
    nd_json_exit(502, [
        'ok' => false,
        'code' => 'WA_API_FAILED',
        'fallback' => true,
        'message' => 'We could not confirm your submission. Please continue through WhatsApp manually.',
    ]);
}

$apiData = json_decode($responseRaw, true);
$messageId = is_array($apiData) && !empty($apiData['messages'][0]['id']) && is_string($apiData['messages'][0]['id'])
    ? $apiData['messages'][0]['id']
    : '';

if ($messageId === '') {
    nd_json_exit(502, [
        'ok' => false,
        'code' => 'WA_NO_MESSAGE_ID',
        'fallback' => true,
        'message' => 'We could not confirm your submission. Please continue through WhatsApp manually.',
    ]);
}

$_SESSION['nd_adm_last_hash'] = $payloadFingerprint;
$_SESSION['nd_adm_last_time'] = $now;

nd_json_exit(200, [
    'ok' => true,
    'message_id' => $messageId,
    'message' => 'Your admission inquiry has been accepted for sending through WhatsApp.',
]);
