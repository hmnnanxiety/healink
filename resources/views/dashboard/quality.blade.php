
@extends('layouts.app')

@section('title', 'Kualitas Data')

@php
    $reports = $accepted->map(fn($r) => [
        'facility' => $r->facility,
        'period' => $r->period,
        'data' => json_decode($r->analytics, true),
    ]);

    $indicatorNames = [
        'patient_id' => 'ID Pasien',
        'nama' => 'Nama Pasien',
        'sex_id' => 'Jenis Kelamin',
        'keluhan_utama' => 'Keluhan Utama',
        'diagnosis_fisik' => 'Pemeriksaan Fisik',
        'disease_id' => 'Diagnosis',
        'visit_worker_id' => 'Petugas Pelayanan',
        'anamnesis_worker_id' => 'Petugas Pemeriksa',
        'tanggal' => 'Tanggal Pelayanan',
        'unit_id' => 'Unit Pelayanan',
    ];

    $analyticsNames = [
        'daily' => 'Tren Kunjungan',
        'villages' => 'Wilayah',
        'sexes' => 'Jenis Kelamin',
        'groupages' => 'Kelompok Umur',
        'typepatients' => 'Kepesertaan',
        'groupvisits' => 'Kelompok Kunjungan',
        'units' => 'Unit Pelayanan',
        'diseases' => 'Diagnosis',
        'icd9' => 'Tindakan ICD-9',
    ];
@endphp

@section('content')

<style>
    .quality-header {
        margin-bottom: 24px;
    }

    .quality-header p {
        color: #3B5E68;
    }

    .quality-note {
        padding: 16px 20px;
        background: #FFFFFF;
        border: 1px solid #9FB7C2;
        border-left: 4px solid #0D9499;
        border-radius: 8px;
        color: #3B5E68;
        margin-bottom: 24px;
        line-height: 1.6;
        font-size: 14px;
    }

    .quality-report-title {
        color: #1E3A43;
        margin: 28px 0 20px;
    }

    .quality-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 20px;
        margin-bottom: 24px;
    }

    .quality-kpi,
    .quality-card {
        background: #FFFFFF;
        border: 1px solid #E2EBEF;
        border-radius: 12px;
        padding: 24px;
    }

    .quality-kpi-label {
        color: #3B5E68;
        font-size: 14px;
        font-weight: 500;
    }

    .quality-kpi-value {
        color: var(--primary-hover);
        font-size: 32px;
        font-weight: 700;
        margin: 12px 0 6px;
    }

    .quality-kpi-caption {
        color: #3B5E68;
        font-size: 12px;
    }

    .quality-card {
        margin-bottom: 24px;
    }

    .quality-card h3 {
        color: #1E3A43;
        margin: 0 0 20px;
    }

    .quality-indicator {
        margin-bottom: 20px;
    }

    .quality-indicator-heading {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        color: #1E3A43;
        font-size: 14px;
        margin-bottom: 8px;
    }

    .quality-progress {
        background: #E2EBEF;
        height: 10px;
        border-radius: 20px;
        overflow: hidden;
    }

    .quality-progress-fill {
        background: #4ABEC3;
        height: 100%;
        border-radius: 20px;
    }

    .quality-indicator-detail {
        color: #3B5E68;
        font-size: 12px;
        margin-top: 6px;
    }

    .quality-availability-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .quality-availability-item {
        border: 1px solid #E2EBEF;
        border-radius: 8px;
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .quality-status {
        font-size: 12px;
        font-weight: 600;
        width: fit-content;
        border-radius: 6px;
        padding: 5px 10px;
    }

    .quality-status.available {
        background: #C9FFEA;
        color: #176B50;
    }

    .quality-status.empty,
    .quality-status.not_available {
        background: #E2EBEF;
        color: #3B5E68;
    }

    .quality-empty {
        background: #FFFFFF;
        border: 1px solid #E2EBEF;
        border-radius: 12px;
        padding: 32px;
        text-align: center;
        color: #3B5E68;
    }

    @media (max-width: 1100px) {
        .quality-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .quality-availability-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        .quality-kpi-grid,
        .quality-availability-grid {
            grid-template-columns: 1fr;
        }
    }
.quality-table-wrapper {
    overflow-x: auto;
}

.quality-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    color: #1E3A43;
}

