<?php
declare(strict_types=1);

/**
 * N.D. Nakum Nursing & B.C.A. College
 * Static Admission Inquiry Configuration, .env Loader, CSRF, Validation & WhatsApp Cloud Payload
 * (100% Database-Free)
 */

if (!defined('ADMISSION_BASE_DIR')) {
    define('ADMISSION_BASE_DIR', dirname(__DIR__));
}

require_once __DIR__ . '/env.php';

const ADMISSION_CONTACT_NAME = 'Admissions Desk';
const ADMISSION_WA_RECEIVER_INTL = '919512688910';
const ADMISSION_WA_RECEIVER_DISPLAY = '+91 9512688910';
const ADMISSION_DEFAULT_MESSAGE = 'Please share the admission details for my selected course.';

function nd_admission_ensure_session(): void
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        $isHttps = nd_is_https() && (nd_env_bool('SESSION_SECURE', false) || nd_is_production());
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $isHttps,
        ]);
        @session_start();

        // Fallback if php.ini points to an inaccessible directory (e.g. restricted CLI/XAMPP tmp)
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $fallbackDir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'ndnakum_sessions';
            if (!is_dir($fallbackDir)) {
                @mkdir($fallbackDir, 0700, true);
            }
            if (is_dir($fallbackDir)) {
                @session_save_path($fallbackDir);
                @session_start();
            }
        }
    }
}

function nd_admission_csrf_token(): string
{
    nd_admission_ensure_session();
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (empty($_SESSION['nd_adm_csrf']) || !is_string($_SESSION['nd_adm_csrf'])) {
            $_SESSION['nd_adm_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['nd_adm_csrf'];
    }
    return '';
}

function nd_admission_verify_csrf(?string $token): bool
{
    nd_admission_ensure_session();
    if (!is_string($token) || $token === '' || empty($_SESSION['nd_adm_csrf'])) {
        return false;
    }
    return hash_equals((string) $_SESSION['nd_adm_csrf'], $token);
}

/**
 * Loads key=value pairs from an external .env file if available.
 * Never overwrites real OS/web-server environment variables.
 */
function nd_admission_load_env_file(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $candidates = [];
    $explicit = getenv('NDNAKUM_ENV_FILE');
    if (is_string($explicit) && $explicit !== '') {
        $candidates[] = $explicit;
    }
    // Recommended production location: one folder above public webroot
    $candidates[] = dirname(ADMISSION_BASE_DIR) . DIRECTORY_SEPARATOR . 'ndnakum-secrets' . DIRECTORY_SEPARATOR . '.env';
    // Fallback local XAMPP .env inside workspace (protected by .htaccess and .gitignore)
    $candidates[] = ADMISSION_BASE_DIR . DIRECTORY_SEPARATOR . '.env';

    foreach ($candidates as $file) {
        if (!is_string($file) || $file === '' || !is_file($file) || !is_readable($file)) {
            continue;
        }
        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            continue;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#' || strpos($trimmed, '=') === false) {
                continue;
            }
            [$k, $v] = explode('=', $trimmed, 2);
            $key = trim($k);
            $val = trim($v);
            if ($val !== '' && (($val[0] === '"' && substr($val, -1) === '"') || ($val[0] === "'" && substr($val, -1) === "'"))) {
                $val = substr($val, 1, -1);
            }
            if ($key !== '' && getenv($key) === false && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
            }
        }
        break;
    }
}

function nd_admission_get_env_var(string $key, string $default = ''): string
{
    return nd_env($key, $default);
}

function nd_admission_env(): array
{
    return [
        'token' => nd_admission_get_env_var('WA_TOKEN', ''),
        'phone_id' => nd_admission_get_env_var('WA_PHONE_ID', ''),
        'version' => nd_admission_get_env_var('WA_VERSION', 'v21.0'),
        'language' => nd_admission_get_env_var('WA_LANGUAGE', 'en_US'),
        'receiver' => ADMISSION_WA_RECEIVER_INTL,
        'template' => nd_admission_get_env_var('WA_TEMPLATE', 'nakum_admission_inquiry'),
        'message_type' => strtolower(nd_admission_get_env_var('WA_MESSAGE_TYPE', 'template')),
    ];
}

function nd_admission_is_api_configured(): bool
{
    $env = nd_admission_env();
    return $env['token'] !== ''
        && $env['phone_id'] !== ''
        && $env['version'] !== ''
        && $env['template'] !== ''
        && $env['receiver'] !== ''
        && $env['phone_id'] !== $env['receiver'];
}

