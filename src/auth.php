<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function can_manage(string $section = ''): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }

    $roleId = (int) $user['role_id'];

    if ($roleId === 1) {
        return true;
    }

    if ($roleId === 2) {
        return in_array($section, [
            'clients',
            'orders',
            'bookings',
            'order_items',
            'payments',
            'print_files',
            'services',
        ], true);
    }

    return false;
}

function require_manage(string $section = ''): void
{
    require_login();

    if (!can_manage($section)) {
        http_response_code(403);
        exit('403 — Недостатньо прав для цієї дії.');
    }
}