.quality-table th {
    background: #E6F7F8;
    padding: 14px;
    text-align: left;
    white-space: nowrap;
}

.quality-table td {
    padding: 14px;
    border-bottom: 1px solid #E2EBEF;
}

.quality-table tbody tr:hover {
    background: #F7FAF7;
}

.quality-table .numeric {
    text-align: right;
}

.quality-table .percentage-cell {
    min-width: 120px;
}

.quality-table .quality-progress {
    margin-top: 8px;
    height: 6px;
}

.quality-coverage-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    align-items: center;
}

.quality-donut {
    width: 210px;
    height: 210px;
    margin: 20px auto;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.quality-donut-center {
    width: 160px;
    height: 160px;
    border-radius: 50%;
    background: #FFFFFF;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.quality-donut-value {
    font-size: 32px;
    font-weight: 700;
    color: var(--primary-hover);
}

.quality-legend-item {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    color: #1E3A43;
}

.quality-legend-dot {
    width: 14px;
    height: 14px;
    border-radius: 4px;
    flex-shrink: 0;
}

.quality-detail-row {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 14px 0;
    border-bottom: 1px solid #E2EBEF;
    color: #3B5E68;
    font-size: 14px;
}

.quality-detail-row strong {
    color: #1E3A43;
    text-align: right;
}

@media (max-width: 750px) {
    .quality-coverage-grid {
        grid-template-columns: 1fr;
    }
}
.quality-findings-summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.quality-finding-summary-item {
    border: 1px solid #E2EBEF;
    border-radius: 10px;
    padding: 20px;
}

.quality-finding-summary-value {
    font-size: 30px;
    font-weight: 700;
    margin-bottom: 6px;
}

.quality-finding {
    border: 1px solid #E2EBEF;
    border-left: 4px solid #0D9499;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 16px;
}

.quality-finding.review {
    border-left-color: #D6A84B;
}

.quality-finding-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    color: #1E3A43;
}

.quality-finding-status {
    font-size: 12px;
    font-weight: 600;
    padding: 6px 10px;
    border-radius: 6px;
    background: #E6F7F8;
    color: var(--primary-hover);
}

.quality-finding.review .quality-finding-status {
    background: #FFF4DB;
    color: #926319;
}

.quality-finding-description {
    font-size: 14px;
    color: #3B5E68;
    line-height: 1.6;
}

.quality-recommendation {
    background: #F7FAF7;
    border-radius: 8px;
    padding: 14px;
    color: #1E3A43;
    font-size: 14px;
    line-height: 1.6;
}

@media (max-width: 600px) {
    .quality-findings-summary {
        grid-template-columns: 1fr;
    }
}
</style>

<x-page-heading title="Kualitas Data">
    Monitoring keterisian, pemetaan referensi, cakupan periode, dan ketersediaan data pelaporan puskesmas.
</x-page-heading>

<x-dashboard-filter
    page="quality"
    :facilities="$facilities"
    :years="$years"
/>

<x-mutu-navigation active="quality" />

<div class="quality-note">
    <strong>Metode pemeriksaan:</strong>
    Indikator kualitas data dihitung secara otomatis
    berdasarkan hasil ETL. Hasil pemeriksaan masih
    bersifat draft dan tidak menggantikan validasi
    kualitas data maupun akurasi klinis oleh petugas.
</div>

@forelse($reports as $report)

    @php
        $quality = $report['data']['data_quality'] ?? null;

        $completeness = $quality['completeness'] ?? [];
        $references = $quality['reference_mapping'] ?? [];
        $coverage = $quality['period_coverage'] ?? [];
        $availability = $quality['availability'] ?? [];

$findings = [];

