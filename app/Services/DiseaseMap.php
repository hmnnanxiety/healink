<?php

namespace App\Services;

final class DiseaseMap
{
    public static function summarize(array $facilities, array $filters, iterable $reports = []): array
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

        $reference = json_decode(file_get_contents(resource_path('data/icd10-names.json')), true, flags: JSON_THROW_ON_ERROR);
        $codesByName = [];
        foreach ($reference as $code => $name) {
            $codesByName[strtoupper(trim($name))][] = $code;
        }
        $geography = json_decode(file_get_contents(public_path('healink/maps/kulon-progo.geojson')), true, flags: JSON_THROW_ON_ERROR);
        $villages = [];
        foreach ($geography['features'] as $feature) {
            $properties = $feature['properties'];
            $villages[strtoupper(trim($properties['name']))][] = $properties['code'];
        }
        foreach ($reports as $report) {
            if (!in_array($report->facility, $facilities, true)
                || !self::matchesPeriod($report->period, $filters)
                || in_array($report->period, $sources[$report->facility] ?? [], true)) {
                continue;
            }
            $data = json_decode($report->analytics ?? '', true);
            $counts = $data['icd10']['counts'] ?? [];
            if (!$counts) {
                $counts = $data['charts']['diseases'] ?? [];
            }
            $included = [];
            foreach ($counts as $label => $count) {
                $code = self::resolveCode((string) $label, $codesByName);
                if ($code !== null && $count > 0) {
                    $included[$code] = true;
                    $totals[$code] = ($totals[$code] ?? 0) + $count;
                }
            }
            if (!$included) {
                continue;
            }
            $sources[$report->facility][] = $report->period;
            foreach ($data['charts']['village_diseases'] ?? [] as $village => $rows) {
                $matches = $villages[strtoupper(trim($village))] ?? [];
                if (count($matches) !== 1) {
                    continue;
                }
                $area = $matches[0];
                foreach ($rows as $label => $count) {
                    $code = self::resolveCode($label, $codesByName);
                    if (isset($included[$code]) && $count >= 10) {
                        $areas[$code][$area] = ($areas[$code][$area] ?? 0) + $count;
                    }
                }
            }
        }
        $labels += $reference;
        uksort($totals, fn (string $a, string $b): int => ($totals[$b] <=> $totals[$a]) ?: strcmp($a, $b));
        $diseases = [];
        foreach (array_slice($totals, 0, 10, true) as $code => $total) {
            $diseases[$code] = ['name' => $labels[$code] ?? $code, 'total' => $total, 'areas' => $areas[$code] ?? []];
        }

        return compact('sources', 'diseases');
    }

    private static function resolveCode(string $label, array $codesByName): ?string
    {
        $label = strtoupper(trim($label));
        if (preg_match('/^([A-Y][0-9]{2}(?:\.[0-9A-Z]{1,2})?)(?:\s|$)/', $label, $match)) {
            return $match[1];
        }
        $matches = $codesByName[$label] ?? [];
        return count($matches) === 1 && !str_starts_with($matches[0], 'Z') ? $matches[0] : null;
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
