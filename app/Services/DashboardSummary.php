<?php

namespace App\Services;

use Illuminate\Support\Collection;

class DashboardSummary
{
    public static function combine(Collection $reports, array $metrics): ?array
    {
        if ($reports->isEmpty()) {
            return null;
        }

        $rows = $reports->pluck('data');
        $totals = [
            'visits' => $rows->sum('visits'),
            'patients' => $rows->sum('patients'),
            'first' => $rows->pluck('first')->filter()->min(),
            'last' => $rows->pluck('last')->filter()->max(),
            'coverage_note' => $rows->pluck('coverage_note')->filter()->unique()->implode(' '),
            'charts' => [],
        ];

        foreach ($rows as $row) {
            foreach ($metrics as $metric) {
                foreach ($row['charts'][$metric] ?? [] as $label => $count) {
                    $totals['charts'][$metric][$label] = ($totals['charts'][$metric][$label] ?? 0) + $count;
                }
            }
            if (isset($row['icd10'])) {
                $totals['icd10'] ??= ['counts' => [], 'unmapped' => 0];
                $totals['icd10']['unmapped'] += $row['icd10']['unmapped'] ?? 0;
                foreach ($row['icd10']['counts'] ?? [] as $code => $count) {
                    $totals['icd10']['counts'][$code] = ($totals['icd10']['counts'][$code] ?? 0) + $count;
                }
            }
        }

        $facilities = $reports->pluck('facility')->unique();
        $periods = $reports->pluck('period')->unique()->sort();
        return [
            'facility' => $facilities->count() === 1 ? (config('healink.facilities')[$facilities->first()] ?? $facilities->first()) : $facilities->count().' puskesmas',
            'period' => $periods->count() === 1 ? $periods->first() : $periods->count().' periode ('.$periods->first().' – '.$periods->last().')',
            'data' => $totals,
        ];
    }
}
