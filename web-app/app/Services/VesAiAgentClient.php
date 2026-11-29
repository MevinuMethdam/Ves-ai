<?php

namespace App\Services;

use App\Models\BusRoute;
use Illuminate\Http\UploadedFile;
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
        try {
            $resp = Http::timeout(2)->get("{$this->baseUrl}/health");
            return $resp->successful() && ($resp->json('status') === 'healthy');
        } catch (Throwable) {
            return false;
        }
    }

    public function getRouteGeometry(BusRoute $route): array
    {
        try {
            $resp = Http::timeout(6)->get("{$this->baseUrl}/api/v1/routes/{$route->route_number}/geometry");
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

        $stops = $route->stops()->get();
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

    public function reportBus(
        ?string $text,
        ?string $routeHint = null,
        ?UploadedFile $image = null,
        ?UploadedFile $audio = null,
        ?string $imageBase64 = null,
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

        return $this->localFallbackReport($text ?? '', $routeHint ?? '138', (bool) ($image || $imageBase64));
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

    private function localFallbackReport(string $text, string $routeHint, bool $hasImage): array
    {
        $lower = strtolower($text);
        $allRoutes = BusRoute::with('stops')->get();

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
        if (str_contains($lower, 'packed') || str_contains($lower, 'katenna') || str_contains($lower, 'overcrowded')) {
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
            'agent_pipeline' => ['laravel_offline_fallback'],
            'used_live_gemini' => false,
            'extraction' => [
                'route_number' => $route->route_number,
                'detected_destination' => $dest,
                'nearest_landmark' => $matchedStop->name,
                'crowd_level' => $crowd,
                'confidence' => $hasImage ? 0.80 : 0.76,
                'language_detected' => $hasImage ? 'multimodal' : 'singlish',
                'raw_summary' => "Fallback extraction for Route {$route->route_number} near {$matchedStop->name} ({$crowd}).",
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
        ];
    }
}
