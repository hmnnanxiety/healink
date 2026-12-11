@props(['items', 'unit'])
@php
    $total = array_sum($items);
    $offset = 0;
    $palette = ['#16646a', '#437bc0', '#318670', '#a26121', '#7660a2', '#51707a'];
@endphp
<div class="donut-chart">
    <svg viewBox="0 0 120 120" role="group" aria-label="Komposisi {{ $unit }}">
        <circle cx="60" cy="60" r="46" fill="none" stroke="#e1edef" stroke-width="18" />
        @foreach ($items as $label => $count)
            @php($share = 100 * $count / $total)
            @if ($share > 0)
                <circle class="donut-segment" cx="60" cy="60" r="46" pathLength="100" fill="none" stroke-width="18"
                    stroke="{{ $palette[$loop->index % count($palette)] }}" transform="rotate(-90 60 60)"
                    stroke-dasharray="{{ $share }} 100" stroke-dashoffset="{{ -$offset }}"
                    data-chart-detail="{{ $label }} · {{ number_format($count, 0, ',', '.') }} {{ $unit }} ({{ number_format($share, 1, ',', '.') }}%)"
                    aria-hidden="true" />
            @endif
            @php($offset += $share)
        @endforeach
        <text x="60" y="59" text-anchor="middle" aria-hidden="true">{{ number_format($total, 0, ',', '.') }}</text>
        <text class="donut-unit" x="60" y="71" text-anchor="middle" aria-hidden="true">{{ $unit }}</text>
    </svg>
    <ul>
        @foreach ($items as $label => $count)
            <li>
                <button type="button" class="chart-point donut-key" data-chart-detail="{{ $label }} · {{ number_format($count, 0, ',', '.') }} {{ $unit }} ({{ number_format(100 * $count / $total, 1, ',', '.') }}%)">
                    <span aria-hidden="true" style="background:{{ $palette[$loop->index % count($palette)] }}"></span>
                    <span class="donut-label">{{ $label }}</span> <strong>{{ number_format($count, 0, ',', '.') }} {{ $unit }}</strong>
                </button>
            </li>
        @endforeach
    </ul>
</div>
