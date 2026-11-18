<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PeopleHub Portal') | PeopleHub HR</title>

    <!-- Custom Enterprise Dashboard Stylesheet -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">

    <!-- Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @stack('styles')
</head>
<body>
<div class="app-wrapper">
    <!-- Role-Adaptive Sidebar Navigation -->
    @include('partials.sidebar')

    <!-- Main Content Application Region -->
    <main class="app-main">
        <!-- Top App Header -->
        @include('partials.header')

        <!-- Content Body Wrapper -->
        <div class="app-content">
            <!-- Flash Message Alerts -->
            @if(session('success'))
                <div class="alert alert-success">
                    <span>{{ session('success') }}</span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger">
                    <span>{{ session('error') }}</span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning">
                    <span>{{ session('warning') }}</span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info">
                    <span>{{ session('info') }}</span>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul style="margin: 0; padding-left: 18px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="alert-close" aria-label="Close">&times;</button>
                </div>
            @endif

            <!-- Main Page Content -->
            @yield('content')
        </div>

        <!-- App Footer -->
        @include('partials.footer')
    </main>
</div>

<!-- Core Client-Side Logic -->
<script src="{{ asset('assets/js/app.js') }}"></script>
<script>
    // Responsive Mobile Menu Toggle
    const mobileToggle = document.getElementById('mobileMenuToggle');
    const sidebar = document.getElementById('appSidebar');
    if (mobileToggle && sidebar) {
        mobileToggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }
</script>
@stack('scripts')
</body>
</html>
