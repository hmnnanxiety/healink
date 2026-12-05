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
@endphp
<section class="hl-card"><h2>Akreditasi Puskesmas</h2><x-table-scroll label="Akreditasi Puskesmas">
<table><thead><tr><th>Puskesmas</th><th>Status</th><th>Masa berlaku</th><th>Sumber</th></tr></thead><tbody>
@foreach($scope as $facility)
@php($entry = $ratings->get($facility))
<tr><td>{{ config("healink.facilities.$facility", $facility) }}</td><td>{{ $entry->rating ?? config("wilayah.akreditasi.$facility", 'Belum tersedia') }}</td><td>{{ $entry ? "$entry->valid_from – $entry->valid_until" : 'Belum terverifikasi' }}</td><td>{{ $entry->source ?? 'Data historis' }}</td></tr>
@endforeach</tbody></table>
</x-table-scroll></section>
<section class="hl-card"><h2>Stunting dan gizi</h2>
@forelse($nutrition as $row)
<p>{{ $row->facility }} · {{ $row->period }} · {{ $row->stunted }} dari {{ $row->measured }} balita terukur · {{ $row->measured ? number_format(100*$row->stunted/$row->measured,1,',','.') . '%' : 'Persentase belum dapat dihitung' }} · {{ $row->source }}</p>
@empty <p>Data balita terukur dan balita dengan stunting belum tersedia untuk filter ini.</p>@endforelse</section>
<section class="hl-card"><h2>Cakupan ANC sesuai standar</h2>
@forelse($maternal as $row)
<p>{{ $row->facility }} · {{ $row->period }} · {{ $row->served }} dari {{ $row->target }} sasaran · {{ $row->target ? number_format(100*$row->served/$row->target,1,',','.') . '%' : 'Persentase belum dapat dihitung' }} · {{ $row->source }}</p>
@empty <p>Rekap ANC terverifikasi belum tersedia untuk filter ini.</p>@endforelse
</section>
@if(auth()->user()->role === 'dinkes')
@foreach(['akreditasi'=>'Akreditasi','gizi'=>'Stunting dan gizi','kia'=>'Cakupan ANC'] as $kind=>$label)
<details class="hl-card"><summary>Perbarui data terverifikasi · {{ $label }}</summary><form method="POST" action="{{ url('mutu/data/'.$kind) }}">@csrf
<label>Puskesmas <select name="facility">@foreach($scope as $facility)<option value="{{ $facility }}">{{ config("healink.facilities.$facility") }}</option>@endforeach</select></label>
@if($kind === 'akreditasi')
<label>Status akreditasi <input name="rating" required></label><label>Berlaku mulai <input type="date" name="valid_from" required></label><label>Berlaku sampai <input type="date" name="valid_until" required></label>
@elseif($kind === 'kia')
<label>Bulan <input type="month" name="period" required></label><label>Jumlah sasaran <input type="number" min="0" name="target" required></label><label>Ibu yang memenuhi standar ANC <input type="number" min="0" name="served" required></label>
@else
<label>Bulan <input type="month" name="period" required></label><label>Balita terukur <input type="number" min="0" name="measured" required></label><label>Balita dengan stunting <input type="number" min="0" name="stunted" required></label>
@endif
<label>Dokumen sumber <input name="source" required></label><button>Simpan hasil verifikasi</button></form></details>
@endforeach
@endif
