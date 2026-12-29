<?php
declare(strict_types=1);

/**
 * Admin CSRF Protection Helper
 */

function nd_admin_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        nd_admin_start_session();
    }
    if (empty($_SESSION['nd_admin_csrf']) || !is_string($_SESSION['nd_admin_csrf'])) {
        $_SESSION['nd_admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['nd_admin_csrf'];
}

function nd_admin_verify_csrf(?string $submitted): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        nd_admin_start_session();
    }
    $expected = $_SESSION['nd_admin_csrf'] ?? '';
    if (!is_string($submitted) || $submitted === '' || !is_string($expected) || $expected === '') {
        return false;
    }
    return hash_equals($expected, $submitted);
}

function nd_admin_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . esc(nd_admin_csrf_token()) . '">';
}
