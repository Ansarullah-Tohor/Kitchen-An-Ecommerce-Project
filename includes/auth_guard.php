<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/validators.php';

function kitchen_is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
}

function kitchen_require_login(string $redirectUrl = '/kitchen/auth.php'): void
{
    if (!kitchen_is_logged_in()) {
        $_SESSION['shop_flash'] = 'Please log in first to continue.';
        $_SESSION['shop_flash_type'] = 'danger';
        header('Location: ' . $redirectUrl);
        exit;
    }
}

function kitchen_current_role(): string
{
    if (!kitchen_is_logged_in()) {
        return '';
    }

    $role = strtolower(trim((string)($_SESSION['role'] ?? $_SESSION['user_role'] ?? '')));
    if ($role !== '') {
        return $role;
    }

    global $pdo;
    if (isset($pdo) && $pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ? LIMIT 1");
            $stmt->execute([(int)$_SESSION['user_id']]);
            $dbRole = strtolower(trim((string)$stmt->fetchColumn()));
            if ($dbRole !== '') {
                $_SESSION['role'] = $dbRole;
                return $dbRole;
            }
        } catch (Throwable $e) {
            // Fallback if role lookup fails
        }
    }

    return '';
}

function kitchen_is_admin(): bool
{
    return kitchen_current_role() === 'admin';
}

function require_admin(string $redirectUrl = '/kitchen/index.php'): void
{
    if (!kitchen_is_logged_in()) {
        $_SESSION['shop_flash'] = 'Please log in as an admin to access the Admin Panel.';
        $_SESSION['shop_flash_type'] = 'danger';
        header('Location: /kitchen/auth.php');
        exit;
    }

    if (!kitchen_is_admin()) {
        $_SESSION['shop_flash'] = 'Access denied. Admin privileges are required.';
        $_SESSION['shop_flash_type'] = 'danger';
        header('Location: ' . $redirectUrl);
        exit;
    }
}

function kitchen_validate_phone(string $rawPhone, string &$cleanPhone, string &$errorMsg): bool
{
    $cleanPhone = normalize_bd_phone($rawPhone);

    if ($cleanPhone === '') {
        $errorMsg = 'Phone number is required.';
        return false;
    }

    if (!is_valid_bd_phone($cleanPhone)) {
        $errorMsg = 'Enter a valid 11-digit Bangladeshi mobile number (e.g., 01712345678). Letters and symbols are not allowed.';
        return false;
    }

    $errorMsg = '';
    return true;
}