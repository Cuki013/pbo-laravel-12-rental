<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="app">
        @include('partials.navbar')

        <div class="main">
            <header class="topbar">
                <div>
                    <h1 class="page-title">@yield('title')</h1>
                    @hasSection('subtitle')
                        <p class="page-subtitle">@yield('subtitle')</p>
                    @endif
                </div>
                <div class="topbar-actions">
                    @yield('actions')
                </div>
            </header>

            <main class="content">
                @include('partials.alert')

                @yield('content')
            </main>

            <footer class="footer">
                &copy; {{ date('Y') }} {{ config('app.name') }} &middot; Final Project Pemrograman Framework
            </footer>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
