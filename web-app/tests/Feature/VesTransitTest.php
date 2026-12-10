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
            ->assertDontSee('drawer-pane-scan')
            ->assertDontSee('data-drawer-tab="scan"', false)
            ->assertSee('lb-quick-full-btn')
            ->assertSee('ves-voice-rescue-btn')
            ->assertSee('/api/transit/all-geometries')
            ->assertSee('AbortController');

        $controlRoom = $this->withSession(['control_room_authenticated' => true])
            ->get('/control-room');
        $controlRoom->assertStatus(200)
            ->assertSee('Live SLTB Passenger Safety &amp; Incident Feed', false)
            ->assertSee('Reset to 100% Live Empty Mode')
            ->assertSee('Live Crowd Verified');
    }

    public function test_telemetry_and_control_room_summary_endpoints(): void
    {
        Http::fake([
            '127.0.0.1:8001/*' => Http::response(['status' => 'healthy'], 200),
        ]);

        $telemetry = $this->getJson('/api/transit/telemetry');
        $telemetry->assertStatus(200)
            ->assertJsonCount(8, 'routes')
            ->assertJsonCount(0, 'active_buses')
            ->assertJsonStructure(['agent_online', 'routes', 'active_buses', 'recent_reports']);

        $summary = $this->getJson('/api/control-room/summary');
        $summary->assertStatus(200)
            ->assertJsonCount(8, 'route_summaries')
            ->assertJsonPath('timekeeper_kpis.total_logs_today', 0)
            ->assertJsonStructure(['kpis' => ['live_verified_buses', 'baseline_buses'], 'route_summaries', 'crowd_heat_alerts', 'shortage_warnings', 'recent_reports', 'timekeeper_kpis', 'timekeeper_logs']);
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

    public function test_sltb_passenger_safety_incident_submission_validation_and_control_room_sync(): void
    {
        $commuter = $this->get('/commuter');
        $commuter->assertStatus(200)
            ->assertSee('Passenger Safety &amp; SLTB Incident Report', false)
            ->assertSee('ves-sltb-report-scope')
            ->assertSee('ves_anon_device_uuid')
            ->assertSee('Harassment / Misconduct by Conductor')
            ->assertSee('Dangerous Bus Racing Against Another Bus')
            ->assertSee('incident-camera-input')
            ->assertSee('incident-upload-input')
            ->assertSee('Submit Incident Report to SLTB');

        $controlRoom = $this->withSession(['control_room_authenticated' => true])
            ->get('/control-room');
        $controlRoom->assertStatus(200)
            ->assertSee('Live SLTB Passenger Safety &amp; Incident Feed', false)
            ->assertSee('cr-sltb-incident-feed');

        $deviceHash = hash('sha256', 'ves-test-device-hash-001');
        $hwHash = hash('sha256', 'ves-hw-fingerprint-001');

        // 1. Mandatory Bus Registration Plate & Incident Type validation
        $missingPlate = $this->postJson('/api/transit/sltb-incident', [
            'incident_types' => ['Harassment / Misconduct by Conductor'],
            'anonymous_device_hash' => $deviceHash,
        ]);
        $missingPlate->assertStatus(422)->assertJsonValidationErrors(['bus_plate']);

        $missingType = $this->postJson('/api/transit/sltb-incident', [
            'bus_plate' => 'WP NB-1988',
            'incident_types' => [],
            'anonymous_device_hash' => $deviceHash,
        ]);
        $missingType->assertStatus(422)->assertJsonValidationErrors(['incident_types']);

        // 2. Valid multi-select incident submission with evidence photo & zero PII
        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
        $submit = $this->postJson('/api/transit/sltb-incident', [
            'bus_plate' => 'wp nb-1988',
            'route_number' => '138',
            'incident_types' => [
                'Harassment / Misconduct by Conductor',
                'Reckless High-Speed Driving / Unsafe Over-Speeding',
                'Dangerous Bus Racing Against Another Bus',
            ],
            'severity' => 'emergency',
            'incident_location' => 'Maharagama Clock Tower Halt',
            'description' => 'Conductor abused passengers while racing another bus near Maharagama.',
            'photo_evidence' => $tinyPng,
            'privacy_shield_applied' => true,
            'privacy_masked_faces' => 2,
            'anonymous_device_hash' => $deviceHash,
            'hardware_fingerprint_hash' => $hwHash,
            'latitude' => 6.8473,
            'longitude' => 79.9265,
        ]);

        $submit->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('incident.bus_plate', 'WP NB-1988')
            ->assertJsonPath('incident.status', 'NEW_INCIDENT')
            ->assertJsonPath('incident.has_photo_evidence', true)
            ->assertJsonPath('incident.privacy_masked_faces', 2)
            ->assertJsonCount(3, 'incident.incident_types');

        $incidentId = $submit->json('incident.id');
        $this->assertDatabaseHas('sltb_incident_reports', [
            'id' => $incidentId,
            'bus_plate' => 'WP NB-1988',
            'anonymous_device_hash' => $deviceHash,
            'status' => 'NEW_INCIDENT',
        ]);

        // 3. Duplicate spam protection blocks identical incident from same device hash within 60s
        $dup = $this->postJson('/api/transit/sltb-incident', [
            'bus_plate' => 'WP NB-1988',
            'incident_types' => ['Harassment / Misconduct by Conductor'],
            'anonymous_device_hash' => $deviceHash,
        ]);
        $dup->assertStatus(429)->assertJsonPath('status', 'rate_limited');

        // 4. Instant reflection in SLTB Control Room summary & officer status update
        $summary = $this->getJson('/api/control-room/summary');
        $summary->assertStatus(200)
            ->assertJsonPath('kpis.sltb_new_incidents', 1)
            ->assertJsonPath('sltb_incidents.0.bus_plate', 'WP NB-1988')
            ->assertJsonPath('sltb_incidents.0.status', 'NEW_INCIDENT')
            ->assertJsonPath('sltb_incidents.0.anonymous_hash_short', substr($deviceHash, 0, 8) . '...')
            ->assertJsonCount(3, 'sltb_incidents.0.incident_types');

        $statusUpdate = $this->postJson("/api/control-room/sltb-incidents/{$incidentId}/status", [
            'status' => 'UNDER_REVIEW',
        ]);
        $statusUpdate->assertStatus(200)->assertJsonPath('incident.status', 'UNDER_REVIEW');
    }

    public function test_zero_dummy_data_left_behind_one_tap_voice_rescue_and_community_points(): void
    {
        Http::fake([
            '127.0.0.1:8001/*' => Http::response([], 503),
        ]);

        // 1. Zero Dummy Data: Seeder leaves commuter_reports, sltb_incident_reports, and unserved_passenger_demands empty
        $this->assertDatabaseCount('commuter_reports', 0);
        $this->assertDatabaseCount('unserved_passenger_demands', 0);
        $this->assertDatabaseCount('sltb_incident_reports', 0);

        $anonHash = hash('sha256', 'ves-waze-device-001');

        // 2. 1-Tap Left-Behind submission with zero bus plate required + automatic real-time date/time + +15 points
        $lbResp = $this->postJson('/api/flow-balance/left-behind-reports', [
            'route_number' => '138',
            'stop_name' => 'Pannipitiya',
            'direction' => 'Colombo',
            'event_type' => 'BUS_FULL',
            'crowd_situation' => 'Multiple Buses Passed Full',
            'left_behind_range' => '6-15',
            'language' => 'en',
            'anonymous_device_hash' => $anonHash,
            'reporter_source' => 'one_tap_left_behind',
        ]);

        $lbResp->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('bus_plate', 'Not Required / N/A')
            ->assertJsonPath('crowd_situation', 'Multiple Buses Passed Full')
            ->assertJsonPath('left_behind_range', '6-15')
            ->assertJsonPath('community_points.awarded', 15)
            ->assertJsonPath('community_points.total', 15)
            ->assertJsonStructure(['reported_date', 'reported_time', 'community_points' => ['message']]);

        // 3. Voice Co-Pilot "I Need Help / Bus Is Full" automatically dispatches SLTB surge alert + accumulates +15 pts (= 30 total)
        $voiceResp = $this->postJson('/api/advisor/query', [
            'route_number' => '138',
            'origin' => 'Pannipitiya',
            'destination' => 'Pettah',
            'query' => '138 බස් දෙකක්ම පිරිලා ගියා, අපි 10ක් විතර පන්නිපිටියේ ඉන්නවා',
            'language' => 'si-LK',
            'anonymous_device_hash' => $anonHash,
            'force_rescue' => true,
        ]);

        $voiceResp->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('is_rescue_alert', true)
            ->assertJsonPath('community_points.awarded', 15)
            ->assertJsonPath('community_points.total', 30);

        $this->assertDatabaseCount('unserved_passenger_demands', 2);

        // 4. Stop intelligence returns real DB backlog (>0) and Control Room unified 8-column feed reflects both immediately
        $stopIntel = $this->getJson('/api/flow-balance/stop-intelligence?route_number=138&stop_name=Pannipitiya&direction=Colombo');
        $stopIntel->assertStatus(200)
            ->assertJsonPath('trust.total_reports', 2);

        $summary = $this->getJson('/api/control-room/summary');
        $summary->assertStatus(200)
            ->assertJsonCount(2, 'sltb_unified_feed')
            ->assertJsonPath('sltb_unified_feed.0.bus_plate', 'Not Required / N/A')
            ->assertJsonPath('sltb_unified_feed.0.community_points_total', 30)
            ->assertJsonStructure([
                'sltb_unified_feed' => [
                    '*' => ['report_type', 'date', 'time', 'route_and_location', 'bus_plate', 'details_summary', 'anonymous_hash_short', 'community_points_awarded', 'status'],
                ],
            ]);
    }

    public function test_timekeeper_logbook_zero_dummy_data_sync_to_commuter_and_control_room(): void
    {
        // 1. Strict Zero Dummy Data: active_buses and timekeeper_logs start empty
        $this->assertDatabaseCount('active_buses', 0);
        $this->assertDatabaseCount('timekeeper_logs', 0);

        $standPortal = $this->withSession(['control_room_authenticated' => true])
            ->get('/stand-portal');
        $standPortal->assertStatus(200)
            ->assertSee('Log Bus Departure / Crowd Load')
            ->assertSee('Pettah Central Bus Stand')
            ->assertDontSee('Updated 2 days ago');

        $controlRoomTk = $this->withSession(['control_room_authenticated' => true])
            ->get('/control-room/timekeeper-logs');
        $controlRoomTk->assertStatus(200)
            ->assertSee('Timekeeper Stand Logs')
            ->assertSee('Official Timekeeper Stand Logbook Table');

        // 2. Submit real-world Sri Lankan Timekeeper logbook entry
        $resp = $this->postJson('/api/stand-portal/logs', [
            'bus_stand_name' => 'Pettah Central Bus Stand',
            'officer_badge_id' => 'TK-PET-04 • K. Perera',
            'log_event_type' => 'Stand Departure',
            'route_number' => '138',
            'corridor_direction' => '138 — Pettah → Homagama',
            'bus_plate' => 'WP NB-7741',
            'operator_sector' => 'SLTB Bus',
            'turn_number' => 'Turn #04',
            'waybill_serial' => 'WB-2026-884',
            'driver_info' => 'N. Silva (DL-4418)',
            'conductor_info' => 'R. Bandara (CN-219)',
            'scheduled_time' => now()->subMinutes(8)->format('H:i'),
            'crowd_level' => 'high',
            'headway_remarks' => '12 min gap from previous 138',
        ]);

        $resp->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('log.bus_plate', 'WP-NB-7741')
            ->assertJsonPath('log.operator_sector', 'SLTB Bus')
            ->assertJsonPath('log.turn_number', 'Turn #04')
            ->assertJsonPath('log.waybill_serial', 'WB-2026-884')
            ->assertJsonPath('bus.data_source', 'TIMEKEEPER_VERIFIED');

        $this->assertDatabaseCount('timekeeper_logs', 1);
        $this->assertDatabaseCount('active_buses', 1);

        // 3. Instant reflection on Commuter /api/buses (Active Tracked Buses) with TIMEKEEPER_VERIFIED source
        $busesApi = $this->getJson('/api/buses?route=all');
        $busesApi->assertStatus(200)
            ->assertJsonCount(1, 'buses')
            ->assertJsonPath('buses.0.bus_code', 'WP-NB-7741')
            ->assertJsonPath('buses.0.source', 'TIMEKEEPER_VERIFIED')
            ->assertJsonStructure(['buses' => [['bus_code', 'route_number', 'latitude', 'longitude', 'eta_minutes', 'crowd_level', 'source']]]);

        // 4. Instant reflection in SLTB Control Room summary & Timekeeper KPIs
        $summary = $this->getJson('/api/control-room/summary');
        $summary->assertStatus(200)
            ->assertJsonPath('timekeeper_kpis.total_logs_today', 1)
            ->assertJsonPath('timekeeper_kpis.sltb_departures', 1)
            ->assertJsonPath('timekeeper_kpis.private_departures', 0)
            ->assertJsonCount(1, 'timekeeper_logs')
            ->assertJsonPath('timekeeper_logs.0.bus_plate', 'WP-NB-7741')
            ->assertJsonPath('timekeeper_logs.0.officer_badge_id', 'TK-PET-04 • K. Perera');
    }
}