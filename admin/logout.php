<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

nd_admin_start_session();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
if (nd_is_https()) {
    header('Clear-Site-Data: "cache", "cookies", "storage"');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (nd_admin_verify_csrf($csrf)) {
        nd_admin_destroy_session();
    }
    header('Location: ' . nd_admin_url('login.php?logged_out=1'));
    exit;
}

// Allow token-signed GET logout fallback cleanly without leaving open CSRF logout
$getTok = (string) ($_GET['token'] ?? '');
if ($getTok !== '' && nd_admin_verify_csrf($getTok)) {
    nd_admin_destroy_session();
    header('Location: ' . nd_admin_url('login.php?logged_out=1'));
    exit;
}

header('Location: ' . nd_admin_url('dashboard.php'));
exit;
