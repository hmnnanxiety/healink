<?php

namespace App\Services;

final class MedicalRecordAudit
{
    public const VERSION = '1.0-draft';

    public static function isFilled(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }

        return !in_array(
            strtolower(trim((string) $value)),
            ['', '-', 'null', 'n/a'],
            true
        );
    }

    public static function hasId(mixed $value): bool
    {
        return self::isFilled($value)
            && trim((string) $value) !== '0';
    }

    public static function checkIdentification(array $row): array
{
    $fields = [
        'patient_id' => 'id',
        'nama' => 'text',
        'sex_id' => 'id',
    ];

    $results = [];

    foreach ($fields as $field => $type) {

        if (!array_key_exists($field, $row)) {
            $results[$field] = 'not_assessable';
            continue;
        }

        $valid = $type === 'id'
            ? self::hasId($row[$field])
            : self::isFilled($row[$field]);

        $results[$field] = $valid
            ? 'complete'
            : 'incomplete';
    }

    return $results;
}
public static function checkImportantReports(
    array $row
): array {
    $fields = [
        'keluhan_utama' => 'text',
        'diagnosis_fisik' => 'text',
        'disease_id' => 'id',
    ];

    $results = [];

    foreach ($fields as $field => $type) {

        if (!array_key_exists($field, $row)) {
            $results[$field] = 'not_assessable';
            continue;
        }

        $valid = $type === 'id'
            ? self::hasId($row[$field])
            : self::isFilled($row[$field]);

        $results[$field] = $valid
            ? 'complete'
            : 'incomplete';
    }

    return $results;
}    
public static function checkAuthentication(
    array $row
): array {
    $fields = [
        'visit_worker_id',
        'anamnesis_worker_id',
    ];

    $results = [];

    foreach ($fields as $field) {

        if (!array_key_exists($field, $row)) {
            $results[$field] = 'not_assessable';
            continue;
        }

        $results[$field] = self::hasId($row[$field])
            ? 'complete'
            : 'incomplete';
    }

    return $results;
}
public static function checkDocumentation(
    array $row
): array {
    $results = [];

    if (!array_key_exists('tanggal', $row)) {
        $results['tanggal'] = 'not_assessable';
    } else {
        $date = substr(
            trim((string) $row['tanggal']),
            0,
            10
        );

        $valid = preg_match(
            '/^(\d{4})-(\d{2})-(\d{2})$/D',
            $date,
            $parts
        ) && checkdate(
            (int) $parts[2],
            (int) $parts[3],
            (int) $parts[1]
        );

        $results['tanggal'] = $valid
            ? 'complete'
            : 'incomplete';
    }

    if (!array_key_exists('unit_id', $row)) {
        $results['unit_id'] = 'not_assessable';
    } else {
        $results['unit_id'] =
            self::hasId($row['unit_id'])
                ? 'complete'
                : 'incomplete';
    }

    return $results;
}
public static function aggregate(
    array $records
): array {
    $counts = [];

    foreach ($records as $record) {
        foreach ($record as $field => $status) {

            if (!isset($counts[$field])) {
                $counts[$field] = [
                    'complete' => 0,
                    'incomplete' => 0,
                    'not_applicable' => 0,
                    'not_assessable' => 0,
                ];
            }

            if (!array_key_exists(
                $status,
                $counts[$field]
            )) {
                throw new \InvalidArgumentException(
                    'Status audit tidak valid.'
                );
            }

            $counts[$field][$status]++;
        }
    }

    $results = [];

    foreach ($counts as $field => $count) {
        $results[$field] = self::summarize(
            $count['complete'],
            $count['incomplete'],
            $count['not_applicable'],
            $count['not_assessable']
        );
    }

    return $results;
}
public static function summarize(
    int $complete,
    int $incomplete,
    int $notApplicable = 0,
    int $notAssessable = 0
): array {

    $assessed = $complete + $incomplete;

    $total = $complete
        + $incomplete
        + $notApplicable
        + $notAssessable;

    return [
        'complete' => $complete,
        'incomplete' => $incomplete,
        'not_applicable' => $notApplicable,
        'not_assessable' => $notAssessable,
        'assessed' => $assessed,
        'total' => $total,

        'percentage' => $assessed > 0
            ? round(($complete / $assessed) * 100, 2)
            : null,

        'coverage_percentage' => $total > 0
            ? round(($complete / $total) * 100, 2)
            : null,
    ];
}
}