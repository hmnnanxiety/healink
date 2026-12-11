@extends('layouts.app')

@section('title', 'Audit Rekam Medis')

@php
    $report = \App\Services\QualitySummary::fromVersions($accepted, 'audit');

@endphp

@push('styles')
<style>
    .audit-header {
        margin-bottom: 28px;
    }

    .audit-header h1 {
        font-size: 28px;
        margin: 0 0 8px;
        color: #1E3A43;
    }

    .audit-header p {
        color: #3B5E68;
    }

    .mutu-navigation {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin: 24px 0;
        padding-bottom: 14px;
        border-bottom: 1px solid #E2EBEF;
    }

    .mutu-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 12px 20px;
        border-radius: 8px;
        border: 1px solid #9FB7C2;
        background: #FFFFFF;
        color: #1E3A43;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .mutu-tab:hover {
        background: #B5E9EC;
        border-color: #0D9499;
    }

    .mutu-tab.active {
        background: #4ABEC3;
        border-color: #4ABEC3;
    }

    .audit-card {
        margin-bottom: 24px;
    }

    .audit-empty {
        text-align: center;
        color: #3B5E68;
    }

    .audit-note {
        background: #FFF4D6;
        color: #805B16;
        padding: 16px;
        border-radius: 10px;
        margin-bottom: 24px;
        font-size: 14px;
        line-height: 1.6;
    }
.audit-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 24px;
}

.audit-kpi-label {
    font-size: 14px;
    color: #3B5E68;
    margin-bottom: 12px;
}

.audit-kpi-value {
    font-size: 32px;
    font-weight: 700;
    color: #0D9499;
    margin-bottom: 8px;
}

.audit-kpi-caption {
    font-size: 12px;
    color: #3B5E68;
}

.audit-component-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px;
    margin-bottom: 24px;
}

.audit-component-card h3 {
    margin: 0 0 24px;
    color: #1E3A43;
    font-size: 18px;
}

.audit-indicator {
    margin-bottom: 24px;
}

.audit-indicator:last-child {
    margin-bottom: 0;
}

.audit-indicator-label {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    font-size: 14px;
    margin-bottom: 10px;
}

.audit-indicator-value {
    font-weight: 700;
    color: #0D9499;
}

.audit-progress-track {
    display: block;
    width: 100%;
    height: 10px;
    padding: 0;
    border: 0;
    border-radius: 20px;
    background: var(--color-surface-subtle);
    overflow: hidden;
}

.audit-progress-bar {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--color-brand-primary);
}

.audit-indicator-detail {
    font-size: 12px;
    color: #3B5E68;
    margin-top: 8px;
}

@media (max-width: 1100px) {
    .audit-kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .audit-kpi-grid,
    .audit-component-grid {
        grid-template-columns: 1fr;
    }
}
.audit-table-wrapper {
    overflow-x: auto;
}

.audit-detail-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.audit-detail-table th {
    background: #E6F7F8;
    color: #1E3A43;
    padding: 16px;
    text-align: left;
    white-space: nowrap;
}

.audit-detail-table td {
    padding: 16px;
    border-bottom: 1px solid #E2EBEF;
    color: #1E3A43;
}

.audit-detail-table tbody tr:hover {
    background: #F7FAF7;
}

.audit-detail-table .numeric {
    text-align: right;
    white-space: nowrap;
}

.audit-group-row td {
    background: #F7FAF7;
    font-weight: 700;
    color: #0D9499;
}

.audit-percentage {
    font-weight: 700;
    color: #0D9499;
}

.audit-table-note {
    margin-top: 20px;
    font-size: 13px;
    color: #3B5E68;
    line-height: 1.7;
}
</style>
@endpush

@section('content')

<x-ui.card class="audit-header">

    <p>
        Pantau keterisian dokumentasi rekam medis
        berdasarkan laporan puskesmas yang diterima.
    </p>
</x-ui.card>

<x-dashboard-filter
    page="audit"
    :facilities="$facilities"
    :years="$years"
