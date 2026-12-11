<?php
require 'vendor/autoload.php';
use App\Services\BackupReader;
$reader = new BackupReader;
$geo=json_decode(file_get_contents('public/healink/maps/kulon-progo.geojson'),true);
foreach($geo['features'] as $f){
    $p=$f['properties'];
    $boundaries[$p['code']]=strtoupper($p['name']);
    $names[strtoupper($p['name'])][]=$p['code'];
}
foreach(['kokap-ii'=>'../backup_kokap*.gz','temon-ii'=>'../backup_temon*.gz'] as $facility=>$pattern){
    $file=glob($pattern)[0];
    $visits=$villages=$ref=$labels=$months=$people=[];
    $reader->scan($file,['visits','villages','diseases'],function($table,$cols,$tuple)use($reader,$boundaries,$names,&$visits,&$villages,&$ref){
        $r=$reader->fields($cols,$tuple);
        if($table==='visits'){
            if(preg_match('/^(20\d\d-(?:0[1-9]|1[0-2]))-/',$r['tanggal']??'',$m)){
                $visits[$r['id']]=[$m[1],$r['village_id'],$r['patient_id']];
            }
        }elseif($table==='villages'){
            $name=strtoupper(trim($r['desa']??''));
            $parts=explode('.',trim($r['kode_dukcapil']??''));
            $code=count($parts)===4?sprintf('%02d.%02d.%02d.%04d',...$parts):'';
            if(($boundaries[$code]??null)===$name){
                $villages[$r['id']]=$code;
            }elseif(count($names[$name]??[])===1 && (!$code || str_starts_with($code,'34.01.'))){
                $villages[$r['id']]=$names[$name][0];
            }
        }else{
            $code=strtoupper(trim($r['icdx'] ?: $r['id']));
            if(preg_match('/^[A-Y][0-9]{2}(?:\.[0-9A-Z]{1,2})?$/D',$code)){
                $ref[$r['id']]=[$code,trim($r['nama']??'')];
            }
        }
    },true);
    $reader->scan($file,['diagnosis'],function($table,$cols,$tuple)use($reader,$visits,$ref,$villages,&$labels,&$months,&$people){
        $r=$reader->fields($cols,$tuple);
        if(!isset($visits[$r['visit_id']],$ref[$r['disease_id']]))return;
        [$period,$village,$patient]=$visits[$r['visit_id']];
        [$code,$name]=$ref[$r['disease_id']];
        $labels[$code]=$name;
        $months[$period]['totals'][$code]=1+($months[$period]['totals'][$code]??0);
        if(!$patient || !isset($villages[$village]))return;
        $area=$villages[$village];
        $months[$period]['areas'][$area][$code]=1+($months[$period]['areas'][$area][$code]??0);
        if(count($people[$period][$area][$code]??[])<10)$people[$period][$area][$code][$patient]=true;
    },false);
    foreach($months as $period=>&$data){
        foreach($data['areas']??[] as $area=>$counts){
            foreach($counts as $code=>$count){
                if(count($people[$period][$area][$code]??[])<10)unset($data['areas'][$area][$code]);
            }
        }
    }
    unset($data);
    if(!$months)throw new RuntimeException('Empty dataset');
    file_put_contents("resources/data/$facility-disease-map.json",json_encode(compact('months','labels'),JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE));
    echo "$facility ".count($months)." months\n";
}
