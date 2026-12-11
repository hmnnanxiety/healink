
<section class="grid gap-4" aria-label="Analitik laporan diterima">
    @php
        $panels = [
            'daily' => 'Tren kunjungan harian',
            'groupvisits' => 'Kategori kunjungan',
            'sexes' => 'Jenis kelamin',
            'groupages' => 'Kelompok umur',
            'typepatients' => 'Kepesertaan tercatat',
            'villages' => 'Pasien unik per desa',
            'diseases' => 'Diagnosis tercatat di luar kode Z',
            'icd9' => 'Tindakan ICD-9 tercatat',
            'units' => 'Kunjungan per klaster',
        ];
    @endphp

    @if($accepted->isEmpty())
        <x-ui.empty-state title="Belum ada laporan diterima untuk pilihan ini." />
    @endif

    @foreach($accepted as $version)
        @php
            $data = json_decode($version->analytics ?? 'null', true);
        @endphp

        @if($data)
            <h2>{{ $version->facility }} · {{ $version->period }}</h2>

            <p>
                {{ $data['visits'] ?? 0 }} kunjungan ·
                {{ $data['patients'] ?? 0 }} pasien dengan ID tercatat
            </p>

            @if(!empty($data['coverage_note']))
                <p>{{ $data['coverage_note'] }}</p>
            @endif

            @foreach(
                collect($panels)->only(
                    match($page) {
                        'pasien' => ['sexes', 'groupages', 'typepatients'],
                        'wilayah' => ['villages'],
                        'layanan' => ['diseases', 'icd9'],
                        'mutu' => ['units'],
                        default => ['daily', 'groupvisits'],
                    }
                ) as $key => $title
            )
                @include('dashboard.chart', ['metric' => $key, 'items' => $data['charts'][$key] ?? []])
            @endforeach
        @endif
    @endforeach
</section>
