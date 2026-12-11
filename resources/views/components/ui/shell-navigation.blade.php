@props(['page' => null, 'user' => null])

@php
    $items = [
        'beranda' => ['Beranda', 'imgIkonBeranda'],
        'ringkasan' => ['Ringkasan', null],
        'pasien' => ['Pasien', 'imgIkoPasien'],
        'wilayah' => ['Wilayah', 'imgIkonWilayah'],
        'layanan' => ['Penyakit dan Layanan', 'imgIkonPenyakitDanLayanan'],
        'mutu' => ['Program dan Mutu', 'imgIkonProgramDanMutu'],
        'laporan' => [$user?->role === 'petugas' ? 'Pelaporan' : 'Monitoring Laporan', 'imgPlus'],
        'akun' => ['Pengaturan', 'imgIconSetting'],
    ];
    if ($user?->role === 'admin') {
        $items = array_map(fn ($label) => [$label, null], config('admin_pages'));
    }
    $active = in_array($page, ['audit', 'quality'], true) ? 'mutu' : ($page ?? 'beranda');
@endphp

<div class="healink-brand flex h-13 items-center gap-3 font-bold text-ink">
    <span class="healink-brand-mark" aria-hidden="true">
        <img src="{{ asset('design/imgHalf.svg') }}" alt="">
        <img src="{{ asset('design/imgGroup.svg') }}" alt="">
    </span>
    <span class="rail-label">HEALINK</span>
</div>

<nav aria-label="Navigasi utama" @class(['mt-4 flex flex-col', 'admin-navigation gap-2' => $user?->role === 'admin', 'gap-1.5' => $user?->role !== 'admin'])>
    @unless ($slot->isEmpty())
        {{ $slot }}
    @else
        @foreach ($user ? $items : array_slice($items, 0, 1, true) as $key => [$label, $icon])
            @php
                $filters = in_array($key, ['beranda', 'laporan', 'akun'], true) ? [] : request()->only(['facility', 'year', 'month', 'period']);
            @endphp
            <x-ui.sidebar-item :href="url('/').'?'.http_build_query(['page' => match ($key) { 'layanan' => 'penyakit', 'mutu' => 'program', default => $key }] + $filters)" :$label :active="$active === $key">
                <x-slot:icon>
                    @if ($user?->role === 'admin')
                        <svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            @switch($key)
                                @case('pengguna')
                                @case('akun')
                                    <circle cx="12" cy="7" r="4" />
                                    <path d="M4 21v-2a8 6 0 0 1 16 0v2" />
                                    @break
                                @case('tenggat')
                                @case('aktivitas')
                                    <path d="M5 2h9l5 5v15H5z M14 2v6h5 M8 12h8 M8 16h6" />
                                    @break
                                @case('notifikasi')
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 6v6l4 2" />
                                    @break
                                @default
                                    <rect x="2" y="4" width="20" height="16" rx="2" />
                                    <path d="M6 9h12 M6 14h12" />
                            @endswitch
                        </svg>
                    @elseif ($icon)
                        <img src="{{ asset('design/'.$icon.'.svg') }}" alt="" class="max-w-none">
                    @else
                        <span class="healink-summary-icon"><i></i><i></i><i></i><i></i></span>
                    @endif
                </x-slot:icon>
            </x-ui.sidebar-item>
        @endforeach
    @endunless
</nav>
