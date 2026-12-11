@props(['variant' => 'info', 'title' => null, 'role' => null])

@php
    [$tone, $marker] = match ($variant) {
        'success' => ['bg-success-surface', 'bg-success'],
        'warning' => ['bg-warning-surface', 'bg-warning'],
        'error' => ['bg-error-surface', 'bg-error'],
        default => ['bg-info-surface', 'bg-info'],
    };
@endphp

<div role="{{ $role ?? ($variant === 'error' ? 'alert' : 'status') }}"
     {{ $attributes->class(['flex flex-col gap-1 rounded-healink-12 px-4.5 py-3.5 text-ink', $tone]) }}>
    @if ($title)
        <p class="flex items-center gap-2 text-button">
            <span class="size-2 shrink-0 rounded-full {{ $marker }}" aria-hidden="true"></span>
            {{ $title }}
        </p>
    @endif
    <div class="text-small text-ink-muted">{{ $slot }}</div>
</div>
