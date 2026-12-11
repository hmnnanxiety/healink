<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('mutu/risiko')->group(function () {
    Route::post('/', function (Request $request) {
        abort_unless($request->user()->canManageRisks(), 403);
        $data = $request->validate([
            'report_version_id' => 'required|integer',
            'finding' => 'required|string|max:255',
            'cause' => 'required|string|max:2000',
            'severity' => 'nullable|required_with:occurrence,detection|integer|between:1,10',
            'occurrence' => 'nullable|required_with:severity,detection|integer|between:1,10',
            'detection' => 'nullable|required_with:severity,occurrence|integer|between:1,10',
            'process' => 'nullable|string|max:200',
            'impact' => 'nullable|string|max:2000',
            'controls' => 'nullable|string|max:2000',
            'evidence' => 'nullable|string|max:2000',
            'action' => 'required|string|max:2000',
            'owner' => 'required|string|max:120',
            'deadline' => 'required|date_format:Y-m-d',
        ]);
        $facility = DB::table('report_versions as v')->join('reports as r', 'r.id', '=', 'v.report_id')
            ->where('v.id', $data['report_version_id'])->where('v.status', 'accepted')->value('r.facility');
        abort_unless($facility && $request->user()->canManageRisks($facility), 404);
        DB::table('quality_risks')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        return back();
    });
    Route::patch('/{id}', function (Request $request, int $id) {
        abort_unless($request->user()->canManageRisks(), 403);
        $facility = DB::table('quality_risks as q')->join('report_versions as v', 'v.id', '=', 'q.report_version_id')
            ->join('reports as r', 'r.id', '=', 'v.report_id')->where('q.id', $id)->where('v.status', 'accepted')->value('r.facility');
        abort_unless($facility && $request->user()->canManageRisks($facility), 404);
        $data = $request->validate(['status' => 'required|in:Terbuka,Dalam proses,Menunggu verifikasi,Selesai', 'evaluation' => 'required|string|max:2000']);
        $data += $request->validate([
            'residual_severity' => 'nullable|required_with:residual_occurrence,residual_detection|integer|between:1,10',
            'residual_occurrence' => 'nullable|required_with:residual_severity,residual_detection|integer|between:1,10',
            'residual_detection' => 'nullable|required_with:residual_severity,residual_occurrence|integer|between:1,10',
            'rca_method' => 'nullable|required_with:rca_analysis|in:5 Why,Fishbone',
            'rca_analysis' => 'nullable|required_with:rca_method|string|max:5000',
            'chronology' => 'nullable|string|max:3000',
            'contributors' => 'nullable|string|max:3000',
            'score_basis' => 'nullable|required_with:residual_severity|in:Perkiraan,Aktual',
        ]);
        DB::transaction(function () use ($id, $data, $request) {
            $risk = DB::table('quality_risks')->where('id', $id)->lockForUpdate()->firstOrFail();
            $data['completed_on'] = $data['status'] === 'Selesai' ? ($risk->completed_on ?? now('Asia/Jakarta')->toDateString()) : null;
            DB::table('quality_risks')->where('id', $id)->update($data + ['updated_at' => now()]);
            DB::table('quality_risk_events')->insert(['risk_id'=>$id, 'user_id'=>$request->user()->id,
                'changes'=>json_encode($data, JSON_THROW_ON_ERROR), 'created_at'=>now()]);
        });
        return back();
    })->whereNumber('id');
});
Route::middleware('auth')->post('/mutu/data/{kind}', function (Request $request, string $kind) {
    abort_unless($request->user()->role === 'dinkes', 403);
    $common = ['facility' => ['required', Illuminate\Validation\Rule::in(array_keys(config('healink.facilities')))], 'source' => 'required|string|max:255'];
    if ($kind === 'akreditasi') {
        $data = $request->validate($common + ['rating'=>'required|string|max:120','valid_from'=>'required|date_format:Y-m-d','valid_until'=>'required|date_format:Y-m-d|after_or_equal:valid_from']);
        $table = 'facility_accreditations';
        $keys = ['facility'];
    } else {
        [$denominator, $numerator] = $kind === 'kia' ? ['target', 'served'] : ['measured', 'stunted'];
        $data = $request->validate($common + [
            'period'=>'required|date_format:Y-m',
            $denominator=>'required|integer|min:0|max:2147483647',
            $numerator=>"required|integer|min:0|lte:$denominator",
        ]);
        abort_if($data['period'] > now('Asia/Jakarta')->format('Y-m'), 422);
        $table = $kind === 'kia' ? 'maternal_reports' : 'nutrition_reports';
        $keys = ['facility','period'];
        $data['daily_counts'] = null;
    }
    DB::table($table)->upsert([$data + ['verified_by'=>$request->user()->id]], $keys);
    return back();
})->whereIn('kind',['akreditasi','gizi','kia']);
