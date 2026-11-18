@php
    $user = Auth::user();
    $role = $user->Role ?? 'Employee';
    $name = $user->employee ? $user->employee->FullName : $user->Username;
    $dbDriver = \Illuminate\Support\Facades\DB::getDriverName();
    $driverLabel = ($dbDriver === 'sqlsrv') ? 'MSSQL (sqlsrv)' : 'Laravel SQLite Mirror';
@endphp

<header class="app-header no-print">
    <div class="header-left">
        <!-- Mobile Sidebar Toggle -->
        <button type="button" class="mobile-toggle-btn no-print" id="mobileMenuToggle" aria-label="Toggle Navigation">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>

        <div class="header-title">{{ $pageTitle ?? 'Dashboard' }}</div>

        <div class="header-db-badge" title="Active Database Connection: {{ $dbDriver }}">
            <span class="dot"></span>
            <span>{{ $driverLabel }}</span>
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
            {{ now()->format('l, F j, Y') }}
        </div>

        <div class="header-user-badge">
            <span class="role-badge role-{{ strtolower($role) }}">{{ $role }}</span>
            <span style="font-weight: 600; font-size: 13px; color: var(--text-primary);">{{ $name }}</span>
        </div>

        <button type="button" class="btn btn-sm btn-secondary" onclick="if(confirm('Are you sure you want to log out?')) document.getElementById('logoutForm').submit();" title="Sign Out">
            Sign Out
        </button>
    </div>
</header>
