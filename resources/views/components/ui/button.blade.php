@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button', 'href' => null, 'disabled' => false, 'loading' => false])

@php
    $tone = match ($variant) {
        'secondary' => 'border-transparent bg-brand-accent hover:bg-surface-subtle active:border-control',
        'outline' => 'border-control bg-surface hover:bg-brand-accent active:bg-brand-accent',
        'ghost' => 'border-transparent bg-transparent hover:bg-brand-accent active:bg-surface-subtle',
        default => 'border-transparent bg-brand-primary hover:bg-brand-accent active:border-control',
    };
    $dimension = match ($size) {
        'sm' => 'min-h-11 px-3',
        'lg' => 'min-h-14 px-5',
        default => 'min-h-12 px-4',
    };
    $state = $loading ? 'pointer-events-none cursor-wait' : (
        $disabled ? 'cursor-not-allowed border-transparent bg-surface-subtle' : ''
    );
    $classes = $attributes->class(['healink-focus inline-flex items-center justify-center gap-2 rounded-healink-12 border py-2 text-button text-ink transition-colors duration-(--healink-hover-duration) motion-reduce:transition-none', $dimension, $disabled && ! $loading ? $state : $tone.' '.$state]);
@endphp

@if ($href && ! $disabled && ! $loading)
    <a href="{{ $href }}" {{ $classes }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @disabled($disabled || $loading) @if ($loading) aria-busy="true" @endif {{ $classes }}>
        @if ($loading)
            <span class="size-3 animate-spin rounded-full border-2 border-current border-r-transparent motion-reduce:animate-none" aria-hidden="true"></span>
            Memproses…
        @else
            {{ $slot }}
        @endif
    </button>
@endif
