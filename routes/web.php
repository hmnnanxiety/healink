<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Route,Storage};
use App\Jobs\ImportVisits;

Route::view('/login', 'login')->name('login');
Route::post('/login', function (Request $r) {

Route::view('/login', 'login')->name('login');

    $validated = $r->validate([
        'email' => 'required|email',
        'password' => 'required|string',
        'role' => 'required|in:dinkes,petugas,admin',
        'facility' => [
            'nullable',
            'required_if:role,petugas',
            \Illuminate\Validation\Rule::in(
                array_keys(config('healink.facilities', []))
            ),
        ],
    ]);

    $credentials = [
        'email' => $validated['email'],
        'password' => $validated['password'],
        'role' => $validated['role'],
    ];

    if ($validated['role'] === 'petugas') {
        $credentials['facility'] = $validated['facility'];
    }

    if (!Auth::attempt($credentials)) {
        return back()
            ->withErrors([
                'email' => 'Login gagal. Periksa email, kata sandi, peran, dan puskesmas Anda.',
            ])
            ->withInput($r->only([
                'email', 'role', 'facility'
            ]));
    }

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
        
$facilityNames = config('healink.facilities', []);

$facilities = collect(array_keys($facilityNames));

if ($r->user()->role === 'petugas') {
    $facilities = collect([$r->user()->facility]);
}

$periods = $accepted->pluck('period')->unique()->sortDesc();
$years = $periods->map(fn (string $period) => substr($period, 0, 4))->unique();

$r->validate([
    'facility' => 'nullable|string',
    'year' => ['nullable', 'digits:4'],
    'month' => ['nullable', 'regex:/^(0[1-9]|1[0-2])$/'],
    'period' => 'nullable|date_format:Y-m',
]);

if ($r->filled('facility')) {
    $accepted = $accepted->where(
        'facility',
        $r->query('facility')
    );
}

if ($r->filled('year') || $r->filled('month')) {

    if ($r->filled('year')) {
        $accepted = $accepted->filter(fn($v) =>
            substr($v->period, 0, 4) ===
            (string) $r->query('year')
        );
    }

    if ($r->filled('month')) {
        $accepted = $accepted->filter(fn($v) =>
            substr($v->period, 5, 2) ===
            (string) $r->query('month')
        );
    }

} elseif ($r->filled('period')) {

    $accepted = $accepted->where(
        'period',
        $r->query('period')
    );

}

        
$page = $r->query('page', 'beranda');


$pages = [
    'beranda' => 'reports',
    'pasien' => 'dashboard.pasien',
    'ringkasan' => 'dashboard.module',
    'wilayah' => 'dashboard.module',
    'layanan' => 'dashboard.module',
    'mutu' => 'dashboard.module',
    'audit' => 'dashboard.audit',
    'quality' => 'dashboard.quality',
];


return view(
    $pages[$page] ?? 'reports',
    compact('versions', 'accepted', 'facilities', 'periods', 'years')
);

    });
    Route::post('/upload',function(Request $r){
        abort_unless($r->user()->role==='petugas' && $r->user()->facility,403);
        $r->validate(['period'=>'required|date_format:Y-m','backup'=>'required|file|max:262144']);
        $file=$r->file('backup');
        abort_unless(str_ends_with(strtolower($file->getClientOriginalName()),'.sql.gz'),422);
        $facility=$r->user()->facility;
        $period=$r->input('period');
        abort_if($period > now('Asia/Jakarta')->format('Y-m'), 422, 'Periode laporan belum dimulai.');
        $hash=hash_file('sha256',$file->getRealPath());
        $path = null;
        $committed = false;
        try {
        DB::transaction(function() use($file,$facility,$period,$hash,&$path,&$committed){
            DB::table('reports')->insertOrIgnore(compact('facility','period'));
            $report=DB::table('reports')->where(compact('facility','period'))->lockForUpdate()->first();
            $latest=DB::table('report_versions')->where('report_id',$report->id)->latest('id')->first();
            abort_if($latest && !in_array($latest->status,['revision','failed']),409,'Periksa versi laporan yang sudah ada.');
            $existing=DB::table('report_versions')->where(['report_id'=>$report->id,'checksum'=>$hash])->first();
            abort_if($existing && $existing->status!=='failed',409,'Backup ini sudah diproses.');
            abort_if($existing && $latest->id !== $existing->id,409,'Backup gagal ini sudah memiliki versi pengganti.');
            $data=['report_id'=>$report->id,'checksum'=>$hash,'status'=>'processing','updated_at'=>now()];
            if ($existing){$id=$existing->id; DB::table('report_versions')->where('id',$id)->update($data);}
            else {$id=DB::table('report_versions')->insertGetId($data+['created_at'=>now()]);}
            $path=$file->storeAs('imports',str()->uuid().'.sql.gz','local');
            if (!$path) throw new RuntimeException('Gagal menyimpan backup.');
            DB::afterCommit(function () use (&$committed) { $committed = true; });
            $connection = config('queue.connections.'.config('queue.default'));
            $dispatch = ImportVisits::dispatch($id,$path,$period);
            if (($connection['driver'] ?? null) === 'database' &&
                ($connection['connection'] ?? config('database.default')) === config('database.default')) {
                $dispatch->beforeCommit();
            } else {
                $dispatch->afterCommit();
            }
        });
        } catch (Throwable $error) {
            if ($path && !$committed) Illuminate\Support\Facades\Storage::disk('local')->delete($path);
            throw $error;
        }

        if ($r->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Backup diterima dan masuk antrean ETL.',
            ], 202);
        }

        return redirect('/');
    });
    Route::get('/versions/{id}/status', function (Request $r, int $id) {

    $version = DB::table('report_versions as v')
        ->join('reports as r', 'r.id', '=', 'v.report_id')
        ->where('v.id', $id)
        ->select('v.id', 'v.status', 'r.facility')
        ->first();

    abort_unless($version, 404);

    abort_unless(
        $r->user()->role === 'dinkes' ||
        (
            $r->user()->role === 'petugas' &&
            $r->user()->facility === $version->facility
        ),
        403
    );

    return response()->json([
        'id' => $version->id,
        'status' => $version->status,
    ])->header('Cache-Control', 'no-store');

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
        
$timestamp = now();

$updates = [
    'status' => $to,
    'updated_at' => $timestamp,
];

if ($action === 'submit') {

    $updates['submitted_at'] = $timestamp;
    $updates['submitted_by'] = $r->user()->id;

} elseif ($action === 'accept') {

    $updates['accepted_at'] = $timestamp;
    $updates['reviewed_by'] = $r->user()->id;

} elseif ($action === 'revise') {

    $updates['note'] = $r->validate(['note' => 'required|string|max:2000'])['note'];
    $updates['revision_requested_at'] = $timestamp;
    $updates['reviewed_by'] = $r->user()->id;

}

abort_unless(
    DB::table('report_versions')
        ->where('id', $id)
        ->where('status', $from)
        ->update($updates),
    409
);

        return redirect('/');
    });
});

require __DIR__.'/quality.php';