$recommendations = [
    'patient_id' => 'Validasi keterisian identitas pasien.',
    'nama' => 'Tinjau keterisian nama pada data sumber.',
    'sex_id' => 'Periksa keterisian referensi jenis kelamin.',
    'keluhan_utama' => 'Tinjau ketersediaan dokumentasi anamnesis.',
    'diagnosis_fisik' => 'Validasi ketersediaan dan relevansi dokumentasi pemeriksaan fisik.',
    'disease_id' => 'Tinjau ketersediaan pencatatan diagnosis.',
    'visit_worker_id' => 'Periksa keterisian identitas petugas pelayanan.',
    'anamnesis_worker_id' => 'Periksa keterisian identitas petugas pemeriksa.',
    'tanggal' => 'Validasi pencatatan tanggal pelayanan.',
    'unit_id' => 'Periksa keterisian referensi unit pelayanan.',
];

foreach ($completeness as $key => $indicator) {

    $incomplete = (int) ($indicator['incomplete'] ?? 0);

    $notAssessable = (int) ($indicator['not_assessable'] ?? 0);

    if ($incomplete > 0 || $notAssessable > 0) {

        $details = [];

        if ($incomplete > 0) {
            $details[] = number_format(
                $incomplete, 0, ',', '.'
            ) . ' record tidak lengkap';
        }

        if ($notAssessable > 0) {
            $details[] = number_format(
                $notAssessable, 0, ',', '.'
            ) . ' record belum dapat dinilai';
        }

        $findings[] = [
            'type' => 'review',
            'title' => $indicatorNames[$key] ?? $key,
            'description' => implode(' dan ', $details) . '.',
            'recommendation' => $recommendations[$key]
                ?? 'Tinjau kembali ketersediaan data sumber.',
        ];
    }
}

foreach ($references as $key => $reference) {

    $unmapped = (int) ($reference['unmapped'] ?? 0);

    if ($unmapped > 0) {

        $label = $analyticsNames[$key] ?? $key;

        $unit = match($key) {
            'villages' => 'entri pasien per wilayah',
            'diseases' => 'pencatatan diagnosis',
            'icd9' => 'pencatatan tindakan',
            default => 'kunjungan',
        };

        $findings[] = [
            'type' => 'review',
            'title' => 'Referensi ' . $label,
            'description' => number_format(
                $unmapped, 0, ',', '.'
            ) . ' ' . $unit . ' belum terpetakan.',
            'recommendation' =>
                'Periksa kesesuaian ID dan master referensi '
                . strtolower($label) . ' pada data sumber.',
        ];
    }
}

if (($coverage['boundary_covered'] ?? null) === false) {

    $findings[] = [
        'type' => 'review',
        'title' => 'Cakupan Batas Periode',
        'description' =>
            'Rentang data sumber belum mencakup kedua batas periode laporan.',
        'recommendation' =>
            'Konfirmasi rentang tanggal dan kelengkapan backup sumber.',
    ];
}

$unrecordedDays = (int) (
    $coverage['days_without_recorded_visits'] ?? 0
);

if ($unrecordedDays > 0) {

    $findings[] = [
        'type' => 'info',
        'title' => 'Cakupan Hari Pelayanan',
        'description' =>
            $unrecordedDays . ' hari tanpa kunjungan tercatat.',
        'recommendation' =>
            'Konfirmasi dengan jadwal operasional dan hari libur puskesmas.',
    ];
}

foreach ($availability as $key => $status) {

    if ($status !== 'available') {

        $findings[] = [
            'type' => 'info',
            'title' => $analyticsNames[$key] ?? $key,
            'description' => $status === 'empty'
                ? 'Kategori analitik tidak memiliki data tercatat.'
                : 'Kategori analitik belum tersedia.',
            'recommendation' =>
                'Konfirmasi ketersediaan data dan relevansi indikator pada periode laporan.',
        ];
    }
}

$reviewCount = count(array_filter(
    $findings,
    fn($item) => $item['type'] === 'review'
));

