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

    public function test_revision_preserves_the_first_version_and_requires_another_review(): void
    {
        config(['queue.default' => 'sync']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-06'));
        $officer = User::factory()->create(['role' => 'petugas', 'facility' => 'kokap-ii']);
        $reviewer = User::factory()->create(['role' => 'dinkes']);
        $reportId = DB::table('reports')->insertGetId(['facility' => 'kokap-ii', 'period' => '2026-07']);
        $originalId = DB::table('report_versions')->insertGetId([
            'report_id' => $reportId, 'status' => 'review', 'checksum' => str_repeat('a', 64),
        ]);
        $action = "/versions/$originalId/revise";
        $this->actingAs($reviewer)->post($action, ['note' => ''])->assertSessionHasErrors('note');
        $this->post($action, ['note' => 'Periksa cakupan bulan Juli.'])->assertRedirect('/');
        $this->actingAs($officer)->get('/')->assertOk()->assertSee('Periksa cakupan bulan Juli.');
        $sql = "CREATE TABLE `visits` (
  `id` int,
  `patient_id` text,
  `tanggal` date
);
"
            ."INSERT INTO `visits` VALUES (1,'P1','2026-07-01'),(2,'P1','2026-07-31');
"
            ."CREATE TABLE `healthcenters` (
  `puskesmas` text
);
INSERT INTO `healthcenters` VALUES ('KOKAP II');
";
        $this->post('/upload', [
            'period' => '2026-07',
            'backup' => UploadedFile::fake()->createWithContent('revisi.sql.gz', gzencode($sql)),
        ])->assertRedirect('/');
        $latest = DB::table('report_versions')->where('report_id', $reportId)->latest('id')->first();
        $this->assertNotEquals($originalId, $latest->id);
        $this->assertSame('ready', $latest->status);
        $this->assertDatabaseHas('report_versions', ['id' => $originalId, 'status' => 'revision']);
        $this->post("/versions/$latest->id/submit")->assertRedirect('/');
        $this->actingAs($reviewer)->post("/versions/$latest->id/accept")->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('2 kunjungan');
    }
}
