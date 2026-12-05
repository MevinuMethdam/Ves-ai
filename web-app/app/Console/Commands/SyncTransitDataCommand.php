<?php

namespace App\Console\Commands;

use App\Models\BusRoute;
use App\Models\BusStop;
use App\Models\UnifiedBusRoute;
use App\Models\UnifiedBusStop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use PDO;

class SyncTransitDataCommand extends Command
{
    protected $signature = 'ves:sync-transit-data {--live : Refresh ai-agents SQLite from live NSDI Layer 16 + OSM Overpass first}';

    protected $description = 'Sync Sri Lanka Unified Bus Stop & Route Database into Laravel unified_bus_stops and unified_bus_routes tables.';

    public function handle(): int
    {
        $aiAgentsDir = realpath(base_path('../ai-agents'));
        $sqlitePath = $aiAgentsDir ? $aiAgentsDir . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'sri_lanka_unified_stops.db' : null;

        if ($this->option('live') && $aiAgentsDir) {
            $pythonExe = is_file($aiAgentsDir . DIRECTORY_SEPARATOR . '.venv' . DIRECTORY_SEPARATOR . 'Scripts' . DIRECTORY_SEPARATOR . 'python.exe')
                ? $aiAgentsDir . DIRECTORY_SEPARATOR . '.venv' . DIRECTORY_SEPARATOR . 'Scripts' . DIRECTORY_SEPARATOR . 'python.exe'
                : 'python';
            $this->info('Running multi-source ingestion (NSDI + OSM Overpass + NTC)...');
            $res = Process::path($aiAgentsDir)->timeout(60)->run([$pythonExe, '-m', 'app.data.ingest_sri_lanka_transit', '--live']);
            if (! $res->successful()) {
                $this->warn('Live ingestion reported a warning; continuing with available snapshot.');
            }
        }

        if ($sqlitePath && is_file($sqlitePath)) {
            return $this->syncFromUnifiedSqlite($sqlitePath);
        }

        return $this->syncFromLocalSeedTables();
    }

    private function syncFromUnifiedSqlite(string $sqlitePath): int
    {
        $pdo = new PDO('sqlite:' . $sqlitePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stops = $pdo->query('SELECT * FROM unified_bus_stops')->fetchAll(PDO::FETCH_ASSOC);
        $routes = $pdo->query('SELECT * FROM unified_bus_routes')->fetchAll(PDO::FETCH_ASSOC);

        foreach ($stops as $s) {
            UnifiedBusStop::updateOrCreate(
                ['stop_id' => $s['stop_id']],
                [
                    'external_id' => $s['external_id'] ?? null,
                    'name_en' => $s['name_en'],
                    'name_si' => $s['name_si'] ?? null,
                    'name_ta' => $s['name_ta'] ?? null,
                    'latitude' => (float) $s['latitude'],
                    'longitude' => (float) $s['longitude'],
                    'district' => $s['district'] ?? null,
                    'province' => $s['province'] ?? null,
                    'stop_type' => $s['stop_type'] ?? 'Bus Halt',
                    'route_numbers' => $s['route_numbers'] ?? '',
                    'direction' => $s['direction'] ?? null,
                    'operator' => $s['operator'] ?? 'SLTB / Private',
                    'shelter_available' => $s['shelter_available'] === null ? null : (bool) $s['shelter_available'],
                    'bench_available' => $s['bench_available'] === null ? null : (bool) $s['bench_available'],
                    'wheelchair_accessible' => $s['wheelchair_accessible'] === null ? null : (bool) $s['wheelchair_accessible'],
                    'source' => $s['source'] ?? 'NSDI_GOV_LK',
                    'confidence' => $s['confidence'] ?? 'OFFICIAL_NSDI',
                ]
            );
        }

        foreach ($routes as $r) {
            UnifiedBusRoute::updateOrCreate(
                ['route_number' => $r['route_number']],
                [
                    'origin' => $r['origin'],
                    'destination' => $r['destination'],
                    'corridor_stops' => json_decode((string) $r['corridor_stops'], true) ?: [],
                    'normal_fare_lkr' => $r['normal_fare_lkr'] !== null ? (float) $r['normal_fare_lkr'] : null,
                    'semi_luxury_fare_lkr' => $r['semi_luxury_fare_lkr'] !== null ? (float) $r['semi_luxury_fare_lkr'] : null,
                    'luxury_fare_lkr' => $r['luxury_fare_lkr'] !== null ? (float) $r['luxury_fare_lkr'] : null,
                    'operator_type' => $r['operator_type'] ?? 'SLTB / Private',
                    'source' => $r['source'] ?? 'NTC_TRANSIT_DATA',
                ]
            );
        }

        Cache::forget('ves.all_geometries');
        Cache::forget('ves.island_bus_network');
        $this->info('Synced ' . count($stops) . ' unified bus stops and ' . count($routes) . ' unified bus routes.');
        return self::SUCCESS;
    }

    private function syncFromLocalSeedTables(): int
    {
        $routes = BusRoute::with('stops')->get();
        foreach ($routes as $r) {
            UnifiedBusRoute::updateOrCreate(
                ['route_number' => $r->route_number],
                [
                    'origin' => $r->origin,
                    'destination' => $r->destination,
                    'corridor_stops' => $r->stops->pluck('name')->values()->all(),
                    'normal_fare_lkr' => 110.0,
                    'semi_luxury_fare_lkr' => 165.0,
                    'luxury_fare_lkr' => 240.0,
                    'operator_type' => 'SLTB / Private',
                    'source' => 'NTC_TRANSIT_DATA',
                ]
            );
        }

        $stops = BusStop::with('route')->get()->unique('name')->values();
        foreach ($stops as $idx => $s) {
            UnifiedBusStop::updateOrCreate(
                ['stop_id' => sprintf('BS%05d', $idx + 1)],
                [
                    'external_id' => 'SEED:' . $s->id,
                    'name_en' => $s->name,
                    'name_si' => $s->name_si,
                    'latitude' => $s->lat,
                    'longitude' => $s->lng,
                    'stop_type' => 'Bus Halt',
                    'route_numbers' => $s->route?->route_number ?? '138',
                    'operator' => 'SLTB / Private',
                    'source' => 'NTC_TRANSIT_DATA',
                    'confidence' => 'OFFICIAL_NSDI',
                ]
            );
        }

        $this->info('Synced from local seeded tables: ' . $stops->count() . ' stops, ' . $routes->count() . ' routes.');
        return self::SUCCESS;
    }
}
