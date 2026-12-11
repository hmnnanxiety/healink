
@extends('layouts.app')

@php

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

    $diagnosisNames = $page === 'layanan'
        ? json_decode(file_get_contents(resource_path('data/icd10-names.json')), true, flags: JSON_THROW_ON_ERROR)
        : [];
    $module = $modules[$page] ?? $modules['ringkasan'];

    $reports = $accepted->map(function ($version) {
        return [
            'facility' => $version->facility,
            'period' => $version->period,
            'data' => json_decode($version->analytics ?? 'null', true),
        ];
    })->filter(fn($report) => is_array($report['data']));

    $summary = $page === 'wilayah' ? null : \App\Services\DashboardSummary::combine($reports, array_keys($module['charts']));
@endphp

@section('title', $module['title'])

@section('shell', 'global')
@if ($page === 'wilayah')
    @push('styles')
        <link rel="stylesheet" href="{{ asset('healink/maps/leaflet.css') }}">
        <script src="{{ asset('healink/js/leaflet.js') }}"></script>
    @endpush
@endif
@section('content')
<div class="analytics-workspace grid gap-6">
@include('dashboard.filters')
@if($page === 'mutu')
    <x-mutu-navigation active="mutu" />
    <div class="grid gap-6">
        @include('dashboard.risk-register')
        @include('dashboard.priority-programs', ['reports' => $summary ? [$summary] : []])
    </div>
@elseif($page === 'layanan')
    @include('dashboard.diagnosis-trends')
@endif

@if ($page === 'wilayah')
    @include('dashboard.disease-map')
@endif

@if ($page === 'wilayah' && $reports->isNotEmpty())
    @php
        $villageTotals = [];
        $diagnosisTotals = [];
        foreach ($reports as $report) {
            $charts = $report['data']['charts'] ?? [];
            foreach ($charts['villages'] ?? [] as $name => $count) {
                $name = strtoupper(trim($name));
                $villageTotals[$name] = ($villageTotals[$name] ?? 0) + $count;
            }
            foreach ($charts['village_diseases'] ?? [] as $name => $counts) {
                $name = strtoupper(trim($name));
                foreach ($counts as $diagnosis => $count) {
                    $diagnosisTotals[$name][$diagnosis] = ($diagnosisTotals[$name][$diagnosis] ?? 0) + $count;
                }
            }
        }
        $periodsShown = $reports->pluck('period')->unique()->sort()->values();
        $mapPeriod = $periodsShown->count() === 1
            ? $periodsShown->first()
            : $periodsShown->first().' – '.$periodsShown->last().' ('.$periodsShown->count().' periode tersedia)';
    @endphp
    <x-map :title="'Peta wilayah · '.$mapPeriod" :items="$villageTotals" :diagnoses="$diagnosisTotals" />
    @include('dashboard.chart', ['title' => 'Jumlah pasien per kalurahan', 'metric' => 'villages', 'items' => $villageTotals])
@else
@if ($summary)

    <h2 class="text-h2">
        {{ $summary['facility'] }} |
        {{ $summary['period'] }}
    </h2>

    @if($page === 'ringkasan')

        <x-ui.stat-card label="Total Kunjungan" :value="number_format($summary['data']['visits'] ?? 0, 0, ',', '.')" description="Berdasarkan laporan diterima" />

    @endif

    @if($page === 'mutu')

        <x-ui.card>

            <h3>Kelengkapan Rentang Data</h3>

            <p>
                Tanggal awal:
                {{ $summary['data']['first'] ?? '—' }}
            </p>

            <p>
                Tanggal akhir:
                {{ $summary['data']['last'] ?? '—' }}
            </p>

            @if(!empty($summary['data']['coverage_note']))

                <div class="module-note">
                    {{ $summary['data']['coverage_note'] }}
                </div>

            @else

                <x-ui.badge variant="success">
                    Tidak ada peringatan batas bulan
                    dari sistem.
                </x-ui.badge>

            @endif

        </x-ui.card>

    @endif

    @if($page === 'layanan')
        <x-ui.card>
            <h3>Rekap kode ICD-10</h3>
            @if(isset($summary['data']['icd10']))
                <p>Jumlah catatan diagnosis: {{ number_format(array_sum($summary['data']['icd10']['counts']) + $summary['data']['icd10']['unmapped'], 0, ',', '.') }}</p>
                <p>Kode kosong atau format belum dikenali: {{ $summary['data']['icd10']['unmapped'] }}</p>
                <details>
                    <summary>Lihat jumlah per kode</summary>
                    <x-ui.table caption="Jumlah per kode ICD-10" :columns="['Kode ICD-10', 'Nama diagnosis', 'Catatan diagnosis']">
                    @foreach($summary['data']['icd10']['counts'] as $code => $count)
                        <tr><td>{{ $code }}</td><td>{{ $diagnosisNames[$code] ?? 'Nama belum tersedia' }}</td><td>{{ $count }}</td></tr>
                    @endforeach
                    </x-ui.table>
                </details>
            @else
                <p>Rekap ICD-10 belum tersedia untuk laporan ini.</p>
            @endif
        </x-ui.card>
    @endif
    <div class="grid gap-6 xl:grid-cols-2">
    @foreach($module['charts'] as $key => $title)

    @php
        $items = $summary['data']['charts'][$key] ?? [];

        if (in_array($key, ['diseases', 'icd9'])) {
            arsort($items);
            $items = array_slice($items, 0, 10, true);
        }
    @endphp

    @include('dashboard.chart', ['metric' => $key])

@endforeach
    </div>

@else
    <x-ui.empty-state :title="$page === 'wilayah' ? 'Belum ada laporan diterima untuk peta puskesmas' : 'Belum ada data analitik'" description="Data tersedia setelah laporan diterima oleh Dinas Kesehatan." />

@endif
@endif

</div>
@endsection
