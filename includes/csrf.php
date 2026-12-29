<?php

declare(strict_types=1);

require_once __DIR__ . '/session.php';

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validasiCsrfToken(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function cekCsrfToken(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $rawToken = $_POST['csrf_token'] ?? null;
    $token = is_string($rawToken) ? $rawToken : null;

    if (!validasiCsrfToken($token)) {
        http_response_code(403);
        exit('403 - CSRF Token tidak valid.');
    }
}

function csrfField(): string
{
    $token = htmlspecialchars(getCsrfToken(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}
