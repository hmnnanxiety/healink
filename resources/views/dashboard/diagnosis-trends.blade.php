@php
    $groups = \App\Services\DiagnosisTrends::summarize($reports);
    $selected = request()->query('diagnosis_group');
    if (!is_string($selected) || !isset($groups[$selected])) {
        $selected = isset($groups['Semua penyakit (non-Z)']) ? 'Semua penyakit (non-Z)' : array_key_first($groups);
    }
@endphp
<x-ui.card id="diagnosis">
    <h2>Distribusi dan tren diagnosis ICD-10</h2>
    @if (!$groups)
        <p>Belum ada catatan diagnosis terpetakan pada periode yang dipilih.</p>
    @else
        <p>Satu pasien bisa memiliki beberapa catatan diagnosis. Angka di bawah menghitung catatan dari laporan yang diterima.</p>
        <form class="fields" method="get" action="{{ url('/') }}#diagnosis">
            <input type="hidden" name="page" value="layanan">
            @foreach (request()->only(['facility','year','month','period']) as $key => $value)
                @if (is_string($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            @php
                $choices = collect(array_keys($groups))->map(function ($label) {
                    preg_match('/[A-Z][0-9]{2}-[A-Z][0-9]{2}/', $label, $match);
                    return [
                        'label' => $label,
                        'range' => $match[0] ?? '',
                        'type' => trim(strtok($label, '(')),
                    ];
                })->sortBy(fn ($choice) => [
                    substr($choice['range'], 0, 3),
                    str_starts_with($choice['label'], 'Bab ') ? 0 : 1,
                    $choice['range'],
                ])->values();
            @endphp
            <details class="my-4 w-full max-w-xl">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-xl border border-control bg-brand-accent px-4 py-3 text-ink">
                    <span class="grid gap-1">
                        <span class="text-small">Kelompok diagnosis</span>
                        <strong class="text-h3">{{ $selected }}</strong>
                    </span>
                    <img src="{{ asset('design/imgDown.svg') }}" alt="" width="18" height="18">
                </summary>
                <div class="mt-2 grid max-h-72 gap-1 overflow-y-auto rounded-xl border border-line bg-surface p-2">
                    @foreach ($choices as $choice)
                        <button type="submit" name="diagnosis_group" value="{{ $choice['label'] }}"
                            @class(['flex items-center gap-3 rounded-lg px-3 py-2 text-left hover:bg-canvas', 'bg-brand-accent font-semibold' => $selected === $choice['label']])>
                            @if ($choice['range'])
                                <span class="rounded-md bg-surface-subtle px-2 py-1 font-mono">{{ $choice['range'] }}</span>
                                {{ str_starts_with($choice['label'], 'Bab ') ? $choice['type'] : 'Blok' }}
                            @else
                                {{ $choice['label'] }}
                            @endif
                            @if ($selected === $choice['label'])<span class="ml-auto" aria-label="Terpilih">✓</span>@endif
                        </button>
                    @endforeach
                </div>
            </details> 
        </form>
        @php
            $group = $groups[$selected];
            $codeLabels = [];
            foreach (array_keys($group['codes']) as $code) {
                $codeLabels[$code] = $code.' · '.($diagnosisNames[$code] ?? 'Nama belum tersedia');
            }
            $monthly = [];
            foreach ($group['months'] as $period => $counts) {
                $month = config('healink.months.'.substr($period, 5, 2));
                $monthly[$period] = $month ? $month.' '.substr($period, 0, 4) : $period;
            }
            $totals = array_combine(array_values($monthly), array_map('array_sum', $group['months']));
        @endphp
        <h3>{{ $selected }}</h3>
        <p><strong>{{ number_format(array_sum($totals), 0, ',', '.') }} catatan diagnosis</strong>
            dari {{ count($monthly) }} bulan laporan.</p>
        <div class="grid gap-6 xl:grid-cols-2">
            <section>
                <x-ui.chart-card title="Jumlah per bulan" type="line" :categories="array_keys($totals)" :series="$totals ? [['name' => 'Catatan', 'data' => array_values($totals)]] : []" />
            </section>
            <section>
                <x-ui.chart-card title="Kode terbanyak selama periode ini" type="bar" :categories="array_keys($group['codes'])" :detail-labels="array_values($codeLabels)" :series="$group['codes'] ? [['name' => 'Catatan', 'data' => array_values($group['codes'])]] : []" />
                <small>Menampilkan hingga 10 kode. Total bulanan mencakup seluruh kode dalam kelompok.</small>
            </section>
        </div>
        <details class="chart-data">
            <summary>Telusuri rincian bulanan per kode</summary>
            @foreach ($group['codes'] as $code => $count)
                <details>
                    <summary>{{ $codeLabels[$code] }} · {{ number_format($count, 0, ',', '.') }} catatan</summary>
                    @php($series = array_combine(array_values($monthly), array_map(fn ($counts) => $counts[$code] ?? 0, $group['months'])))
                    <x-ui.chart-card :title="$code" type="line" :categories="array_keys($series)" :series="$series ? [['name' => 'Catatan', 'data' => array_values($series)]] : []" />
                </details>
            @endforeach
        </details>
    @endif
</x-ui.card>
