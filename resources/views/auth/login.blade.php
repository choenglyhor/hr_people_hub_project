<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | PeopleHub HR &amp; Payroll Portal (Laravel 11)</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-box">
        <div class="login-header">
            <div class="login-logo">PH</div>
            <h2>PeopleHub Portal</h2>
        </div>

        <div class="login-body">
            @if(session('error'))
                <div class="alert alert-danger">
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info">
                    <span>{{ session('info') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul style="margin: 0; padding-left: 18px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" class="form-control" value="{{ old('username') }}" placeholder="e.g. admin or john_dev" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••••••" required>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                    <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; cursor: pointer; color: var(--text-secondary); margin: 0;">
                        <input type="checkbox" name="remember" value="1">
                        Remember session
                    </label>
                </div>

                <div>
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
            Active Driver: <strong>{{ \Illuminate\Support\Facades\DB::getDriverName() === 'sqlsrv' ? 'Microsoft SQL Server (sqlsrv)' : 'Laravel SQLite Mirror' }}</strong>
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
