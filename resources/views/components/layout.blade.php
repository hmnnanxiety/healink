@props(['title', 'guest' => false, 'analytics' => false])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · HEALINK</title>
    @if ($analytics)
        <link rel="stylesheet" href="{{ asset('healink/css/design-system.css') }}">
        <link rel="stylesheet" href="{{ asset('healink/maps/leaflet.css') }}">
        <script src="{{ asset('healink/js/chart.umd.js') }}"></script>
        <script src="{{ asset('healink/js/leaflet.js') }}"></script>
    @endif
    <link rel="stylesheet" href="{{ asset('design/healink.css') }}">
    @stack('styles')
</head>
<body class="{{ $guest ? 'guest' : 'workspace' }}">
<a class="skip" href="#utama">Lewati ke konten</a>
@if ($guest)
    <header class="top">
        <x-brand />
        @auth
            <form method="post" action="{{ url('/logout') }}">
                @csrf
                <x-action variant="outline">Keluar</x-action>
            </form>
        @endauth
    </header>
    <main id="utama" tabindex="-1">{{ $slot }}</main>
    <footer><span>HEALINK · Kabupaten Kulon Progo</span><span>Health Exchange, Analytics, and Information Network</span></footer>
@else
    {{ $slot }}
@endif
<script src="{{ asset('design/chart-details.js') }}" defer></script>
@stack('scripts')
</body>
</html>
