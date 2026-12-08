@php
$officer=auth()->user()->role==='petugas';
$menu=['beranda'=>['Beranda','imgIkonBeranda'],'ringkasan'=>['Ringkasan','imgIkonBeranda'],'pasien'=>['Pasien','imgIkoPasien'],'wilayah'=>['Wilayah','imgIkonWilayah'],'penyakit'=>['Penyakit dan Layanan','imgIkonPenyakitDanLayanan'],'program'=>['Program dan Mutu','imgIkonProgramDanMutu'],'laporan'=>[$officer?'Pelaporan':'Monitoring Laporan','imgPlus'],'akun'=>['Pengaturan','imgIconSetting']];
$page=request('page','laporan');
if(!is_string($page)||!isset($menu[$page])) $page='laporan';
$title=$page==='laporan'&&$officer?'Pelaporan bulanan':$menu[$page][0];
$statuses=['ready'=>'Siap dikirim','review'=>'Menunggu review','revision'=>'Perlu revisi','accepted'=>'Diterima','processing'=>'Memproses backup','failed'=>'Gagal'];
@endphp
<x-layout :title="$title"><div class="portal">
<aside class="rail"><x-brand/><nav aria-label="Navigasi utama">@foreach($menu as $key=>[$label,$icon])<a href="{{ url('/').'?page='.$key }}" @if($page===$key) aria-current="page" @endif><img src="/design/{{ $icon }}.svg" alt="">{{ $label }}</a>@endforeach</nav></aside>
<div class="desk"><header class="bar"><div><h1>{{ $title }}</h1><small>{{ $officer?'Petugas Puskesmas':(auth()->user()->role==='dinkes'?'Dinas Kesehatan Kabupaten Kulon Progo':'Admin HEALINK') }}</small></div>
<a class="profile" href="?page=akun">{{ ucfirst(auth()->user()->role) }} <img src="/design/imgAvatarNoProfile.svg" alt=""></a></header>
@if($page==='akun')
<section class="paper"><h2>Informasi akun</h2><p>{{ auth()->user()->name }} · {{ auth()->user()->email }}</p><form method="post" action="/logout">@csrf<x-action variant="outline">Keluar</x-action></form></section>
@elseif($page==='laporan')
<p>{{ $officer?'Kirim satu backup bulanan untuk Puskesmas sesuai akun.':'Pantau laporan bulanan Puskesmas Kabupaten Kulon Progo.' }}</p>
@foreach($errors->all() as $message)<p role="alert" class="error">{{ $message }}</p>@endforeach
@if($officer)
<form method="post" action="/upload" enctype="multipart/form-data">@csrf
<section class="paper"><h2>Identitas laporan</h2><div class="fields"><label>Puskesmas sesuai akun<input value="{{ auth()->user()->facility }}" readonly></label><label>Periode laporan<input name="period" type="month" required value="{{ old('period') }}"></label></div></section>
<div class="twocol"><section class="paper"><h2>Backup Puskesmas</h2><label>File SQL terkompresi (.sql.gz)<input type="file" name="backup" accept=".gz" required></label></section><section class="paper"><h2>Proses laporan</h2><p>Periksa hasil pengolahan sebelum mengirim laporan ke Dinkes.</p><x-action>Proses backup</x-action></section></div></form>
@else
<div class="totals">@foreach(['Semua versi'=>$versions->count(),'Menunggu review'=>$versions->where('status','review')->count(),'Perlu revisi'=>$versions->where('status','revision')->count(),'Laporan diterima'=>$accepted->count()] as $label=>$number)<div class="paper"><small>{{ $label }}</small><strong>{{ $number }}</strong></div>@endforeach</div>
@endif
<section class="paper"><h2>{{ $officer?'Riwayat laporan':'Daftar laporan Puskesmas' }}</h2>
<div class="table-scroll" tabindex="0" aria-label="Tabel laporan"><table><thead><tr><th>Puskesmas</th><th>Periode</th><th>Status laporan</th><th>Hasil ETL</th><th>Tanggal unggah</th><th>Aksi</th></tr></thead><tbody>
@forelse($versions as $v)<tr><th scope="row">{{ $v->facility }}</th><td>{{ $v->period }}</td><td>{{ $statuses[$v->status]??$v->status }} @if($v->note)<small>{{ $v->note }}</small>@endif</td><td>{{ $v->visits===null?'—':$v->visits.' kunjungan' }}</td><td>{{ $v->created_at }}</td><td>
@if($officer && $v->status==='ready')<form method="post" action="/versions/{{ $v->id }}/submit">@csrf<x-action>Kirim ke Dinkes</x-action></form>
@elseif(auth()->user()->role==='dinkes' && $v->status==='review')<details><summary>Periksa laporan</summary><form method="post" action="/versions/{{ $v->id }}/accept">@csrf<x-action>Terima</x-action></form><form method="post" action="/versions/{{ $v->id }}/revise">@csrf<label>Catatan revisi<input name="note" required></label><x-action variant="outline">Minta revisi</x-action></form></details>
@else — @endif</td></tr>@empty<tr><td colspan="6">Belum ada laporan.</td></tr>@endforelse</tbody></table></div></section>
@else
<form method="get" class="paper fields"><input type="hidden" name="page" value="{{ $page }}"><x-filter name="facility" label="Puskesmas" :options="$facilities"/><x-filter name="period" label="Periode" :options="$periods"/><x-action>Terapkan</x-action></form>
@if(in_array($page,['beranda','ringkasan']))<section class="paper"><h2>Total kunjungan</h2><strong class="big">{{ number_format($accepted->sum('visits'),0,',','.') }}</strong><small>Kunjungan pada laporan diterima</small></section>@endif
@include('analytics')
@endif
</div></div></x-layout>
