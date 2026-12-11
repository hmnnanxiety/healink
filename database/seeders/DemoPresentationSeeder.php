<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\DataQuality;
use App\Services\MedicalRecordAudit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoPresentationSeeder extends Seeder
{
    private const SOURCE = 'Simulasi presentasi HEALINK';
    private const AREAS = [
        'wates' => ['Wates', 'Bendungan', 'Giripeni'],
        'kalibawang' => ['Banjararum', 'Banjarasri', 'Banjarharjo'],
        'sentolo-i' => ['Sentolo', 'Kaliagung', 'Salamrejo'],
        'pengasih-i' => ['Pengasih', 'Sendangsari', 'Sidomulyo'],
        'temon-i' => ['Temon Wetan', 'Temon Kulon', 'Kaligintung'],
        'nanggulan' => ['Jatisarono', 'Wijimulyo', 'Kembang'],
    ];

    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Seeder presentasi hanya untuk lingkungan lokal atau pengujian.');
        }
        DB::transaction(function () {
            $reviewer = $this->account('dinkes', 'dinkes');
            $this->account('admin', 'admin');
            foreach (array_keys(self::AREAS) as $i => $slug) {
                $name = config("healink.facilities.$slug") ?? throw new \LogicException("Fasilitas tidak dikenal: $slug");
                $petugas = $i < 4 ? $this->account($slug, 'petugas', $slug, $i < 2) : null;
                $verified = ['source'=>self::SOURCE, 'verified_by'=>$reviewer->id];
                $this->keep('facility_accreditations', ['facility'=>$slug], $verified + [
                    'rating'=>['Paripurna','Utama','Madya'][$i % 3], 'valid_from'=>'2025-01-01','valid_until'=>'2029-12-31',
                ]);
                foreach (range(6, 11) as $month) {
                    $period = sprintf('2026-%02d', $month);
                    $keys = ['facility'=>$slug,'period'=>$period];
                    $this->keep('reports', $keys, []);
                    $report = DB::table('reports')->where($keys)->value('id');
                    $checksum = hash('sha256', "healink-demo-v1/$slug/$period");
                    if (DB::table('report_versions')->where('report_id',$report)->where('checksum','!=',$checksum)->exists()) {
                        continue;
                    }
                    $status = $month === 11 ? (['review','review','revision','ready'][$i] ?? 'accepted') : 'accepted';
                    $n = 1510 + 291*$i + ($month*73 + $i*29)%480;
                    $analytics = $this->analytics($period, $n, self::AREAS[$slug]);
                    $date = (new \DateTimeImmutable("$period-01"))->modify('first day of next month')->format('Y-m-d');
                    $versionKey = ['report_id'=>$report, 'checksum'=>$checksum];
                    $this->keep('report_versions', $versionKey, [
                        'status'=>$status,'visits'=>$n,'analytics'=>json_encode($analytics, JSON_THROW_ON_ERROR),
                        'created_at'=>"$date 08:00:00",'updated_at'=>"$date 13:00:00",
                        'submitted_at'=>$status === 'ready' ? null : "$date 09:00:00",
                        'submitted_by'=>$status === 'ready' ? null : $petugas?->id,
                        'accepted_at'=>$status === 'accepted' ? "$date 13:00:00" : null,
                        'reviewed_by'=>in_array($status,['accepted','revision']) ? $reviewer->id : null,
                        'revision_requested_at'=>$status === 'revision' ? "$date 13:00:00" : null,
                        'note'=>$status === 'revision' ? 'Mohon lengkapi kode diagnosis pada kunjungan yang belum terpetakan.' : null,
                    ]);
                    $this->keep('nutrition_reports',$keys,$verified + ['measured'=>510+28*$i+5*$month,'stunted'=>42+$i+$month]);
                    $target = 85+4*$i+$month;
                    $this->keep('maternal_reports',$keys,[
                        'target'=>$target,'served'=>$target-12,'verified_by'=>$reviewer->id,
                        'source'=>self::SOURCE.' | K1: '.($target-3).' | K4: '.($target-9),
                    ]);
                    if ($month === 9 && $i < 5) {
                        $this->risk(DB::table('report_versions')->where($versionKey)->value('id'), $i, $reviewer->id);
                    }
                }
            }
        });
    }

    private function account(string $alias,string $role,?string $facility=null,bool $team=false): User
    {
        $user = User::firstOrCreate(['email'=>"$alias@healink.id"], [
            'name'=>"Demo ".ucwords(str_replace('-', ' ', $alias)), 'password'=>'password123',
            'role'=>$role,'facility'=>$facility,'quality_team'=>$team,
        ]);
        if ($user->role !== $role || $user->facility !== $facility || (bool)$user->quality_team !== $team || !Hash::check('password123',$user->password)) {
            throw new \RuntimeException("Akun sudah digunakan: $alias. Seeder dibatalkan.");
        }
        return $user;
    }

    private function keep(string $table,array $keys,array $values): void
    {
        if (!DB::table($table)->where($keys)->exists()) {
            DB::table($table)->insert($keys + $values);
        }
    }

    private function split(int $total,array $weights): array
    {
        $sum = array_sum($weights);
        $used = $cumulative = 0;
        foreach ($weights as $label=>$weight) {
            $cumulative += $weight;
            $next = (int)round($total*$cumulative/$sum);
            $weights[$label] = $next-$used;
            $used = $next;
        }
        return $weights;
    }

    private function analytics(string $period,int $n,array $villages): array
    {
        $first = "$period-01";
        $start = new \DateTimeImmutable($first);
        $last = $start->format('Y-m-t');
        $days = [];
        for ($d=$start; $d->format('Y-m') === $period; $d=$d->modify('+1 day')) {
            $days[$d->format('Y-m-d')] = $d->format('N') >= 6 ? 12 : 60+(int)$d->format('j')%13;
        }
        $patients = (int)round(.78*$n);
        $codes = ['J06.9'=>22,'I10'=>19,'E11'=>13,'K30'=>11,'M79.1'=>9,'A09'=>8,'J02.9'=>6,'L30.9'=>5,'K02.9'=>4,'J45'=>3,'A15'=>2,'O21'=>2,'P59'=>1];
        $counts = $this->split($n,$codes);
        $names = ['ISPA','Hipertensi','Diabetes tipe 2','Dispepsia','Mialgia','Gastroenteritis','Faringitis akut','Dermatitis','Karies gigi','Asma','Tuberkulosis','Muntah pada kehamilan','Ikterus neonatal'];
        $labels = [];
        foreach (array_keys($codes) as $i=>$code) {
            $labels[] = "$code — ".$names[$i];
        }
        $charts = [
            'daily'=>$this->split($n,$days),
            'sexes'=>$this->split($n,['Perempuan'=>54,'Laki-laki'=>46]),
            'groupages'=>$this->split($n,['0–4 tahun'=>11,'5–17 tahun'=>17,'18–44 tahun'=>33,'45–59 tahun'=>21,'60+ tahun'=>18]),
            'typepatients'=>$this->split($n,['BPJS'=>83,'Umum'=>17]),
            'groupvisits'=>$this->split($n,['Baru'=>29,'Lama'=>71]),
            'units'=>$this->split($n,['Klaster ibu dan anak'=>26,'Klaster dewasa dan lansia'=>61,'Lintas klaster'=>13]),
            'villages'=>$this->split($patients,array_combine(array_map('strtoupper',$villages),[40,34,26])),
            'diseases'=>array_combine($labels,$counts),
            'icd9'=>$this->split((int)round($n*.32),['89.52 Elektrokardiogram'=>18,'90.59 Pemeriksaan darah'=>67,'93.39 Terapi fisik'=>15]),
        ];
        $mapping = [];
        foreach ($charts as $key=>$values) {
            if ($key !== 'daily') {
                $total = array_sum($values);
                $mapping[$key] = ['mapped'=>$total,'unmapped'=>0,'total'=>$total,'percentage'=>100];
            }
        }
        foreach ($charts['diseases'] as $label=>$count) {
            foreach ($this->split($count,$charts['villages']) as $village=>$number) {
                if ($number >= 10 && count($charts['village_diseases'][$village] ?? []) < 10) {
                    $charts['village_diseases'][$village][$label] = $number;
                }
            }
        }
        foreach (['patient_id','nama','sex_id','keluhan_utama','diagnosis_fisik','disease_id','visit_worker_id','anamnesis_worker_id','tanggal','unit_id'] as $i=>$field) {
            $missing = $i < 3 ? 0 : ($n+$i*11)%65;
            $indicators[$field] = MedicalRecordAudit::summarize($n-$missing,$missing);
        }
        return compact('patients','first','last','charts') + [
            'visits'=>$n,'coverage_note'=>null,'icd10'=>['counts'=>$counts,'unmapped'=>0],
            'audit'=>['version'=>MedicalRecordAudit::VERSION,'status'=>'draft','total_records'=>$n,'indicators'=>$indicators],
            'data_quality'=>['version'=>DataQuality::VERSION,'status'=>'draft','total_records'=>$n,'completeness'=>$indicators,
                'reference_mapping'=>$mapping,'period_coverage'=>DataQuality::checkPeriod($period,$first,$last,$charts['daily']),
                'availability'=>DataQuality::checkAvailability($charts)],
        ];
    }

    private function risk(int $version,int $index,int $user): void
    {
        $findings = ['Kode diagnosis belum lengkap','Keluhan utama belum terisi','Identitas pemeriksa belum terisi','Unit pelayanan belum tercatat','Pemeriksaan fisik belum lengkap'];
        $keys = ['report_version_id'=>$version,'finding'=>$findings[$index]];
        $closed = $index % 2 === 1;
        $status = $closed ? 'Selesai' : 'Terbuka';
        $evaluation = $closed ? 'Sampel ulang sudah lengkap setelah verifikasi.' : 'Menunggu verifikasi sampel berikutnya.';
        $this->keep('quality_risks',$keys,[
            'cause'=>'Pemeriksaan akhir formulir belum konsisten.','rca_method'=>'5 Why','rca_analysis'=>'Belum ada penanggung jawab verifikasi pada pergantian sif.',
            'severity'=>5,'occurrence'=>4,'detection'=>4,'residual_severity'=>5,'residual_occurrence'=>2,'residual_detection'=>2,
            'score_basis'=>$closed ? 'Aktual' : 'Perkiraan','action'=>'Verifikasi isian sebelum menutup kunjungan.',
            'owner'=>'Tim Mutu','deadline'=>'2026-11-15','status'=>$status,'evaluation'=>$evaluation,
            'completed_on'=>$closed ? '2026-11-10' : null,'created_at'=>'2026-10-03 09:00:00','updated_at'=>'2026-11-10 09:00:00',
        ]);
        $risk = DB::table('quality_risks')->where($keys)->value('id');
        foreach (['2026-10-03'=>['status'=>'Terbuka','evaluation'=>'Temuan dicatat saat audit.'],'2026-11-10'=>compact('status','evaluation')] as $day=>$changes) {
            $this->keep('quality_risk_events',['risk_id'=>$risk,'created_at'=>"$day 09:00:00"],['user_id'=>$user,'changes'=>json_encode($changes,JSON_THROW_ON_ERROR)]);
        }
    }
}
