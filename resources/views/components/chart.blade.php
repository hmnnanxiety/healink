@props(['title', 'items' => [], 'metric'])
@php
    [$category, $unit] = match ($metric) {
        'daily' => ['Tanggal', 'kunjungan'],
        'groupvisits' => ['Kategori kunjungan', 'kunjungan'],
        'sexes' => ['Jenis kelamin', 'kunjungan'],
        'groupages' => ['Kelompok umur', 'kunjungan'],
        'typepatients' => ['Kepesertaan', 'kunjungan'],
        'villages' => ['Kalurahan', 'pasien (jumlah per laporan)'],
        'diseases' => ['Diagnosis', 'catatan diagnosis'],
        'icd9' => ['Tindakan', 'catatan tindakan'],
        'units' => ['Klaster', 'kunjungan'],
    };
    if ($metric === 'daily') {
        ksort($items);
    } elseif ($metric !== 'groupages') {
        arsort($items);
    }
@endphp
<section class="paper chart-card">
    <h3>{{ $title }}</h3>
    @if ($metric === 'daily' && $items)
        @php
            $peak = max($items);
            $peakDates = array_keys($items, $peak);
        @endphp
        <p>Puncak harian <strong>{{ number_format($peak, 0, ',', '.') }} kunjungan</strong>
            pada {{ $peakDates[0] }}{{ count($peakDates) > 1 ? ' dan '.(count($peakDates) - 1).' tanggal lainnya' : '' }}.</p>
        @php
            $coordinates = [];
            foreach (array_values($items) as $index => $count) {
                $coordinates[] = [count($items) === 1 ? 50 : 2 + 96 * $index / (count($items) - 1), 92 - 84 * $count / max(1, $peak)];
            }
            $line = implode(' ', array_map(fn ($point) => implode(',', $point), $coordinates));
        @endphp
        <div class="trend-plot">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <polyline points="{{ $line }}" fill="none" stroke="#19777c" stroke-width="2.5" vector-effect="non-scaling-stroke"/>
            </svg>
            @foreach ($items as $date => $count)
                @php([$x, $y] = $coordinates[$loop->index])
                <button type="button" class="chart-point trend-point" style="left:{{ $x }}%;top:{{ $y }}%"
                    data-chart-detail="{{ $date }} · {{ number_format($count, 0, ',', '.') }} {{ $unit }}"
                    aria-label="{{ $date }} · {{ number_format($count, 0, ',', '.') }} {{ $unit }}"></button>
            @endforeach
        </div>
        <div class="date-range"><span>{{ array_key_first($items) }}</span><span>{{ array_key_last($items) }}</span></div>
        <small>Satu titik mewakili satu tanggal yang tercatat.</small>
        <details class="chart-data">
            <summary>Lihat angka per tanggal</summary>
            <x-count-plot :items="$items" :category="$category" :unit="$unit" />
        </details>
    @elseif (in_array($metric, ['sexes', 'groupvisits', 'typepatients'], true) && array_sum($items) > 0)
        <x-chart-donut :items="$items" :unit="$unit" />
    @elseif ($items)
        <x-count-plot :items="$items" :category="$category" :unit="$unit" />
    @else
        <p>Belum ada data untuk periode ini.</p>
    @endif
</section>
