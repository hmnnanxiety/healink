@props(['id', 'label', 'description' => null, 'error' => null])

<div class="min-w-0 space-y-2">
    <label for="{{ $id }}" class="block text-button text-ink">{{ $label }}</label>
    {{ $slot }}
    @if ($description)
        <p id="{{ $id }}-hint" class="text-caption text-ink-muted">{{ $description }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="text-caption font-semibold text-ink">{{ $error }}</p>
    @endif
</div>
