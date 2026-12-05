<?php
namespace App\Services;

use DomainException;
use Illuminate\Support\Str;

final class MonthlyVisits
{
    public function analyze(string $path, string $period, string $facility): array
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$period) || $period > now('Asia/Jakarta')->format('Y-m')) throw new DomainException('Periode tidak valid atau di masa depan.');
        $reader = new BackupReader;
        $refs = [
            'villages'=>'desa','sexes'=>'kelamin','groupages'=>'kelompok_umur','groupvisits'=>'kelompok_kunjungan',
            'typepatients'=>'jenis','units'=>'klaster','diseases'=>'nama','icd9'=>'nama',
        ];
        $labels = $ids = $patients = $villagePatients = $groups = $origins = [];

$visitLocations = [];
$auditRecords = [];
$villageDiseasePatients = [];
        $first = $last = null;
        $today=now('Asia/Jakarta')->toDateString();
        $diagnosisCodes = [];
        $schemas=$reader->scan($path, array_merge(['visits','healthcenters'],array_keys($refs)), function($table,$columns,$tuple) use(&$diagnosisCodes,$today,$reader,$period,$refs,&$labels,&$ids,&$patients,&$villagePatients,&$groups,&$origins,&$first,&$last,&$visitLocations,&$auditRecords) {
            $r = $reader->fields($columns, $tuple);
            if ($table === 'visits') {
                if (!array_key_exists('tanggal', $r)) throw new DomainException('Kolom tanggal kunjungan tidak tersedia.');
                if ($r['tanggal'] === null) return;
                if (trim($r['id'] ?? '') === '' || !array_key_exists('patient_id', $r)) {
                    throw new DomainException('Identitas atau struktur visits tidak valid.');
                }
                if (!preg_match('/^(\d{4}-\d{2}-\d{2})(?: [0-2]\d:[0-5]\d:[0-5]\d(?:\.\d{1,6})?)?$/D', $r['tanggal'] ?? '', $m)) {
                    throw new DomainException('Format tanggal kunjungan tidak valid.');
                }
                $date = $m[1];
                if ($date === '0000-00-00') return;
                [$year, $month, $day] = array_map('intval', explode('-', $date));
                if (!checkdate($month, $day, $year)) throw new DomainException('Tanggal kunjungan tidak valid.');
                if ($date<'1900-01-01' || $date>$today) return;
                $first=min($first??$date,$date); $last=max($last??$date,$date);
                if (!str_starts_with($date,$period.'-')) return;
            }

            if ($table==='healthcenters') { $origins[]=self::facilityKey($r['puskesmas']??''); return; }
            if ($table!=='visits') {
                $label=$r[$refs[$table]]??null;
                if ($table === 'diseases') {
                    $diagnosisCodes[$r['id']] = strtoupper(trim($r['icdx'] ?? ''));
                }
                if ($table==='diseases') $label=trim(($r['icdx']??'').' '.$label);
                $labels[$table][$r['id']]=$label;
                return;
            }
            $id=$r['id'];
            if (isset($ids[$id])) throw new DomainException('ID kunjungan ganda.');
            $ids[$id]=true;
            $auditRecords[$id] = array_merge(
    MedicalRecordAudit::checkIdentification($r),

    MedicalRecordAudit::checkAuthentication(
        array_key_exists('worker_id', $r)
            ? ['visit_worker_id' => $r['worker_id']]
            : []
    ),

    MedicalRecordAudit::checkDocumentation($r)
);
            $visitLocations[$id] = [
    'village' => (string) ($r['village_id'] ?? ''),
    'patient' => (string) ($r['patient_id'] ?? ''),
];
            foreach (['sexes'=>'sex_id','groupages'=>'groupage_id','typepatients'=>'typepatient_id','groupvisits'=>'groupvisit_id','units'=>'unit_id'] as $ref=>$field) {
                $key=$r[$field]??'';
                $groups[$ref][$key]=1+($groups[$ref][$key]??0);
            }
            $groups['daily'][$date]=1+($groups['daily'][$date]??0);
            if (($r['patient_id']??'')!=='') {
                $patients[$r['patient_id']]=true;
                $villagePatients[$r['village_id']??''][$r['patient_id']]=true;
            }
        },true);
        if ($origins!==[self::facilityKey($facility)] || empty($origins[0])) throw new DomainException('Identitas healthcenters tidak cocok dengan fasilitas akun atau belum terverifikasi.');
        if (!isset($schemas['visits']) || !$first || $period<substr($first,0,7) || $period>substr($last,0,7)) throw new DomainException('Periode di luar rentang kunjungan backup.');
        foreach ($villagePatients as $key=>$people) $groups['villages'][$key]=count($people);
        $clinicalSchemas = $reader->scan(
    $path,
    ['diagnosis','procedures','anamnesis'],
    function($table,$columns,$tuple)
    use($reader,$ids,$visitLocations,&$groups,&$villageDiseasePatients,&$auditRecords) {
        $row = $reader->fields($columns,$tuple);
        $visitId = $row['visit_id'] ?? '';

        if (!isset($ids[$visitId])) return;
        if ($table === 'anamnesis') {

    $checks = array_merge(
        MedicalRecordAudit::checkImportantReports($row),

        MedicalRecordAudit::checkAuthentication(
            array_key_exists('worker_id', $row)
                ? ['anamnesis_worker_id' => $row['worker_id']]
                : []
        )
    );

    foreach ([
        'keluhan_utama',
        'diagnosis_fisik',
        'anamnesis_worker_id'
    ] as $field) {

        if ($checks[$field] === 'complete') {
            $auditRecords[$visitId][$field] = 'complete';
        } elseif ($checks[$field] === 'incomplete' && ($auditRecords[$visitId][$field] ?? null) !== 'complete') {
            $auditRecords[$visitId][$field] = 'incomplete';
        }
    }

    return;
}

if ($table === 'diagnosis') {

    if (MedicalRecordAudit::hasId(
        $row['disease_id'] ?? null
    )) {
        $auditRecords[$visitId]['disease_id'] = 'complete';
    } elseif (
        array_key_exists('disease_id', $row) && ($auditRecords[$visitId]['disease_id'] ?? null) !== 'complete'
    ) {
        $auditRecords[$visitId]['disease_id'] = 'incomplete';
    }
}

        [$ref,$key] = $table === 'diagnosis'
            ? ['diseases','disease_id']
            : ['icd9','icd9_id'];

        $id = $row[$key] ?? '';

        $groups[$ref][$id] =
            1 + ($groups[$ref][$id] ?? 0);

        if ($table === 'diagnosis' && isset($visitLocations[$visitId])) {

            $location = $visitLocations[$visitId];

            $villageId = $location['village'];
            $patientId = $location['patient'];

            if ($villageId !== '' && $patientId !== '' && $id !== '') {
                $villageDiseasePatients[$villageId][$id][$patientId] =
                    1 + ($villageDiseasePatients[$villageId][$id][$patientId] ?? 0);
            }
        }

    },
    false
);
        $byCode = [];
        $unmapped = 0;
        foreach ($groups['diseases'] ?? [] as $id => $count) {
            $code = $diagnosisCodes[$id] ?? '';
            if (!preg_match('/^[A-Z][0-9]{2}(?:\.[0-9A-Z]{1,2})?$/D', $code) && array_key_exists($id, $diagnosisCodes)) {
                $code = strtoupper(trim((string) $id));
            }
            if (!preg_match('/^[A-Z][0-9]{2}(?:\.[0-9A-Z]{1,2})?$/D', $code)) {
                $unmapped += $count;
                continue;
            }
            $byCode[$code] = ($byCode[$code] ?? 0) + $count;
        }
        arsort($byCode);
        $charts=[];
        foreach ($groups as $ref=>$counts) {
            foreach ($counts as $key=>$n) {
                $label=$ref==='daily'?$key:($labels[$ref][$key]??null);
                if ($ref==='diseases' && preg_match('/^Z\d/i',$label??'')) continue;
                $label=$label?:'Belum terpetakan';
                $charts[$ref][$label]=($charts[$ref][$label]??0)+$n;
            }
            if (isset($charts[$ref])) {
                if ($ref==='daily') ksort($charts[$ref]); else arsort($charts[$ref]);
            }
        }
       foreach ($auditRecords as &$record) {

    foreach ([
        'patient_id',
        'nama',
        'sex_id',
        'keluhan_utama',
        'diagnosis_fisik',
        'disease_id',
        'visit_worker_id',
        'anamnesis_worker_id',
        'tanggal',
        'unit_id',
    ] as $field) {

        if (!isset($record[$field])) {
            $record[$field] = 'not_assessable';
        }
    }
}

