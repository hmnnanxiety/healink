<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class ReportingTest extends TestCase {
    use RefreshDatabase;
    public function test_monthly_backup_requires_review_before_publication(): void {
        config(['queue.default'=>'sync']);
        $officer=User::factory()->create(['role'=>'petugas','facility'=>'kokap-ii']);
        $reviewer=User::factory()->create(['role'=>'dinkes']);
        $sql="CREATE TABLE `visits` (\n  `id` int,\n  `patient_id` text,\n  `tanggal` date,\n  `note` text\n);\nINSERT INTO `visits` VALUES (1,'P1','2026-07-01','a'),(2,'P1','2026-07-03','b'),(3,'P2','2026-08-01','c');\n";
        $sql.="CREATE TABLE `healthcenters` (\n  `puskesmas` text\n);\nINSERT INTO `healthcenters` VALUES ('KOKAP II');\n";
        $this->actingAs($officer)->post('/upload',['period'=>'2026-07','backup'=>UploadedFile::fake()->createWithContent('demo.sql.gz',gzencode($sql))])->assertRedirect('/');
        $v=DB::table('report_versions')->first();
        $this->assertEquals(2,$v->visits);
        $this->post("/versions/$v->id/submit")->assertRedirect('/');
        $this->post("/versions/$v->id/accept")->assertForbidden();
        $this->actingAs($reviewer)->post("/versions/$v->id/accept")->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('2 kunjungan');
    }
}

