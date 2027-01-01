<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/admin/includes/auth.php';

function nd_admin_alias_base_path(): string
{
    $requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (!is_string($requestPath) || $requestPath === '') {
        return '';
    }

    $suffixes = [
        '/superadmin/admin/login.php',
        '/superadmin/login.php',
        '/superadmin/index.php',
        '/superadmin/',
        '/superadmin',
        '/admin/index.php',
        '/admin/',
        '/admin',
        '/login.php',
    ];
    foreach ($suffixes as $suffix) {
        if (strlen($requestPath) >= strlen($suffix)
            && strcasecmp(substr($requestPath, -strlen($suffix)), $suffix) === 0) {
            return rtrim(substr($requestPath, 0, -strlen($suffix)), '/');
        }
    }
    return '';
}

$basePath = nd_admin_alias_base_path();
$target = rtrim($basePath, '/') . '/admin/';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require dirname(__DIR__) . '/admin/login.php';
    exit;
}

if (nd_admin_is_authenticated()) {
    header('Location: ' . $target . nd_admin_dashboard_route(nd_admin_current_role()), true, 302);
    exit;
}

header('Location: ' . $target . 'login.php', true, 302);
exit;
