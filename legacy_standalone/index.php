<?php
/**
 * Authentication / Login Page
 * Project: HR & Payroll Management Portal (PeopleHub)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$errorMessage = '';
$infoMessage = $_GET['info'] ?? '';
if (isset($_GET['error'])) {
    $errorMessage = $_GET['error'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $errorMessage = 'Please enter both username and password.';
    } else {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("
                SELECT u.UserID, u.EmpID, u.Username, u.PasswordHash, u.Role, e.FullName, e.Status AS EmpStatus
                FROM Users u
                LEFT JOIN Employees e ON u.EmpID = e.EmpID
                WHERE u.Username = :username
            ");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['PasswordHash'])) {
                // Prevent login if employee is terminated
                if ($user['EmpStatus'] === 'Terminated' || $user['EmpStatus'] === 'Inactive') {
                    $errorMessage = 'Your employee account is currently marked as inactive or terminated. Please contact HR.';
                } else {
                    // Successful authentication
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['UserID'];
                    $_SESSION['emp_id'] = $user['EmpID'] ? (int)$user['EmpID'] : null;
                    $_SESSION['username'] = $user['Username'];
                    $_SESSION['role'] = $user['Role'];
                    $_SESSION['full_name'] = $user['FullName'] ?: $user['Username'];

                    // Update LastLogin timestamp
                    $updateStmt = $pdo->prepare(
                        Database::isSqlServer() 
                            ? "UPDATE dbo.Users SET LastLogin = GETDATE() WHERE UserID = :uid"
                            : "UPDATE Users SET LastLogin = datetime('now') WHERE UserID = :uid"
                    );
                    $updateStmt->execute([':uid' => $user['UserID']]);

                    header("Location: dashboard.php");
                    exit;
                }
            } else {
                $errorMessage = 'Invalid username or password. Please try again.';
            }
        } catch (Exception $e) {
            $errorMessage = 'Authentication system error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | PeopleHub HR &amp; Payroll Portal</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-box">
        <div class="login-header">
            <div class="login-logo">PH</div>
            <h2>PeopleHub Portal</h2>
            <p>Advanced SQL Server HR &amp; Payroll Management</p>
        </div>

        <div class="login-body">
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger">
                    <span><?= e($errorMessage) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($infoMessage)): ?>
                <div class="alert alert-info">
                    <span><?= e($infoMessage) ?></span>
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" class="form-control" placeholder="e.g. admin or john_dev" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••••••" required>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">
                        Sign In to Portal
                    </button>
                </div>
            </form>

            <!-- Quick Demo Credentials Box -->
            <div class="demo-credentials-box">
                <div style="font-weight: 700; margin-bottom: 6px; color: #1e293b;">
                    🎓 Quick Demo Logins (Password: <code>Password123!</code>):
                </div>
                <div style="display: flex; flex-direction: column; gap: 4px;">
                    <div>
                        <strong>Admin:</strong> 
                        <button type="button" class="demo-acc-btn" onclick="fillCredentials('admin')">admin</button>
                        <span>(Executive Leadership)</span>
                    </div>
                    <div>
                        <strong>HR:</strong> 
                        <button type="button" class="demo-acc-btn" onclick="fillCredentials('hr_manager')">hr_manager</button>
                        <span>(HR Director)</span>
                    </div>
                    <div>
                        <strong>Employee:</strong> 
                        <button type="button" class="demo-acc-btn" onclick="fillCredentials('john_dev')">john_dev</button>
                        <span>(Backend Engineer)</span>
                    </div>
                </div>
            </div>
        </div>

        <div style="padding: 12px; background: #f8fafc; border-top: 1px solid var(--border-color); text-align: center; font-size: 11.5px; color: var(--text-muted);">
            Active Engine: <strong><?= e(Database::getActiveDriver()) ?></strong>
        </div>
    </div>

    <script>
    function fillCredentials(user) {
        document.getElementById('username').value = user;
        document.getElementById('password').value = 'Password123!';
    }
    </script>
</body>
</html>
