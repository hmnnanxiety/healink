
@extends('layouts.app')

@section('title', 'Pasien')

@php
    $panels = [
        'sexes' => 'Distribusi Jenis Kelamin',

        'typepatients' => 'Distribusi Kepesertaan',
        'groupages' => 'Distribusi Kelompok Umur',
    ];

    $reports = $accepted->map(function ($version) {
        return [
            'facility' => $version->facility,
            'period' => $version->period,
            'data' => json_decode($version->analytics ?? 'null', true),
        ];
    })->filter(fn($report) => is_array($report['data']));

    $summary = \App\Services\DashboardSummary::combine($reports, array_keys($panels));
@endphp

@section('shell', 'global')
@section('content')
<div class="grid gap-6">
    @include('dashboard.filters')
    @if ($summary)
        <h2 class="text-h2">{{ $summary['facility'] }} · {{ $summary['period'] }}</h2>
        <div class="grid gap-6 md:grid-cols-2">
            <x-ui.stat-card label="Total Kunjungan" :value="number_format($summary['data']['visits'] ?? 0, 0, ',', '.')" description="Kunjungan pada periode laporan" />
            <x-ui.stat-card label="Jumlah pasien unik per laporan" :value="number_format($summary['data']['patients'] ?? 0, 0, ',', '.')" description="Pasien yang tercatat di dua laporan dihitung pada masing-masing laporan." />
        </div>
        <div class="grid gap-6 xl:grid-cols-2">
            @foreach ($panels as $metric => $title)
                <div @class(['min-w-0', 'xl:col-span-2' => $metric === 'groupages'])>
                    @include('dashboard.chart', ['items' => $summary['data']['charts'][$metric] ?? []])
                </div>
            @endforeach
        </div>
    @else
        <x-ui.empty-state title="Belum ada data pasien" description="Analitik tersedia setelah laporan diterima oleh Dinas Kesehatan." />
    @endif
</div>
@endsection
