<?php
use Illuminate\Support\Facades\Artisan;
use App\Services\MonthlyVisits;

Artisan::command('healink:import-backup {file} {--periode=} {--puskesmas=}', function (MonthlyVisits $etl) {
    $facility = $this->option('puskesmas');
    if (!$facility) { $this->error('Isi --puskesmas.'); return 1; }
    $count = $etl->analyze($this->argument('file'), $this->option('periode') ?? '', $facility)['visits'];
    $this->info($facility.' '.$this->option('periode').' : '.$count.' kunjungan');
});

Artisan::command('healink:user {email} {role} {--facility=}', function () {
    $role=$this->argument('role');
    $email=$this->argument('email');
    $facility=$this->option('facility');
    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || !in_array($role,['petugas','dinkes','admin']) || ($role==='petugas' && !$facility)) {
        $this->error('Periksa email, peran, dan --facility untuk petugas.'); return 1;
    }
    if ($role === 'petugas' && Illuminate\Support\Facades\DB::table('additional_facilities')->where(['slug'=>$facility,'active'=>false])->exists()) {
        $this->error('Puskesmas nonaktif untuk penugasan baru.');
        return 1;
    }
    $password=$this->secret('Kata sandi (minimal 12 karakter)');
    if (strlen($password??'')<12) { $this->error('Kata sandi terlalu pendek.'); return 1; }
    $user=new App\Models\User;
    $user->forceFill(['email'=>$email,'name'=>strstr($email,'@',true),'role'=>$role,'facility'=>$role==='petugas'?$facility:null,'password'=>Illuminate\Support\Facades\Hash::make($password)])->save();
});


Artisan::command('healink:refresh-analytics {file}', function (MonthlyVisits $etl) {
    $file=$this->argument('file');
    $versions=Illuminate\Support\Facades\DB::table('report_versions as v')
        ->join('reports as r','r.id','=','v.report_id')->where('v.checksum',hash_file('sha256',$file))
        ->where('v.status','accepted')->select('v.id','v.visits','r.period','r.facility')->get();
    foreach ($versions as $version) {
        $data=$etl->analyze($file,$version->period,$version->facility);
        if ($data['visits']!==(int)$version->visits) throw new DomainException('Total berbeda dari laporan diterima.');
        Illuminate\Support\Facades\DB::table('report_versions')->where('id',$version->id)->update(['analytics'=>json_encode($data,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE)]);
    }
    $this->info('Rekap diperbarui: '.$versions->count());
});
Artisan::command('healink:quality-team {email} {--revoke}', function () {
    $user = App\Models\User::where('email', $this->argument('email'))->where('role', 'petugas')->whereNotNull('facility')->first();
    if (!$user) {
        $this->error('Akun petugas dengan Puskesmas tidak ditemukan.');
        return 1;
    }
    $user->forceFill(['quality_team' => !$this->option('revoke')])->save();
    $this->info('Izin Tim Mutu diperbarui.');
});
