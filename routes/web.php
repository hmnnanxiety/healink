<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Route,Storage};
use App\Jobs\ImportVisits;

Route::view('/login','login')->name('login');
Route::post('/login',function(Request $r){
    $credentials=$r->validate(['email'=>'required|email','password'=>'required|string']);
    if ($r->filled('access')) {
        $credentials['role']=$r->validate(['access'=>'in:dinkes,petugas,admin'])['access'];
    }
    if (!Auth::attempt($credentials)) return back()->withInput($r->only('access','email'))->withErrors(['email'=>'Periksa jenis akses, email, dan kata sandi.']);
    $r->session()->regenerate();
    return redirect('/');
})->middleware('throttle:6,1');
Route::middleware('auth')->group(function(){
    Route::post('/logout',function(Request $r){Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken(); return redirect('/login');});
    Route::get('/',function(Request $r){
        $query=DB::table('report_versions as v')->join('reports as r','r.id','=','v.report_id')->select('v.*','r.facility','r.period');
        if ($r->user()->role==='petugas') $query->where('r.facility',$r->user()->facility);
        $versions=$query->orderByDesc('v.id')->get();
        $accepted=$versions->where('status','accepted');
        $facilities=$accepted->pluck('facility')->unique()->sort();
        $periods=$accepted->pluck('period')->unique()->sortDesc();
        if ($r->filled('facility')) $accepted=$accepted->where('facility',$r->query('facility'));
        if ($r->filled('period')) $accepted=$accepted->where('period',$r->query('period'));
        return view('reports',compact('versions','accepted','facilities','periods'));
    });
    Route::post('/upload',function(Request $r){
        abort_unless($r->user()->role==='petugas' && $r->user()->facility,403);
        $r->validate(['period'=>'required|date_format:Y-m','backup'=>'required|file|max:262144']);
        $file=$r->file('backup');
        abort_unless(str_ends_with(strtolower($file->getClientOriginalName()),'.sql.gz'),422);
        $facility=$r->user()->facility;
        $period=$r->input('period');
        $hash=hash_file('sha256',$file->getRealPath());
        DB::transaction(function() use($file,$facility,$period,$hash){
            DB::table('reports')->insertOrIgnore(compact('facility','period'));
            $report=DB::table('reports')->where(compact('facility','period'))->lockForUpdate()->first();
            $latest=DB::table('report_versions')->where('report_id',$report->id)->latest('id')->first();
            abort_if($latest && !in_array($latest->status,['revision','failed']),409,'Periksa versi laporan yang sudah ada.');
            $existing=DB::table('report_versions')->where(['report_id'=>$report->id,'checksum'=>$hash])->first();
            abort_if($existing && $existing->status!=='failed',409,'Backup ini sudah diproses.');
            $data=['report_id'=>$report->id,'checksum'=>$hash,'status'=>'processing','updated_at'=>now()];
            if ($existing){$id=$existing->id; DB::table('report_versions')->where('id',$id)->update($data);}
            else {$id=DB::table('report_versions')->insertGetId($data+['created_at'=>now()]);}
            $path=$file->storeAs('imports',str()->uuid().'.sql.gz','local');
            if (!$path) throw new RuntimeException('Gagal menyimpan backup.');
            ImportVisits::dispatch($id,$path,$period)->afterCommit();
        });
        return redirect('/');
    });
    Route::post('/versions/{id}/{action}',function(Request $r,int $id,string $action){
        $version=DB::table('report_versions')->where('id',$id)->firstOrFail();
        $report=DB::table('reports')->find($version->report_id);
        if($action==='submit'){
            abort_unless($r->user()->role==='petugas' && $report->facility===$r->user()->facility,403);
            $from='ready'; $to='review';
        }else{
            abort_unless($r->user()->role==='dinkes' && in_array($action,['accept','revise']),403);
            $from='review'; $to=$action==='accept'?'accepted':'revision';
        }
        $note=$action==='revise'?$r->validate(['note'=>'required|string|max:2000'])['note']:null;
        abort_unless(DB::table('report_versions')->where('id',$id)->where('status',$from)->update(['status'=>$to,'note'=>$note,'updated_at'=>now()]),409);
        return redirect('/');
    });
});


