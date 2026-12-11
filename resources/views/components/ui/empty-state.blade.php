@props(['title' => 'Belum ada data', 'description' => null])
<div {{ $attributes->class('rounded-healink-16 bg-info-surface p-panel text-ink') }}>
    <p class="text-button">{{ $title }}</p>
    @if ($description)
        <p class="mt-2 text-small text-ink-muted">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
