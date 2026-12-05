<section class="hl-card"><h2>Distribusi dan tren diagnosis ICD-10</h2>
<p>Grafik menunjukkan jumlah catatan diagnosis per bulan dari laporan yang disetujui. Klik kode pada legenda untuk menampilkan garisnya.</p>
@php($diagnosisGroups = \App\Services\DiagnosisTrends::summarize($reports))
@if($diagnosisGroups)
<label>Kelompok diagnosis <select id="diagnosis-group"><option value="">Pilih untuk membuka grafik</option>
@foreach(array_keys($diagnosisGroups) as $label)<option>{{ $label }}</option>@endforeach
</select></label>
@endif
@forelse($diagnosisGroups as $label=>$group)
<details data-diagnosis-group="{{ $label }}"><summary>{{ $label }}</summary>
@if(count($group['months']) > 1)
<canvas class="diagnosis-trend" aria-label="Tren {{ $label }}" role="img"
    data-labels="{{ json_encode(array_keys($group['months'])) }}"
    data-series="{{ json_encode(['Total kelompok' => array_map('array_sum', array_values($group['months']))] + array_map(fn ($code) => array_map(fn ($month) => $month[$code] ?? 0, array_values($group['months'])), array_combine(array_keys($group['codes']), array_keys($group['codes'])))) }}"></canvas>
@endif
<x-table-scroll label="Jumlah diagnosis per bulan">
<table><thead><tr><th>Bulan</th><th>Total kelompok</th>@foreach($group['codes'] as $code=>$total)<th>{{ $code }}</th>@endforeach</tr></thead>
<tbody>@foreach($group['months'] as $period=>$counts)<tr><th>{{ $period }}</th><td>{{ array_sum($counts) }}</td>@foreach($group['codes'] as $code=>$total)<td>{{ $counts[$code] ?? 0 }}</td>@endforeach</tr>@endforeach</tbody></table>
</x-table-scroll>
</details>@empty <p>Belum ada diagnosis terpetakan pada periode ini.</p>@endforelse
</section>
@push('scripts')
<script>
    document.querySelector('#diagnosis-group')?.addEventListener('change', event => {
        document.querySelectorAll('[data-diagnosis-group]').forEach(panel => {
            panel.hidden = !!event.target.value && panel.dataset.diagnosisGroup !== event.target.value;
            panel.open = panel.dataset.diagnosisGroup === event.target.value;
        });
    });
    document.querySelectorAll('.diagnosis-trend').forEach(canvas => {
        canvas.closest('details').addEventListener('toggle', event => {
            if (!event.currentTarget.open || Chart.getChart(canvas)) return;
            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: JSON.parse(canvas.dataset.labels),
                    datasets: Object.entries(JSON.parse(canvas.dataset.series)).map(([label, data], index) => ({
                        label, data, hidden: index !== 0, tension: 0,
                        borderColor: index === 0 ? '#087f83' : `hsl(${(index * 137.5) % 360}, 62%, 42%)`
                    }))
                },
                options: {
                    interaction: {mode: 'index', intersect: false},
                    scales: {
                        x: {title: {display: true, text: 'Bulan laporan'}},
                        y: {beginAtZero: true, title: {display: true, text: 'Catatan diagnosis'}, ticks: {precision: 0}}
                    }
                }
            });
        });
    });
</script>
@endpush

