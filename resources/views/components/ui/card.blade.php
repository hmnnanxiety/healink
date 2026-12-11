@props(['title' => null, 'description' => null])

<section {{ $attributes->class('min-w-0 rounded-healink-16 border border-line bg-surface p-panel text-ink shadow-healink-card') }}>
    @if ($title || $description || isset($actions))
        <header class="mb-3 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-h3">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-1 text-small text-ink-muted">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                {{ $actions }}
            @endisset
        </header>
    @endif
    {{ $slot }}
</section>
