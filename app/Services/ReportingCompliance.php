<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class ReportingCompliance
{
    public const VERSION = '1.0-draft';

    public static function deadline(string $period): CarbonImmutable
    {
        $timezone = config(
            'healink.reporting.timezone',
            'Asia/Jakarta'
        );

        $day = (int) config(
            'healink.reporting.deadline_day',
            5
        );

        $offset = (int) config(
            'healink.reporting.deadline_month_offset',
            1
        );

        $month = CarbonImmutable::createFromFormat(
            '!Y-m',
            $period,
            $timezone
        )->startOfMonth()->addMonthsNoOverflow($offset);

        $day = max(1, min($day, $month->daysInMonth));

        return $month->day($day)->endOfDay();
    }

    public static function assess(
        string $period,
        ?string $submittedAt = null,
        bool $hasSubmissionHistory = false,
        ?CarbonImmutable $now = null
    ): array {

        $timezone = config(
            'healink.reporting.timezone',
            'Asia/Jakarta'
        );

        $deadline = self::deadline($period);

        $now = ($now ?? CarbonImmutable::now($timezone))
            ->setTimezone($timezone);

        $periodEnd = CarbonImmutable::createFromFormat(
            '!Y-m',
            $period,
            $timezone
        )->endOfMonth();

        $submitted = null;
        $daysLate = null;

        if ($submittedAt !== null) {

            $submitted = CarbonImmutable::parse(
                $submittedAt,
                config('app.timezone', 'UTC')
            )->setTimezone($timezone);

            if ($submitted->lessThanOrEqualTo($deadline)) {

                $status = 'on_time';
                $label = 'Tepat Waktu';
                $daysLate = 0;

            } else {

                $status = 'late';
                $label = 'Terlambat';

                $daysLate = (int) $deadline
                    ->startOfDay()
                    ->diffInDays($submitted->startOfDay());

            }

        } elseif ($hasSubmissionHistory) {

            $status = 'unknown';
            $label = 'Belum Dapat Dinilai';

        } elseif ($now->lessThanOrEqualTo($periodEnd)) {

            $status = 'not_due';
            $label = 'Belum Jatuh Tempo';

        } elseif ($now->greaterThan($deadline)) {

            $status = 'overdue';
            $label = 'Melewati Tenggat';

            $daysLate = (int) $deadline
                ->startOfDay()
                ->diffInDays($now->startOfDay());

        } else {

            $status = 'pending';
            $label = 'Belum Mengirim';

        }

        return [
            'period' => $period,
            'deadline' => $deadline->toDateTimeString(),
            'submitted_at' => $submitted?->toDateTimeString(),
            'status' => $status,
            'label' => $label,
            'days_late' => $daysLate,
            'timezone' => $timezone,
            'policy_status' => config(
                'healink.reporting.deadline_policy_status',
                'draft'
            ),
        ];
    }
}
