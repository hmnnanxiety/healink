@props(['versions', 'label' => 'Riwayat versi'])
<ol aria-label="{{ $label }}" {{ $attributes->class('space-y-3 text-small text-ink') }}>
    @forelse ($versions as $version)
        <li class="rounded-healink-12 border border-line bg-surface p-4">
            <p class="text-button">Versi #{{ data_get($version, 'id') }}</p>
            <p class="text-ink-muted">{{ data_get($version, 'period') }} · {{ data_get($version, 'created_at') }}</p>
            <span>{{ match (data_get($version, 'status')) {
                'processing' => 'Sedang diproses', 'ready' => 'Siap dikirim', 'review' => 'Menunggu pemeriksaan',
                'accepted' => 'Diterima', 'failed' => 'Gagal diproses', 'revision' => 'Perlu perbaikan', default => 'Status belum tersedia',
            } }}</span>
            @foreach (['submitted_at' => 'Dikirim', 'revision_requested_at' => 'Revisi diminta', 'accepted_at' => 'Diterima'] as $field => $event)
                @if ($timestamp = data_get($version, $field))
                    <p class="text-small text-ink-muted">{{ $event }} · {{ $timestamp }}</p>
                @endif
            @endforeach
        </li>
    @empty
        <li><x-ui.empty-state title="Belum ada versi laporan" /></li>
    @endforelse
</ol>
