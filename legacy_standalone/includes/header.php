<?php
/**
 * Global Header Component
 * Project: HR & Payroll Management Portal (PeopleHub)
 */

require_once __DIR__ . '/auth_check.php';

$pageTitle = $pageTitle ?? 'PeopleHub Portal';
$activeDriver = Database::getActiveDriver();
$flash = get_flash();
$role = $_SESSION['role'] ?? 'Employee';
$fullName = $_SESSION['full_name'] ?? ($_SESSION['username'] ?? 'User');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | PeopleHub HR</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Optional Font Awesome or SVG Icons support -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<div class="app-wrapper">
    <!-- Role-Adaptive Sidebar -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Area -->
    <main class="app-main">
        <!-- Top App Header -->
        <header class="app-header no-print">
            <div class="header-left">
                <div class="header-title"><?= e($pageTitle) ?></div>
                <div class="header-db-badge" title="<?= e(Database::getConnectionMessage()) ?>">
                    <span class="dot"></span>
                    <span><?= e($activeDriver) ?></span>
                </div>
            </div>

            <div class="header-right">
                <div class="header-date">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align: -2px; margin-right: 4px;">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <?= date('l, F j, Y') ?>
                </div>

                <div class="header-user-badge">
                    <span class="role-badge role-<?= strtolower($role) ?>"><?= e($role) ?></span>
                    <span style="font-weight: 600; font-size: 13px; color: var(--text-primary);"><?= e($fullName) ?></span>
                </div>

                <a href="logout.php" class="btn btn-sm btn-secondary" onclick="return confirmAction('Are you sure you want to log out?');" title="Sign Out">
                    Sign Out
                </a>
            </div>
        </header>

        <!-- Content Body Wrapper -->
        <div class="app-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            <?php endif; ?>