function nd_admission_nursing_courses(): array
{
    return [
        'B.Sc. Nursing (MKBU) — Bachelor of Science in Nursing' => 'B.Sc. Nursing (MKBU) — Bachelor of Science in Nursing',
        'M.Sc. Nursing (MKBU) — Master of Science in Nursing' => 'M.Sc. Nursing (MKBU) — Master of Science in Nursing',
        'PBBSc Nursing (MKBU) — Post Basic Bachelor of Science in Nursing' => 'PBBSc Nursing (MKBU) — Post Basic Bachelor of Science in Nursing',
        'ANM (GNC) — Auxiliary Nurse Midwifery' => 'ANM (GNC) — Auxiliary Nurse Midwifery',
        'GNM (GNC) — General Nursing and Midwifery' => 'GNM (GNC) — General Nursing and Midwifery',
    ];
}

function nd_admission_normalize_indian_mobile(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (strlen($digits) === 12 && strpos($digits, '91') === 0) {
        $digits = substr($digits, 2);
    } elseif (strlen($digits) === 11 && $digits[0] === '0') {
        $digits = substr($digits, 1);
    }
    if (preg_match('/^[6-9][0-9]{9}$/', $digits)) {
        return $digits;
    }
    return '';
}

function nd_admission_collapse_whitespace(string $value): string
{
    $cleaned = preg_replace('/\s+/u', ' ', trim($value));
    return is_string($cleaned) ? $cleaned : trim($value);
}

/**
 * Validates and normalizes submitted admission inquiry fields (English + Gujarati UTF-8).
 * Returns ['ok' => bool, 'errors' => array, 'data' => array]
 */
function nd_admission_validate_payload(array $input): array
{
    $errors = [];

    // 1. Full Name (English & Gujarati, reject numeric-only, max 80)
    $name = nd_admission_collapse_whitespace((string) ($input['student_name'] ?? ''));
    if ($name === '') {
        $errors['student_name'] = 'Please enter your full name.';
    } elseif (mb_strlen($name, 'UTF-8') > 80) {
        $errors['student_name'] = 'Full name must be 80 characters or fewer.';
    } elseif (preg_match('/^[0-9\s\.\-\']+$/u', $name) || !preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\s.\'\-]{1,79}$/u', $name)) {
        $errors['student_name'] = 'Please enter a valid name using letters (English or Gujarati).';
    }

    // 2. City / Town (English & Gujarati, max 60)
    $city = nd_admission_collapse_whitespace((string) ($input['student_city'] ?? ''));
    if ($city === '') {
        $errors['student_city'] = 'Please enter your city or town.';
    } elseif (mb_strlen($city, 'UTF-8') > 60) {
        $errors['student_city'] = 'City / Town must be 60 characters or fewer.';
    } elseif (preg_match('/^[0-9\s\.\-\']+$/u', $city) || !preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\s.\'\-()]{1,59}$/u', $city)) {
        $errors['student_city'] = 'Please enter a valid city or town name.';
    }

    // 3. Contact Number (exact 10-digit Indian mobile starting 6-9)
    $phoneRaw = (string) ($input['student_phone'] ?? '');
    $phoneDigits = nd_admission_normalize_indian_mobile($phoneRaw);
    if ($phoneDigits === '') {
        $errors['student_phone'] = 'Please enter a valid 10-digit mobile number.';
    }

    // 4. Department Allowlist (BCA or Nursing)
    $deptKey = strtolower(trim((string) ($input['department'] ?? '')));
    $deptLabels = [
        'bca' => 'Computer Applications',
        'nursing' => 'Nursing & Healthcare Sciences',
    ];
    if (!array_key_exists($deptKey, $deptLabels)) {
        $errors['department'] = 'Please select your preferred department.';
    }

    // 5. Course Resolution & Validation
    $course = '';
    if ($deptKey === 'bca') {
        $course = 'Bachelor of Computer Applications (BCA)';
    } elseif ($deptKey === 'nursing') {
        $rawCourse = nd_admission_collapse_whitespace((string) ($input['nursing_course'] ?? ''));
        $allowedNursing = nd_admission_nursing_courses();
        if (!array_key_exists($rawCourse, $allowedNursing)) {
            $errors['nursing_course'] = 'Please select your preferred Nursing course.';
        } else {
            $course = $allowedNursing[$rawCourse];
        }
    }

    // 6. Optional Additional Message (max 240 chars)
    $rawMsg = nd_admission_collapse_whitespace((string) ($input['student_message'] ?? ''));
    if (mb_strlen($rawMsg, 'UTF-8') > 240) {
        $errors['student_message'] = 'Inquiry message must be 240 characters or fewer.';
    }
    $finalMsg = $rawMsg !== '' ? $rawMsg : ADMISSION_DEFAULT_MESSAGE;

    // 7. Consent Verification
    $consentRaw = $input['consent'] ?? false;
    $consentOk = ($consentRaw === true || $consentRaw === 1 || $consentRaw === '1' || $consentRaw === 'true' || $consentRaw === 'on');
    if (!$consentOk) {
        $errors['consent'] = 'Please confirm consent to share your inquiry via WhatsApp.';
    }

    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors, 'data' => []];
    }

    $formattedName = mb_strtoupper($name, 'UTF-8');
    $formattedCity = preg_replace_callback('/(^|[\s\-])([a-z])/u', static function (array $m): string {
        return $m[1] . strtoupper($m[2]);
    }, $city) ?? $city;
    $formattedMsg = preg_replace_callback('/^[a-z]/u', static function (array $m): string {
        return strtoupper($m[0]);
    }, $finalMsg) ?? $finalMsg;

    return [
        'ok' => true,
        'errors' => [],
        'data' => [
            'student_name' => $formattedName,
            'student_city' => $formattedCity,
            'student_phone_digits' => $phoneDigits,
            'student_phone_formatted' => '+91 ' . $phoneDigits,
            'department_key' => $deptKey,
            'department' => $deptLabels[$deptKey],
            'course' => $course,
            'student_message' => $formattedMsg,
        ],
    ];
}

