
@extends('layouts.app')

@section('title', 'Beranda')

@push('styles')
<style>
    .welcome-banner {
        background: linear-gradient(120deg, #0D9499, #4ABEC3);
        color: white;
        padding: 32px;
        border-radius: 20px;
        margin-bottom: 28px;
    }

    .welcome-banner h1 {
        margin: 0 0 8px;
        font-size: 28px;
    }

    .welcome-banner p {
        margin: 0;
        opacity: .95;
    }

    .section-heading {
        margin: 28px 0 16px;
        font-size: 22px;
    }

    .stat-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
        margin-bottom: 24px;
    }

    .stat-label {
        color: var(--text-secondary);
        font-weight: 500;
    }

    .stat-value {
        font-size: 32px;
        font-weight: 700;
        color: var(--primary-hover);
        margin: 10px 0;
    }

    .stat-caption {
        font-size: 12px;
        color: var(--text-secondary);
    }

    .filter-grid {
        display: grid;
        grid-template-columns: 1fr 1fr auto;
        align-items: end;
        gap: 16px;
    }

    .empty-state {
        padding: 48px 20px;
        text-align: center;
        color: var(--text-secondary);
    }

    .empty-state svg {
        display: block;
        margin: 0 auto 16px;
        color: var(--primary-hover);
    }

    .empty-state h3 {
        color: var(--text-primary);
        margin: 0 0 8px;
    }

    .upload-zone {
        border: 2px dashed var(--border);
        border-radius: 14px;
        background: var(--background);
        padding: 32px;
        text-align: center;
        margin: 20px 0;
    }

    .upload-zone input {
        max-width: 100%;
        margin-top: 16px;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    .report-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .report-table th {
        background: var(--background);
        color: var(--text-secondary);
        font-size: 13px;
    }

    .report-table th,
    .report-table td {
        padding: 16px;
        border-bottom: 1px solid var(--subtle);
        vertical-align: top;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-processing {
        background: var(--subtle);
        color: var(--text-secondary);
    }

    .status-ready {
        background: var(--accent);
        color: var(--text-primary);
    }

    .status-review,
    .status-revision {
        background: var(--warning-bg);
        color: var(--warning);
    }

    .status-accepted {
        background: var(--success-bg);
        color: #167553;
    }

    .status-failed {
        background: var(--danger-bg);
        color: var(--danger);
    }

    .action-form {
        margin-bottom: 10px;
    }

    .action-form .hl-input {
        margin-bottom: 8px;
    }

    .report-note {
        margin-top: 8px;
        font-size: 12px;
        color: var(--text-secondary);
        white-space: pre-wrap;
    }

    .trend-row {
        display: grid;
        grid-template-columns: 160px 1fr 90px;
        align-items: center;
        gap: 16px;
        margin-bottom: 16px;
    }

    .trend-track {
        background: var(--subtle);
        height: 12px;
        border-radius: 20px;
        overflow: hidden;
    }

    .trend-fill {
        height: 100%;
        background: var(--primary);
        border-radius: 20px;
    }

    .hl-card {
        margin-bottom: 20px;
    }

    .stat-grid .hl-card {
        margin-bottom: 0;
    }

    @media (max-width: 900px) {
        .stat-grid,
        .filter-grid {
            grid-template-columns: 1fr;
        }

        .trend-row {
            grid-template-columns: 1fr;
            gap: 6px;
        }
    }
.upload-progress-panel {
    padding: 20px;
    margin: 20px 0;
    border: 1px solid #9FB7C2;
    border-radius: 12px;
    background: #F7FAF7;
}

.upload-progress-panel[hidden] {
    display: none;
}

.upload-progress-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    font-weight: 600;
    color: #1E3A43;
}

.upload-progress-track {
    width: 100%;
    height: 12px;
    border-radius: 20px;
    background: #E2EBEF;
    overflow: hidden;
}

.upload-progress-fill {
    width: 0%;
    height: 100%;
    border-radius: 20px;
    background: #4ABEC3;
    transition: width .2s ease;
}

.upload-progress-detail {
    margin-top: 10px;
    font-size: 13px;
    color: #3B5E68;
}

.upload-spinner {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid #B5E9EC;
    border-top-color: #0D9499;
    border-radius: 50%;
    vertical-align: middle;
    animation: upload-spin .8s linear infinite;
}

@keyframes upload-spin {
    to {
        transform: rotate(360deg);
    }
}

#uploadButton:disabled {
    opacity: .6;
    cursor: not-allowed;
}
</style>
@endpush

