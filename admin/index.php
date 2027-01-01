<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require __DIR__ . '/login.php';
    exit;
}

require_once dirname(__DIR__) . '/includes/admin-login-alias.php';
