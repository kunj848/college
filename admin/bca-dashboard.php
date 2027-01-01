<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();
nd_require_permission('view_department', 'BCA');
require __DIR__ . '/bca-syllabus.php';