$infoCount = count(array_filter(
    $findings,
    fn($item) => $item['type'] === 'info'
));


        $availableCount = count(
            array_filter(
                $availability,
                fn($status) => $status === 'available'
            )
        );
    @endphp

    <h2 class="quality-report-title">
        {{ config('healink.facilities', [])[$report['facility']] ?? $report['facility'] }}
        |
        {{ $report['period'] }}
    </h2>

    @if(!$quality)

        <div class="quality-empty">
            Hasil pemeriksaan kualitas data belum
            tersedia untuk laporan ini.
        </div>

    @else

        <div class="quality-kpi-grid">

            <div class="quality-kpi">
                <div class="quality-kpi-label">
                    Total Record
                </div>

                <div class="quality-kpi-value">
                    {{ number_format($quality['total_records'], 0, ',', '.') }}
                </div>

                <div class="quality-kpi-caption">
                    Record kunjungan tercatat
                </div>
            </div>

            <div class="quality-kpi">
                <div class="quality-kpi-label">
                    Ketersediaan Analitik
                </div>

                <div class="quality-kpi-value">
                    {{ $availableCount }}/{{ count($availability) }}
                </div>

                <div class="quality-kpi-caption">
                    Kategori analitik tersedia
                </div>
            </div>

            <div class="quality-kpi">
                <div class="quality-kpi-label">
                    Referensi Data
                </div>

                <div class="quality-kpi-value">
                    {{ count($references) }}
                </div>

                <div class="quality-kpi-caption">
                    Kategori referensi diperiksa
                </div>
            </div>

            <div class="quality-kpi">
                <div class="quality-kpi-label">
                    Cakupan Hari
                </div>

                <div class="quality-kpi-value">
                    {{ $coverage['recorded_days'] ?? '—' }}/{{ $coverage['calendar_days'] ?? '—' }}
                </div>

                <div class="quality-kpi-caption">
                    Hari dengan kunjungan tercatat
                </div>
            </div>

        </div>

        <div class="quality-card">

            <h3>Profil Keterisian Data</h3>

            @foreach($indicatorNames as $key => $label)

                @php
                    $indicator = $completeness[$key] ?? [];

                    $percentage = $indicator['coverage_percentage'] ?? null;

                    $width = max(
                        0,
                        min(100, (float) ($percentage ?? 0))
                    );
                @endphp

                <div class="quality-indicator">

                    <div class="quality-indicator-heading">
                        <span>{{ $label }}</span>

                        <strong>
                            {{ $percentage !== null
                                ? number_format($percentage, 2, ',', '.') . '%'
                                : 'N/A' }}
                        </strong>
                    </div>

                    @if($percentage !== null)
                        <div class="quality-progress">
                            <div
                                class="quality-progress-fill"
                                style="width: {{ $width }}%;"
                            ></div>
                        </div>
                    @endif

                    <div class="quality-indicator-detail">
                        @if(isset($indicator['total']))

                            {{ number_format($indicator['complete'], 0, ',', '.') }}
                            dari
                            {{ number_format($indicator['total'], 0, ',', '.') }}
                            record terisi

                        @else

                            Indikator belum tersedia

                        @endif
                    </div>

                </div>

            @endforeach

            <div class="quality-indicator-detail">
                Keterisian dihitung dari jumlah record
                yang terisi dibagi total record.
                Record belum dapat dinilai tidak
                otomatis dianggap tidak lengkap.
            </div>

        </div>

        
