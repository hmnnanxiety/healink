<section aria-label="Analitik laporan diterima">
@php
$panels=['daily'=>'Tren kunjungan harian','groupvisits'=>'Kategori kunjungan','sexes'=>'Jenis kelamin','groupages'=>'Kelompok umur','typepatients'=>'Kepesertaan tercatat','villages'=>'Pasien unik per desa','diseases'=>'Diagnosis tercatat di luar kode Z','icd9'=>'Tindakan ICD-9 tercatat','units'=>'Kunjungan per klaster'];
@endphp
@if($accepted->isEmpty())<p class="paper">Belum ada laporan diterima untuk pilihan ini.</p>@endif @foreach($accepted as $version)
@php($data=json_decode($version->analytics??'null',true))
@if($data)
<h2>{{ $version->facility }} · {{ $version->period }}</h2>
<p>{{ $data['visits'] }} kunjungan · {{ $data['patients'] }} pasien dengan ID tercatat</p>
@if($data['coverage_note'])<p>{{ $data['coverage_note'] }}</p>@endif
@foreach(collect($panels)->only(match($page){'pasien'=>['sexes','groupages','typepatients'],'wilayah'=>['villages'],'penyakit'=>['diseases','icd9'],'program'=>['units'],default=>['daily','groupvisits']}) as $key=>$title)
<section class="paper"><h3>{{ $title }}</h3><table><thead><tr><th>Kategori</th><th>Jumlah</th></tr></thead><tbody>
@forelse(array_slice($data['charts'][$key]??[],0,$key==='daily'?31:10,true) as $label=>$number)
<tr><td>{{ $label }}</td><td><meter min="0" max="{{ max($data['charts'][$key]) }}" value="{{ $number }}"></meter> {{ $number }}</td></tr>
@empty<tr><td colspan="2">Belum ada hasil untuk periode ini.</td></tr>@endforelse
</tbody></table></section>
@endforeach
@endif
@endforeach
</section>



