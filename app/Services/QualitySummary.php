<?php

namespace App\Services;

use Illuminate\Support\Collection;

final class QualitySummary
{
    public static function fromVersions(Collection $accepted, string $section): ?array
    {
        if ($accepted->isEmpty()) {
            return null;
        }

        $rows = $accepted->map(fn ($version) => json_decode($version->analytics ?? 'null', true)[$section] ?? null)->filter();
        $facilities = $accepted->pluck('facility')->unique();
        $periods = $accepted->pluck('period')->unique()->sort();
        $summary = [
            'facility' => $facilities->count() === 1 ? $facilities->first() : $facilities->count().' puskesmas',
            'period' => $periods->count() === 1 ? $periods->first() : $periods->count().' periode ('.$periods->first().' – '.$periods->last().')',
            'missing' => $accepted->count() - $rows->count(),
            'data' => [],
        ];
        if ($rows->isEmpty()) {
            return $summary;
        }

        $key = $section === 'audit' ? 'indicators' : 'completeness';
        $data = [
            'version' => $rows->pluck('version')->filter()->unique()->implode(', '),
            'total_records' => $rows->sum('total_records'),
            $key => [],
        ];
        foreach ($rows->pluck($key)->filter()->flatMap(fn ($items) => array_keys($items))->unique() as $field) {
            $items = $rows->pluck("$key.$field")->filter();
            $data[$key][$field] = MedicalRecordAudit::summarize(
                $items->sum('complete'), $items->sum('incomplete'),
                $items->sum('not_applicable'), $items->sum('not_assessable')
            );
        }

        if ($section === 'data_quality') {
            foreach ($rows->pluck('reference_mapping')->filter()->flatMap(fn ($items) => array_keys($items))->unique() as $field) {
                $items = $rows->pluck("reference_mapping.$field")->filter();
                $total = $items->sum('total');
                $mapped = $items->sum('mapped');
                $data['reference_mapping'][$field] = [
                    'total' => $total, 'mapped' => $mapped, 'unmapped' => $items->sum('unmapped'),
                    'percentage' => DataQuality::percentage($mapped, $total),
                ];
            }
            $coverage = $rows->pluck('period_coverage')->filter();
            if ($coverage->isNotEmpty()) {
                $flags = $coverage->pluck('boundary_covered');
                $data['period_coverage'] = [
                    'calendar_days' => $coverage->sum('calendar_days'),
                    'recorded_days' => $coverage->sum('recorded_days'),
                    'days_without_recorded_visits' => $coverage->sum('days_without_recorded_visits'),
                    'expected_start' => $coverage->min('expected_start'),
                    'expected_end' => $coverage->max('expected_end'),
                    'source_first' => $coverage->min('source_first'),
                    'source_last' => $coverage->max('source_last'),
                    'boundary_covered' => $flags->containsStrict(false) ? false : ($flags->containsStrict(null) ? null : true),
                ];
            }
            foreach ($rows->pluck('availability')->filter()->flatMap(fn ($items) => array_keys($items))->unique() as $field) {
                $statuses = $rows->pluck("availability.$field")->unique();
                $data['availability'][$field] = $statuses->count() === 1 ? $statuses->first() : 'partial';
            }
        }
        $summary['data'][$section] = $data;

        return $summary;
    }
}