<div class="quality-card">

    <h3>Pemetaan Referensi Data</h3>

    <p class="quality-indicator-detail">
        Pemeriksaan kecocokan ID dengan master
        referensi pada data sumber.
    </p>

    <div class="quality-table-wrapper" role="region" aria-label="Rincian kualitas data" tabindex="0">

        <table class="quality-table">

            <thead>
                <tr>
                    <th>Referensi</th>
                    <th>Satuan</th>
                    <th class="numeric">Total</th>
                    <th class="numeric">Terpetakan</th>
                    <th class="numeric">Belum Terpetakan</th>
                    <th>Persentase</th>
                </tr>
            </thead>

            <tbody>

                @foreach($references as $key => $reference)

                    @php
                        $percentage = $reference['percentage'] ?? null;

                        $width = max(
                            0,
                            min(100, (float) ($percentage ?? 0))
                        );

                        $unit = match($key) {
                            'villages' => 'Pasien per wilayah',
                            'diseases' => 'Pencatatan diagnosis',
                            'icd9' => 'Pencatatan tindakan',
                            default => 'Kunjungan',
                        };
                    @endphp

                    <tr>
                        <td>
                            <strong>
                                {{ $analyticsNames[$key] ?? $key }}
                            </strong>
                        </td>

                        <td>{{ $unit }}</td>

                        <td class="numeric">
                            {{ number_format($reference['total'], 0, ',', '.') }}
                        </td>

                        <td class="numeric">
                            {{ number_format($reference['mapped'], 0, ',', '.') }}
                        </td>

                        <td class="numeric">
                            {{ number_format($reference['unmapped'], 0, ',', '.') }}
                        </td>

                        <td class="percentage-cell">

                            <strong>
                                {{ $percentage !== null
                                    ? number_format($percentage, 2, ',', '.') . '%'
                                    : 'N/A' }}
                            </strong>

                            @if($percentage !== null)

                                <div class="quality-progress">
                                    <div
                                        class="quality-progress-fill"
                                        style="width: {{ $width }}%;"
                                    ></div>
                                </div>

                            @endif

                        </td>
                    </tr>

                @endforeach

            </tbody>

        </table>

    </div>

    <p class="quality-indicator-detail">
        Satuan penghitungan berbeda untuk setiap
        referensi sehingga total antarbaris tidak
        dapat dijumlahkan. Pemetaan wilayah di sini
        belum menunjukkan kecocokan dengan polygon GIS.
    </p>

</div>

<div class="quality-card">

    <h3>Cakupan Periode Data</h3>

    @if(!empty($coverage))

        @php
            $recordedDays = $coverage['recorded_days'] ?? 0;

            $calendarDays = $coverage['calendar_days'] ?? 0;

            $unrecordedDays =
                $coverage['days_without_recorded_visits'] ?? 0;

            $dayPercentage = $calendarDays > 0
                ? max(0, min(100, ($recordedDays / $calendarDays) * 100))
                : 0;
        @endphp

        <div class="quality-coverage-grid">

            <div
                class="quality-donut"
                role="img"
                aria-label="{{ $recordedDays }} dari {{ $calendarDays }} hari dengan kunjungan tercatat"
                style="background: conic-gradient(
                    #4ABEC3 0% {{ $dayPercentage }}%,
                    #E2EBEF {{ $dayPercentage }}% 100%
                );"
            >

                <div class="quality-donut-center">

                    <span class="quality-donut-value">
                        {{ $recordedDays }}/{{ $calendarDays }}
                    </span>

                    <span class="quality-indicator-detail">
                        Hari kalender
                    </span>

                </div>

            </div>

            <div>

                <div class="quality-legend-item">

                    <span
                        class="quality-legend-dot"
                        style="background: #4ABEC3;"
                    ></span>

                    <div>
                        <strong>{{ $recordedDays }} hari</strong>

                        <div class="quality-indicator-detail">
                            Dengan kunjungan tercatat
                        </div>
                    </div>

                </div>

                <div class="quality-legend-item">

                    <span
                        class="quality-legend-dot"
                        style="background: #E2EBEF;"
                    ></span>

                    <div>
                        <strong>{{ $unrecordedDays }} hari</strong>

                        <div class="quality-indicator-detail">
                            Tanpa kunjungan tercatat
                        </div>
                    </div>

                </div>

            </div>

        </div>

        <div class="quality-detail-row">
            <span>Awal periode laporan</span>
            <strong>{{ $coverage['expected_start'] ?? '—' }}</strong>
        </div>

        <div class="quality-detail-row">
            <span>Akhir periode laporan</span>
            <strong>{{ $coverage['expected_end'] ?? '—' }}</strong>
        </div>

        <div class="quality-detail-row">
            <span>Awal data sumber</span>
            <strong>{{ $coverage['source_first'] ?? '—' }}</strong>
        </div>

        <div class="quality-detail-row">
            <span>Akhir data sumber</span>
            <strong>{{ $coverage['source_last'] ?? '—' }}</strong>
        </div>

        <div class="quality-detail-row">
            <span>Cakupan batas periode</span>

            <strong>
                {{ !isset($coverage['boundary_covered'])
                    ? 'Belum diketahui'
                    : ($coverage['boundary_covered']
                        ? 'Tercakup'
                        : 'Belum tercakup') }}
            </strong>
        </div>

        <p class="quality-indicator-detail">
            Hari tanpa kunjungan tercatat tidak
            otomatis menunjukkan kehilangan data.
            Perlu mempertimbangkan hari libur dan
            jadwal operasional puskesmas.
            Cakupan batas periode juga tidak
            membuktikan kelengkapan seluruh data.
        </p>

    @else

        <p class="quality-indicator-detail">
            Informasi cakupan periode belum tersedia.
        </p>

    @endif

