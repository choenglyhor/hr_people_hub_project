<?php
/**
 * Authentication & Security Middleware
 * Project: HR & Payroll Management Portal (PeopleHub)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

/**
 * Check if the user is logged in. If not, redirect to login page.
 */
function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php?error=" . urlencode("Please sign in to access the portal."));
        exit;
    }
}

/**
 * Check if current user possesses one of the allowed roles.
 */
function hasRole(array|string $roles): bool {
    if (!isset($_SESSION['role'])) {
        return false;
    }
    if (is_string($roles)) {
        $roles = [$roles];
    }
    return in_array($_SESSION['role'], $roles, true);
}

/**
 * Enforce role requirement. Redirect to dashboard if unauthorized.
 */
function requireRole(array|string $roles): void {
    requireLogin();
    if (!hasRole($roles)) {
        set_flash('danger', 'Access denied. You do not have permission to view that resource.');
        header("Location: dashboard.php");
        exit;
    }
}

/**
 * Generate or retrieve CSRF token for forms
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output HTML hidden input with CSRF token
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validate submitted CSRF token
 */
function verify_csrf(): bool {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            die("Security error: Invalid or expired CSRF token. Please reload and try again.");
        }
    }
    return true;
}

/**
 * Escape HTML output safely
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Set flash alert message
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

/**
 * Retrieve and clear flash alert message
 */
function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format currency
 */
function format_currency(float|int|string|null $amount): string {
    return '$' . number_format((float)($amount ?? 0), 2);
}

/**
 * Format date
 */
function format_date(?string $date): string {
    if (!$date) return '-';
    $ts = strtotime($date);
    return $ts ? date('M d, Y', $ts) : $date;
}

/**
 * Format time
 */
function format_time(?string $time): string {
    if (!$time) return '-';
    $ts = strtotime($time);
    return $ts ? date('h:i A', $ts) : $time;
}