unset($record);

$auditSummary = MedicalRecordAudit::aggregate(
    $auditRecords
);
        $villageDiagnoses = [];

foreach ($villageDiseasePatients as $villageId => $diseaseGroups) {
    $villageName = trim($labels['villages'][$villageId] ?? '');

    if ($villageName === '') continue;

    $villageName = strtoupper($villageName);

    foreach ($diseaseGroups as $diseaseId => $people) {
        $diseaseName = trim($labels['diseases'][$diseaseId] ?? '');

        if ($diseaseName === '') continue;
        if (preg_match('/^Z\d/i', $diseaseName)) continue;

        foreach ($people as $patientId => $occurrences) {
            $villageDiagnoses[$villageName][$diseaseName][$patientId] =
                ($villageDiagnoses[$villageName][$diseaseName][$patientId] ?? 0)
                + $occurrences;
        }
    }
}

$charts['village_diseases'] = [];

foreach ($villageDiagnoses as $villageName => $diseases) {
    $counts = [];

    foreach ($diseases as $diseaseName => $people) {
        if (count($people) < 10) continue;

        $counts[$diseaseName] = array_sum($people);
    }

    arsort($counts);

    $charts['village_diseases'][$villageName] =
        array_slice($counts, 0, 10, true);
}
$referenceQuality = [];