</div>

        <div class="quality-card">

            <h3>Ketersediaan Analitik</h3>

            <div class="quality-availability-grid">

                @foreach($analyticsNames as $key => $label)

                    @php
                        $status = $availability[$key] ?? 'not_available';

                        $statusLabel = match($status) {
                            'available' => 'Tersedia',
                            'empty' => 'Data kosong',
                            default => 'Belum tersedia',
                        };
                    @endphp

                    <div class="quality-availability-item">

                        <strong>{{ $label }}</strong>

                        <span class="quality-status {{ $status }}">
                            {{ $statusLabel }}
                        </span>

                    </div>

                @endforeach

            </div>

        </div>

        <p class="quality-indicator-detail">
            Data Quality v{{ $quality['version'] ?? '—' }}
            | Metode pemeriksaan draft
        
<div class="quality-card">

    <h3>Temuan dan Rekomendasi</h3>

    <p class="quality-indicator-detail">
        Hasil identifikasi otomatis berdasarkan
        pemeriksaan kualitas data pada periode laporan.
    </p>

    <div class="quality-findings-summary">

        <div class="quality-finding-summary-item">

            <div
                class="quality-finding-summary-value"
                style="color: #B7791F;"
            >
                {{ $reviewCount }}
            </div>

            <div class="quality-kpi-label">
                Temuan Perlu Ditinjau
            </div>

        </div>

        <div class="quality-finding-summary-item">

            <div
                class="quality-finding-summary-value"
                style="color: var(--primary-hover);"
            >
                {{ $infoCount }}
            </div>

            <div class="quality-kpi-label">
                Informasi Pendukung
            </div>

        </div>

    </div>

    @forelse($findings as $finding)

        <div class="quality-finding {{ $finding['type'] }}">

            <div class="quality-finding-heading">

                <strong>{{ $finding['title'] }}</strong>

                <span class="quality-finding-status">

                    {{ $finding['type'] === 'review'
                        ? 'Perlu Ditinjau'
                        : 'Informasi' }}

                </span>

            </div>

            <p class="quality-finding-description">
                {{ $finding['description'] }}
            </p>

            <div class="quality-recommendation">

                <strong>Rekomendasi Tindak Lanjut</strong>

                <div>
                    {{ $finding['recommendation'] }}
                </div>

            </div>

        </div>

    @empty

        <div class="quality-empty">

            <strong>
                Tidak ada temuan dari aturan pemeriksaan aktif.
            </strong>

            <p>
                Hasil ini tidak menjamin seluruh aspek
                kualitas data telah terpenuhi.
            </p>

        </div>

    @endforelse

    <p class="quality-indicator-detail">
        Rekomendasi dihasilkan berdasarkan aturan
        pemeriksaan otomatis dan memerlukan validasi
        petugas. Temuan bukan penetapan kesalahan
        maupun penilaian mutu klinis.
    </p>

</div>

        </p>

    @endif

@empty

    <div class="quality-empty">
        Belum ada laporan diterima pada filter
        yang dipilih.
    </div>

@endforelse

@endsection
