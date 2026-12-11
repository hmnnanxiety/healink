@php
    $officer = auth()->user()->role === 'petugas';
    $page = in_array($page ?? null, ['beranda', 'akun', 'laporan'], true) ? $page : 'laporan';
    $title = match ($page) {
        'akun' => 'Pengaturan',
        'beranda' => 'Beranda',
        default => $officer ? 'Pelaporan bulanan' : 'Monitoring Laporan',
    };
    $statuses = ['ready'=>'Siap dikirim','review'=>'Menunggu pemeriksaan','revision'=>'Perlu revisi','accepted'=>'Diterima','processing'=>'Memproses backup','failed'=>'Gagal'];
    $firstRevisionByReport = $versions->where('status', 'revision')->groupBy('report_id')
        ->map(fn ($revisions) => $revisions->min('id'));
    $user = auth()->user();
@endphp
@extends('layouts.app')
@section('title', $title)
@section('shell', 'global')
@section('content')
@if ($page !== 'laporan')
    @include('reports-overview')
@else
@php
    $retryable = $versions->unique('period')->whereIn('status', ['revision', 'failed'])->keyBy('id');
    $retryId = request()->query('retry');
    $retry = $officer && is_string($retryId) ? $retryable->get($retryId) : null;
    $term = request()->query('search');
    $search = is_string($term) ? trim($term) : '';
    $visibleVersions = $versions->filter(function ($version) use ($search, $statuses) {
        if (request()->filled('facility') && $version->facility !== request('facility')) {
            return false;
        }
        if (request()->filled('period') && $version->period !== request('period')) {
            return false;
        }
        $facility = config('healink.facilities.'.$version->facility, $version->facility);
        return $search === '' || mb_stripos(implode(' ', [$facility, $version->period, $statuses[$version->status] ?? $version->status, '#'.$version->id]), $search) !== false;
    });
    $history = $versions->groupBy('report_id');
