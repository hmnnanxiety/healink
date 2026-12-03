<!doctype html><html lang="id"><meta charset="utf-8"><title>HEALINK</title><h1>HEALINK · Kunjungan bulanan</h1>
<form method="post" action="/logout">@csrf<button>Keluar</button></form>
@if(auth()->user()->role==='petugas')
<h2>Unggah backup {{ auth()->user()->facility }}</h2><form method="post" action="/upload" enctype="multipart/form-data">@csrf<label>Periode <input type="month" name="period" required></label> <input type="file" aria-label="Backup SQL gzip" name="backup" accept=".gz" required><button>Proses backup</button></form>
@endif
@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
<h2>Grafik laporan diterima</h2>
<form method="get"><label>Fasilitas <select name="facility"><option value="">Semua</option>@foreach($facilities as $f)<option @selected(request('facility')===$f)>{{ $f }}</option>@endforeach</select></label>
<label>Periode <select name="period"><option value="">Semua</option>@foreach($periods as $p)<option @selected(request('period')===$p)>{{ $p }}</option>@endforeach</select></label> <button>Terapkan</button></form>
@forelse($accepted->sortBy('period') as $v)
<p>{{ $v->period }} · {{ $v->facility }} <meter min="0" max="{{ max(1,$accepted->max('visits')) }}" value="{{ $v->visits }}"></meter> {{ $v->visits }} kunjungan</p>
@empty <p>Belum ada laporan diterima.</p>@endforelse
@include('analytics')<h2>Riwayat laporan</h2>
@foreach($versions as $v)<article><h3>{{ $v->facility }} · {{ $v->period }}</h3><p>{{ $v->status }} · {{ $v->visits ?? '—' }} kunjungan {{ $v->note }}</p>
@if($v->status==='ready' && auth()->user()->role==='petugas')<form method="post" action="/versions/{{ $v->id }}/submit">@csrf<button>Kirim ke Dinkes</button></form>@endif
@if($v->status==='review' && auth()->user()->role==='dinkes')<form method="post" action="/versions/{{ $v->id }}/accept">@csrf<button>Terima</button></form><form method="post" action="/versions/{{ $v->id }}/revise">@csrf<label>Catatan <input name="note" required></label><button>Minta revisi</button></form>@endif</article>@endforeach</html>


