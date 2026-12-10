<?php
namespace App\Http\Controllers;

use App\Models\ActiveBus;
use App\Models\BusRoute;
use App\Models\BusStop;
use App\Models\CommuterReport;
use App\Models\SltbIncidentReport;
use App\Services\FlowBalanceService;
use App\Services\VesAiAgentClient;
use Database\Seeders\SriLankaTransitSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
        $activeBuses = ActiveBus::with('route')
            ->where('data_source', '!=', 'BASELINE_SCHEDULE')
            ->orderByDesc('last_reported_at')
            ->get();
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
        $seeder = app(SriLankaTransitSeeder::class);
        $seeder->run();
        $seeder->seedBaselineFleet();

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
        if ($request->missing('route') && $request->filled('route_number')) {
            $request->merge(['route' => (string) $request->input('route_number')]);
        }
        if ($request->missing('stop') && $request->filled('stop_name')) {
            $request->merge(['stop' => (string) $request->input('stop_name')]);
        }
        if ($request->missing('event') && $request->filled('event_type')) {
            $request->merge(['event' => (string) $request->input('event_type')]);
        }
        if ($request->missing('text') && $request->filled('raw_text')) {
            $request->merge(['text' => (string) $request->input('raw_text')]);
        }

        $validated = $request->validate([
            'text' => ['nullable', 'string', 'max:1000'],
            'route' => ['nullable', 'string', 'max:20'],
            'stop' => ['nullable', 'string', 'max:120'],
            'direction' => ['nullable', 'string', 'max:120'],
            'bus_plate' => ['nullable', 'string', 'max:32'],
            'event' => ['nullable', 'string', 'in:BUS_FULL,BUS_SKIPPED'],
            'crowd_situation' => ['nullable', 'string', 'max:80'],
            'left_behind_range' => ['nullable', 'string', 'in:1-3,4-10,10+,1-5,6-15,15+'],
            'language' => ['nullable', 'string', 'in:si,ta,en'],
            'reporter_source' => ['nullable', 'string', 'max:40'],
            'anonymous_device_hash' => ['nullable', 'string', 'max:128'],
        ]);

        if (empty($validated['text']) && empty($validated['event']) && empty($validated['stop'])) {
            return response()->json([
                'message' => 'Please enter a voice/text report or select stop & event type.',
            ], 422);
        }

        return response()->json($this->flowBalance->submitLeftBehind($validated));
    }

    public function listBuses(Request $request): JsonResponse
    {
        $routeFilter = (string) $request->query('route', 'all');
        $buses = ActiveBus::with('route')
            ->when($routeFilter !== '' && $routeFilter !== 'all', function ($q) use ($routeFilter) {
                $q->whereHas('route', fn ($rq) => $rq->where('route_number', $routeFilter));
            })
            ->orderByDesc('last_reported_at')
            ->get()
            ->map(fn (ActiveBus $bus) => [
                'id' => $bus->id,
                'bus_code' => $bus->bus_code,
                'route_number' => $bus->route->route_number,
                'route_color' => $bus->route->color_hex,
                'avg_speed_kmh' => (float) ($bus->route->avg_speed_kmh ?? 30.0),
                'direction' => $bus->direction,
                'nearest_landmark' => $bus->nearest_landmark,
                'crowd_level' => $bus->crowd_level,
                'occupancy_tier' => $this->flowBalance->getOccupancyTier($bus->crowd_level),
                'source' => $bus->data_source ?? 'LIVE_CROWD_VERIFIED',
                'data_source' => $bus->data_source ?? 'LIVE_CROWD_VERIFIED',
                'latitude' => (float) $bus->predicted_lat,
                'longitude' => (float) $bus->predicted_lng,
                'predicted_lat' => (float) $bus->predicted_lat,
                'predicted_lng' => (float) $bus->predicted_lng,
                'confidence' => $bus->confidence,
                'eta_minutes' => $bus->eta_next_stop_minutes,
                'eta_next_stop_minutes' => $bus->eta_next_stop_minutes,
                'last_reported_human' => $bus->last_reported_at->diffForHumans(),
            ])
            ->values();

        return response()->json([
            'status' => 'ok',
            'buses' => $buses,
            'active_buses' => $buses,
        ]);
    }

    public function stopIntelligence(Request $request): JsonResponse
    {
        return response()->json($this->flowBalance->getStopIntelligence(
            (string) $request->query('route_number', '138'),
            (string) $request->query('stop_name', 'Pannipitiya'),
            (string) $request->query('direction', 'Colombo'),
        ));
    }

    public function flowBalanceMapOverlays(Request $request): JsonResponse
    {
        $layersRaw = (string) $request->query('layers', '');
        $layers = array_values(array_filter(array_map('trim', explode(',', $layersRaw))));

        return response()->json($this->flowBalance->getMapOverlaysGeoJson(
            (string) $request->query('route_number', 'all'),
            $layers,
        ));
    }

    public function communityImpactProfile(Request $request): JsonResponse
    {
        return response()->json($this->flowBalance->getCommunityImpact(
            $request->query('anonymous_device_hash')
        ));
    }

    public function askAdvisorQuery(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'route_number' => ['nullable', 'string', 'max:20'],
            'origin' => ['nullable', 'string', 'max:120'],
            'destination' => ['nullable', 'string', 'max:120'],
            'query' => ['required', 'string', 'max:1500'],
            'language' => ['nullable', 'string', 'max:20'],
            'anonymous_device_hash' => ['nullable', 'string', 'max:128'],
            'force_rescue' => ['nullable', 'boolean'],
        ]);

        $queryText = trim($validated['query']);
        $routeNum = (string) ($validated['route_number'] ?: '138');
        $originStop = (string) ($validated['origin'] ?: 'Pannipitiya');
        $destStop = (string) ($validated['destination'] ?: 'Pettah');
        $isStranded = (bool) ($validated['force_rescue'] ?? false)
            || $this->flowBalance->detectStrandedHelpText($queryText);

        $rescueAlert = null;
        if ($isStranded) {
            $parsedRescue = $this->flowBalance->parseVoiceRescueLocally(
                $queryText,
                $validated['route_number'] ?? null,
                null,
                null
            );
            $routeNum = (string) ($parsedRescue['route'] ?: $routeNum);
            $originStop = (string) ($parsedRescue['stop'] ?: $originStop);
            $destStop = (string) ($parsedRescue['direction'] ?: $destStop);

            $rescueAlert = $this->flowBalance->submitLeftBehind([
                'text' => $queryText,
                'route' => $routeNum,
                'stop' => $originStop,
                'direction' => $destStop,
                'event' => $parsedRescue['event'] ?? 'BUS_FULL',
                'crowd_situation' => 'Voice Rescue Alert • Full Bus / Stranded',
                'left_behind_range' => in_array($parsedRescue['left_behind_range'] ?? '', ['1-5', '6-15', '15+'], true)
                    ? $parsedRescue['left_behind_range']
                    : '6-15',
                'language' => $parsedRescue['language'] ?? 'si',
                'reporter_source' => 'voice_rescue',
                'anonymous_device_hash' => $validated['anonymous_device_hash'] ?? null,
            ]);
        }

        $route = BusRoute::where('route_number', $routeNum)->first();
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
            $routeNum,
            $originStop,
            $destStop,
            $queryText,
            $activeBuses,
        );

        $adviceEn = (string) ($advice['advice_en'] ?? '');
        $adviceSi = (string) ($advice['advice_si'] ?? '');
        $altRoutes = collect($advice['capacity_verified_alternatives'] ?? [])
            ->filter(fn ($a) => ! empty($a['has_spare_capacity']))
            ->pluck('route_number')
            ->take(3)
            ->values()
            ->all();

        $nextQuietBus = ActiveBus::with('route')
            ->when($route, fn ($q) => $q->where('bus_route_id', $route->id))
            ->whereIn('crowd_level', ['low', 'medium'])
            ->orderBy('eta_next_stop_minutes')
            ->first();

        if ($isStranded) {
            $rescueEn = $nextQuietBus
                ? "SLTB Surge Alert dispatched for {$originStop} (Route {$routeNum}). Next bus {$nextQuietBus->bus_code} near {$nextQuietBus->nearest_landmark} has space ({$nextQuietBus->crowd_level}, ~{$nextQuietBus->eta_next_stop_minutes} min)."
                : "SLTB Surge Alert dispatched for {$originStop} (Route {$routeNum}). No low/medium seats bus reported immediately on Route {$routeNum};" . (! empty($altRoutes) ? ' try spare-capacity alternative Route ' . implode(', ', $altRoutes) . '.' : ' standby relief dispatch requested at Control Room.');

            $rescueSi = $nextQuietBus
                ? "SLTB පාලන මැදිරියට {$originStop} (මාර්ග {$routeNum}) හදිසි ඉල්ලුම් අනතුරු ඇඟවීමක් යවා ඇත. ඉදිරියෙන් එන {$nextQuietBus->bus_code} බස් රථයේ ({$nextQuietBus->nearest_landmark} අසල) ආසන/ඉඩකඩ ඇත (~මිනිත්තු {$nextQuietBus->eta_next_stop_minutes})."
                : "SLTB පාලන මැදිරියට {$originStop} (මාර්ග {$routeNum}) හදිසි Left-Behind අනතුරු ඇඟවීම යවා ඇත." . (! empty($altRoutes) ? ' ඉඩකඩ ඇති විකල්ප මාර්ගය: ' . implode(', ', $altRoutes) . '.' : ' අමතර බස් රථයක් යෙදවීම සඳහා Control Room වෙත දැනුම් දෙන ලදී.');

            $adviceEn = trim($rescueEn . ' ' . $adviceEn);
            $adviceSi = trim($rescueSi . ' ' . $adviceSi);
        }

        $adviceTa = $isStranded
            ? "SLTB கட்டுப்பாட்டு அறைக்கு {$originStop} (பாதை {$routeNum}) அவசர தகவல் அனுப்பப்பட்டது. " . $adviceEn
            : $adviceEn;

        return response()->json([
            'status' => 'ok',
            'ai_engine' => $advice['ai_engine'] ?? 'Gemini 2.5 Flash + Rescue Co-Pilot',
            'route_number' => $routeNum,
            'origin_stop' => $originStop,
            'destination_stop' => $destStop,
            'active_buses_count' => count($activeBuses),
            'is_rescue_alert' => $isStranded,
            'rescue_alert' => $rescueAlert,
            'community_points' => $rescueAlert['community_points'] ?? null,
            'advice_en' => $adviceEn,
            'advice_si' => $adviceSi,
            'advice_ta' => $adviceTa,
            'capacity_verified_alternatives' => $advice['capacity_verified_alternatives'] ?? [],
        ]);
    }

    public function visionScan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image_data' => ['required', 'string'],
            'caption' => ['nullable', 'string', 'max:500'],
            'masked_regions' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        $aiResult = $this->agents->reportBus(
            $validated['caption'] ?? 'Bus board scan',
            null,
            null,
            null,
            $validated['image_data'],
            null,
            null,
        );

        $extraction = $aiResult['extraction'] ?? [];
        return response()->json([
            'status' => 'ok',
            'ai_engine' => $aiResult['ai_engine'] ?? 'Gemini 2.5 Flash',
            'used_live_gemini' => $aiResult['used_live_gemini'] ?? false,
            'extracted' => $extraction,
            'message' => $extraction['raw_summary'] ?? 'Bus board scanned with Ves Privacy Shield.',
        ]);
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

    public function submitSltbIncident(Request $request): JsonResponse
    {
        $rawTypes = $request->input('incident_types');
        if (empty($rawTypes) && $request->filled('incident_category')) {
            $request->merge(['incident_types' => [(string) $request->input('incident_category')]]);
        }
        if ($request->missing('description') && $request->filled('raw_text')) {
            $request->merge(['description' => (string) $request->input('raw_text')]);
        }

        $validated = $request->validate([
            'bus_plate' => ['required', 'string', 'min:2', 'max:32'],
            'route_number' => ['nullable', 'string', 'max:24'],
            'route_hint' => ['nullable', 'string', 'max:24'],
            'incident_types' => ['required', 'array', 'min:1'],
            'incident_types.*' => ['required', 'string', 'max:120'],
            'severity' => ['nullable', 'string', 'in:auto,low,medium,high,overcrowded,emergency'],
            'crowd_override' => ['nullable', 'string', 'in:auto,low,medium,high,overcrowded,emergency'],
            'incident_location' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'photo_evidence' => ['nullable', 'string', 'max:4500000'],
            'privacy_shield_applied' => ['nullable', 'boolean'],
            'privacy_masked_faces' => ['nullable', 'integer', 'min:0', 'max:50'],
            'anonymous_device_hash' => ['required', 'string', 'min:16', 'max:128'],
            'hardware_fingerprint_hash' => ['nullable', 'string', 'max:128'],
            'latitude' => ['nullable', 'numeric', 'between:5.5,10.2'],
            'longitude' => ['nullable', 'numeric', 'between:79.0,82.5'],
        ], [
            'bus_plate.required' => 'Bus Registration Plate is mandatory (e.g., WP NB-1988 or SP ND-7402).',
            'incident_types.required' => 'Please select at least one Incident / Harassment Type.',
            'incident_types.min' => 'Please select at least one Incident / Harassment Type.',
            'anonymous_device_hash.required' => 'Anonymous device verification hash is required.',
        ]);

        $photoEvidence = $validated['photo_evidence'] ?? null;
        if (! empty($photoEvidence) && ! str_starts_with($photoEvidence, 'data:image/')) {
            return response()->json([
                'message' => 'Invalid photo evidence format. Please upload or capture a valid image.',
            ], 422);
        }

        $normalizedPlate = strtoupper(trim((string) preg_replace('/\s+/', ' ', $validated['bus_plate'])));
        $plateKey = strtoupper((string) preg_replace('/[^A-Z0-9]/i', '', $normalizedPlate));
        $anonHash = trim((string) $validated['anonymous_device_hash']);
        $hwHash = isset($validated['hardware_fingerprint_hash']) ? trim((string) $validated['hardware_fingerprint_hash']) : null;
        $incidentTypes = array_values(array_unique(array_filter(array_map('trim', $validated['incident_types']))));

        // Spam & rate-limit protection keyed strictly on anonymous hashes (Zero PII)
        $recentDeviceWindow = SltbIncidentReport::query()
            ->where(function ($q) use ($anonHash, $hwHash) {
                $q->where('anonymous_device_hash', $anonHash);
                if (! empty($hwHash)) {
                    $q->orWhere('hardware_fingerprint_hash', $hwHash);
                }
            })
            ->where('created_at', '>=', now()->subMinutes(10))
            ->get();

        $duplicateRecent = $recentDeviceWindow->first(function (SltbIncidentReport $existing) use ($plateKey, $incidentTypes) {
            $existingPlateKey = strtoupper((string) preg_replace('/[^A-Z0-9]/i', '', $existing->bus_plate));
            if ($existingPlateKey !== $plateKey) {
                return false;
            }
            if ($existing->created_at->lt(now()->subSeconds(60))) {
                return false;
            }
            return count(array_intersect($existing->incident_types ?? [], $incidentTypes)) > 0;
        });

        if ($duplicateRecent) {
            return response()->json([
                'status' => 'rate_limited',
                'message' => 'Duplicate report blocked by spam protection: an identical incident for this bus was already submitted from this anonymous device in the last 60 seconds.',
            ], 429);
        }

        if ($recentDeviceWindow->count() >= 5) {
            return response()->json([
                'status' => 'rate_limited',
                'message' => 'Rate limit reached (max 5 incident reports per 10 minutes from an anonymous device). Please wait before submitting again.',
            ], 429);
        }

        $requestedSeverity = strtolower((string) ($validated['severity'] ?? $validated['crowd_override'] ?? 'auto'));
        if ($requestedSeverity === '' || $requestedSeverity === 'auto') {
            $joined = strtolower(implode(' ', $incidentTypes));
            if (str_contains($joined, 'sexual') || str_contains($joined, 'racing') || str_contains($joined, 'high-speed')) {
                $severity = 'emergency';
            } elseif (str_contains($joined, 'harassment') || str_contains($joined, 'verbal')) {
                $severity = 'high';
            } else {
                $severity = 'medium';
            }
        } else {
            $severity = $requestedSeverity === 'overcrowded' ? 'emergency' : $requestedSeverity;
        }

        $routeNumber = trim((string) ($validated['route_number'] ?? $validated['route_hint'] ?? ''));
        $ticketCode = 'SLTB-' . strtoupper(Str::random(6));
        $description = isset($validated['description']) ? trim((string) $validated['description']) : null;
        $location = isset($validated['incident_location']) && trim((string) $validated['incident_location']) !== ''
            ? trim((string) $validated['incident_location'])
            : ($validated['latitude'] !== null && $validated['longitude'] !== null
                ? sprintf('%.4f, %.4f (GPS)', $validated['latitude'], $validated['longitude'])
                : 'Sri Lanka Bus Corridor');

        $incident = SltbIncidentReport::create([
            'ticket_code' => $ticketCode,
            'anonymous_device_hash' => $anonHash,
            'hardware_fingerprint_hash' => $hwHash,
            'bus_plate' => $normalizedPlate,
            'route_number' => $routeNumber !== '' ? $routeNumber : null,
            'incident_types' => $incidentTypes,
            'severity' => $severity,
            'incident_location' => $location,
            'description' => $description !== '' ? $description : null,
            'photo_evidence' => $photoEvidence,
            'privacy_shield_applied' => (bool) ($validated['privacy_shield_applied'] ?? ! empty($photoEvidence)),
            'privacy_masked_faces' => (int) ($validated['privacy_masked_faces'] ?? 0),
            'community_points_awarded' => 20,
            'status' => 'NEW_INCIDENT',
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
        ]);

        $pointsInfo = $this->flowBalance->awardCommunityPoints($anonHash, 20, $location);

        // Mirror non-PII summary to commuter_reports table for unified analytics
        $routeModel = $routeNumber !== '' ? BusRoute::where('route_number', $routeNumber)->first() : null;
        CommuterReport::create([
            'bus_route_id' => $routeModel?->id,
            'route_number' => $routeNumber !== '' ? $routeNumber : 'SLTB',
            'modality' => ! empty($photoEvidence) ? 'safety_photo' : 'safety_incident',
            'raw_input' => "[{$ticketCode}] Plate {$normalizedPlate} — " . implode('; ', $incidentTypes) . ($description ? " ({$description})" : ''),
            'detected_destination' => 'SLTB Safety Portal',
            'nearest_landmark' => $location,
            'crowd_level' => $severity === 'emergency' ? 'overcrowded' : (in_array($severity, ['low', 'medium', 'high'], true) ? $severity : 'high'),
            'confidence' => 0.95,
            'privacy_shield_applied' => true,
            'privacy_mask_count' => (int) ($validated['privacy_masked_faces'] ?? 0),
            'agent_pipeline_json' => ['anonymous_sha256_shield', 'sltb_control_room_sync'],
            'predicted_lat' => $validated['latitude'] ?? null,
            'predicted_lng' => $validated['longitude'] ?? null,
        ]);

        return response()->json([
            'status' => 'ok',
            'message' => "Incident report {$ticketCode} was submitted anonymously to the SLTB Control Room.",
            'incident' => [
                'id' => $incident->id,
                'ticket_code' => $incident->ticket_code,
                'bus_plate' => $incident->bus_plate,
                'route_number' => $incident->route_number,
                'incident_types' => $incident->incident_types,
                'severity' => $incident->severity,
                'incident_location' => $incident->incident_location,
                'description' => $incident->description,
                'has_photo_evidence' => ! empty($incident->photo_evidence),
                'privacy_shield_applied' => $incident->privacy_shield_applied,
                'privacy_masked_faces' => $incident->privacy_masked_faces,
                'anonymous_hash_short' => substr($incident->anonymous_device_hash, 0, 8) . '...',
                'status' => $incident->status,
                'reported_date' => $incident->created_at?->format('Y-m-d'),
                'reported_time' => $incident->created_at?->format('h:i:s A'),
                'timestamp' => $incident->created_at?->toIso8601String(),
                'created_human' => $incident->created_at?->diffForHumans(),
            ],
            'community_points' => $pointsInfo,
        ]);
    }
}