@endphp
<div class="grid gap-5">
    @foreach ($errors->all() as $message)
        <x-ui.banner variant="error">{{ $message }}</x-ui.banner>
    @endforeach
    @if (request()->boolean('uploaded'))
        <x-ui.banner variant="success">Backup diterima dan masuk antrean ETL.</x-ui.banner>
    @endif
    @if ($officer)
        <x-ui.banner title="Panduan pelaporan">Pilih periode, unggah satu backup SIMPUS, lalu kirim laporan ke Dinkes setelah hasil ETL siap.</x-ui.banner>
        <x-report-upload :$retry />
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach (['Semua versi' => $versions->count(), 'Menunggu pemeriksaan' => $versions->where('status','review')->count(), 'Perlu revisi' => $versions->where('status','revision')->count(), 'Laporan diterima' => $accepted->count()] as $label => $value)
                <x-ui.stat-card :$label :$value />
            @endforeach
        </div>
    @endif
    @if ($user->role === 'dinkes')
        @if (session('notification_status'))
            <x-ui.banner :variant="session('notification_mail_failed') ? 'warning' : 'success'">{{ session('notification_status') }}</x-ui.banner>
        @endif
        <x-ui.modal title="Pengingat pelaporan" trigger="Kirim pengingat">
            <form action="{{ url('/notifications/send') }}" method="post" class="grid gap-4">
                @csrf
                <x-ui.select name="facility" label="Penerima" required placeholder="Pilih Puskesmas"
                    :options="['all' => 'Semua Puskesmas'] + config('healink.facilities')" />
                <x-ui.period-picker name="period" label="Periode laporan" required />
                <label for="reminder-message" class="text-button">Pesan pengingat</label>
                <textarea id="reminder-message" class="healink-field" name="message" maxlength="2000" required>{{ old('message') }}</textarea>
                <x-ui.button type="submit">Kirim pengingat</x-ui.button>
            </form>
        </x-ui.modal>
    @endif
    <x-ui.filter-bar page="laporan">
        <x-ui.select name="facility" label="Puskesmas" :placeholder="$officer ? null : 'Semua Puskesmas'"
            :options="$facilities->mapWithKeys(fn ($f) => [$f => config('healink.facilities.'.$f, $f)])" :value="request('facility')" />
        <x-ui.period-picker id="filter-period" label="Periode laporan" :value="request('period')" />
        <x-ui.input type="search" name="search" label="Cari laporan" placeholder="Puskesmas, versi, atau status" :value="$search" />
    </x-ui.filter-bar>
    <x-ui.card id="riwayat" :title="$officer ? 'Riwayat laporan' : 'Daftar laporan Puskesmas'">
        @if ($visibleVersions->isEmpty())
            <x-ui.empty-state :title="$versions->isEmpty() ? 'Belum ada laporan.' : 'Tidak ada laporan yang sesuai filter.'" />
        @else
            <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel laporan">
                <x-ui.table class="min-w-[54rem]" caption="Versi laporan bulanan" :columns="['Puskesmas', 'Periode', 'Status laporan', 'Hasil ETL', 'Tanggal unggah', 'Aksi']">
                    @foreach ($visibleVersions as $v)
                        <tr id="laporan-{{ $v->id }}" tabindex="-1" @if ($v->status === 'processing') class="etl-processing" data-version="{{ $v->id }}" @endif>
                            <th scope="row">{{ config('healink.facilities.'.$v->facility, $v->facility) }}</th>
                            <td>{{ $v->period }}</td>
                            <td><x-ui.badge :variant="match ($v->status) { 'accepted' => 'success', 'revision' => 'warning', 'failed' => 'error', default => 'info' }">{{ $statuses[$v->status] ?? $v->status }}</x-ui.badge>
                                @if ($v->note)
                                    <div class="mt-3">
                                        <x-ui.revision-note :note="$v->note" :title="$v->status === 'failed' ? 'Hasil pemrosesan' : 'Catatan laporan'" />
                                    </div>
                                @endif
                            </td>
                            <td>{{ $v->visits === null ? '—' : $v->visits.' kunjungan' }}</td>
                            <td>{{ $v->created_at }}</td>
                            <td class="space-y-2">
                                @include('report-actions')
                                <x-ui.confirm-dialog title="Detail dan riwayat laporan" trigger="Detail dan riwayat" dismiss="Tutup">
                                    <p class="mb-3">{{ config('healink.facilities.'.$v->facility, $v->facility) }} · {{ $v->period }}</p>
                                    @if ($officer)
                                        <x-ui.stepper :steps="['Pilih periode', 'Unggah .sql.gz', 'Proses ETL', 'Kirim']"
                                            :current="match ($v->status) { 'processing', 'failed' => 3, 'revision' => 2, default => 4 }" />
                                    @endif
                                    <x-ui.version-timeline :versions="$history[$v->report_id]" />
                                    <p class="mt-4 text-caption text-ink-muted">Unduhan berkas dan rincian validasi per sheet belum tersedia.</p>
                                </x-ui.confirm-dialog>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>
        @endif
    </x-ui.card>
</div>
@push('scripts')
<script>
(() => {

    const processingRows = document.querySelectorAll(
        '.etl-processing'
    );

    if (!processingRows.length) return;

    let checking = false;

    async function checkETLStatus() {

        if (checking) return;

        checking = true;

        try {

            for (const row of processingRows) {

                const id = row.dataset.version;

                const response = await fetch(
                    @json(url('/versions')) + '/' + encodeURIComponent(id) + '/status',
                    {
                        headers: {
                            'Accept': 'application/json'
                        },
                        cache: 'no-store'
                    }
                );

                if (!response.ok) continue;

                const data = await response.json();

                if (data.status !== 'processing') {

                    clearInterval(timer);

                    window.location.reload();

                    return;

                }

            }

        } catch (error) {

            console.warn('Status ETL belum dapat diperiksa.');

        } finally {

            checking = false;

        }

    }

    const timer = setInterval(checkETLStatus, 5000);

    checkETLStatus();

})();
</script>

@endpush

@endif
@endsection