@section('content')

@php
    $user = auth()->user();

    $totalVisits = $accepted->sum('visits');

    $statusLabels = [
        'processing' => 'Sedang Diproses',
        'ready' => 'Siap Dikirim',
        'review' => 'Menunggu Review',
        'accepted' => 'Diterima',
        'revision' => 'Perlu Revisi',
        'failed' => 'Gagal Diproses',
    ];

    $maxVisits = max(1, $accepted->max('visits'));

    $facilityName = config('healink.facilities', [])[$user->facility]
    ?? $user->facility;
@endphp

{{-- WELCOME BANNER --}}

<section class="welcome-banner">

    <h1>Selamat datang di HEALINK!</h1>

    @if($user->role === 'petugas')
        <p>
            {{ $facilityName }} —
            Kelola pelaporan kunjungan bulanan dengan mudah.
        </p>
    @else
        <p>
            Pantau pelaporan dan analitik pelayanan
            kesehatan puskesmas.
        </p>
    @endif

</section>

{{-- ERROR MESSAGE --}}

@if($errors->any())
    <div class="hl-error" role="alert">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

{{-- RINGKASAN --}}

<section id="ringkasan">

    <h2 class="section-heading">Ringkasan Dashboard</h2>

    <div class="hl-card">

        <form method="GET" action="{{ url('/') }}">

            <div class="filter-grid">

                <div>
                    <label class="hl-label" for="facility">
                        Puskesmas
                    </label>

                    <select class="hl-input"
                            id="facility"
                            name="facility">

                        <option value="">Semua fasilitas</option>

                        @foreach($facilities as $f)
                            <option value="{{ $f }}"
                                @selected(request('facility') === $f)>
                                {{ $f === 'kokap-ii'
                                    ? 'Puskesmas Kokap II'
                                    : $f }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div>
                    <label class="hl-label" for="period-filter">
                        Periode
                    </label>

                    <select class="hl-input"
                            id="period-filter"
                            name="period">

                        <option value="">Semua periode</option>

                        @foreach($periods as $p)
                            <option value="{{ $p }}"
                                @selected(request('period') === $p)>
                                {{ $p }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <button class="hl-button" type="submit">
                    Terapkan Filter
                </button>

            </div>

        </form>

    </div>

    {{-- KPI CARDS --}}

    <div class="stat-grid">

        <div class="hl-card">

            <div class="stat-label">Total Kunjungan</div>

            <div class="stat-value">
                {{ $accepted->isEmpty()
                    ? '—'
                    : number_format($totalVisits, 0, ',', '.') }}
            </div>

            <div class="stat-caption">
                Berdasarkan laporan diterima dan filter
            </div>

        </div>

        <div class="hl-card">

            <div class="stat-label">Fasilitas Pelapor</div>

            <div class="stat-value">
                {{ $accepted->pluck('facility')->unique()->count() }}
            </div>

            <div class="stat-caption">
                Fasilitas dengan laporan diterima
            </div>

        </div>

        <div class="hl-card">

            <div class="stat-label">Laporan Diterima</div>

            <div class="stat-value">
                {{ $accepted->count() }}
            </div>

            <div class="stat-caption">
                Sesuai filter yang dipilih
            </div>

        </div>

    </div>

    {{-- GRAFIK KUNJUNGAN --}}

    <div class="hl-card">

        <h2 style="margin-top:0">
            Kunjungan Bulanan
        </h2>

        @forelse($accepted->sortBy('period') as $v)

            <div class="trend-row">

                <div>
                    <strong>{{ $v->period }}</strong>
                    <br>
                    <small>{{ $v->facility }}</small>
                </div>

                <div class="trend-track">
                    <div class="trend-fill"
                         style="width: {{ ($v->visits / $maxVisits) * 100 }}%">
                    </div>
                </div>

                <strong>
                    {{ number_format($v->visits, 0, ',', '.') }}
                </strong>

            </div>

        @empty

            <div class="empty-state">

                <svg width="56" height="56"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.5"
                     aria-hidden="true">
                    <path d="M3 3v18h18"/>
                    <path d="m7 14 4-4 4 4 6-7"/>
                </svg>

                <h3>Belum ada laporan diterima</h3>

                <p>
                    Grafik akan ditampilkan setelah
                    laporan diterima oleh Dinas Kesehatan.
                </p>

            </div>

        @endforelse

    </div>

</section>

{{-- ANALITIK BACKEND ASLI --}}

<div class="hl-card">

    <h2 style="margin-top:0">Analitik Kunjungan</h2>

    @if($accepted->isEmpty())
        <div class="empty-state">
            Belum tersedia data analitik.
        </div>
    @else
        @include('analytics')
    @endif

</div>

{{-- PELAPORAN PETUGAS --}}

@if($user->role === 'petugas')

<section id="pelaporan">

    <h2 class="section-heading">Pelaporan Bulanan</h2>

    <div class="hl-card">

        <h3 style="margin-top:0">Unggah Backup Kunjungan</h3>

        <form id="uploadForm"
      method="POST"
      action="{{ url('/upload') }}"
      enctype="multipart/form-data">

            @csrf

            <label class="hl-label">Puskesmas</label>

            <input class="hl-input"
                   value="{{ $facilityName }}"
                   readonly
                   style="background:var(--subtle)">

            <br><br>

            <label class="hl-label" for="period-upload">
                Periode Laporan
            </label>

            <input class="hl-input"
                   id="period-upload"
                   type="month"
                   name="period"
                   value="{{ old('period') }}"
                   max="{{ now('Asia/Jakarta')->format('Y-m') }}"
                   required>

            <div class="upload-zone">

                <svg width="48" height="48"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="#0D9499"
                     stroke-width="1.5"
                     aria-hidden="true">
                    <path d="M12 16V4"/>
                    <path d="m7 9 5-5 5 5"/>
                    <path d="M4 16v4h16v-4"/>
                </svg>

                <h3>Pilih File Backup</h3>

                <p>Format .sql.gz — Maksimal 256 MB</p>

                <input type="file"
                       name="backup"
                       aria-label="File backup kunjungan"
                       accept=".gz,.sql.gz"
                       required>

            </div>

            <div id="uploadProgress"
     class="upload-progress-panel"
     aria-live="polite"
     hidden>

    <div class="upload-progress-header">

        <span id="uploadStatus">
            Mengunggah file...
        </span>

        <span id="uploadPercent">0%</span>

    </div>

    <div class="upload-progress-track">
        <div id="uploadProgressFill"
             class="upload-progress-fill">
        </div>
    </div>

    <div id="uploadDetail"
         class="upload-progress-detail">
        Mempersiapkan pengunggahan...
    </div>

</div>

<button id="uploadButton"
        type="submit"
        class="hl-button">
    Unggah dan Proses Backup
</button>

        </form>

    </div>

</section>

@endif

{{-- RIWAYAT LAPORAN --}}

<section id="riwayat">

    <h2 class="section-heading">

        {{ $user->role === 'dinkes'
            ? 'Pemeriksaan dan Riwayat Laporan'
            : 'Riwayat Laporan' }}

    </h2>

    <div class="hl-card">

        <div class="table-wrapper">

            <table class="report-table">

                <thead>
                    <tr>
                        <th>Puskesmas</th>
                        <th>Periode</th>
                        <th>Kunjungan</th>
                        <th>Tanggal Unggah</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($versions as $v)

                    <tr>

                        <td>{{ $v->facility }}</td>

                        <td>{{ $v->period }}</td>

                        <td>
                            {{ $v->visits === null
                                ? '—'
                                : number_format($v->visits, 0, ',', '.') }}
                        </td>

                        <td>{{ $v->created_at }}</td>

                        <td>

                            <span class="status-badge status-{{ $v->status }}">
                                {{ $statusLabels[$v->status] ?? $v->status }}
                            </span>

                            @if($v->note)
                                <div class="report-note">
                                    {{ $v->note }}
                                </div>
                            @endif

                        </td>

                        <td>

                            @if($v->status === 'ready'
                                && $user->role === 'petugas')

                                <form class="action-form"
                                      method="POST"
                                      action="{{ url('/versions/'.$v->id.'/submit') }}">

                                    @csrf

                                    <button class="hl-button">
                                        Kirim ke Dinkes
                                    </button>

                                </form>

                            @elseif($v->status === 'review'
                                && $user->role === 'dinkes')

                                <form class="action-form"
                                      method="POST"
                                      action="{{ url('/versions/'.$v->id.'/accept') }}">

                                    @csrf

                                    <button class="hl-button">
                                        Terima
                                    </button>

                                </form>

                                <form class="action-form"
                                      method="POST"
                                      action="{{ url('/versions/'.$v->id.'/revise') }}">

                                    @csrf

                                    <textarea class="hl-input"
                                              name="note"
                                              aria-label="Catatan revisi"
                                              placeholder="Catatan revisi"
                                              maxlength="2000"
                                              required></textarea>

                                    <button class="hl-button">
                                        Minta Revisi
                                    </button>

                                </form>

                            @elseif($v->status === 'processing')

                                <div class="etl-processing"
     data-version="{{ $v->id }}"
     role="status">

    <span class="upload-spinner"
          aria-hidden="true"></span>

    <span style="color:#0D9499;font-size:13px;">
        Memproses data ETL...
    </span>

    <p style="font-size:12px;color:#3B5E68;">
        Status diperbarui secara otomatis.
    </p>

</div>

                            @else

                                —

                            @endif

                        </td>

                    </tr>

                    @empty

                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                Belum ada riwayat laporan.
                            </div>
                        </td>
                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</section>

<script>
(() => {

    const form = document.getElementById('uploadForm');

    if (!form) return;

    const button = document.getElementById('uploadButton');
    const panel = document.getElementById('uploadProgress');
    const fill = document.getElementById('uploadProgressFill');
    const percent = document.getElementById('uploadPercent');
    const status = document.getElementById('uploadStatus');
    const detail = document.getElementById('uploadDetail');

    let uploading = false;

    const formatMB = bytes =>
        (bytes / 1024 / 1024).toFixed(1) + ' MiB';

    form.addEventListener('submit', function(event) {

        event.preventDefault();

        if (uploading) return;

        if (!form.reportValidity()) return;

        const formData = new FormData(form);
        const xhr = new XMLHttpRequest();

        uploading = true;
        button.disabled = true;
        button.textContent = 'Sedang Mengunggah...';

        panel.hidden = false;
        fill.style.width = '0%';
        percent.textContent = '0%';
        status.textContent = 'Mengunggah file...';
        detail.textContent = 'Mempersiapkan pengunggahan...';

        xhr.open('POST', form.action, true);

        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader(
            'X-Requested-With',
            'XMLHttpRequest'
        );

        xhr.upload.addEventListener('progress', function(e) {

            if (!e.lengthComputable) {
                percent.textContent = '';
                detail.textContent = 'Mengirim file ke server...';
                return;
            }

            const progress = Math.round(
                (e.loaded / e.total) * 100
            );

            fill.style.width = progress + '%';
            percent.textContent = progress + '%';

            detail.textContent =
                formatMB(e.loaded) + ' dari ' +
                formatMB(e.total);

        });

        xhr.upload.addEventListener('load', function() {

            fill.style.width = '100%';
            percent.textContent = '100%';

            status.textContent = 'Memvalidasi unggahan...';

            detail.textContent =
                'File terkirim. Menunggu konfirmasi server.';

            button.textContent = 'Mohon Tunggu...';

        });

        function showError(message) {

            uploading = false;
            button.disabled = false;
            button.textContent = 'Unggah dan Proses Backup';

            status.textContent = 'Unggahan belum terkonfirmasi';
            detail.textContent = message;

        }

        xhr.onload = function() {

            let response = {};

            try {
                response = JSON.parse(xhr.responseText);
            } catch (error) {}

            if (
                xhr.status >= 200 &&
                xhr.status < 300 &&
                response.success === true
            ) {

                status.textContent = 'Unggahan berhasil';

                detail.textContent =
                    'Membuka riwayat pemrosesan laporan...';

                window.location.replace('/?page=beranda&uploaded=1#riwayat');

                return;

            }

            const validationErrors = response.errors
                ? Object.values(response.errors).flat().join(' ')
                : '';

            showError(
                validationErrors ||
                response.message ||
                'Periksa riwayat laporan sebelum mencoba kembali.'
            );

        };

        xhr.onerror = function() {

            showError(
                'Koneksi terputus. Periksa riwayat laporan sebelum mengunggah ulang.'
            );

        };

        xhr.send(formData);

    });

})();
</script>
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
                    '/versions/' + encodeURIComponent(id) + '/status',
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
@endsection
