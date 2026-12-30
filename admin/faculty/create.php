<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$adminAuth = nd_require_admin();

if (!nd_admin_can('manage_faculty')) {
    nd_admin_flash_set('error', 'Your account does not have permission to add faculty profiles.');
    header('Location: ' . nd_admin_url('faculty/index.php'));
    exit;
}

$adminPageId = 'faculty-create';
$adminTitle = 'Add Faculty';
$adminBreadcrumbs = [
    ['label' => 'Faculty', 'href' => nd_admin_url('faculty/list.php')],
    ['label' => 'Add Faculty'],
];

$isEdit = false;
$formAction = nd_admin_url('actions/faculty-store.php');
$facultyRecord = null;

include dirname(__DIR__) . '/includes/header.php';
include __DIR__ . '/_form.php';
include dirname(__DIR__) . '/includes/footer.php';
