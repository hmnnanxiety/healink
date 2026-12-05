<?php
namespace App\Jobs;

use App\Services\MonthlyVisits;
use DomainException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImportVisits implements ShouldQueue
{
    use Queueable;
    public int $timeout = 300;
    public int $tries = 1;
    public bool $failOnTimeout = true;
    public function __construct(public int $version, public string $path, public string $period) {}

    public function handle(MonthlyVisits $etl): void
    {
        $version=DB::table('report_versions')->find($this->version);
        if (!$version || $version->status!=='processing') return;
        $report=DB::table('reports')->find($version->report_id);
        try {
            $source = Storage::disk('local')->path($this->path);
            if (!is_file($source) || !hash_equals($version->checksum, hash_file('sha256', $source))) {
                throw new DomainException('Berkas impor hilang atau checksum berubah.');
            }
            $result=$etl->analyze($source,$report->period,$report->facility);
            DB::table('report_versions')->where('id',$this->version)->where('status','processing')->update([
                'visits'=>$result['visits'],'analytics'=>json_encode($result,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE),
                'status'=>'ready','note'=>$result['coverage_note'],'updated_at'=>now()
            ]);
        } catch (DomainException $error) {
            $this->markFailed($error->getMessage());
        } finally {
            Storage::disk('local')->delete($this->path);
        }
    }

    public function failed(?Throwable $error): void
    {
        $this->markFailed('Pemrosesan terhenti. Silakan unggah kembali.');
        Storage::disk('local')->delete($this->path);
    }

    private function markFailed(string $reason): void
    {
        DB::table('report_versions')->where('id',$this->version)->where('status','processing')->update(['status'=>'failed','note'=>$reason,'updated_at'=>now()]);
    }
}
