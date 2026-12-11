<?php

namespace App\Services;

final class DiseaseMap
{
    public static function summarize(array $facilities, array $filters): array
    {
        $totals = $areas = $labels = $sources = [];
        foreach (array_intersect(['kokap-ii', 'temon-ii'], $facilities) as $facility) {
            $snapshot = json_decode(file_get_contents(resource_path("data/$facility-disease-map.json")), true, flags: JSON_THROW_ON_ERROR);
            foreach ($snapshot['months'] as $period => $data) {
                if (!self::matchesPeriod($period, $filters)) {
                    continue;
                }
                $sources[$facility][] = $period;
                foreach ($data['totals'] as $code => $count) {
                    $totals[$code] = ($totals[$code] ?? 0) + $count;
                }
                foreach ($data['areas'] ?? [] as $area => $counts) {
                    foreach ($counts as $code => $count) {
                        $areas[$code][$area] = ($areas[$code][$area] ?? 0) + $count;
                    }
                }
            }
            $labels += $snapshot['labels'];
        }

        uksort($totals, fn (string $a, string $b): int => ($totals[$b] <=> $totals[$a]) ?: strcmp($a, $b));
        $diseases = [];
        foreach (array_slice($totals, 0, 10, true) as $code => $total) {
            $diseases[$code] = ['name' => $labels[$code], 'total' => $total, 'areas' => $areas[$code] ?? []];
        }

        return compact('sources', 'diseases');
    }

    private static function matchesPeriod(string $period, array $filters): bool
    {
        $year = $filters['year'] ?? '';
        $month = $filters['month'] ?? '';
        if ($year || $month) {
            return (!$year || substr($period, 0, 4) === $year) && (!$month || substr($period, 5, 2) === $month);
        }

        return empty($filters['period']) || $filters['period'] === $period;
    }
}
