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
            ->assertSee('Ves')
            ->assertSee('report-bus-plate')
            ->assertSee('reset-empty-btn')
            ->assertSee('gps-walk-btn')
            ->assertSee('gmaps-top-banner')
            ->assertSee('gmaps-bottom-sheet')
            ->assertSee('recenter-nav-btn')
            ->assertSee('maplibregl.Map')
            ->assertSee('ves-3d-buildings')
            ->assertSee('ves-walk-core')
            ->assertSee('toggle-3d-btn')
            ->assertSee('privacy-shield-canvas')
            ->assertSee('/api/transit/all-geometries')
            ->assertSee('AbortController');

        $controlRoom = $this->get('/control-room');
        $controlRoom->assertStatus(200)
            ->assertSee('Island-Wide Fleet Overview Map')
            ->assertSee('Reset to 100% Live Empty Mode')
            ->assertSee('Live Crowd Verified')
            ->assertSee('Queue Debt Simulator')
            ->assertSee('Before vs. Simulated After Impact')
            ->assertSee('Predictive Crowd Intelligence');
    }

    public function test_telemetry_and_control_room_summary_endpoints(): void
    {
        Http::fake([
            '127.0.0.1:8001/*' => Http::response(['status' => 'healthy'], 200),
        ]);

        $telemetry = $this->getJson('/api/transit/telemetry');
        $telemetry->assertStatus(200)
            ->assertJsonCount(8, 'routes')
            ->assertJsonPath('active_buses.0.data_source', 'BASELINE_SCHEDULE')
            ->assertJsonStructure(['agent_online', 'routes', 'active_buses', 'recent_reports']);

        $summary = $this->getJson('/api/control-room/summary');
        $summary->assertStatus(200)
            ->assertJsonCount(8, 'route_summaries')
            ->assertJsonStructure(['kpis' => ['live_verified_buses', 'baseline_buses'], 'route_summaries', 'crowd_heat_alerts', 'shortage_warnings', 'recent_reports']);
    }

    public function test_live_empty_mode_exact_plate_matching_and_baseline_restore(): void
    {
        Http::fake([
            '127.0.0.1:8001/*' => Http::response([], 503),
        ]);

        // 1. Reset to 100% Live Empty Mode
        $resetResp = $this->postJson('/api/transit/fleet/reset-empty');
        $resetResp->assertStatus(200)
            ->assertJsonPath('mode', 'LIVE_EMPTY_MODE')
            ->assertJsonPath('active_buses_count', 0);

        // 2. Submit direct bus plate sighting -> creates LIVE_CROWD_VERIFIED bus on empty map
        $reportResp = $this->postJson('/api/transit/report', [
            'text' => '138 bus ekak Maharagama pass kara Pettah paththata',
            'bus_plate' => 'WP NB-1988',
            'crowd_override' => 'overcrowded',
            'modality' => 'text',
        ]);

        $reportResp->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('bus.bus_code', 'WP-NB-1988')
            ->assertJsonPath('bus.data_source', 'LIVE_CROWD_VERIFIED')
            ->assertJsonPath('bus.crowd_level', 'overcrowded');

        // 3. Submit update for same plate (with space formatting) -> updates exact same bus instead of duplicating
        $updateResp = $this->postJson('/api/transit/report', [
            'text' => '138 bus Nugegoda pass kara Pettah paththata',
            'bus_plate' => 'wp nb 1988',
            'crowd_override' => 'low',
        ]);
        $updateResp->assertStatus(200)
            ->assertJsonPath('bus.bus_code', 'WP-NB-1988')
            ->assertJsonPath('bus.nearest_landmark', 'Nugegoda')
            ->assertJsonPath('bus.crowd_level', 'low');

        $this->assertDatabaseCount('active_buses', 1);

        // 4. Restore baseline fleet
        $restoreResp = $this->postJson('/api/transit/fleet/restore-baseline');
        $restoreResp->assertStatus(200)
            ->assertJsonPath('mode', 'BASELINE_RESTORED');
        $this->assertGreaterThan(5, $restoreResp->json('active_buses_count'));
    }

    public function test_bus_halts_and_walk_route_fallback_endpoints(): void
    {
        Http::fake([
            '127.0.0.1:8001/*' => Http::response([], 503),
        ]);

        $halts = $this->getJson('/api/transit/bus-halts?lat=6.8726&lng=79.8886&radius=2500');
        $halts->assertStatus(200)
            ->assertJsonStructure(['source', 'halts']);

        $nearby = $this->getJson('/api/transit/nearby-transit?lat=6.8726&lng=79.8886&radius=3000');
        $nearby->assertStatus(200)
            ->assertJsonStructure(['source', 'halts', 'routes']);

        $nearbyHalts = $this->getJson('/api/transit/nearby-halts?lat=6.8726&lng=79.8886&radius=2500');
        $nearbyHalts->assertStatus(200)
            ->assertJsonStructure(['source', 'halts', 'routes']);

        $snapWalk = $this->getJson('/api/transit/snap-walk-point?lat=6.7951&lng=79.8885');
        $snapWalk->assertStatus(200)
            ->assertJsonStructure(['lat', 'lng', 'name', 'source']);

        $island = $this->getJson('/api/transit/island-bus-network');
        $island->assertStatus(200)
            ->assertJsonStructure(['source', 'route_count', 'routes']);

        $walk = $this->getJson('/api/transit/walk-route?from_lat=6.8705&from_lng=79.8895&to_lat=6.8726&to_lng=79.8886');
        $walk->assertStatus(200)
            ->assertJsonStructure(['osrm_source', 'distance_m', 'duration_minutes', 'polyline', 'steps']);
    }

    public function test_ves_sync_transit_data_populates_unified_tables_and_serves_nearby_halts(): void
    {
        $this->artisan('ves:sync-transit-data')
            ->assertExitCode(0);

        $this->assertDatabaseCount('unified_bus_routes', 440);
        $this->assertGreaterThan(100, \App\Models\UnifiedBusStop::count());

        Http::fake([
            '127.0.0.1:8001/*' => Http::response([], 503),
        ]);

        $halts = $this->getJson('/api/transit/nearby-halts?lat=6.7972&lng=79.8886&radius=2500');
        $halts->assertStatus(200)
            ->assertJsonPath('source', 'unified_sri_lanka_db');
        $this->assertGreaterThan(0, count($halts->json('halts')));
        $this->assertArrayHasKey('stop_id', $halts->json('halts.0'));
    }

    public function test_all_geometries_batched_endpoint_and_local_cache_hits(): void
    {
        Http::fake([
            '127.0.0.1:8001/api/v1/routes/*/geometry' => Http::response([
                'route_number' => '138',
                'name' => 'Pettah - Homagama',
                'color_hex' => '#2563EB',
                'avg_speed_kmh' => 30.0,
                'osrm_source' => 'osrm_mock',
                'stops' => [
                    ['name' => 'Pettah', 'name_si' => 'පිටකොටුව', 'lat' => 6.9355, 'lng' => 79.85],
                    ['name' => 'Homagama', 'name_si' => 'හෝමාගම', 'lat' => 6.844, 'lng' => 80.0024],
                ],
                'polyline' => [[6.9355, 79.85], [6.844, 80.0024]],
            ], 200),
            '127.0.0.1:8001/api/v1/island-bus-network' => Http::response([
                'source' => 'overpass_mock',
                'route_count' => 1,
                'routes' => [[
                    'id' => 'osm-138',
                    'route_number' => '138',
                    'polylines' => [[[6.9355, 79.85], [6.844, 80.0024]]],
                ]],
            ], 200),
            '127.0.0.1:8001/*' => Http::response([], 503),
        ]);

        $batch1 = $this->getJson('/api/transit/all-geometries');
        $batch1->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('count', 8)
            ->assertJsonStructure(['status', 'count', 'routes' => ['138' => ['polyline', 'stops']], 'island_network' => ['routes']]);

        // Initial uncached batch triggers 8 route calls + 1 island network call = 9 HTTP calls
        Http::assertSentCount(9);

        // Repeat batched, single-route, and island network calls -> 100% cache hit (still 9 total sent)
        $batch2 = $this->getJson('/api/transit/all-geometries');
        $batch2->assertStatus(200)->assertJsonPath('count', 8);
        $this->getJson('/api/transit/routes/138/geometry')->assertStatus(200);
        $this->getJson('/api/transit/island-bus-network')->assertStatus(200);
        Http::assertSentCount(9);

        // Nearby transit cache test: first call hits FastAPI once, second hits cache
        $this->getJson('/api/transit/nearby-transit?lat=6.8726&lng=79.8886&radius=3000')->assertStatus(200);
        Http::assertSentCount(10);
        $this->getJson('/api/transit/nearby-transit?lat=6.8726&lng=79.8886&radius=3000')->assertStatus(200);
        Http::assertSentCount(10);
    }

    public function test_flow_balance_lk_engines_and_human_in_the_loop_dispatch(): void
    {
        Http::fake([
            '127.0.0.1:8001/*' => Http::response([], 503),
        ]);

        // 1. Left-Behind Intelligence Engine (Sinhala text extraction + 10m deduplication)
        $lb1 = $this->postJson('/api/transit/left-behind', [
            'text' => 'මහරගමට යන 138 බස් එකක් දැන් ගියා. ඒක පිරිලා. අපි 8 දෙනෙක් තාම මෙතන ඉන්නවා',
            'stop' => 'Pannipitiya',
            'reporter_source' => 'voice_si',
        ]);
        $lb1->assertStatus(200)
            ->assertJsonPath('route', '138')
            ->assertJsonPath('stop', 'Pannipitiya')
            ->assertJsonPath('direction', 'Colombo')
            ->assertJsonPath('event', 'BUS_FULL')
            ->assertJsonPath('left_behind_range', '4-10')
            ->assertJsonPath('language', 'si')
            ->assertJsonPath('verification', 'pending');

        $lb2 = $this->postJson('/api/transit/left-behind', [
            'route' => '138',
            'stop' => 'Pannipitiya',
            'direction' => 'Colombo',
            'event' => 'BUS_SKIPPED',
            'left_behind_range' => '10+',
            'reporter_source' => 'commuter_tap',
        ]);
        $lb2->assertStatus(200)
            ->assertJsonPath('event', 'BUS_SKIPPED')
            ->assertJsonPath('verification', 'verified');

        $this->assertDatabaseCount('unserved_passenger_demands', 2);

        // 2. Exact Queue Debt Formula Q_{t+1} = max(0, Q_t + A_t - B_t)
        $qd = $this->postJson('/api/transit/queue-debt', ['Q_t' => 20, 'A_t' => 15, 'B_t' => 8]);
        $qd->assertStatus(200)
            ->assertJsonPath('Q_t_next', 27)
            ->assertJsonPath('is_illustrative_simulation', true);

        // 3. Capacity Exchange + Crowd Predictions + Trust Summary
        $this->getJson('/api/transit/capacity-exchange')
            ->assertStatus(200)
            ->assertJsonStructure(['segments', 'overlay_layers' => ['passenger_queue_heatmap', 'bus_occupancy', 'left_behind_zones', 'capacity_deficit_zones', 'bus_bunching_zones', 'predicted_demand_zones'], 'fleet_context']);

        $this->getJson('/api/transit/crowd-predictions?route_number=138&weather=rain')
            ->assertStatus(200)
            ->assertJsonPath('weather_multiplier', 1.28)
            ->assertJsonCount(19, 'hourly_curve');

        $this->getJson('/api/transit/trust-summary?route=138&stop=Pannipitiya')
            ->assertStatus(200)
            ->assertJsonPath('total_reports', 2)
            ->assertJsonPath('independent_reports', 2);

        // 4. Human-in-the-loop Dispatch Recommendations + 6-KPI Simulation + Approval Log
        $this->getJson('/api/control-room/dispatch-recommendations')
            ->assertStatus(200)
            ->assertJsonPath('human_in_the_loop', true)
            ->assertJsonPath('auto_dispatch_enabled', false)
            ->assertJsonPath('fleet_context.sltb_daily_fleet', 4442)
            ->assertJsonPath('fleet_context.private_daily_fleet', 15167);

        $this->postJson('/api/control-room/dispatch-simulate', ['route_number' => '138', 'reserve_buses' => 1, 'headway_hold_minutes' => 5])
            ->assertStatus(200)
            ->assertJsonCount(6, 'kpis');

        $approve = $this->postJson('/api/control-room/dispatch-approve', [
            'recommendation_id' => 'DISP-138-PAN',
            'route_number' => '138',
            'corridor' => 'Pannipitiya → Maharagama',
            'recommended_action' => 'Assign one available reserve bus',
        ]);
        $approve->assertStatus(200)->assertJsonPath('status', 'approved');
        $this->assertDatabaseCount('dispatch_decisions', 1);
    }
}
