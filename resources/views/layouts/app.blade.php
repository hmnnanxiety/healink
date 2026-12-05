
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Dashboard') | HEALINK</title>

    <link rel="stylesheet"
          href="{{ asset('healink/css/design-system.css') }}">

    <style>
        .dashboard-layout {
            display: grid;
            grid-template-columns: 260px minmax(0, 1fr);
            min-height: 100vh;
        }

        .sidebar {
            background: var(--surface);
            border-right: 1px solid var(--subtle);
            padding: 28px 20px;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-brand {
            font-size: 28px;
            font-weight: 800;
            color: var(--primary-hover);
            letter-spacing: 1px;
        }

        .sidebar-tagline {
            font-size: 10px;
            color: var(--text-secondary);
            margin-bottom: 36px;
        }

        .menu-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-secondary);
            letter-spacing: 1px;
            margin: 20px 12px 10px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            margin-bottom: 5px;
            color: var(--text-primary);
            border-radius: 10px;
            font-weight: 500;
        }

        .nav-link:hover,
        .nav-link.active {
            background: var(--accent);
            color: var(--text-primary);
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 24px;
        }

        .logout-button {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            background: white;
            border-radius: 8px;
            color: var(--text-primary);
        }

        .main-area {
            min-width: 0;
        }

        .navbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--surface);
            padding: 18px 32px;
            border-bottom: 1px solid var(--subtle);
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .avatar {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            background: var(--accent);
            border-radius: 50%;
            font-weight: 700;
        }

        .profile-role {
            font-weight: 600;
        }

        .profile-email {
            font-size: 11px;
            color: var(--text-secondary);
        }

        .main-content {
            padding: 32px;
        }

        @media (max-width: 768px) {
            .dashboard-layout {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: static;
                height: auto;
            }

            .navbar,
            .main-content {
                padding: 20px;
            }
        }
    </style>

    @stack('styles')
<script src="{{ asset('healink/js/chart.umd.js') }}"></script>
<link rel="stylesheet" href="{{ asset('healink/maps/leaflet.css') }}">
<script src="{{ asset('healink/js/leaflet.js') }}"></script>
</head>

<body>

<div class="dashboard-layout">

    <aside class="sidebar">

        <div class="sidebar-brand">HEALINK</div>

        <div class="sidebar-tagline">
            Connecting Health, Empowering Care.
        </div>

        <div class="menu-label">MENU UTAMA</div>

        
<nav>
    @php
        $menus = [
            'beranda' => 'Beranda',
            'ringkasan' => 'Ringkasan',
            'pasien' => 'Pasien',
            'wilayah' => 'Wilayah',
            'layanan' => 'Penyakit dan Layanan',
            'mutu' => 'Program dan Mutu',
        ];
    @endphp

    @foreach($menus as $key => $label)
    @php
    $menuParams = ['page' => $key];

    if ($key !== 'beranda') {
        $menuParams = array_merge(
            $menuParams,
            request()->only(['facility', 'year', 'month', 'period'])
        );
    }
@endphp
        <a
            class="nav-link {{
    (
        request('page', 'beranda') === $key
        || (
    $key === 'mutu'
    && in_array(request('page'), ['audit', 'quality'])
)
    ) ? 'active' : ''
}}"
            href="{{ url('/') . '?' . http_build_query($menuParams) }}"
        >
            {{ $label }}
        </a>
    @endforeach
</nav>


        <div class="menu-label">PELAPORAN</div>

        <nav>
            @if(auth()->user()->role === 'petugas')
                <a class="nav-link" href="{{ url('/#pelaporan') }}">
                    Pelaporan Bulanan
                </a>
            @endif

            @if(auth()->user()->role === 'dinkes')
                <a class="nav-link" href="{{ url('/#riwayat') }}">
                    Pemeriksaan Laporan
                </a>
            @endif

            <a class="nav-link" href="{{ url('/#riwayat') }}">
                Riwayat Laporan
            </a>
        </nav>

        <div class="sidebar-bottom">

            <form method="POST" action="{{ url('/logout') }}">
                @csrf

                <button class="logout-button" type="submit">
                    Keluar
                </button>
            </form>

        </div>

    </aside>

    <div class="main-area">

        <header class="navbar">

            <div>
                Dashboard / @yield('title', 'Beranda')
            </div>

            <div class="profile">

                <div class="avatar">
                    {{ strtoupper(substr(auth()->user()->email, 0, 1)) }}
                </div>

                <div>
                    <div class="profile-role">
                        {{ auth()->user()->role === 'petugas'
                            ? 'Petugas Puskesmas'
                            : 'Dinas Kesehatan' }}
                    </div>

                    <div class="profile-email">
                        {{ auth()->user()->email }}
                    </div>
                </div>

            </div>

        </header>

        <main class="main-content">
            @yield('content')
        </main>

    </div>

</div>

@stack('scripts')

</body>
</html>
