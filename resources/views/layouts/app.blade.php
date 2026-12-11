@php
    $pageTitle = trim($__env->yieldContent('title', 'Dashboard'));
@endphp
@php
    $shellUser = \Illuminate\Support\Facades\Auth::user();
    $shellSubtitle = trim($__env->yieldContent('subtitle', match ($shellUser?->role) {
        'petugas' => 'Petugas Puskesmas',
        'dinkes' => 'Dinkes',
        'admin' => 'Admin HEALINK',
        default => '',
    }));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }} · HEALINK</title>
    @fonts('inter')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="healink-shell m-0 bg-canvas font-sans text-ink">
    <a href="#utama" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-healink-8 focus:bg-surface focus:p-2">
        Lewati ke konten
    </a>

    <div class="flex h-screen overflow-hidden bg-(image:--healink-shell-background)" x-data="healinkShell">
        <aside aria-label="Sidebar HEALINK" class="healink-rail hidden h-screen w-shell-rail shrink-0 flex-col justify-between gap-3 bg-shell-rail p-4 lg:flex"
                :class="{ 'is-collapsed': collapsed }">
            <x-ui.shell-navigation :page="$page ?? null" :user="$shellUser">@yield('sidebar')</x-ui.shell-navigation>
            <x-ui.button variant="outline" class="rail-toggle" x-on:click="toggleRail()" aria-label="Ubah lebar sidebar" x-bind:aria-expanded="String(!collapsed)">
                <span aria-hidden="true">⇔</span><span class="rail-label">Ringkas menu</span>
            </x-ui.button>
        </aside>

        <div class="flex min-h-0 min-w-0 flex-1 flex-col overflow-clip">
            <header class="healink-topbar mx-4 mt-4 flex h-shell-topbar shrink-0 items-center justify-between gap-3 rounded-healink-18 border border-shell-line bg-surface px-3 sm:px-shell-topbar-x md:mx-6 lg:mt-shell-top lg:mr-shell-right lg:ml-shell-left">
                <div class="flex min-w-0 items-center gap-3">
                    <x-ui.button variant="ghost" size="sm" class="lg:hidden" aria-label="Buka menu navigasi" aria-haspopup="dialog"
                                 aria-controls="healink-navigation" commandfor="healink-navigation" command="show-modal"
                                 x-on:click.prevent="openNavigation()">
                        <span class="grid gap-1" aria-hidden="true">
                            <span class="h-0.5 w-5 bg-current"></span>
                            <span class="h-0.5 w-5 bg-current"></span>
                            <span class="h-0.5 w-5 bg-current"></span>
                        </span>
                    </x-ui.button>
                    <div class="min-w-0">
                        <h1 class="line-clamp-2 text-h3 sm:text-h2">{{ $pageTitle }}</h1>
                        @if ($shellSubtitle)
                            <p class="truncate text-caption text-ink-muted sm:text-small" title="{{ $shellSubtitle }}">{{ $shellSubtitle }}</p>
                        @endif
                    </div>
                </div>
                @yield('topbar')
                <time class="shell-clock" aria-label="Waktu Indonesia Barat" x-text="clock">{{ now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y · H:i:s') }} WIB</time>
                <x-ui.shell-account :user="$shellUser" :versions="$versions ?? null" />
            </header>

            <main id="utama" tabindex="-1" class="min-h-0 min-w-0 flex-1 overflow-y-auto px-4 pt-5 pb-4 md:px-6 lg:pr-shell-right lg:pb-shell-bottom lg:pl-shell-left">
                @yield('content')
            </main>
        </div>

        <dialog id="healink-navigation" x-ref="navigation" aria-label="Menu HEALINK" x-on:click="closeOnBackdrop($event)"
                class="healink-drawer m-0 h-full max-h-none w-shell-rail max-w-[calc(100%-2rem)] overflow-y-auto bg-shell-rail px-6 pt-4 pb-6 text-ink">
            <form method="dialog" class="mb-4 flex justify-end">
                <x-ui.button variant="ghost" size="sm" type="submit" autofocus>Tutup menu</x-ui.button>
            </form>
            <x-ui.shell-navigation :page="$page ?? null" :user="$shellUser">
                @yield('mobile-sidebar', $__env->yieldContent('sidebar'))
            </x-ui.shell-navigation>
        </dialog>
    </div>

    @stack('scripts')
</body>
</html>
