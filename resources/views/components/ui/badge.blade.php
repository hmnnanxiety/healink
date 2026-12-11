@props(['variant' => 'info'])

@php
    $tone = match ($variant) {
        'success' => 'bg-success-surface',
        'warning' => 'bg-warning-surface',
        'error' => 'bg-error-surface',
        default => 'bg-info-surface',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-healink-999 px-3 py-1 text-caption font-semibold text-ink', $tone]) }}>
    {{ $slot }}
</span>
