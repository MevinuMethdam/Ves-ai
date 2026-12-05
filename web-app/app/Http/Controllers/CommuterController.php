<?php

namespace App\Http\Controllers;

use App\Models\ActiveBus;
use App\Models\BusRoute;
use App\Models\BusStop;
use App\Models\CommuterReport;
use App\Services\FlowBalanceService;
use App\Services\VesAiAgentClient;
use Database\Seeders\SriLankaTransitSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommuterController extends Controller
{
    public function __construct(
        private readonly VesAiAgentClient $agents,
        private readonly FlowBalanceService $flowBalance,
    ) {
    }

    public function index(): View
    {
        $routes = BusRoute::with('stops')->orderBy('route_number')->get();
        $activeBuses = ActiveBus::with('route')->orderByDesc('last_reported_at')->get();
        $recentReports = CommuterReport::latest()->limit(6)->get();
        $uniqueStops = BusStop::select('name', 'name_si')
            ->orderBy('name')
            ->get()
            ->unique('name')
            ->values();

        return view('commuter.index', [
            'routes' => $routes,
            'activeBuses' => $activeBuses,
            'recentReports' => $recentReports,
            'uniqueStops' => $uniqueStops,
        ]);
    }

    public function telemetry(): JsonResponse
    {
        $routes = BusRoute::with('stops')->orderBy('route_number')->get();
        $buses = ActiveBus::with('route')->orderByDesc('last_reported_at')->get()->map(function (ActiveBus $bus) {
            return [
                'id' => $bus->id,
                'bus_code' => $bus->bus_code,
                'route_number' => $bus->route->route_number,
                'route_color' => $bus->route->color_hex,
                'avg_speed_kmh' => (float) ($bus->route->avg_speed_kmh ?? 30.0),
                'direction' => $bus->direction,
                'nearest_landmark' => $bus->nearest_landmark,
                'crowd_level' => $bus->crowd_level,
                'occupancy_tier' => $this->flowBalance->getOccupancyTier($bus->crowd_level),
                'data_source' => $bus->data_source ?? 'BASELINE_SCHEDULE',
                'telemetry_honesty_label' => 'Last-Seen Location + Confidence (Estimated via OSRM road geometry)',
                'predicted_lat' => $bus->predicted_lat,
                'predicted_lng' => $bus->predicted_lng,
                'confidence' => $bus->confidence,
                'eta_next_stop_minutes' => $bus->eta_next_stop_minutes,
                'minutes_ago' => max(0, (int) $bus->last_reported_at->diffInMinutes(now())),
                'last_reported_human' => $bus->last_reported_at->diffForHumans(),
            ];
        });

        $reports = CommuterReport::latest()->limit(8)->get()->map(fn (CommuterReport $r) => [
            'id' => $r->id,
            'route_number' => $r->route_number,
            'modality' => $r->modality,
            'raw_input' => $r->raw_input,
            'nearest_landmark' => $r->nearest_landmark,
            'detected_destination' => $r->detected_destination,
            'crowd_level' => $r->crowd_level,
            'privacy_shield_applied' => $r->privacy_shield_applied,
            'privacy_mask_count' => $r->privacy_mask_count,
            'created_human' => $r->created_at->diffForHumans(),
        ]);

        return response()->json([
            'agent_online' => $this->agents->isHealthy(),
            'routes' => $routes,
            'active_buses' => $buses,
            'recent_reports' => $reports,
        ]);
    }

    public function routeGeometry(string $routeNumber): JsonResponse
    {
        $route = BusRoute::where('route_number', $routeNumber)->firstOrFail();
        return response()->json($this->agents->getRouteGeometry($route));
    }

    public function allGeometries(): JsonResponse
    {
        return response()->json($this->agents->getAllRouteGeometries());
    }

    public function nearbyHalts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:5.5,10.2'],
            'lng' => ['nullable', 'numeric', 'between:79.2,82.2'],
            'radius' => ['nullable', 'integer', 'min:400', 'max:8000'],
        ]);

        return response()->json($this->agents->getNearbyHalts(
            (float) ($validated['lat'] ?? 6.8726),
            (float) ($validated['lng'] ?? 79.8886),
            (int) ($validated['radius'] ?? 2500),
        ));
    }

    public function snapWalkPoint(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:5.5,10.2'],
            'lng' => ['required', 'numeric', 'between:79.2,82.2'],
        ]);

        return response()->json($this->agents->snapWalkPoint(
            (float) $validated['lat'],
            (float) $validated['lng'],
        ));
    }

    public function nearbyTransit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:5.5,10.2'],
            'lng' => ['nullable', 'numeric', 'between:79.2,82.2'],
            'radius' => ['nullable', 'integer', 'min:400', 'max:8000'],
        ]);

        return response()->json($this->agents->getNearbyTransit(
            (float) ($validated['lat'] ?? 6.8726),
            (float) ($validated['lng'] ?? 79.8886),
            (int) ($validated['radius'] ?? 3000),
        ));
    }

    public function islandBusNetwork(): JsonResponse
    {
        return response()->json($this->agents->getIslandBusNetwork());
    }

    public function busHalts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:5.5,10.2'],
            'lng' => ['nullable', 'numeric', 'between:79.2,82.2'],
            'radius' => ['nullable', 'integer', 'min:400', 'max:10000'],
        ]);

        return response()->json($this->agents->getBusHalts(
            (float) ($validated['lat'] ?? 6.8726),
            (float) ($validated['lng'] ?? 79.8886),
            (int) ($validated['radius'] ?? 2500),
        ));
    }

    public function walkRoute(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_lat' => ['required', 'numeric'],
            'from_lng' => ['required', 'numeric'],
            'to_lat' => ['required', 'numeric'],
            'to_lng' => ['required', 'numeric'],
        ]);

        return response()->json($this->agents->getWalkRoute(
            (float) $validated['from_lat'],
            (float) $validated['from_lng'],
            (float) $validated['to_lat'],
            (float) $validated['to_lng'],
        ));
    }

    public function resetEmptyFleet(): JsonResponse
    {
        $deleted = ActiveBus::query()->delete();

        return response()->json([
            'status' => 'ok',
            'mode' => 'LIVE_EMPTY_MODE',
            'cleared_buses' => $deleted,
            'active_buses_count' => ActiveBus::count(),
        ]);
    }

    public function restoreBaselineFleet(): JsonResponse
    {
        app(SriLankaTransitSeeder::class)->run();

        return response()->json([
            'status' => 'ok',
            'mode' => 'BASELINE_RESTORED',
            'active_buses_count' => ActiveBus::count(),
        ]);
    }

    public function submitReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['nullable', 'string', 'max:1000'],
            'route_hint' => ['nullable', 'string', 'max:20'],
            'bus_plate' => ['nullable', 'string', 'max:32'],
            'crowd_override' => ['nullable', 'string', 'in:low,medium,high,overcrowded'],
            'modality' => ['nullable', 'string', 'in:text,voice,camera_scan'],
            'privacy_shield_applied' => ['nullable', 'boolean'],
            'privacy_mask_count' => ['nullable', 'integer', 'min:0', 'max:50'],
            'image' => ['nullable', 'file', 'max:5120'],
            'image_base64' => ['nullable', 'string'],
            'audio' => ['nullable', 'file', 'max:10240'],
        ]);

        if (
            empty($validated['text'])
            && empty($validated['bus_plate'])
            && ! $request->hasFile('image')
            && empty($validated['image_base64'])
            && ! $request->hasFile('audio')
        ) {
            return response()->json([
                'message' => 'Please enter a report, bus plate, record audio, or capture a bus board image.',
            ], 422);
        }

        $aiResult = $this->agents->reportBus(
            $validated['text'] ?? null,
            $validated['route_hint'] ?? null,
            $request->file('image'),
            $request->file('audio'),
            $validated['image_base64'] ?? null,
            $validated['bus_plate'] ?? null,
            $validated['crowd_override'] ?? null,
        );

        $extraction = $aiResult['extraction'] ?? [];
        $prediction = $aiResult['prediction'] ?? [];
        $routeNumber = (string) ($extraction['route_number'] ?? $validated['route_hint'] ?? '138');
        $route = BusRoute::where('route_number', $routeNumber)->first()
            ?? BusRoute::where('route_number', '138')->first();

        $hasImage = $request->hasFile('image') || ! empty($validated['image_base64']);
        $modality = $validated['modality'] ?? (
            $hasImage ? 'camera_scan' : ($request->hasFile('audio') ? 'voice' : 'text')
        );

        $extractedPlate = $extraction['bus_plate'] ?? ($validated['bus_plate'] ?? null);
        $crowdLevel = $validated['crowd_override'] ?? ($extraction['crowd_level'] ?? 'medium');

        $report = CommuterReport::create([
            'bus_route_id' => $route?->id,
            'route_number' => $routeNumber,
            'modality' => $modality,
            'raw_input' => $validated['text'] ?: ($extractedPlate ? "Live sighting for {$extractedPlate}" : ($modality === 'camera_scan' ? 'Privacy-Shielded Bus Board Scan' : 'Sinhala Voice Report')),
            'detected_destination' => $extraction['detected_destination'] ?? 'Pettah',
            'nearest_landmark' => $extraction['nearest_landmark'] ?? 'Maharagama',
            'crowd_level' => $crowdLevel,
            'confidence' => (float) ($extraction['confidence'] ?? 0.85),
            'privacy_shield_applied' => (bool) ($validated['privacy_shield_applied'] ?? $hasImage),
            'privacy_mask_count' => (int) ($validated['privacy_mask_count'] ?? 0),
            'agent_pipeline_json' => $aiResult['agent_pipeline'] ?? ['multimodal_extractor_agent', 'osrm_predictor_agent'],
            'predicted_lat' => $prediction['predicted_lat'] ?? 6.8473,
            'predicted_lng' => $prediction['predicted_lng'] ?? 79.9265,
        ]);

        $updatedBus = null;
        if ($route) {
            $downstream = $prediction['downstream_etas'] ?? [];
            $nextEta = isset($downstream[1]['eta_minutes']) ? (int) $downstream[1]['eta_minutes'] : 5;
            $direction = $prediction['direction'] ?? ('Toward ' . ($extraction['detected_destination'] ?? $route->origin));
            $landmark = $prediction['snapped_landmark'] ?? ($extraction['nearest_landmark'] ?? 'Maharagama');

            $existingBus = null;
            if (! empty($extractedPlate)) {
                $targetNorm = strtoupper((string) preg_replace('/[^A-Z0-9]/i', '', $extractedPlate));
                $existingBus = ActiveBus::all()->first(function (ActiveBus $b) use ($targetNorm) {
                    return strtoupper((string) preg_replace('/[^A-Z0-9]/i', '', $b->bus_code)) === $targetNorm;
                });
            }
            if (! $existingBus && empty($extractedPlate)) {
                $existingBus = ActiveBus::where('bus_route_id', $route->id)
                    ->where('direction', $direction)
                    ->where('nearest_landmark', $landmark)
                    ->first();
            }

            if ($existingBus) {
                $existingBus->update([
                    'bus_route_id' => $route->id,
                    'direction' => $direction,
                    'nearest_landmark' => $landmark,
                    'crowd_level' => $crowdLevel,
                    'data_source' => 'LIVE_CROWD_VERIFIED',
                    'predicted_lat' => $prediction['predicted_lat'] ?? $existingBus->predicted_lat,
                    'predicted_lng' => $prediction['predicted_lng'] ?? $existingBus->predicted_lng,
                    'confidence' => (float) ($extraction['confidence'] ?? 0.88),
                    'eta_next_stop_minutes' => $nextEta,
                    'downstream_etas_json' => $downstream,
                    'last_reported_at' => now(),
                ]);
                $updatedBus = $existingBus->fresh();
            } else {
                $busCode = ! empty($extractedPlate)
                    ? strtoupper(trim((string) preg_replace('/\s+/', '-', $extractedPlate)))
                    : ('WP-LV-' . random_int(1000, 9999));

                $updatedBus = ActiveBus::create([
                    'bus_code' => $busCode,
                    'bus_route_id' => $route->id,
                    'direction' => $direction,
                    'nearest_landmark' => $landmark,
                    'crowd_level' => $crowdLevel,
                    'data_source' => 'LIVE_CROWD_VERIFIED',
                    'predicted_lat' => $prediction['predicted_lat'] ?? 6.8473,
                    'predicted_lng' => $prediction['predicted_lng'] ?? 79.9265,
                    'confidence' => (float) ($extraction['confidence'] ?? 0.88),
                    'eta_next_stop_minutes' => $nextEta,
                    'downstream_etas_json' => $downstream,
                    'last_reported_at' => now(),
                ]);
            }
        }

        return response()->json([
            'status' => 'ok',
            'report' => $report,
            'bus' => $updatedBus,
            'ai_result' => $aiResult,
        ]);
    }

    public function askAdvice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'route_number' => ['required', 'string', 'max:20'],
            'origin_stop' => ['required', 'string', 'max:100'],
            'destination_stop' => ['required', 'string', 'max:100'],
            'query_text' => ['nullable', 'string', 'max:500'],
        ]);

        $route = BusRoute::where('route_number', $validated['route_number'])->first();
        $activeBuses = ActiveBus::with('route')
            ->when($route, fn ($q) => $q->where('bus_route_id', $route->id))
            ->get()
            ->map(fn (ActiveBus $b) => [
                'bus_id' => $b->bus_code,
                'route_number' => $b->route->route_number,
                'direction' => $b->direction,
                'nearest_landmark' => $b->nearest_landmark,
                'predicted_lat' => $b->predicted_lat,
                'predicted_lng' => $b->predicted_lng,
                'crowd_level' => $b->crowd_level,
                'confidence' => $b->confidence,
                'minutes_since_report' => max(0, (int) $b->last_reported_at->diffInMinutes(now())),
            ])
            ->values()
            ->all();

        $advice = $this->agents->getCommuteAdvice(
            $validated['route_number'],
            $validated['origin_stop'],
            $validated['destination_stop'],
            $validated['query_text'] ?? null,
            $activeBuses,
        );

        return response()->json($advice);
    }

    public function submitLeftBehind(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['nullable', 'string', 'max:1000'],
            'route' => ['nullable', 'string', 'max:20'],
            'stop' => ['nullable', 'string', 'max:120'],
            'direction' => ['nullable', 'string', 'max:120'],
            'event' => ['nullable', 'string', 'in:BUS_FULL,BUS_SKIPPED'],
            'left_behind_range' => ['nullable', 'string', 'in:1-3,4-10,10+'],
            'language' => ['nullable', 'string', 'in:si,ta,en'],
            'reporter_source' => ['nullable', 'string', 'max:40'],
        ]);

        if (empty($validated['text']) && empty($validated['event']) && empty($validated['stop'])) {
            return response()->json([
                'message' => 'Please enter a voice/text report or select stop & event type.',
            ], 422);
        }

        return response()->json($this->flowBalance->submitLeftBehind($validated));
    }

    public function listLeftBehind(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'reports' => $this->flowBalance->listRecentLeftBehind((int) $request->query('limit', 30)),
        ]);
    }

    public function queueDebt(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'Q_t' => ['required', 'integer', 'min:0', 'max:2000'],
            'A_t' => ['required', 'integer', 'min:0', 'max:2000'],
            'B_t' => ['required', 'integer', 'min:0', 'max:2000'],
            'headway_minutes' => ['nullable', 'integer', 'min:1', 'max:120'],
            'seated_capacity' => ['nullable', 'integer', 'min:10', 'max:120'],
            'standing_capacity' => ['nullable', 'integer', 'min:0', 'max:80'],
            'route' => ['nullable', 'string', 'max:20'],
            'stop' => ['nullable', 'string', 'max:120'],
        ]);

        return response()->json($this->flowBalance->computeQueueDebt($validated));
    }

    public function capacityExchange(): JsonResponse
    {
        return response()->json($this->flowBalance->getCapacityExchange());
    }

    public function crowdPredictions(Request $request): JsonResponse
    {
        return response()->json($this->flowBalance->getCrowdPredictions(
            (string) $request->query('route_number', '138'),
            (string) $request->query('weather', 'clear'),
            (string) $request->query('special_event', 'none'),
            (string) $request->query('day_of_week', 'Monday'),
        ));
    }

    public function trustSummary(Request $request): JsonResponse
    {
        return response()->json($this->flowBalance->getTrustSummary(
            $request->query('route'),
            $request->query('stop'),
        ));
    }
}
