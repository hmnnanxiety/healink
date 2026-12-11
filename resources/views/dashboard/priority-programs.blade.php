<x-ui.card><h2>KIA dan program prioritas</h2>
<p>Jumlah catatan diagnosis dari laporan SIMPUS yang disetujui.</p>
<div class="table-scroll" role="region" tabindex="0" aria-label="KIA dan program prioritas"><x-ui.table :columns="['Puskesmas', 'Bulan', 'Maternal (O)', 'Perinatal (P)', 'TB (A15–A19)', 'Hipertensi (I10–I15)', 'Diabetes (E10–E14)']">
@foreach($reports as $report)
<tr><th>{{ $report['facility'] }}</th><td>{{ $report['period'] }}</td>
@foreach(['/^O/','/^P/','/^A1[5-9]/','/^I1[0-5]/','/^E1[0-4]/'] as $pattern)
@php($counts = $report['data']['icd10']['counts'] ?? null)
<td>{{ is_array($counts) ? array_sum(array_filter($counts, fn($code) => preg_match($pattern, $code), ARRAY_FILTER_USE_KEY)) : 'Belum tersedia' }}</td>
@endforeach</tr>@endforeach</x-ui.table></div>
</x-ui.card>