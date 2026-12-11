<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DiseaseMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiseaseMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_combined_ranking_adds_the_two_real_sources_and_only_maps_publishable_counts(): void
    {
        $filters = ['year' => '2026'];
        $facilities = ['kokap-ii', 'temon-ii'];
        $map = DiseaseMap::summarize($facilities, $filters);
        $this->assertCount(2, $map['sources']);
        $this->assertCount(10, $map['diseases']);
        $geo = json_decode(file_get_contents(public_path('healink/maps/kulon-progo.geojson')), true);
        $codes = array_column(array_column($geo['features'], 'properties'), 'code');
        $previous = PHP_INT_MAX;
        foreach ($map['diseases'] as $code => $disease) {
            $this->assertLessThanOrEqual($previous, $disease['total']);
            $previous = $disease['total'];
            $expected = 0;
            foreach ($facilities as $facility) {
                $snapshot = json_decode(file_get_contents(resource_path("data/$facility-disease-map.json")), true);
                foreach ($snapshot['months'] as $period => $month) {
                    if (str_starts_with($period, '2026-')) {
                        $expected += $month['totals'][$code] ?? 0;
                    }
                }
            }
            $this->assertSame($expected, $disease['total']);
            $this->assertNotEmpty($disease['areas']);
            foreach ($disease['areas'] as $area => $count) {
                $this->assertContains($area, $codes);
                $this->assertGreaterThanOrEqual(10, $count);
            }
        }
    }

    public function test_officer_sees_only_their_facility_and_cannot_select_another_source(): void
    {
        $this->withoutVite();
        $officer = User::factory()->create(['role' => 'petugas', 'facility' => 'kokap-ii']);
        $this->actingAs($officer)->get('/?page=wilayah&year=2026')->assertOk()
            ->assertSee('Peta 10 penyakit terbanyak')->assertViewHas('diseaseMap', fn ($map) => array_keys($map['sources']) === ['kokap-ii']);
        $this->get('/?page=wilayah&facility=temon-ii')->assertOk()
            ->assertViewHas('diseaseMap', fn ($map) => empty($map['diseases']));
    }
}
