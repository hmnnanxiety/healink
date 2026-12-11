@props(['label', 'value', 'description' => null])

<x-ui.card {{ $attributes }}>
    <dl>
        <dt class="text-button text-ink-muted">{{ $label }}</dt>
        <dd class="mt-2 text-numeric tabular-nums">{{ $value ?? '—' }}</dd>
    </dl>
    @if ($description)
        <p class="mt-2 text-small text-ink-muted">{{ $description }}</p>
    @endif
</x-ui.card>
