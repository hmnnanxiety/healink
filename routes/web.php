<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Route,Storage};
use App\Jobs\ImportVisits;
use App\Notifications\ReportStatusNotification;
use Illuminate\Validation\Rule;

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
    Route::post('/admin/fasilitas', function (Request $request) {
        abort_unless($request->user()->role === 'admin', 403);
        $input = $request->validate(['name' => ['required', 'string', 'max:130']]);
        $name = trim(preg_replace('/^(?:UPTD?\s+)?Puskesmas\b\s*/iu', '', $input['name']));
        $slug = preg_replace('/-2$/', '-ii', \Illuminate\Support\Str::slug($name));
        if ($slug === '' || strlen($slug) > 100 || isset(config('healink.facilities')[$slug])) {
            return back()->withInput()->withErrors(['name' => 'Gunakan nama puskesmas yang valid dan belum terdaftar.']);
        }
        $district = $request->validate(['district' => ['nullable', Rule::in(array_values(config('wilayah.kapanewon'))) ]]);
        $created = DB::table('additional_facilities')->insertOrIgnore(['slug' => $slug, 'name' => 'Puskesmas '.$name, 'district' => $district['district'] ?? null]);
        if (!$created) {
            return back()->withInput()->withErrors(['name' => 'Puskesmas sudah terdaftar.']);
        }
        return redirect('/?page=fasilitas')->with('facility_status', 'Puskesmas '.$name.' berhasil ditambahkan.');
    });
    Route::post('/admin/fasilitas/{slug}', function (Request $request, string $slug) {
        abort_unless($request->user()->role === 'admin', 403);
        $facilities = config('healink.facilities');
        abort_unless(isset($facilities[$slug]), 404);
        $data = $request->validate(['district' => ['required', Rule::in(array_values(config('wilayah.kapanewon')))], 'active' => ['required', 'boolean']]);
        DB::table('additional_facilities')->upsert([['slug'=>$slug, 'name'=>$facilities[$slug]] + $data], ['slug'], ['district','active']);
        return redirect('/?page=fasilitas')->with('facility_status', 'Data puskesmas diperbarui.');
    });
    Route::post('/logout',function(Request $r){Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken(); return redirect('/login');});
    Route::get('/',function(Request $r){
        if ($r->user()->role === 'admin') {
            $page = $r->query('page', 'admin');
            $pages = config('admin_pages');
            abort_unless(is_string($page) && isset($pages[$page]), 404);
            $users = DB::table('users')->select('name', 'email', 'role', 'facility')->orderBy('name')->get();
            $facilities = config('healink.facilities');
            if ($page === 'fasilitas') {
                $filters = $r->validate(['q'=>'nullable|string|max:150', 'district'=>'nullable|string|max:100', 'detail'=>'nullable|string|max:100']);
                $districts = array_values(config('wilayah.kapanewon'));
                $profiles = DB::table('additional_facilities')->get()->keyBy('slug');
                $directory = collect($facilities)->map(function ($name, $slug) use ($profiles, $districts) {
                    $base = preg_replace('/-(i|ii)$/', '', $slug);
                    $district = collect($districts)->first(fn ($item) => strtolower($item) === $base);
                    $profile = $profiles->get($slug);
                    return ['slug'=>$slug, 'name'=>$name, 'district'=>$profile->district ?? $district, 'active'=>(bool) ($profile->active ?? true)];
                })->sortBy('name');
                $detail = $directory->get($filters['detail'] ?? '');
                $directory = $directory->filter(fn ($row) => str_contains(strtolower($row['name']), strtolower($filters['q'] ?? ''))
                    && (empty($filters['district']) || $filters['district'] === $row['district']))->values();
                return view('admin', compact('page','pages','users','facilities','districts','directory','detail'));
            }
            return view('admin', compact('page', 'pages', 'users', 'facilities'));
        }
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
$years = range(2026, 2016);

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

        
$page = $r->query('page', 'laporan');
$page = match ($page) {
    'penyakit' => 'layanan',
    'program' => 'mutu',
    default => is_string($page) ? $page : 'laporan',
};


$pages = [
    'beranda' => 'reports',
    'laporan' => 'reports',
    'akun' => 'reports',
    'pasien' => 'dashboard.pasien',
    'ringkasan' => 'dashboard.module',
    'wilayah' => 'dashboard.module',
    'layanan' => 'dashboard.module',
    'mutu' => 'dashboard.module',
    'audit' => 'dashboard.audit',
    'quality' => 'dashboard.quality',
];


$diseaseMap = null;
if ($page === 'wilayah') {
    $scope = $r->filled('facility') ? $facilities->intersect([$r->query('facility')]) : $facilities;
    $diseaseMap = \App\Services\DiseaseMap::summarize($scope->all(), $r->only('year', 'month', 'period'), $accepted);
}

return view(
    $pages[$page] ?? 'reports',
    compact('versions', 'accepted', 'facilities', 'periods', 'years', 'page', 'diseaseMap')
);

    });
    Route::post('/notifications/send', function (Request $request) {
        abort_unless($request->user()->role === 'dinkes', 403);
        $facilities = array_keys(config('healink.facilities'));
        $data = $request->validate([
            'facility' => ['required', 'string', Rule::in([...$facilities, 'all'])],
            'period' => 'required|date_format:Y-m',
            'message' => 'required|string|max:2000',
        ]);
        $total = ['in_app' => 0, 'mail_sent' => 0, 'mail_failed' => 0];
        foreach ($data['facility'] === 'all' ? $facilities : [$data['facility']] as $slug) {
            $result = (new ReportStatusNotification('reminder', $slug, $data['period'], $data['message'], $request->user()->name))->sendToFacility();
            foreach ($result as $channel => $count) {
                $total[$channel] += $count;
            }
        }
        return redirect('/?page=laporan')->with(
            'notification_status',
            "Pengingat tersimpan untuk {$total['in_app']} akun. Email terkirim: {$total['mail_sent']}. Email gagal: {$total['mail_failed']}."
        )->with('notification_mail_failed', $total['mail_failed'] > 0);
    });
    Route::post('/notifications/{id}/read', function (Request $request, string $id) {
        $request->user()->notifications()->findOrFail($id)->markAsRead();
        return back();
    })->whereUuid('id');
    Route::post('/notifications/read-all', function (Request $request) {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back();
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
            abort_if($existing && $latest->id !== $existing->id,409,'Backup ini sudah memiliki versi pengganti.');
            $data=['report_id'=>$report->id,'checksum'=>$hash,'status'=>'processing','updated_at'=>now()];
            if ($existing){$id=$existing->id; DB::table('report_versions')->where('id',$id)->update($data+['visits'=>null,'analytics'=>null]);}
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

$transitionStatus = DB::transaction(function () use ($id, $from, $updates, $to, $report, $r) {
    $changed = DB::table('report_versions')
        ->where('id', $id)
        ->where('status', $from)
        ->update($updates);
    if (!$changed) {
        return DB::table('report_versions')->where('id', $id)->value('status');
    }
    if (in_array($to, ['accepted', 'revision'], true)) {
        $notification = new ReportStatusNotification(
            $to, $report->facility, $report->period,
            $updates['note'] ?? 'Dinas Kesehatan telah menerima laporan bulanan Anda.',
            $r->user()->name, $id
        );
        DB::afterCommit(fn () => $notification->sendToFacility());
    }
});

        if ($transitionStatus !== null && $transitionStatus !== $to) {
            return redirect('/?page=laporan')->withErrors([
                'report' => 'Status laporan telah berubah. Periksa status terbaru sebelum melakukan tindakan.',
            ]);
        }

        return redirect('/?page=laporan');
    });
});

require __DIR__.'/quality.php';
