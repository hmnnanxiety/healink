<?php

namespace App\Services;

final class DataQuality
{
    public const VERSION = '1.0-draft';

    public static function percentage(
        int $numerator,
        int $denominator
    ): ?float {

        if ($denominator <= 0) {
            return null;
        }

        return round(
            ($numerator / $denominator) * 100,
            2
        );
    }

    public static function checkMapping(
        array $counts,
        array $labels
    ): array {

        $mapped = 0;
        $unmapped = 0;

        foreach ($counts as $key => $count) {

            $label = $labels[$key] ?? null;

            if (
                MedicalRecordAudit::hasId($key)
                && MedicalRecordAudit::isFilled($label)
            ) {
                $mapped += $count;
            } else {
                $unmapped += $count;
            }
        }

        $total = $mapped + $unmapped;

        return [
            'total' => $total,
            'mapped' => $mapped,
            'unmapped' => $unmapped,

            'percentage' => self::percentage(
                $mapped,
                $total
            ),
        ];
    }

    public static function checkPeriod(
        string $period,
        ?string $first,
        ?string $last,
        array $daily
    ): array {

        $start = new \DateTimeImmutable(
            $period . '-01'
        );

        $expectedStart = $start->format('Y-m-d');
        $expectedEnd = $start->format('Y-m-t');

        $calendarDays = (int) $start->format('t');

        $recordedDays = 0;

        foreach ($daily as $date => $count) {

            if (
                $date >= $expectedStart
                && $date <= $expectedEnd
                && $count > 0
            ) {
                $recordedDays++;
            }
        }

        $boundaryCovered = (
            $first !== null
            && $last !== null
            && $first <= $expectedStart
            && $last >= $expectedEnd
        );

        return [
            'period' => $period,
            'source_first' => $first,
            'source_last' => $last,
            'expected_start' => $expectedStart,
            'expected_end' => $expectedEnd,
            'calendar_days' => $calendarDays,
            'recorded_days' => $recordedDays,

            'days_without_recorded_visits' =>
                $calendarDays - $recordedDays,

            'boundary_covered' => $boundaryCovered,
        ];
    }

    public static function checkAvailability(
        array $charts
    ): array {

        $expected = [
            'daily',
            'villages',
            'sexes',
            'groupages',
            'typepatients',
            'groupvisits',
            'units',
            'diseases',
            'icd9',
        ];

        $results = [];

        foreach ($expected as $key) {

            $results[$key] = match (true) {

                !array_key_exists($key, $charts)
                    => 'not_available',

                empty($charts[$key])
                    => 'empty',

                default
                    => 'available',
            };
        }

        return $results;
    }
}