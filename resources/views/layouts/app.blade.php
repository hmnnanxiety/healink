<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') | HEALINK</title>
    <link rel="stylesheet" href="{{ asset('healink/css/design-system.css') }}">
    <link rel="stylesheet" href="{{ asset('healink/maps/leaflet.css') }}">
    @stack('styles')
    <script src="{{ asset('healink/js/chart.umd.js') }}"></script>
    <script src="{{ asset('healink/js/leaflet.js') }}"></script>
</head>
<body>
    <a class="skip-link" href="#konten">Langsung ke konten</a>
    <div class="dashboard-layout">
        <x-sidebar />
        <div class="main-area">
            <header class="navbar">
                <strong>@yield('title', 'Beranda')</strong>
                <div class="profile">
                    <img src="{{ asset('healink/images/imgAvatarNoProfile.svg') }}" width="40" height="40" alt="">
                    <span>{{ ['admin' => 'Admin HEALINK', 'petugas' => 'Petugas Puskesmas', 'dinkes' => 'Dinas Kesehatan'][auth()->user()->role] ?? 'Pengguna' }}
                        <small>{{ auth()->user()->email }}</small>
                    </span>
                </div>
            </header>
            <main id="konten" tabindex="-1">
                <x-validation-errors />
                @yield('content')
            </main>
        </div>
    </div>
    <script type="module" src="{{ asset('healink/js/navigation.js') }}"></script>
    @stack('scripts')
</body>
</html>
