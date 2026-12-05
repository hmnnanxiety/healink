
@extends('layouts.app')

@php
    $page = request('page');

    $modules = [
        'ringkasan' => [
            'title' => 'Ringkasan Kunjungan',
            'description' => 'Pantau tren dan kategori kunjungan puskesmas.',
            'charts' => [
                'daily' => 'Tren Kunjungan Harian',
                'groupvisits' => 'Kategori Kunjungan',
            ],
        ],
        'wilayah' => [
            'title' => 'Analitik Wilayah',
            'description' => 'Distribusi pasien unik berdasarkan desa.',
            'charts' => [
                'villages' => 'Pasien Unik per Desa',
            ],
        ],
        'layanan' => [
            'title' => 'Penyakit dan Layanan',
            'description' => 'Pantau diagnosis dan tindakan yang tercatat.',
            'charts' => [
                'diseases' => '10 Diagnosis Terbanyak (Non-Z)',
                'icd9' => '10 Tindakan ICD-9 Terbanyak',
            ],
        ],
        'mutu' => [
            'title' => 'Program dan Mutu',
            'description' => 'Pantau klaster pelayanan dan kelengkapan laporan.',
            'charts' => [
                'units' => 'Kunjungan per Klaster',
            ],
        ],
    ];

    $module = $modules[$page] ?? $modules['ringkasan'];

    $reports = $accepted->map(function ($version) {
        return [
            'facility' => $version->facility,
            'period' => $version->period,
            'data' => json_decode($version->analytics ?? 'null', true),
        ];
    })->filter(fn($report) => is_array($report['data']));
@endphp

@section('title', $module['title'])

@push('styles')
<style>
    .module-header {
        margin-bottom: 28px;
    }

    .module-header h1 {
        font-size: 28px;
        margin: 0 0 8px;
    }

    .module-header p {
        color: var(--text-secondary);
    }

    .module-filter {
        display: grid;
        grid-template-columns: 1fr 1fr auto;
        gap: 16px;
        align-items: end;
    }

    .module-card {
        margin-bottom: 24px;
    }

    .module-card h3 {
        margin-top: 0;
    }

    .module-empty {
        padding: 56px 20px;
        text-align: center;
        color: var(--text-secondary);
    }

    .module-kpi {
        font-size: 36px;
        font-weight: 700;
        color: var(--primary-hover);
        margin: 12px 0;
    }

    .module-chart-row {
        margin: 18px 0;
    }

    .module-chart-label {
        display: flex;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .module-chart-track {
        background: var(--subtle);
        border-radius: 20px;
        height: 16px;
        overflow: hidden;
    }

    .module-chart-bar {
        height: 100%;
        background: linear-gradient(
            90deg, #0D9499, #4ABEC3
        );
        border-radius: 20px;
    }

    .module-note {
        padding: 16px;
        border-radius: 10px;
        background: #FFF4D6;
        color: #805B16;
        margin-bottom: 20px;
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
    color: #1E3A43;
}

.mutu-tab.active {
    background: #4ABEC3;
    border-color: #4ABEC3;
    color: #1E3A43;
}
    @media (max-width: 900px) {
        .module-filter {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')

<div class="module-header">
    <h1>{{ $module['title'] }}</h1>
    <p>{{ $module['description'] }}</p>
</div>

<x-dashboard-filter
    :page="$page"
    :facilities="$facilities"
    :years="$years"
/>
@if($page === 'mutu')
    <x-mutu-navigation active="mutu" />
    @include('dashboard.risk-register')
    @include('dashboard.priority-programs')
@elseif($page === 'layanan')
    @include('dashboard.diagnosis-trends')
@endif

@forelse($reports as $report)

    <h2>
        {{ $report['facility'] }} |
        {{ $report['period'] }}
    </h2>

    @if($page === 'ringkasan')

        <div class="hl-card module-card">
            <div>Total Kunjungan</div>

            <div class="module-kpi">
                {{ number_format(
                    $report['data']['visits'] ?? 0,
                    0, ',', '.'
                ) }}
            </div>

            <small>Berdasarkan laporan diterima</small>
        </div>

    @endif

    @if($page === 'mutu')

        <div class="hl-card module-card">

            <h3>Kelengkapan Rentang Data</h3>

            <p>
                Tanggal awal:
                {{ $report['data']['first'] ?? '—' }}
            </p>

            <p>
                Tanggal akhir:
                {{ $report['data']['last'] ?? '—' }}
            </p>

            @if(!empty($report['data']['coverage_note']))

                <div class="module-note">
                    {{ $report['data']['coverage_note'] }}
                </div>

            @else

                <p style="color:#167553">
                    Tidak ada peringatan batas bulan
                    dari sistem.
                </p>

            @endif

        </div>

    @endif

    @if(request('page') === 'wilayah')
    <x-map
        :items="$report['data']['charts']['villages'] ?? []"
        :diagnoses="$report['data']['charts']['village_diseases'] ?? []"
    />
@endif
    @if($page === 'layanan')
        <section>
            <h3>Rekap kode ICD-10</h3>
            @if(isset($report['data']['icd10']))
                <p>Jumlah catatan diagnosis: {{ number_format(array_sum($report['data']['icd10']['counts']) + $report['data']['icd10']['unmapped'], 0, ',', '.') }}</p>
                <p>Kode kosong atau format belum dikenali: {{ $report['data']['icd10']['unmapped'] }}</p>
                <details>
                    <summary>Lihat jumlah per kode</summary>
                    <table><thead><tr><th>Kode ICD-10</th><th>Catatan diagnosis</th></tr></thead><tbody>
                    @foreach($report['data']['icd10']['counts'] as $code => $count)
                        <tr><td>{{ $code }}</td><td>{{ $count }}</td></tr>
                    @endforeach
                    </tbody></table>
                </details>
            @else
                <p>Rekap ICD-10 belum tersedia untuk laporan ini.</p>
            @endif
        </section>
    @endif
    @foreach($module['charts'] as $key => $title)

    @php
        $items = $report['data']['charts'][$key] ?? [];

        if (in_array($key, ['diseases', 'icd9'])) {
            arsort($items);
            $items = array_slice($items, 0, 10, true);
        }

        $chartType = match($key) {
            'daily' => 'line',
            'groupvisits' => 'doughnut',
            default => 'bar',
        };

        $horizontal = in_array($key, [
            'diseases',
            'icd9',
            'villages',
        ]);
    @endphp

    <x-chart
        :title="$title"
        :type="$chartType"
        :items="$items"
        :horizontal="$horizontal"
    />

@endforeach

@empty

    <div class="hl-card module-empty">

        <svg width="64" height="64"
             viewBox="0 0 24 24"
             fill="none"
             stroke="#0D9499"
             stroke-width="1.5"
             aria-hidden="true">

            <path d="M3 3v18h18"/>
            <path d="m7 14 4-4 4 4 6-7"/>

        </svg>

        <h3>Belum ada data analitik</h3>

        <p>
            Data akan tersedia setelah laporan
            diterima oleh Dinas Kesehatan.
        </p>

    </div>

@endforelse

@endsection
