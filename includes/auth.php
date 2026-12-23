<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function isCustomerLoggedIn(): bool
{
    return !empty($_SESSION['customer_logged_in']) && $_SESSION['customer_logged_in'] === true;
}

function requireCustomer(string $redirectTarget = 'index.php'): void
{
    if (!isCustomerLoggedIn() && !isAdminLoggedIn()) {
        $next = urlencode($redirectTarget);
        header("Location: customer_login.php?next={$next}");
        exit;
    }
}

function requireAdmin(string $redirectTarget = 'admin.php'): void
{
    if (!isAdminLoggedIn()) {
        $next = urlencode($redirectTarget);
        header("Location: login.php?next={$next}");
        exit;
    }
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
