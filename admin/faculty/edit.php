<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
$adminAuth = nd_require_admin();

$id = trim((string) ($_GET['id'] ?? ''));
$facultyRecord = $id !== '' ? nd_faculty_find($id) : null;
if (!$facultyRecord) {
    nd_admin_flash_set('error', 'Faculty profile not found.');
    header('Location: ' . nd_admin_url('faculty/list.php'));
    exit;
}
if (!nd_admin_can('manage_faculty', (string) ($facultyRecord['department'] ?? ''))) {
    nd_admin_flash_set('error', 'You do not have permission to edit this faculty profile.');
    header('Location: ' . nd_admin_url('faculty/list.php'));
    exit;
}

$adminPageId = 'faculty-edit';
$adminTitle = 'Edit Faculty: ' . (string) ($facultyRecord['display_name'] ?? '');
$adminBreadcrumbs = [
    ['label' => 'Faculty', 'href' => nd_admin_url('faculty/list.php')],
    ['label' => 'Edit Faculty'],
];

$isEdit = true;
$formAction = nd_admin_url('actions/faculty-update.php');

include dirname(__DIR__) . '/includes/header.php';
include __DIR__ . '/_form.php';
include dirname(__DIR__) . '/includes/footer.php';
