@props(['user', 'versions'])
@php
    $labels = match ($user->role) {
        'petugas' => [
            'revision' => 'Dinkes meminta revisi',
            'failed' => 'Backup gagal diproses',
            'ready' => 'Laporan siap dikirim',
        ],
        'dinkes' => ['review' => 'Laporan menunggu pemeriksaan'],
        default => [],
    };
    $latest = collect($versions)->sortByDesc('id')->unique('report_id');
    if ($user->role === 'petugas') {
        $latest = $latest->where('facility', $user->facility);
    }
    $pending = $latest->whereIn('status', array_keys($labels));
    $unread = $user->unreadNotifications()->count();
    $history = $user->notifications()->latest()->latest('id')->take(10)->get();
    $total = $pending->count() + $unread;
@endphp
<details class="report-notifications" ontoggle="this.querySelector('summary').setAttribute('aria-expanded', this.open)"
    onkeydown="if (event.key === 'Escape' && this.open) { this.open = false; this.querySelector('summary').focus(); }"
    onfocusout="if (event.relatedTarget && !this.contains(event.relatedTarget)) this.open = false">
    <summary class="healink-focus" aria-controls="report-notification-panel" aria-expanded="false" aria-label="Notifikasi laporan, {{ $pending->count() }} laporan perlu tindakan dan {{ $unread }} pesan belum dibaca">
        <img src="{{ asset('design/imgNotifikasi.svg') }}" alt="">
        <span class="sr">Notifikasi laporan</span>
        @if ($total)
            <span class="notification-count">{{ $total }}<span class="sr"> laporan perlu tindakan</span></span>
        @endif
    </summary>
    <div id="report-notification-panel" class="notification-panel">
        <strong>Perlu ditindaklanjuti</strong>
        @if ($pending->isEmpty())
            <p>Tidak ada laporan yang perlu ditindaklanjuti.</p>
        @else
            <ul>
                @foreach ($pending as $version)
                    <li><a href="{{ url('/?page=laporan#laporan-'.$version->id) }}">
                        {{ $labels[$version->status] }}
                        <small>{{ config('healink.facilities.'.$version->facility, $version->facility) }} · {{ $version->period }}</small>
                    </a></li>
                @endforeach
            </ul>
        @endif
        <h2 class="mt-4 text-button">Pesan &amp; Riwayat Notifikasi</h2>
        @if ($unread)
            <form method="post" action="{{ url('/notifications/read-all') }}">@csrf
                <x-ui.button type="submit" variant="ghost" size="sm">Tandai semua dibaca</x-ui.button>
            </form>
        @endif
        @forelse ($history as $entry)
            <article class="mt-3 border-t border-line pt-3">
                <h3 class="text-button">{{ $entry->data['title'] ?? 'Pesan HEALINK' }}</h3>
                <p>{{ $entry->data['period'] ?? '' }} · {{ $entry->data['sender_name'] ?? '' }}</p>
                <p class="whitespace-pre-line break-words">{{ $entry->data['message'] ?? '' }}</p>
                <a href="{{ url('/?page=laporan') }}">Buka laporan</a>
                @if ($entry->unread())
                    <form method="post" action="{{ url('/notifications/'.$entry->id.'/read') }}">@csrf
                        <x-ui.button type="submit" size="sm" variant="outline">Tandai dibaca</x-ui.button>
                    </form>
                @endif
            </article>
        @empty
            <p>Belum ada pesan.</p>
        @endforelse
    </div>
</details>
