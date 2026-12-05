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
        $first = $last = null;
        $today=now('Asia/Jakarta')->toDateString();
        $schemas=$reader->scan($path, array_merge(['visits','healthcenters'],array_keys($refs)), function($table,$columns,$tuple) use($today,$reader,$period,$refs,&$labels,&$ids,&$patients,&$villagePatients,&$groups,&$origins,&$first,&$last) {
            if ($table==='visits') {
                if (array_slice($columns,0,3)!==['id','patient_id','tanggal']) throw new DomainException('Susunan tabel visits tidak didukung.');
                if (!preg_match("~^[^,]+,(?:'[^']*'|[^,]+),'(\\d{4}-\\d{2}-\\d{2})~",$tuple,$m)) return;
                $date=$m[1];
                if ($date<'1900-01-01' || $date>$today) return;
                $first=min($first??$date,$date); $last=max($last??$date,$date);
                if (!str_starts_with($date,$period.'-')) return;
            }
            $r=$reader->fields($columns,$tuple);
            if ($table==='healthcenters') { $origins[]=self::facilityKey($r['puskesmas']??''); return; }
            if ($table!=='visits') {
                $label=$r[$refs[$table]]??null;
                if ($table==='diseases') $label=trim(($r['icdx']??'').' '.$label);
                $labels[$table][$r['id']]=$label;
                return;
            }
            $id=$r['id'];
            if (isset($ids[$id])) throw new DomainException('ID kunjungan ganda.');
            $ids[$id]=true;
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
        $reader->scan($path,['diagnosis','procedures'],function($table,$columns,$tuple) use($reader,$ids,&$groups) {
            $row=$reader->fields($columns,$tuple);
            if (!isset($ids[$row['visit_id']??''])) return;
            [$ref,$key]=$table==='diagnosis'?['diseases','disease_id']:['icd9','icd9_id'];
            $id=$row[$key]??'';
            $groups[$ref][$id]=1+($groups[$ref][$id]??0);
        },false);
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
        $end=(new \DateTimeImmutable($period.'-01'))->format('Y-m-t');
        return ['visits'=>count($ids),'patients'=>count($patients),'first'=>$first,'last'=>$last,'coverage_note'=>($last<$end || $first>$period.'-01')?'Rentang tanggal tercatat tidak mencakup kedua batas bulan. Periksa kelengkapan sebelum mengirim.':null,'charts'=>$charts];
    }

    private static function facilityKey(string $name): string
    {
        $slug=Str::slug($name);
        return preg_replace('/-2$/','-ii',preg_replace('/^(?:uptd-|upt-)?puskesmas-/','',$slug));
    }
}

