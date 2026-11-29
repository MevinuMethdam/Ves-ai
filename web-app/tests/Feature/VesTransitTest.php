<?php

namespace Tests\Feature;

use Database\Seeders\SriLankaTransitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VesTransitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SriLankaTransitSeeder::class);
    }

    public function test_commuter_and_control_room_views_render_island_wide_routes(): void
    {
        $commuter = $this->get('/commuter');
        $commuter->assertStatus(200)
            ->assertSee('Ves AI')
            ->assertSee('All Island Routes')
            ->assertSee('Privacy Shield Active: Faces &amp; Plate Masked', false)
            ->assertSee('Route 138')
            ->assertSee('Route 01')
            ->assertSee('Route 87')
            ->assertSee('Route 99');

        $controlRoom = $this->get('/control-room');
        $controlRoom->assertStatus(200)
            ->assertSee('Island-Wide Fleet Overview Map')
            ->assertSee('Bus Shortage');
    }

    public function test_telemetry_and_control_room_summary_endpoints(): void
    {
        Http::fake([
            '127.0.0.1:8001/*' => Http::response(['status' => 'healthy'], 200),
        ]);

        $telemetry = $this->getJson('/api/transit/telemetry');
        $telemetry->assertStatus(200)
            ->assertJsonCount(8, 'routes')
            ->assertJsonStructure(['agent_online', 'routes', 'active_buses', 'recent_reports']);

        $summary = $this->getJson('/api/control-room/summary');
        $summary->assertStatus(200)
            ->assertJsonCount(8, 'route_summaries')
            ->assertJsonStructure(['kpis', 'route_summaries', 'crowd_heat_alerts', 'shortage_warnings', 'recent_reports']);
    }

    public function test_report_with_base64_privacy_shield_and_advice_fallback(): void
    {
        Http::fake([
            '127.0.0.1:8001/*' => Http::response([], 503),
        ]);

        $reportResp = $this->postJson('/api/transit/report', [
            'text' => '01 bus ekak dan Kegalle pass kara Kandy paththata, godak senaga',
            'image_base64' => 'data:image/jpeg;base64,' . base64_encode('masked-jpeg-bytes'),
            'modality' => 'camera_scan',
            'privacy_shield_applied' => true,
            'privacy_mask_count' => 2,
        ]);

        $reportResp->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('report.privacy_shield_applied', true)
            ->assertJsonPath('ai_result.extraction.route_number', '01')
            ->assertJsonPath('ai_result.extraction.nearest_landmark', 'Kegalle');

        $adviceResp = $this->postJson('/api/transit/advice', [
            'route_number' => '138',
            'origin_stop' => 'Nugegoda',
            'destination_stop' => 'Pettah',
        ]);

        $adviceResp->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('route_number', '138');
    }
}
