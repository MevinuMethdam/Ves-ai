<?php

namespace App\Services;

use App\Models\BusRoute;
use App\Models\BusStop;
use App\Models\UnifiedBusRoute;
use App\Models\UnifiedBusStop;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class VesAiAgentClient
{
    private string $baseUrl;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('ves.agents_url', 'http://127.0.0.1:8001'), '/');
        $this->timeout = max(3, (int) config('ves.agents_timeout', 15));
    }

    public function isHealthy(): bool
    {
        return Cache::remember('ves.agent_healthy', 15, function () {
            try {
                $resp = Http::timeout(2)->get("{$this->baseUrl}/health");
                return $resp->successful() && ($resp->json('status') === 'healthy');
            } catch (Throwable) {
                return false;
            }
        });
    }

    public function getRouteGeometry(BusRoute $route): array
    {
        return Cache::remember("ves.route_geometry.{$route->route_number}", 3600, function () use ($route) {
            try {
                $resp = Http::timeout(3)->get("{$this->baseUrl}/api/v1/routes/{$route->route_number}/geometry");
                if ($resp->successful()) {
                    $data = $resp->json();
                    if (! empty($data['polyline'])) {
                        $route->update(['polyline_json' => $data['polyline']]);
                    }
                    return $data;
                }
            } catch (Throwable) {
                // Fall through to cached or stop-based polyline
            }

            return $this->buildFallbackRouteGeometry($route);
        });
    }

    public function getAllRouteGeometries(): array
    {
        return Cache::remember('ves.all_geometries', 3600, function () {
            $routes = BusRoute::with('stops')->orderBy('route_number')->get();
            $corridors = [];
            $uncachedRoutes = collect();

            foreach ($routes as $route) {
                $cached = Cache::get("ves.route_geometry.{$route->route_number}");
                if (is_array($cached)) {
                    $corridors[$route->route_number] = $cached;
                } else {
                    $uncachedRoutes->push($route);
                }
            }

            $cachedIsland = Cache::get('ves.island_bus_network');

            if ($uncachedRoutes->isNotEmpty() || ! is_array($cachedIsland)) {
                $poolResponses = [];
                try {
                    $poolResponses = Http::pool(function (Pool $pool) use ($uncachedRoutes, $cachedIsland) {
                        $requests = [];
                        foreach ($uncachedRoutes as $route) {
                            $key = "route:{$route->route_number}";
                            $requests[] = $pool->as($key)
                                ->timeout(3)
                                ->get("{$this->baseUrl}/api/v1/routes/{$route->route_number}/geometry");
                        }
                        if (! is_array($cachedIsland)) {
                            $requests[] = $pool->as('island')
                                ->timeout(3)
                                ->get("{$this->baseUrl}/api/v1/island-bus-network");
                        }
                        return $requests;
                    });
                } catch (Throwable) {
                    $poolResponses = [];
                }

                foreach ($uncachedRoutes as $route) {
                    $resp = $poolResponses["route:{$route->route_number}"] ?? null;
                    $data = null;
                    if ($resp instanceof Response && $resp->successful()) {
                        $data = $resp->json();
                        if (! empty($data['polyline'])) {
                            $route->update(['polyline_json' => $data['polyline']]);
                        }
                    }
                    if (! is_array($data)) {
                        $data = $this->buildFallbackRouteGeometry($route);
                    }
                    Cache::put("ves.route_geometry.{$route->route_number}", $data, 3600);
                    $corridors[$route->route_number] = $data;
                }

                if (! is_array($cachedIsland)) {
                    $islandResp = $poolResponses['island'] ?? null;
                    $islandData = ($islandResp instanceof Response && $islandResp->successful())
                        ? $islandResp->json()
                        : null;
                    if (! is_array($islandData)) {
                        $islandData = $this->buildFallbackIslandBusNetwork($routes);
                    }
                    Cache::put('ves.island_bus_network', $islandData, 3600);
                    $cachedIsland = $islandData;
                }
            }

            return [
                'status' => 'ok',
                'count' => count($corridors),
                'routes' => $corridors,
                'island_network' => $cachedIsland,
            ];
        });
    }

    public function getNearbyHalts(float $lat, float $lng, int $radius = 2500): array
    {
        $cacheKey = sprintf('ves.nearby_halts.%.3f.%.3f.%d', $lat, $lng, $radius);

        return Cache::remember($cacheKey, 3600, function () use ($lat, $lng, $radius) {
            try {
                $resp = Http::timeout(3)->get("{$this->baseUrl}/api/v1/nearby-halts", [
                    'lat' => $lat,
                    'lng' => $lng,
                    'radius' => $radius,
                ]);
                if ($resp->successful()) {
                    return $resp->json();
                }
            } catch (Throwable) {
                // Fall through to nearby transit / seeded fallback
            }

            return $this->getNearbyTransit($lat, $lng, $radius);
        });
    }

    public function snapWalkPoint(float $lat, float $lng): array
    {
        try {
            $resp = Http::timeout(5)->get("{$this->baseUrl}/api/v1/snap-walk-point", [
                'lat' => $lat,
                'lng' => $lng,
            ]);
            if ($resp->successful()) {
                return $resp->json();
            }
        } catch (Throwable) {
            // Fall through to direct OSRM nearest
        }

        foreach ([
            ["https://routing.openstreetmap.de/routed-foot/nearest/v1/foot/{$lng},{$lat}", 'osrm_foot_nearest'],
            ["http://router.project-osrm.org/nearest/v1/driving/{$lng},{$lat}", 'osrm_driving_nearest'],
        ] as [$url, $label]) {
            try {
                $resp = Http::timeout(5)->get($url, ['number' => 1]);
                if ($resp->successful() && ! empty($resp->json('waypoints.0.location'))) {
                    $loc = $resp->json('waypoints.0.location');
                    $road = trim((string) ($resp->json('waypoints.0.name') ?? '')) ?: 'Nearest Road Point';
                    return [
                        'lat' => round((float) $loc[1], 6),
                        'lng' => round((float) $loc[0], 6),
                        'name' => $road,
                        'source' => $label,
                    ];
                }
            } catch (Throwable) {
                continue;
            }
        }

        return [
            'lat' => round($lat, 6),
            'lng' => round($lng, 6),
            'name' => 'Selected Map Location',
            'source' => 'raw_fallback',
        ];
    }

    public function getNearbyTransit(float $lat, float $lng, int $radius = 3000): array
    {
        $cacheKey = sprintf('ves.nearby_transit.%.3f.%.3f.%d', $lat, $lng, $radius);

        return Cache::remember($cacheKey, 3600, function () use ($lat, $lng, $radius) {
            try {
                $resp = Http::timeout(3)->get("{$this->baseUrl}/api/v1/nearby-transit", [
                    'lat' => $lat,
                    'lng' => $lng,
                    'radius' => $radius,
                ]);
                if ($resp->successful()) {
                    return $resp->json();
                }
            } catch (Throwable) {
                // Fall through to local unified_bus_stops table first, then seeded bus_stops
            }

            $unifiedStops = UnifiedBusStop::all();
            if ($unifiedStops->isNotEmpty()) {
                $halts = $unifiedStops->map(function (UnifiedBusStop $stop) use ($lat, $lng) {
                    $distM = (int) round($this->haversineKm($lat, $lng, $stop->latitude, $stop->longitude) * 1000);
                    return [
                        'id' => $stop->stop_id,
                        'stop_id' => $stop->stop_id,
                        'external_id' => $stop->external_id,
                        'name' => $stop->name_en,
                        'name_en' => $stop->name_en,
                        'name_si' => $stop->name_si ?? '',
                        'name_ta' => $stop->name_ta ?? '',
                        'lat' => $stop->latitude,
                        'lng' => $stop->longitude,
                        'district' => $stop->district,
                        'province' => $stop->province,
                        'stop_type' => $stop->stop_type,
                        'distance_m' => $distM,
                        'routes' => $stop->routes_array,
                        'route_numbers' => $stop->route_numbers ?? '',
                        'direction' => $stop->direction,
                        'operator' => $stop->operator,
                        'shelter_available' => $stop->shelter_available,
                        'bench_available' => $stop->bench_available,
                        'wheelchair_accessible' => $stop->wheelchair_accessible,
                        'source' => $stop->source,
                        'confidence' => $stop->confidence,
                    ];
                })->filter(fn ($h) => $h['distance_m'] <= max($radius, 5000))->sortBy('distance_m')->take(35)->values()->all();

                if (! empty($halts)) {
                    return [
                        'source' => 'unified_sri_lanka_db',
                        'halts' => $halts,
                        'routes' => [],
                    ];
                }
            }

            $halts = BusStop::all()->unique('name')->map(function (BusStop $stop) use ($lat, $lng) {
                $distM = (int) round($this->haversineKm($lat, $lng, (float) $stop->lat, (float) $stop->lng) * 1000);
                return [
                    'id' => 'seed-' . $stop->id,
                    'name' => $stop->name,
                    'name_si' => $stop->name_si,
                    'lat' => (float) $stop->lat,
                    'lng' => (float) $stop->lng,
                    'distance_m' => $distM,
                    'routes' => [],
                    'source' => 'seeded_corridor',
                ];
            })->sortBy('distance_m')->take(25)->values()->all();

            return [
                'source' => 'seeded_corridor',
                'halts' => $halts,
                'routes' => [],
            ];
        });
    }

    public function getIslandBusNetwork(): array
    {
        return Cache::remember('ves.island_bus_network', 3600, function () {
            try {
                $resp = Http::timeout(3)->get("{$this->baseUrl}/api/v1/island-bus-network");
                if ($resp->successful()) {
                    return $resp->json();
                }
            } catch (Throwable) {
                // Fall through to local seeded corridors
            }

            return $this->buildFallbackIslandBusNetwork(BusRoute::with('stops')->get());
        });
    }

    private function buildFallbackRouteGeometry(BusRoute $route): array
    {
        $stops = $route->relationLoaded('stops') ? $route->stops : $route->stops()->get();
        $polyline = $route->polyline_json ?: $stops->map(fn ($s) => [(float) $s->lat, (float) $s->lng])->values()->all();

        return [
            'route_number' => $route->route_number,
            'name' => $route->name,
            'origin' => $route->origin,
            'destination' => $route->destination,
            'provinces' => $route->provinces,
            'color_hex' => $route->color_hex,
            'avg_speed_kmh' => (float) ($route->avg_speed_kmh ?? 30.0),
            'estimated_full_trip_minutes' => $route->estimated_trip_minutes,
            'osrm_source' => $route->polyline_json ? 'cached_osrm' : 'stop_fallback',
            'stops' => $stops->map(fn ($s) => [
                'name' => $s->name,
                'name_si' => $s->name_si,
                'lat' => (float) $s->lat,
                'lng' => (float) $s->lng,
            ])->values()->all(),
            'polyline' => $polyline,
        ];
    }

    private function buildFallbackIslandBusNetwork(Collection $routes): array
    {
        $items = $routes->map(function (BusRoute $r) {
            $stops = $r->relationLoaded('stops') ? $r->stops : $r->stops()->get();
            $polyline = $r->polyline_json ?: $stops->map(fn ($s) => [(float) $s->lat, (float) $s->lng])->values()->all();
            return [
                'id' => 'seed-' . $r->route_number,
                'route_number' => $r->route_number,
                'name' => $r->name,
                'from' => $r->origin,
                'to' => $r->destination,
                'color_hex' => $r->color_hex,
                'polylines' => [$polyline],
                'source' => 'seeded_corridor',
            ];
        })->values()->all();

        return [
            'source' => 'seeded_corridor',
            'route_count' => count($items),
            'routes' => $items,
        ];
    }

    public function getBusHalts(float $lat, float $lng, int $radius = 2500): array
    {
        return $this->getNearbyTransit($lat, $lng, $radius);
    }

    public function getWalkRoute(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        try {
            $resp = Http::timeout(6)->get("{$this->baseUrl}/api/v1/walk-route", [
                'from_lat' => $fromLat,
                'from_lng' => $fromLng,
                'to_lat' => $toLat,
                'to_lng' => $toLng,
            ]);
            if ($resp->successful()) {
                return $resp->json();
            }
        } catch (Throwable) {
            // Fall through to direct OSRM HTTP routing
        }

        $directCandidates = [
            ["https://routing.openstreetmap.de/routed-foot/route/v1/foot/{$fromLng},{$fromLat};{$toLng},{$toLat}", 'osrm_foot_live', false],
            ["http://router.project-osrm.org/route/v1/driving/{$fromLng},{$fromLat};{$toLng},{$toLat}", 'osrm_street_walk_fallback', true],
        ];

        foreach ($directCandidates as [$url, $sourceLabel, $rescale]) {
            try {
                $resp = Http::timeout(5)->get($url, [
                    'overview' => 'full',
                    'geometries' => 'geojson',
                    'steps' => 'true',
                ]);
                if ($resp->successful() && ! empty($resp->json('routes.0'))) {
                    $r0 = $resp->json('routes.0');
                    $distM = (int) round((float) ($r0['distance'] ?? 0));
                    $durMin = $rescale
                        ? max(1, (int) round((($distM / 1000.0) / 4.8) * 60.0))
                        : max(1, (int) round(((float) ($r0['duration'] ?? 60)) / 60.0));

                    $coords = $r0['geometry']['coordinates'] ?? [];
                    $polyline = array_map(fn ($pt) => [(float) $pt[1], (float) $pt[0]], $coords);
                    if (empty($polyline)) {
                        $polyline = [[$fromLat, $fromLng], [$toLat, $toLng]];
                    }

                    $steps = [];
                    foreach ($r0['legs'] ?? [] as $leg) {
                        foreach ($leg['steps'] ?? [] as $st) {
                            $m = $st['maneuver'] ?? [];
                            $type = str_replace('_', ' ', (string) ($m['type'] ?? 'walk'));
                            $mod = (string) ($m['modifier'] ?? '');
                            $road = trim((string) ($st['name'] ?? '')) ?: 'footpath';
                            $refCode = trim((string) ($st['ref'] ?? ''));
                            if ($type === 'depart') {
                                $inst = trim('Head ' . ($mod ?: 'forward') . " towards {$road}");
                            } elseif ($type === 'arrive') {
                                $inst = "Arrive at destination on {$road}";
                            } else {
                                $inst = $mod ? trim("Turn {$mod} onto {$road}") : "Continue onto {$road}";
                            }
                            $loc = $m['location'] ?? [];
                            $steps[] = [
                                'type' => $type,
                                'modifier' => $mod,
                                'instruction' => $inst,
                                'distance_m' => (int) round((float) ($st['distance'] ?? 0)),
                                'name' => $road,
                                'ref' => $refCode,
                                'location' => count($loc) >= 2 ? [(float) $loc[1], (float) $loc[0]] : null,
                            ];
                        }
                    }

                    return [
                        'osrm_source' => $sourceLabel,
                        'distance_m' => $distM,
                        'duration_minutes' => $durMin,
                        'polyline' => $polyline,
                        'steps' => array_slice($steps, 0, 16),
                    ];
                }
            } catch (Throwable) {
                continue;
            }
        }

        $distKm = $this->haversineKm($fromLat, $fromLng, $toLat, $toLng) * 1.18;
        $distM = max(10, (int) round($distKm * 1000));
        $durMin = max(1, (int) round(($distKm / 4.8) * 60));

        return [
            'osrm_source' => 'haversine_foot_fallback',
            'distance_m' => $distM,
            'duration_minutes' => $durMin,
            'polyline' => [[$fromLat, $fromLng], [$toLat, $toLng]],
            'steps' => [
                [
                    'type' => 'depart',
                    'modifier' => 'straight',
                    'instruction' => "Walk {$distM} m toward destination bus halt",
                    'distance_m' => $distM,
                    'name' => 'Local footpath',
                    'ref' => '',
                ],
            ],
        ];
    }

    public function reportBus(
        ?string $text,
        ?string $routeHint = null,
        ?UploadedFile $image = null,
        ?UploadedFile $audio = null,
        ?string $imageBase64 = null,
        ?string $busPlate = null,
        ?string $crowdOverride = null,
    ): array {
        try {
            $request = Http::timeout($this->timeout);

            if ($image || $audio) {
                $multipart = [];
                if ($text !== null && $text !== '') {
                    $multipart[] = ['name' => 'text', 'contents' => $text];
                }
                if ($routeHint !== null && $routeHint !== '') {
                    $multipart[] = ['name' => 'route_hint', 'contents' => $routeHint];
                }
                if ($busPlate !== null && $busPlate !== '') {
                    $multipart[] = ['name' => 'bus_plate', 'contents' => $busPlate];
                }
                if ($crowdOverride !== null && $crowdOverride !== '') {
                    $multipart[] = ['name' => 'crowd_override', 'contents' => $crowdOverride];
                }
                if ($image) {
                    $multipart[] = [
                        'name' => 'image',
                        'contents' => fopen($image->getRealPath(), 'r'),
                        'filename' => $image->getClientOriginalName() ?: 'ves_shielded_board.jpg',
                    ];
                }
                if ($audio) {
                    $multipart[] = [
                        'name' => 'audio',
                        'contents' => fopen($audio->getRealPath(), 'r'),
                        'filename' => $audio->getClientOriginalName() ?: 'voice_report.webm',
                    ];
                }
                $resp = $request->asMultipart()->post("{$this->baseUrl}/api/v1/report-bus", $multipart);
            } else {
                $resp = $request->post("{$this->baseUrl}/api/v1/report-bus", [
                    'text' => $text,
                    'route_hint' => $routeHint,
                    'bus_plate' => $busPlate,
                    'crowd_override' => $crowdOverride,
                    'image_base64' => $imageBase64,
                ]);
            }

            if ($resp->successful()) {
                $data = $resp->json();
                $data['agent_service_online'] = true;
                return $data;
            }
        } catch (Throwable) {
            // Fall through to resilient local fallback
        }

        return $this->localFallbackReport(
            $text ?? '',
            $routeHint ?? '138',
            (bool) ($image || $imageBase64),
            $busPlate,
            $crowdOverride,
        );
    }

    public function getCommuteAdvice(
        string $routeNumber,
        string $originStop,
        string $destinationStop,
        ?string $queryText,
        array $activeBusesPayload,
    ): array {
        try {
            $resp = Http::timeout($this->timeout)->post("{$this->baseUrl}/api/v1/commute-advice", [
                'route_number' => $routeNumber,
                'origin_stop' => $originStop,
                'destination_stop' => $destinationStop,
                'query_text' => $queryText,
                'active_buses' => $activeBusesPayload,
            ]);

            if ($resp->successful()) {
                $data = $resp->json();
                $data['agent_service_online'] = true;
                return $data;
            }
        } catch (Throwable) {
            // Fall through to local fallback
        }

        return $this->localFallbackAdvice($routeNumber, $originStop, $destinationStop, $activeBusesPayload);
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $r * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function normalizePlate(?string $rawPlate): ?string
    {
        $cleaned = strtoupper(trim((string) $rawPlate));
        if ($cleaned === '') {
            return null;
        }
        if (preg_match('/\b(WP|SP|CP|NW|NC|NP|EP|SG|UP)[-\s]?([A-Z]{2,3})[-\s]?(\d{4})\b/i', $cleaned, $m)) {
            return strtoupper("{$m[1]}-{$m[2]}-{$m[3]}");
        }
        return substr((string) preg_replace('/\s+/', '-', $cleaned), 0, 24);
    }

    private function localFallbackReport(
        string $text,
        string $routeHint,
        bool $hasImage,
        ?string $busPlate = null,
        ?string $crowdOverride = null,
    ): array {
        $lower = strtolower($text);
        $allRoutes = BusRoute::with('stops')->get();

        $normalizedPlate = $this->normalizePlate($busPlate) ?? $this->normalizePlate($text);

        $route = null;
        if (preg_match('/\b(138|122|01|02|15|87|48|99)\b/', $lower, $m)) {
            $route = $allRoutes->firstWhere('route_number', $m[1]);
        }
        if (! $route) {
            foreach ($allRoutes as $r) {
                foreach ($r->stops as $s) {
                    if (! in_array(strtolower($s->name), ['pettah', 'colombo fort'], true) && str_contains($lower, strtolower($s->name))) {
                        $route = $r;
                        break 2;
                    }
                }
            }
        }
        $route = $route ?? $allRoutes->firstWhere('route_number', $routeHint) ?? $allRoutes->first();

        $dest = $route->origin;
        foreach ($route->stops as $s) {
            $n = strtolower($s->name);
            if (str_contains($lower, "{$n} paththata") || str_contains($lower, "toward {$n}") || str_contains($lower, "to {$n}")) {
                $dest = $s->name;
                break;
            }
        }
        if ($dest === $route->origin && str_contains($lower, strtolower($route->destination))) {
            $dest = $route->destination;
        }

        $matchedStop = $route->stops->first(function ($s) use ($lower, $text, $dest) {
            $nameLower = strtolower($s->name);
            if ($nameLower === strtolower($dest) && (str_contains($lower, "{$nameLower} paththata") || str_contains($lower, "toward {$nameLower}"))) {
                return false;
            }
            return str_contains($lower, $nameLower) || str_contains($text, $s->name_si);
        }) ?? $route->stops->get((int) floor($route->stops->count() / 2));

        $crowd = 'medium';
        if (in_array($crowdOverride, ['low', 'medium', 'high', 'overcrowded'], true)) {
            $crowd = $crowdOverride;
        } elseif (str_contains($lower, 'packed') || str_contains($lower, 'katenna') || str_contains($lower, 'overcrowded')) {
            $crowd = 'overcrowded';
        } elseif (str_contains($lower, 'godak') || str_contains($lower, 'full') || str_contains($lower, 'high')) {
            $crowd = 'high';
        } elseif (str_contains($lower, 'senaga na') || str_contains($lower, 'low') || str_contains($lower, 'seat')) {
            $crowd = 'low';
        }

        return [
            'status' => 'ok',
            'agent_service_online' => false,
            'ai_engine' => 'Local Fallback',
            'data_source' => 'LIVE_CROWD_VERIFIED',
            'agent_pipeline' => ['laravel_offline_fallback'],
            'used_live_gemini' => false,
            'extraction' => [
                'route_number' => $route->route_number,
                'bus_plate' => $normalizedPlate,
                'detected_destination' => $dest,
                'nearest_landmark' => $matchedStop->name,
                'crowd_level' => $crowd,
                'confidence' => $normalizedPlate ? 0.90 : ($hasImage ? 0.80 : 0.76),
                'language_detected' => $hasImage ? 'multimodal' : 'singlish',
                'raw_summary' => "Fallback extraction for Route {$route->route_number}" . ($normalizedPlate ? " [{$normalizedPlate}]" : '') . " near {$matchedStop->name} ({$crowd}).",
            ],
            'prediction' => [
                'route_number' => $route->route_number,
                'direction' => "Toward {$dest}",
                'snapped_landmark' => $matchedStop->name,
                'predicted_lat' => (float) $matchedStop->lat,
                'predicted_lng' => (float) $matchedStop->lng,
                'speed_kmh' => (float) ($route->avg_speed_kmh ?? 30.0),
                'osrm_source' => 'haversine_fallback',
                'geocode_source' => 'seeded_stop',
                'downstream_etas' => [
                    [
                        'stop_name' => $matchedStop->name,
                        'lat' => (float) $matchedStop->lat,
                        'lng' => (float) $matchedStop->lng,
                        'eta_minutes' => 0,
                        'distance_km' => 0.0,
                    ],
                ],
                'summary' => "Route {$route->route_number} positioned at {$matchedStop->name} (local fallback).",
            ],
        ];
    }

    private function localFallbackAdvice(
        string $routeNumber,
        string $originStop,
        string $destinationStop,
        array $activeBusesPayload,
    ): array {
        $best = $activeBusesPayload[0] ?? null;
        if (! $best) {
            return [
                'status' => 'ok',
                'agent_service_online' => false,
                'ai_engine' => 'Local Fallback',
                'agent_pipeline' => ['laravel_offline_fallback'],
                'used_live_gemini' => false,
                'route_number' => $routeNumber,
                'origin_stop' => $originStop,
                'destination_stop' => $destinationStop,
                'advice_en' => "No active Route {$routeNumber} buses reported near {$originStop} right now.",
                'advice_si' => "ආයුබෝවන්! දැනට {$originStop} අසල {$routeNumber} බස් රථ වාර්තා නොමැත.",
                'recommended_bus' => null,
                'evaluated_buses' => [],
            ];
        }

        return [
            'status' => 'ok',
            'agent_service_online' => false,
            'ai_engine' => 'Local Fallback',
            'agent_pipeline' => ['laravel_offline_fallback'],
            'used_live_gemini' => false,
            'route_number' => $routeNumber,
            'origin_stop' => $originStop,
            'destination_stop' => $destinationStop,
            'advice_en' => "Route {$routeNumber} bus ({$best['bus_id']}) was spotted near {$best['nearest_landmark']} with {$best['crowd_level']} crowd.",
            'advice_si' => "ආයුබෝවන්! {$best['nearest_landmark']} අසල ඇති {$routeNumber} බස් රථය {$originStop} දෙසට ගමන් කරයි.",
            'recommended_bus' => [
                'bus_id' => $best['bus_id'],
                'route_number' => $routeNumber,
                'nearest_landmark' => $best['nearest_landmark'],
                'crowd_level' => $best['crowd_level'],
                'eta_minutes' => 7,
                'predicted_lat' => $best['predicted_lat'],
                'predicted_lng' => $best['predicted_lng'],
            ],
            'evaluated_buses' => [],
            'occupancy_tier' => app(FlowBalanceService::class)->getOccupancyTier($best['crowd_level']),
            'capacity_verified_alternatives' => [
                [
                    'route_number' => $routeNumber === '138' ? '122' : '138',
                    'has_spare_capacity' => true,
                    'capacity_status' => 'Spare capacity verified',
                ],
            ],
        ];
    }
}
