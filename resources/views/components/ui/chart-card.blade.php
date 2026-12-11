@props(['title', 'description' => null, 'source' => null, 'type' => 'line', 'series' => [], 'categories' => [], 'detailLabels' => [], 'height' => 280])

<x-ui.card :$title :$description {{ $attributes }}>
    @if (count($series) > 0)
        <div data-series='@json($series)' data-categories='@json($categories)'
             x-data="healinkChart(@js($type), JSON.parse($el.dataset.series), JSON.parse($el.dataset.categories), @js((int) $height))">
            <div x-ref="plot" role="img" aria-label="{{ $title }}" hidden></div>
            <p x-ref="status" role="status" class="py-4 text-small text-ink-muted">Grafik memerlukan JavaScript. Data tersedia di bawah.</p>

            @isset($alternative)
                {{ $alternative }}
            @else
                <details class="mt-3 text-small text-ink-muted">
                    <summary class="healink-focus cursor-pointer text-ink">Lihat data grafik</summary>
                    <ul class="mt-2 list-disc space-y-2 pl-5">
                        @foreach ($series as $index => $entry)
                            @if (is_array($entry) && isset($entry['data']))
                                <li>
                                    <strong>{{ $entry['name'] ?? 'Seri '.($index + 1) }}</strong>
                                    <ul class="pl-4">
                                        @foreach ($entry['data'] as $pointIndex => $point)
                                            @php
                                                $pointValue = is_array($point) ? ($point['y'] ?? $point[1] ?? null) : $point;
                                                $pointLabel = is_array($point) ? ($point['x'] ?? $point[0] ?? null) : null;
                                            @endphp
                                            <li>{{ $detailLabels[$pointIndex] ?? $pointLabel ?? $categories[$pointIndex] ?? ($pointIndex + 1) }}: {{ is_scalar($pointValue) ? $pointValue : '—' }}</li>
                                        @endforeach
                                    </ul>
                                </li>
                            @elseif (is_scalar($entry))
                                <li>{{ $detailLabels[$index] ?? $categories[$index] ?? ($index + 1) }}: {{ $entry }}</li>
                            @endif
                        @endforeach
                    </ul>
                </details>
            @endisset
        </div>
    @else
        <p class="py-4 text-small text-ink-muted">{{ $empty ?? 'Belum ada data untuk ditampilkan.' }}</p>
    @endif
    @if ($source)
        <p class="mt-3 text-caption text-ink-muted">{{ $source }}</p>
    @endif
</x-ui.card>
