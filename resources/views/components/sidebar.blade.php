@php
    $items = [
        'beranda' => ['Beranda', 'imgIkonBeranda'],
        'ringkasan' => ['Ringkasan', null],
        'pasien' => ['Pasien', 'imgIkoPasien'],
        'wilayah' => ['Wilayah', 'imgIkonWilayah'],
        'layanan' => ['Penyakit dan Layanan', 'imgIkonPenyakitDanLayanan'],
        'mutu' => ['Program dan Mutu', 'imgIkonProgramDanMutu'],
    ];
    $page = request('page', 'beranda');
    $active = in_array($page, ['audit', 'quality'], true) ? 'mutu' : $page;
@endphp
<aside class="sidebar">
    <div class="sidebar-heading">
        <x-brand />
        <button type="button" class="secondary-button" id="menu-toggle" aria-expanded="true" aria-controls="sidebar-links" hidden>Menu</button>
    </div>
    <div id="sidebar-links">
    <nav aria-label="Navigasi utama">
        @foreach ($items as $key => [$label, $icon])
            <a href="{{ url('/') }}?{{ http_build_query(['page' => $key] + ($key === 'beranda' ? [] : request()->only(['facility','year','month','period']))) }}"
               @if ($active === $key) aria-current="page" @endif>
                @if ($icon)
                    <img src="{{ asset('healink/images/'.$icon.'.svg') }}" alt="">
                @else
                    <span class="summary-icon" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                @endif
                {{ $label }}
            </a>
        @endforeach
        @if (auth()->user()->role === 'petugas')
            <a href="{{ url('/') }}#pelaporan"><img src="{{ asset('healink/images/imgPlus.svg') }}" alt="">Pelaporan bulanan</a>
        @endif
        <a href="{{ url('/') }}#riwayat"><img src="{{ asset('healink/images/imgIkonProgramDanMutu.svg') }}" alt="">{{ auth()->user()->role === 'dinkes' ? 'Pemeriksaan laporan' : 'Riwayat laporan' }}</a>
    </nav>
    <form method="POST" action="{{ url('/logout') }}">
        @csrf
        <button class="secondary-button">Keluar</button>
    </form>
    </div>
</aside>
