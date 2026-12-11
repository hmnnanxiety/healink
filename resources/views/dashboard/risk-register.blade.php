@include('dashboard.verified-programs')
<x-ui.card title="Register risiko dan tindak lanjut" class="risk-register">
<details class="quality-panel"><summary>Indikasi dari audit rekam medis</summary>
@foreach($accepted as $version)
    @foreach(data_get(json_decode($version->analytics ?? '{}', true), 'audit.indicators', []) as $field=>$indicator)
        @if(($indicator['incomplete'] ?? 0) > 0)
            @if(auth()->user()->canManageRisks())
            <button type="button" data-risk-source="{{ $version->id }}" data-risk-finding="{{ $field }}: {{ $indicator['incomplete'] }} catatan tidak lengkap">Teruskan ke verifikasi</button>
            @endif
            <p>{{ $version->facility }} · {{ $version->period }} · {{ $field }} · {{ $indicator['incomplete'] }} catatan tidak lengkap</p>
        @endif
    @endforeach
@endforeach
</details>
@php
    $risks = DB::table('quality_risks')->whereIn('report_version_id', $accepted->pluck('id'))->latest('id')->get();
    $events = DB::table('quality_risk_events as e')->join('users as u','u.id','=','e.user_id')->whereIn('risk_id',$risks->pluck('id'))->select('e.*','u.name')->orderByDesc('e.id')->get()->groupBy('risk_id');
@endphp
@forelse($risks as $risk)
@php($source = $accepted->firstWhere('id', $risk->report_version_id))
<details class="quality-panel"><summary><strong class="block">{{ $risk->finding }}</strong><span class="text-small">{{ config("healink.facilities.".$source->facility, $source->facility) }} · {{ $source->period }}</span> <x-ui.badge>{{ $risk->status }}</x-ui.badge></summary>
@foreach(['process'=>'Proses','impact'=>'Dampak','controls'=>'Pengendalian','evidence'=>'Bukti','chronology'=>'Kronologi','contributors'=>'Faktor','completed_on'=>'Tanggal selesai','score_basis'=>'Dasar penilaian ulang'] as $field=>$label)
@if($risk->$field)<p>{{ $label }} · {{ $risk->$field }}</p>@endif
@endforeach
@if($risk->status !== 'Selesai' && $risk->deadline < now('Asia/Jakarta')->toDateString())<p>Tindak lanjut terlambat</p>@endif
@foreach($events->get($risk->id, collect()) as $event)
<p>{{ $event->created_at }} · {{ $event->name }} · {{ data_get(json_decode($event->changes,true),'status') }} · {{ data_get(json_decode($event->changes,true),'evaluation') }}</p>
@endforeach
<p>Akar penyebab: {{ $risk->cause }}</p>
@if($risk->severity)<p>RPN: {{ $risk->severity }} × {{ $risk->occurrence }} × {{ $risk->detection }} = {{ $risk->severity * $risk->occurrence * $risk->detection }}</p>@endif
<p><strong>Rencana tindak lanjut</strong><br>{{ $risk->action }}</p>
<p><strong>Penanggung jawab</strong> · {{ $risk->owner }}</p>
<p><strong>Target selesai</strong> · {{ $risk->deadline }}</p>
<p>{{ $risk->evaluation }}</p>
@if($risk->rca_method)<p>{{ $risk->rca_method }} · {{ $risk->rca_analysis }}</p>@endif
@if($risk->residual_severity)<p>RPN setelah pengendalian: {{ $risk->residual_severity * $risk->residual_occurrence * $risk->residual_detection }}</p>@endif
@if(auth()->user()->canManageRisks())
<form method="POST" action="{{ url('mutu/risiko/'.$risk->id) }}">@csrf @method('PATCH')
<label>Status <select name="status">@foreach(['Terbuka','Dalam proses','Menunggu verifikasi','Selesai'] as $status)<option @selected($risk->status === $status)>{{ $status }}</option>@endforeach</select></label>
<label>Evaluasi tindak lanjut <textarea required name="evaluation">{{ $risk->evaluation }}</textarea></label>
<label>Metode RCA <select name="rca_method"><option value="">Pilih metode</option>@foreach(['5 Why','Fishbone'] as $method)<option @selected($risk->rca_method === $method)>{{ $method }}</option>@endforeach</select></label>
<label>Analisis RCA <textarea name="rca_analysis" maxlength="5000">{{ $risk->rca_analysis }}</textarea></label>
@foreach(['residual_severity'=>'Keparahan','residual_occurrence'=>'Frekuensi','residual_detection'=>'Kesulitan deteksi'] as $field=>$label)
<label>{{ $label }} setelah pengendalian <input name="{{ $field }}" type="number" min="1" max="10" value="{{ $risk->$field }}"></label>
@endforeach
<label>Kronologi <textarea name="chronology">{{ $risk->chronology }}</textarea></label>
<label>Faktor yang berkontribusi <textarea name="contributors">{{ $risk->contributors }}</textarea></label>
<label>Dasar skor setelah pengendalian <select name="score_basis"><option value="">Pilih</option>@foreach(['Perkiraan','Aktual'] as $basis)<option @selected($risk->score_basis === $basis)>{{ $basis }}</option>@endforeach</select></label>
<button>Simpan evaluasi</button></form>
@endif
</details>
@empty <p>Belum ada temuan terverifikasi untuk laporan yang dipilih.</p> @endforelse
@if(auth()->user()->canManageRisks() && $accepted->isNotEmpty())
<details class="quality-panel" id="risk-verification"><summary>Catat hasil verifikasi risiko</summary>
<form method="POST" action="{{ url('mutu/risiko') }}">@csrf
<label>Laporan sumber <select name="report_version_id">@foreach($accepted as $v)<option value="{{ $v->id }}">{{ $v->facility }} · {{ $v->period }}</option>@endforeach</select></label>
@foreach(['finding'=>'Temuan terverifikasi','cause'=>'Akar penyebab (RCA)','action'=>'Rencana pengendalian','owner'=>'Penanggung jawab'] as $key=>$label)
<p><label>{{ $label }} <input name="{{ $key }}" required></label></p>@endforeach
@foreach(['severity'=>'Keparahan','occurrence'=>'Frekuensi','detection'=>'Kesulitan deteksi'] as $key=>$label)
<label>{{ $label }} (1–10) <input type="number" min="1" max="10" name="{{ $key }}"></label>@endforeach
@foreach(['process'=>'Proses atau unit','impact'=>'Potensi dampak','controls'=>'Pengendalian saat ini','evidence'=>'Bukti atau dokumen sumber'] as $key=>$label)
<label>{{ $label }} <input name="{{ $key }}"></label>
@endforeach
<label>Target <input type="date" required name="deadline"></label><button>Simpan risiko</button></form></details>
@endif
</x-ui.card>
@push('scripts')
<script>
document.querySelectorAll('[data-risk-source]').forEach(button => button.addEventListener('click', () => {
    const panel = document.querySelector('#risk-verification');
    panel.open = true;
    panel.querySelector('[name=report_version_id]').value = button.dataset.riskSource;
    panel.querySelector('[name=finding]').value = button.dataset.riskFinding;
    panel.querySelector('[name=cause]').focus();
}));
</script>
@endpush

