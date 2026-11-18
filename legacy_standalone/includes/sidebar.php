<?php
/**
 * Role-Adaptive Sidebar Navigation Component
 * Project: HR & Payroll Management Portal (PeopleHub)
 */

if (!isset($_SESSION['user_id'])) {
    return;
}

$currentScript = basename($_SERVER['PHP_SELF']);
$userRole = $_SESSION['role'] ?? 'Employee';
$userName = $_SESSION['username'] ?? 'User';
$userFullName = $_SESSION['full_name'] ?? $userName;
$userInitial = strtoupper(substr($userFullName, 0, 1));
?>

<aside class="app-sidebar no-print">
    <!-- Brand / Logo -->
    <div class="sidebar-header">
        <div class="sidebar-logo">PH</div>
        <div class="sidebar-brand">
            <h1>PeopleHub</h1>
            <span>HR &amp; Payroll Portal</span>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        <div class="nav-section-title">Navigation</div>
        
        <a href="dashboard.php" class="nav-item <?= ($currentScript === 'dashboard.php') ? 'active' : '' ?>">
            <span class="nav-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="9"></rect>
                    <rect x="14" y="3" width="7" height="5"></rect>
                    <rect x="14" y="12" width="7" height="9"></rect>
                    <rect x="3" y="16" width="7" height="5"></rect>
                </svg>
            </span>
            <span>Dashboard</span>
        </a>

        <?php if ($userRole === 'Admin' || $userRole === 'HR'): ?>
            <!-- Admin / HR Management Links -->
            <div class="nav-section-title">Core Modules</div>

            <a href="employees.php" class="nav-item <?= ($currentScript === 'employees.php') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </span>
                <span>Employees</span>
            </a>

            <a href="attendance.php" class="nav-item <?= ($currentScript === 'attendance.php') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </span>
                <span>Attendance Logs</span>
            </a>

            <a href="leaves.php" class="nav-item <?= ($currentScript === 'leaves.php') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </span>
                <span>Leave Management</span>
            </a>

            <a href="payroll.php" class="nav-item <?= ($currentScript === 'payroll.php' || $currentScript === 'payslip.php') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                </span>
                <span>Payroll Engine</span>
            </a>

            <div class="nav-section-title">Database Engineering</div>

            <a href="audit_logs.php" class="nav-item <?= ($currentScript === 'audit_logs.php') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                </span>
                <span>Audit Trail (Triggers)</span>
            </a>

        <?php else: ?>
            <!-- Employee Self-Service Links -->
            <div class="nav-section-title">Self-Service</div>

            <a href="profile.php" class="nav-item <?= ($currentScript === 'profile.php') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </span>
                <span>My Profile</span>
            </a>

            <a href="attendance.php" class="nav-item <?= ($currentScript === 'attendance.php') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </span>
                <span>My Attendance</span>
            </a>

            <a href="leaves.php" class="nav-item <?= ($currentScript === 'leaves.php') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </span>
                <span>My Leaves</span>
            </a>

            <a href="payroll.php" class="nav-item <?= ($currentScript === 'payroll.php' || $currentScript === 'payslip.php') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                </span>
                <span>My Payslips</span>
            </a>
        <?php endif; ?>

        <div class="nav-section-title">Session</div>
        <a href="logout.php" class="nav-item" onclick="return confirmAction('Are you sure you want to log out?');">
            <span class="nav-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </span>
            <span>Sign Out</span>
        </a>
    </nav>

    <!-- User Info Card at bottom -->
    <div class="sidebar-footer">
        <div class="sidebar-user-avatar"><?= e($userInitial) ?></div>
        <div class="sidebar-user-info">
            <div class="sidebar-user-name" title="<?= e($userFullName) ?>"><?= e($userFullName) ?></div>
            <div class="sidebar-user-role"><?= e($userRole) ?> (<?= e($userName) ?>)</div>
        </div>
    </div>
</aside>