foreach ([
    'villages',
    'sexes',
    'groupages',
    'typepatients',
    'groupvisits',
    'units',
    'diseases',
    'icd9',
] as $ref) {

    $referenceQuality[$ref] = DataQuality::checkMapping(
        $groups[$ref] ?? [],
        $labels[$ref] ?? []
    );
}

$dataQuality = [
    'version' => DataQuality::VERSION,

    'status' => 'draft',

    'total_records' => count($ids),

    'completeness' => $auditSummary,

    'reference_mapping' => $referenceQuality,

    'period_coverage' => DataQuality::checkPeriod(
        $period,
        $first,
        $last,
        $groups['daily'] ?? []
    ),

    'availability' => DataQuality::checkAvailability(
        $charts
    ),
];        
$end=(new \DateTimeImmutable($period.'-01'))->format('Y-m-t');
        return [
    'visits' => count($ids),
    'patients' => count($patients),
    'first' => $first,
    'last' => $last,

    'coverage_note' => $ids === []
        ? 'Tidak ada kunjungan tercatat pada bulan yang dipilih. Pastikan periode dan kelengkapan backup sebelum mengirim.'
        : ((
        $last < $end || $first > $period.'-01'
    )
        ? 'Rentang tanggal tercatat tidak mencakup kedua batas bulan. Periksa kelengkapan sebelum mengirim.'
        : null),

    'charts' => $charts,
    'icd10' => in_array('disease_id', $clinicalSchemas['diagnosis'] ?? [], true) ? ['counts' => $byCode, 'unmapped' => $unmapped] : null,

    'audit' => [
        'version' => MedicalRecordAudit::VERSION,
        'status' => 'draft',
        'total_records' => count($auditRecords),
        'indicators' => $auditSummary,
    ],
    'data_quality' => $dataQuality,
];
    }

    private static function facilityKey(string $name): string
    {
        $slug=Str::slug($name);
        return preg_replace('/-2$/','-ii',preg_replace('/^(?:uptd-|upt-)?puskesmas-/','',$slug));
    }
}

