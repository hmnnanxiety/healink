<?php
namespace Tests\Feature;
use App\Services\MonthlyVisits;
use DomainException;
use Tests\TestCase;

class BackupValidationTest extends TestCase {
    public function test_future_period_rejected_before_reading(): void {
        $this->expectException(DomainException::class);
        (new MonthlyVisits)->analyze('missing.sql.gz','2099-01','kokap-ii');
    }
    public function test_facility_must_match_embedded_identity(): void {
        $path=tempnam(sys_get_temp_dir(),'healink');
        file_put_contents($path,gzencode("CREATE TABLE `healthcenters` (\n `puskesmas` text\n);\nINSERT INTO `healthcenters` VALUES ('TEMON 2');\n"));
        try {
            $this->expectExceptionMessage('Identitas healthcenters');
            (new MonthlyVisits)->analyze($path,'2026-07','kokap-ii');
        } finally { unlink($path); }
    }
}
