@php
    $scope = request('facility') ? $facilities->intersect([request('facility')]) : $facilities;
    $ratings = DB::table('facility_accreditations')->whereIn('facility', $scope)->get()->keyBy('facility');
    $periodFilter = function ($row) {
        foreach (['year'=>substr($row->period,0,4),'month'=>substr($row->period,5),'period'=>$row->period] as $filter=>$value) {
            if (request()->filled($filter) && request($filter) !== $value) return false;
        }
        return true;
    };
    $nutrition = DB::table('nutrition_reports')->whereIn('facility', $scope)->orderByDesc('period')->get()->filter($periodFilter);
    $maternal = DB::table('maternal_reports')->whereIn('facility', $scope)->orderByDesc('period')->get()->filter($periodFilter);
    $dailyTotals = function ($reports) {
        $totals = [];
        foreach ($reports as $row) {
            foreach (json_decode($row->daily_counts ?? 'null', true) ?? [] as $date => $count) {
                $totals[$date] = ($totals[$date] ?? 0) + $count;
            }
        }
        ksort($totals);
        return $totals;
    };
    $dailyStunting = $dailyTotals($nutrition);
    $dailyAnc = $dailyTotals($maternal);
@endphp
<x-ui.card><h2>Akreditasi Puskesmas</h2><div class="table-scroll" role="region" tabindex="0" aria-label="Akreditasi Puskesmas"><x-ui.table :columns="['Puskesmas', 'Status', 'Masa berlaku', 'Sumber']">
@foreach($scope as $facility)
@php($entry = $ratings->get($facility))
<tr><td>{{ config("healink.facilities.$facility", $facility) }}</td><td>{{ $entry->rating ?? config("wilayah.akreditasi.$facility", 'Belum tersedia') }}</td><td>{{ $entry ? "$entry->valid_from – $entry->valid_until" : 'Belum terverifikasi' }}</td><td>{{ $entry->source ?? 'Data historis' }}</td></tr>
@endforeach</x-ui.table></div></x-ui.card>
<x-ui.card><h2>Stunting dan gizi</h2>
<x-ui.chart-card title="Balita dengan stunting per hari" type="bar"
    description="Jumlah balita dengan stunting menurut tanggal pengukuran pada laporan yang memiliki rincian harian."
    :categories="array_keys($dailyStunting)"
    :series="$dailyStunting === [] ? [] : [['name' => 'Balita dengan stunting', 'data' => array_values($dailyStunting)]]">
    <x-slot:empty>Rincian harian stunting belum tersedia untuk filter ini.</x-slot:empty>
</x-ui.chart-card>
@if ($nutrition->isNotEmpty())
<details class="mt-4">
    <summary class="cursor-pointer font-semibold text-ink">Rincian per puskesmas · {{ $nutrition->count() }} laporan</summary>
    <div class="mt-3 max-h-80 overflow-auto">
        <x-ui.table :columns="['Puskesmas', 'Periode', 'Balita stunting', 'Balita terukur', 'Persentase', 'Sumber']">
            @foreach ($nutrition as $row)
                <tr>
                    <td>{{ config('healink.facilities.'.$row->facility, $row->facility) }}</td>
                    <td>{{ $row->period }}</td>
                    <td>{{ $row->stunted }}</td>
                    <td>{{ $row->measured }}</td>
                    <td>{{ $row->measured ? number_format(100 * $row->stunted / $row->measured, 1, ',', '.').'%' : 'Belum dapat dihitung' }}</td>
                    <td>{{ $row->source }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </div>
</details>
@else
<p>Belum ada laporan stunting untuk filter ini.</p>
@endif
</x-ui.card>
<x-ui.card><h2>Cakupan ANC sesuai standar</h2>
<x-ui.chart-card title="Ibu memenuhi standar ANC per hari" type="bar"
    description="Jumlah ibu yang memenuhi standar ANC menurut tanggal layanan pada laporan yang memiliki rincian harian."
    :categories="array_keys($dailyAnc)"
    :series="$dailyAnc === [] ? [] : [['name' => 'Ibu memenuhi standar ANC', 'data' => array_values($dailyAnc)]]">
    <x-slot:empty>Rincian harian ANC belum tersedia untuk filter ini.</x-slot:empty>
</x-ui.chart-card>
@if ($maternal->isNotEmpty())
<details class="mt-4">
    <summary class="cursor-pointer font-semibold text-ink">Rincian per puskesmas · {{ $maternal->count() }} laporan</summary>
    <div class="mt-3 max-h-80 overflow-auto">
        <x-ui.table :columns="['Puskesmas', 'Periode', 'Memenuhi standar ANC', 'Sasaran', 'Persentase', 'Sumber']">
            @foreach ($maternal as $row)
                <tr>
                    <td>{{ config('healink.facilities.'.$row->facility, $row->facility) }}</td>
                    <td>{{ $row->period }}</td>
                    <td>{{ $row->served }}</td>
                    <td>{{ $row->target }}</td>
                    <td>{{ $row->target ? number_format(100 * $row->served / $row->target, 1, ',', '.').'%' : 'Belum dapat dihitung' }}</td>
                    <td>{{ $row->source }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </div>
</details>
@else
<p>Belum ada laporan ANC untuk filter ini.</p>
@endif

</x-ui.card>
@if(auth()->user()->role === 'dinkes')
@foreach(['akreditasi'=>'Akreditasi','gizi'=>'Stunting dan gizi','kia'=>'Cakupan ANC'] as $kind=>$label)
<details class="quality-panel verified-update"><summary><span class="block text-small text-ink-muted">Perbarui data terverifikasi</span><strong class="text-h3">{{ $label }}</strong></summary><form method="POST" action="{{ url('mutu/data/'.$kind) }}">@csrf
<label>Puskesmas <select name="facility">@foreach($scope as $facility)<option value="{{ $facility }}">{{ config("healink.facilities.$facility") }}</option>@endforeach</select></label>
@if($kind === 'akreditasi')
<label>Status akreditasi <input name="rating" required></label><label>Berlaku mulai <input type="date" name="valid_from" required></label><label>Berlaku sampai <input type="date" name="valid_until" required></label>
@elseif($kind === 'kia')
<label>Bulan <x-report-period /></label><label>Jumlah sasaran <input type="number" min="0" name="target" required></label><label>Ibu yang memenuhi standar ANC <input type="number" min="0" name="served" required></label>
@else
<label>Bulan <x-report-period /></label><label>Balita terukur <input type="number" min="0" name="measured" required></label><label>Balita dengan stunting <input type="number" min="0" name="stunted" required></label>
@endif
<label>Dokumen sumber <input name="source" required></label><button>Simpan hasil verifikasi</button></form></details>
@endforeach
@endif