/>

<x-mutu-navigation active="audit" />

@if ($report)
    @if ($report['missing'] > 0)
        <p class="mb-4 text-small text-ink-muted">{{ $report['missing'] }} laporan belum memiliki hasil pemeriksaan ini.</p>
    @endif

    @php
        $audit = $report['data']['audit'] ?? null;
        $auditGroups = [
    'Identifikasi Pasien' => [
        'patient_id' => 'ID Pasien',
        'nama' => 'Nama Pasien',
        'sex_id' => 'Jenis Kelamin',
    ],

    'Laporan Penting' => [
        'keluhan_utama' => 'Keluhan Utama',
        'diagnosis_fisik' => 'Pemeriksaan Fisik',
        'disease_id' => 'Diagnosis',
    ],

    'Indikator Autentikasi' => [
        'visit_worker_id' => 'Petugas Pelayanan',
        'anamnesis_worker_id' => 'Petugas Pemeriksa',
    ],

    'Pencatatan yang Baik' => [
        'tanggal' => 'Tanggal Pelayanan',
        'unit_id' => 'Unit Pelayanan',
    ],
];

$indicators = $audit['indicators'] ?? [];
    @endphp

    <h2>
        {{ config('healink.facilities', [])[
            $report['facility']
        ] ?? $report['facility'] }}
        |
        {{ $report['period'] }}
    </h2>

    @if(!$audit)

        <x-ui.card class="audit-empty audit-card">
            <h3>Hasil audit belum tersedia</h3>

            <p>
                Analytics laporan ini belum memiliki
                hasil pemeriksaan audit rekam medis.
            </p>
        </x-ui.card>

    @else

        <div class="audit-kpi-grid">

    <x-ui.card class="audit-kpi-card">
        <div class="audit-kpi-label">
            Record Diperiksa
        </div>

        <div class="audit-kpi-value">
            {{ number_format(
                $audit['total_records'] ?? 0,
                0, ',', '.'
            ) }}
        </div>

        <div class="audit-kpi-caption">
            Record kunjungan
        </div>
    </x-ui.card>

    <x-ui.card class="audit-kpi-card">
        <div class="audit-kpi-label">
            Indikator Pemeriksaan
        </div>

        <div class="audit-kpi-value">
            {{ count($indicators) }}
        </div>

        <div class="audit-kpi-caption">
            Elemen data rekam medis
        </div>
    </x-ui.card>

    <x-ui.card class="audit-kpi-card">
        <div class="audit-kpi-label">
            Komponen Audit
        </div>

        <div class="audit-kpi-value">
            {{ count($auditGroups) }}
        </div>

        <div class="audit-kpi-caption">
            Kelompok pemeriksaan
        </div>
    </x-ui.card>

    <x-ui.card class="audit-kpi-card">
        <div class="audit-kpi-label">
            Status Audit
        </div>

        <div class="audit-kpi-value">
            Draft
        </div>

        <div class="audit-kpi-caption">
            Versi {{ $audit['version'] ?? '-' }}
        </div>
    </x-ui.card>

</div>

<h2>Keterisian Berdasarkan Komponen Audit</h2>

