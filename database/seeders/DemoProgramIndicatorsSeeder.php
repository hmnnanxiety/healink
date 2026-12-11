<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoProgramIndicatorsSeeder extends Seeder
{
    private const SOURCE = 'Data sintetis HEALINK - simulasi program April-Mei 2026';

    /**
     * @var array<string, array<string, array{measured: int, stunted: int, target: int, served: int}>>
     */
    private const REPORTS = [
        'wates' => [
            '2026-04' => ['measured' => 462, 'stunted' => 50, 'target' => 71, 'served' => 61],
            '2026-05' => ['measured' => 480, 'stunted' => 48, 'target' => 74, 'served' => 66],
        ],
        'sentolo-i' => [
            '2026-04' => ['measured' => 288, 'stunted' => 36, 'target' => 42, 'served' => 34],
            '2026-05' => ['measured' => 300, 'stunted' => 35, 'target' => 45, 'served' => 39],
        ],
        'nanggulan' => [
            '2026-04' => ['measured' => 346, 'stunted' => 47, 'target' => 51, 'served' => 43],
            '2026-05' => ['measured' => 359, 'stunted' => 45, 'target' => 53, 'served' => 47],
        ],
        'kalibawang' => [
            '2026-04' => ['measured' => 283, 'stunted' => 39, 'target' => 43, 'served' => 35],
            '2026-05' => ['measured' => 301, 'stunted' => 38, 'target' => 46, 'served' => 40],
        ],
        'pengasih-i' => [
            '2026-04' => ['measured' => 252, 'stunted' => 28, 'target' => 38, 'served' => 33],
            '2026-05' => ['measured' => 266, 'stunted' => 27, 'target' => 41, 'served' => 37],
        ],
        'temon-i' => [
            '2026-04' => ['measured' => 389, 'stunted' => 43, 'target' => 57, 'served' => 49],
            '2026-05' => ['measured' => 407, 'stunted' => 42, 'target' => 60, 'served' => 54],
        ],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Data sintetis program hanya untuk lingkungan lokal atau pengujian.');
        }

        DB::transaction(function (): void {
            $reviewer = DB::table('users')->where([
                'email' => 'dinkes@healink.id',
                'role' => 'dinkes',
            ])->value('id');

            if ($reviewer === null) {
                throw new RuntimeException('Akun Dinkes demo belum tersedia.');
            }

            $source = ['source' => self::SOURCE, 'verified_by' => $reviewer];
            foreach (self::REPORTS as $facility => $periods) {
                foreach ($periods as $period => $counts) {
                    $key = ['facility' => $facility, 'period' => $period];
                    DB::table('nutrition_reports')->insertOrIgnore($key + $source + [
                        'measured' => $counts['measured'],
                        'stunted' => $counts['stunted'],
                    ]);
                    DB::table('maternal_reports')->insertOrIgnore($key + $source + [
                        'target' => $counts['target'],
                        'served' => $counts['served'],
                    ]);

                    foreach (['nutrition_reports' => 'stunted', 'maternal_reports' => 'served'] as $table => $indicator) {
                        DB::table($table)->where($key)->where('source', self::SOURCE)
                            ->where($indicator, $counts[$indicator])->whereNull('daily_counts')->update([
                                'daily_counts' => json_encode(
                                    $this->simulateDailyCounts($period, $facility, $indicator, $counts[$indicator]),
                                    JSON_THROW_ON_ERROR,
                                ),
                            ]);
                    }
                }
            }
        });
    }

    /** @return array<string, int> */
    private function simulateDailyCounts(string $period, string $facility, string $indicator, int $total): array
    {
        $start = new \DateTimeImmutable("$period-01");
        $daily = [];
        $serviceDates = [];
        $offset = crc32("$facility/$period") % 4;
        for ($date = $start; $date->format('Y-m') === $period; $date = $date->modify('+1 day')) {
            $day = $date->format('Y-m-d');
            $daily[$day] = 0;
            if ((int) $date->format('N') <= 5
                && ((int) $date->format('j') + $offset) % ($indicator === 'stunted' ? 4 : 2) === 0) {
                $serviceDates[] = $day;
            }
        }
        for ($i = 0; $i < $total; $i++) {
            $date = $serviceDates[crc32("$facility/$period/$indicator/$i") % count($serviceDates)];
            $daily[$date]++;
        }

        return $daily;
    }
}
