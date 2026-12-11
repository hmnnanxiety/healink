@props(['title', 'page', 'versions' => []])
@php
    $user = auth()->user();
    $role = match ($user->role) {
        'petugas' => 'Petugas Puskesmas',
        'dinkes' => 'Dinas Kesehatan Kabupaten Kulon Progo',
        default => 'Admin HEALINK',
    };
    $menus = [
        'beranda' => ['Beranda', 'imgIkonBeranda'],
        'ringkasan' => ['Ringkasan', 'summary'],
        'pasien' => ['Pasien', 'imgIkoPasien'],
        'wilayah' => ['Wilayah', 'imgIkonWilayah'],
        'layanan' => ['Penyakit dan Layanan', 'imgIkonPenyakitDanLayanan'],
        'mutu' => ['Program dan Mutu', 'imgIkonProgramDanMutu'],
        'laporan' => [$user->role === 'petugas' ? 'Pelaporan' : 'Monitoring Laporan', 'imgPlus'],
        'akun' => ['Pengaturan', 'imgIconSetting'],
    ];
    $active = in_array($page, ['audit', 'quality'], true) ? 'mutu' : $page;
@endphp
<div class="portal">
    <aside class="rail">
        <x-brand />
        <nav aria-label="Navigasi utama">
            @foreach ($menus as $key => [$label, $icon])
                @php
                    $filters = in_array($key, ['beranda','laporan','akun'], true)
                        ? [] : request()->only(['facility', 'year', 'month', 'period']);
                @endphp
                <a href="{{ url('/').'?'.http_build_query(['page' => $key] + $filters) }}"
                   @if ($active === $key) aria-current="page" @endif>
                    <span class="nav-symbol" aria-hidden="true">
                        @if ($icon === 'summary')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M3 3v18h18M8 16v-5m5 5V6m5 10v-8"/>
                            </svg>
                        @else
                            <img src="{{ asset('design/'.$icon.'.svg') }}" alt="">
                        @endif
                    </span>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
    </aside>
    <div class="desk">
        <header class="bar">
            <div>
                <h1>{{ $title }}</h1>
                <small>{{ $role }}</small>
            </div>
            <div class="portal-tools">
            <x-report-notifications :user="$user" :versions="$versions" />
            @php($wib = now('Asia/Jakarta')->locale('id'))
            <time class="portal-clock" data-portal-clock datetime="{{ $wib->toIso8601String() }}">
                <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></svg>
                <span data-clock-date>{{ $wib->translatedFormat('l, j F Y') }}</span>
                <span data-clock-time>{{ $wib->format('H:i:s') }} WIB</span>
            </time>
            <a class="profile" href="{{ url('/?page=akun') }}" aria-label="Buka pengaturan akun">
                {{ ucfirst($user->role) }}
                <img src="{{ asset('design/imgAvatarNoProfile.svg') }}" alt="">
            </a>
            </div>
        </header>
        <main id="utama" tabindex="-1">{{ $slot }}</main>
    </div>
</div>
@once
    @push('scripts')
        <script>
            (() => {
                const clock = document.querySelector('[data-portal-clock]');
                const dateLabel = clock.querySelector("[data-clock-date]");
                const timeLabel = clock.querySelector("[data-clock-time]");
                const dateFormat = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
                });
                const timeFormat = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
                });
                function tick() {
                    const now = new Date();
                    clock.dateTime = now.toISOString();
                    dateLabel.textContent = dateFormat.format(now);
                    timeLabel.textContent = timeFormat.format(now) + ' WIB';
                }
                tick();
                setInterval(tick, 1000);
            })();
        </script>
    @endpush
@endonce
