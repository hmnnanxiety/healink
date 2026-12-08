@props(['title','guest'=>false])
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }} · HEALINK</title><link rel="stylesheet" href="{{ asset('design/healink.css') }}"></head>
<body class="{{ $guest ? 'guest' : 'workspace' }}"><a class="skip" href="#utama">Lewati ke konten</a>
@if($guest)<header class="top"><x-brand/>@auth<form action="/logout" method="post">@csrf<x-action variant="outline">Keluar</x-action></form>@endauth</header>@endif
<main id="utama" tabindex="-1">{{ $slot }}</main>
@if($guest)<footer>HEALINK · Kabupaten Kulon Progo</footer>@endif</body></html>