function nd_admission_ist_timestamp(): array
{
    $dt = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
    return [
        'date' => $dt->format('d-m-Y'),
        'time' => $dt->format('h:i A'),
    ];
}

/**
 * Formats the plain/formatted inquiry body for WhatsApp Cloud API `text` mode.
 */
function nd_admission_build_text_body(array $clean): string
{
    $ist = nd_admission_ist_timestamp();
    $heavyBar = str_repeat('━', 20);
    $lightBar = str_repeat('─', 20);
    $formattedName = mb_strtoupper((string) $clean['student_name'], 'UTF-8');
    return implode("\n", [
        '*N.D. NAKUM NURSING & B.C.A. COLLEGE*',
        '_New Admission Inquiry_',
        $heavyBar,
        '',
        '◆ *STUDENT DETAILS*',
        '• *Full Name:* ' . $formattedName,
        '• *City / Town:* ' . $clean['student_city'],
        '• *Contact No.:* ' . $clean['student_phone_formatted'],
        '',
        '◆ *ACADEMIC DETAILS*',
        '• *Department:* ' . $clean['department'],
        '• *Course:* ' . $clean['course'],
        '',
        '◆ *INQUIRY MESSAGE*',
        $clean['student_message'],
        '',
        $lightBar,
        '• *Date & Time:* ' . $ist['date'] . ' | ' . $ist['time'] . ' IST',
        '• *Campus:* Nesda Road, Sihor, Bhavnagar',
        '• *Source:* Official College Website',
    ]);
}

/**
 * Builds the official Meta Graph API payload:
 * - `template` (default): uses approved template `nakum_admission_inquiry` with {{1}}..{{8}}
 * - `text`: direct text message (requires an open 24-hour WhatsApp service window)
 */
function nd_admission_build_cloud_payload(array $clean, array $env): array
{
    if (($env['message_type'] ?? 'template') === 'text') {
        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $env['receiver'],
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => nd_admission_build_text_body($clean),
            ],
        ];
    }

    $ist = nd_admission_ist_timestamp();
    $params = [
        ['type' => 'text', 'text' => $clean['student_name']],
        ['type' => 'text', 'text' => $clean['student_city']],
        ['type' => 'text', 'text' => $clean['student_phone_formatted']],
        ['type' => 'text', 'text' => $clean['department']],
        ['type' => 'text', 'text' => $clean['course']],
        ['type' => 'text', 'text' => $clean['student_message']],
        ['type' => 'text', 'text' => $ist['date']],
        ['type' => 'text', 'text' => $ist['time']],
    ];

    return [
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'individual',
        'to' => $env['receiver'],
        'type' => 'template',
        'template' => [
            'name' => $env['template'],
            'language' => ['code' => $env['language']],
            'components' => [
                [
                    'type' => 'body',
                    'parameters' => $params,
                ],
            ],
        ],
    ];
}

/**
 * Public-safe configuration serialized to the admission form attribute (NEVER includes WA_TOKEN or WA_PHONE_ID).
 */
function nd_admission_public_config(string $endpointUrl): array
{
    $env = nd_admission_env();
    return [
        'apiEnabled' => nd_admission_is_api_configured(),
        'receiver' => $env['receiver'],
        'receiverDisplay' => ADMISSION_WA_RECEIVER_DISPLAY,
        'endpoint' => $endpointUrl,
        'csrfToken' => nd_admission_csrf_token(),
        'defaultMessage' => ADMISSION_DEFAULT_MESSAGE,
        'nursingCourses' => array_values(nd_admission_nursing_courses()),
    ];
}