<div class="audit-component-grid">

    @foreach($auditGroups as $group => $fields)

        <x-ui.card class="audit-component-card">

            <h3>{{ $group }}</h3>

            @foreach($fields as $key => $label)

                @php
                    $indicator = $indicators[$key] ?? [];

                    $percentage =
                        $indicator['coverage_percentage']
                        ?? null;
                @endphp

                <div class="audit-indicator">

                    <div class="audit-indicator-label">

                        <span>{{ $label }}</span>

                        <span class="audit-indicator-value">
                            {{ $percentage !== null
                                ? number_format(
                                    $percentage, 2, ',', '.'
                                ) . '%'
                                : 'N/A' }}
                        </span>

                    </div>

                    @if($percentage !== null)

                        @php
                            $detail = $label.' · '.number_format($percentage, 2, ',', '.').'% lengkap ('.($indicator['complete'] ?? 0).' dari '.($indicator['total'] ?? 0).' catatan)';
                        @endphp
                        <button type="button" class="audit-progress-track chart-point" data-chart-detail="{{ $detail }}" aria-label="{{ $detail }}">
                            <span class="audit-progress-bar" aria-hidden="true" style="width: {{ max(0, min(100, $percentage)) }}%"></span>
                        </button>

                        <div class="audit-indicator-detail">

                            {{ number_format(
                                $indicator['complete'] ?? 0,
                                0, ',', '.'
                            ) }}

                            dari

                            {{ number_format(
                                $indicator['total'] ?? 0,
                                0, ',', '.'
                            ) }}

                            record terisi

                        </div>

                    @else

                        <div class="audit-indicator-detail">
                            Data belum tersedia.
                        </div>

                    @endif

                </div>

            @endforeach

        </x-ui.card>

    @endforeach

</div>
<x-ui.card class="audit-card">

    <h3>Detail Hasil Pemeriksaan</h3>

    <p style="color:#3B5E68">
        Rincian keterisian setiap indikator
        dokumentasi rekam medis.
    </p>

    <div class="audit-table-wrapper">

        <table class="audit-detail-table">

            <thead>
                <tr>
                    <th>Indikator</th>
                    <th class="numeric">Total Record</th>
                    <th class="numeric">Terisi</th>
                    <th class="numeric">Tidak Lengkap</th>
                    <th class="numeric">Belum Dapat Dinilai</th>
                    <th class="numeric">Tidak Berlaku</th>
                    <th class="numeric">Keterisian</th>
                </tr>
            </thead>

            <tbody>

                @foreach($auditGroups as $group => $fields)

                    <tr class="audit-group-row">
                        <td colspan="7">
                            {{ $group }}
                        </td>
                    </tr>

                    @foreach($fields as $key => $label)

                        @php
                            $item = $indicators[$key] ?? null;

                            $percentage =
                                $item['coverage_percentage']
                                ?? null;
                        @endphp

                        <tr>

                            <td>{{ $label }}</td>

                            @foreach([
                                'total',
                                'complete',
                                'incomplete',
                                'not_assessable',
                                'not_applicable'
                            ] as $metric)

                                <td class="numeric">
                                    {{ isset($item[$metric])
                                        ? number_format(
                                            $item[$metric],
                                            0, ',', '.'
                                        )
                                        : '-' }}
                                </td>

                            @endforeach

                            <td class="numeric audit-percentage">

                                {{ $percentage !== null
                                    ? number_format(
                                        $percentage,
                                        2, ',', '.'
                                    ) . '%'
                                    : 'N/A' }}

                            </td>

                        </tr>

                    @endforeach

                @endforeach

            </tbody>

        </table>

    </div>

    <div class="audit-table-note">

        <strong>Keterangan:</strong>

        <p>
            Terisi: elemen data memenuhi pemeriksaan
            keterisian awal oleh sistem.
        </p>

        <p>
            Tidak Lengkap: elemen yang dapat diperiksa
            tetapi tidak memenuhi aturan pemeriksaan.
        </p>

        <p>
            Belum Dapat Dinilai: data atau informasi
            pendukung belum mencukupi untuk menentukan
            status kelengkapan.
        </p>

        <p>
            Tidak Berlaku: indikator tidak relevan
            terhadap record yang diperiksa.
        </p>

        <p>
            Keterisian dihitung berdasarkan jumlah
            record terisi dibagi seluruh record
            pada indikator, dikalikan 100%.
        </p>

        <p>
            Hasil pemeriksaan bukan skor mutu resmi
            dan masih memerlukan validasi indikator.
        </p>

    </div>

</x-ui.card>
    @endif

@else

    <x-ui.card class="audit-empty">
        <h3>Belum ada data audit</h3>

        <p>
            Tidak terdapat laporan yang diterima
            pada puskesmas dan periode terpilih.
        </p>
    </x-ui.card>

@endif

@endsection
