<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (nd_admin_is_authenticated()) {
    header('Location: ' . nd_admin_url('dashboard.php'));
    exit;
}

header('Location: ' . nd_admin_url('login.php'));
exit;
