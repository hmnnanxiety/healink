<section class="hl-card"><h2>KIA dan program prioritas</h2>
<p>Jumlah catatan diagnosis dari laporan SIMPUS yang disetujui.</p>
<x-table-scroll label="KIA dan program prioritas">
<table><thead><tr><th>Puskesmas</th><th>Bulan</th><th>Maternal (O)</th><th>Perinatal (P)</th><th>TB (A15–A19)</th><th>Hipertensi (I10–I15)</th><th>Diabetes (E10–E14)</th></tr></thead><tbody>
@foreach($reports as $report)
<tr><th>{{ $report['facility'] }}</th><td>{{ $report['period'] }}</td>
@foreach(['/^O/','/^P/','/^A1[5-9]/','/^I1[0-5]/','/^E1[0-4]/'] as $pattern)
@php($counts = $report['data']['icd10']['counts'] ?? null)
<td>{{ is_array($counts) ? array_sum(array_filter($counts, fn($code) => preg_match($pattern, $code), ARRAY_FILTER_USE_KEY)) : 'Belum tersedia' }}</td>
@endforeach</tr>@endforeach</tbody></table>
</x-table-scroll>
</section>