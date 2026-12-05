
@extends('layouts.app')

@section('title', 'Pasien')

@php
    $panels = [
        'sexes' => 'Distribusi Jenis Kelamin',
        'groupages' => 'Distribusi Kelompok Umur',
        'typepatients' => 'Distribusi Kepesertaan',
    ];

    $reports = $accepted->map(function ($version) {
        return [
            'facility' => $version->facility,
            'period' => $version->period,
            'data' => json_decode($version->analytics ?? 'null', true),
        ];
    })->filter(fn($report) => is_array($report['data']));
@endphp

@push('styles')
<style>
    .patient-header {
        margin-bottom: 28px;
    }

    .patient-header h1 {
        font-size: 28px;
        margin: 0 0 8px;
    }

    .patient-header p {
        color: var(--text-secondary);
    }

    .patient-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px;
        margin-bottom: 24px;
    }

    .patient-value {
        font-size: 36px;
        font-weight: 700;
        color: var(--primary-hover);
        margin: 12px 0;
    }

    .patient-chart {
        margin-bottom: 24px;
    }

    .patient-chart h3 {
        margin-top: 0;
    }

    .chart-row {
        margin: 20px 0;
    }

    .chart-label {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .chart-track {
        height: 18px;
        background: var(--subtle);
        border-radius: 20px;
        overflow: hidden;
    }

    .chart-bar {
        height: 100%;
        background: linear-gradient(
            90deg, #0D9499, #4ABEC3
        );
        border-radius: 20px;
        transition: width .3s ease;
    }

    .patient-empty {
        text-align: center;
        padding: 48px 20px;
        color: var(--text-secondary);
    }

    .patient-filter {
        display: grid;
        grid-template-columns: 1fr 1fr auto;
        gap: 16px;
        align-items: end;
    }

    @media (max-width: 900px) {
        .patient-grid,
        .patient-filter {
            grid-template-columns: 1fr;
        }
    }
.patient-charts-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px;
    align-items: start;
}

.patient-chart-full {
    grid-column: 1 / -1;
}

.patient-charts-grid > div {
    min-width: 0;
}

@media (max-width: 900px) {
    .patient-charts-grid {
        grid-template-columns: 1fr;
    }
}
</style>
@endpush

@section('content')

<div class="patient-header">
    <h1>Analitik Pasien</h1>
    <p>
        Pantau karakteristik demografi dan
        kepesertaan berdasarkan data kunjungan.
    </p>
</div>

<x-dashboard-filter
    page="pasien"
    :facilities="$facilities"
    :years="$years"
/>

@forelse($reports as $report)

    <h2>
        {{ $report['facility'] }} |
        {{ $report['period'] }}
    </h2>

    <div class="patient-grid">

        <div class="hl-card">
            <div>Total Kunjungan</div>

            <div class="patient-value">
                {{ number_format(
                    $report['data']['visits'], 0, ',', '.'
                ) }}
            </div>

            <small>Kunjungan pada periode laporan</small>
        </div>

        <div class="hl-card">
            <div>Pasien Unik</div>

            <div class="patient-value">
                {{ number_format(
                    $report['data']['patients'], 0, ',', '.'
                ) }}
            </div>

            <small>Pasien dengan ID tercatat per laporan</small>
        </div>

    </div>

    <div class="patient-charts-grid">

    @foreach($panels as $key => $title)

        @php
            $items = $report['data']['charts'][$key] ?? [];

            $chartType = match($key) {
                'sexes' => 'doughnut',
                'groupages' => 'bar',
                'typepatients' => 'bar',
                default => 'bar',
            };
        @endphp

        <div class="{{ $key === 'typepatients' ? 'patient-chart-full' : '' }}">

            <x-chart
                :title="$title"
                :type="$chartType"
                :items="$items"
                :horizontal="$key === 'typepatients'"
            />

        </div>

    @endforeach

</div>

<p style="color:var(--text-secondary); font-size:13px;">
    Distribusi demografi dan kepesertaan dihitung
    berdasarkan jumlah kunjungan pada periode laporan.
</p>
@empty

    <div class="hl-card patient-empty">

        <svg width="64" height="64"
             viewBox="0 0 24 24"
             fill="none"
             stroke="#0D9499"
             stroke-width="1.5">
            <circle cx="12" cy="7" r="4"/>
            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
        </svg>

        <h3>Belum ada data pasien</h3>

        <p>
            Analitik akan tersedia setelah laporan
            diterima oleh Dinas Kesehatan.
        </p>

    </div>

@endforelse

@endsection
