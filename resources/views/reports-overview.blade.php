@if ($page === 'akun')
    <x-ui.card title="Informasi akun">
        <p>{{ $user->name }} · {{ $user->email }}</p>
        <form method="post" action="/logout" class="mt-4">
            @csrf
            <x-ui.button type="submit" variant="outline">Keluar</x-ui.button>
        </form>
    </x-ui.card>
@else
    <div class="grid gap-6">
        <x-ui.card class="grid items-center gap-6 md:grid-cols-2">
            <div class="space-y-3">
                <p class="text-small text-ink-muted">Connecting Health, Empowering Care.</p>
                <h2 class="text-h2 lg:text-display">Data kesehatan Kulon Progo dalam satu dashboard</h2>
                <p class="text-body text-ink-muted">HEALINK menghubungkan data puskesmas untuk memantau layanan, membaca tren kesehatan, dan mendukung pengambilan keputusan.</p>
            </div>
            <img class="mx-auto w-full max-w-md" src="{{ asset('design/imgIlustrasiKesehatanHealink.png') }}" alt="" width="592" height="444">
        </x-ui.card>
        <x-ui.filter-bar :$page>
            <x-ui.select name="facility" label="Puskesmas" placeholder="Semua puskesmas" :options="$facilities->mapWithKeys(fn ($f) => [$f => config('healink.facilities.'.$f, $f)])" :value="request('facility')" />
            <x-ui.select name="period" label="Periode" placeholder="Semua periode" :options="$periods->mapWithKeys(fn ($period) => [$period => $period])" :value="request('period')" />
        </x-ui.filter-bar>
        <x-ui.stat-card label="Total kunjungan" :value="number_format($accepted->sum('visits'), 0, ',', '.')" description="Kunjungan pada laporan diterima" />
        @if ($officer)
            @php
                $rows = $accepted->map(fn ($version) => [
                    'facility' => $version->facility,
                    'period' => $version->period,
                    'data' => json_decode($version->analytics ?? 'null', true),
                ])->filter(fn ($row) => is_array($row['data']));
                $summary = \App\Services\DashboardSummary::combine($rows, ['daily', 'groupvisits']);
            @endphp
            @if ($summary)
                <h2 class="text-h2">{{ $summary['facility'] }} · {{ request('period') ?: 'Semua periode' }}</h2>
                @if (request()->filled('period'))
                    @include('dashboard.chart', ['title' => 'Tren kunjungan harian', 'metric' => 'daily', 'items' => $summary['data']['charts']['daily'] ?? []])
                @else
                    @php
                        $monthly = $accepted->groupBy('period')->sortKeys()->map(fn ($versions) => $versions->sum('visits'));
                    @endphp
                    <x-ui.chart-card title="Tren kunjungan per bulan" type="line" :categories="$monthly->keys()->all()"
                        :series="[['name' => 'Kunjungan', 'data' => $monthly->values()->all()]]" />
                @endif
                @include('dashboard.chart', ['title' => 'Kategori kunjungan', 'metric' => 'groupvisits', 'items' => $summary['data']['charts']['groupvisits'] ?? []])
            @else
                <x-ui.empty-state title="Belum ada data analitik dari laporan diterima untuk pilihan ini." />
            @endif
        @else
            @include('analytics')
        @endif
    </div>
@endif
