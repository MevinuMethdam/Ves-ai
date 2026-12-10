<?php

namespace App\Http\Controllers;

use App\Models\ActiveBus;
use App\Models\AnonymousCommunityProfile;
use App\Models\BusRoute;
use App\Models\BusStop;
use App\Models\CommuterReport;
use App\Models\SltbIncidentReport;
use App\Models\TimekeeperLog;
use App\Models\UnservedPassengerDemand;
use App\Services\FlowBalanceService;
use App\Services\VesAiAgentClient;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ControlRoomController extends Controller
{
    private const CONTROL_ROOM_ACCOUNTS = [
        'sltb_portal' => [
            'password' => 'sltb@2026',
            'role' => 'SLTB Portal',
            'redirect_route' => 'control-room.index',
        ],
        'stand_officer' => [
            'password' => 'crew@2026',
            'role' => 'Timekeeper / Bus Crew / Stand Officers (SLTB & Private)',
            'redirect_route' => 'stand-portal.index',
        ],
        'ntc_admin' => [
            'password' => 'ves2026',
            'role' => 'NTC / SLTB Control Room Admin',
            'redirect_route' => 'control-room.index',
        ],
    ];

    public function __construct(
        private readonly VesAiAgentClient $agents,
        private readonly FlowBalanceService $flowBalance,
    ) {
    }

    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('control_room_authenticated') === true) {
            $targetRoute = $request->session()->get('control_room_home_route', 'control-room.index');
            return redirect()->route($targetRoute);
        }

        return view('control-room.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:100'],
        ]);

        $username = strtolower(trim($credentials['username']));
        $account = self::CONTROL_ROOM_ACCOUNTS[$username] ?? null;

        if ($account !== null && hash_equals($account['password'], $credentials['password'])) {
            $request->session()->regenerate();
            $request->session()->put('control_room_authenticated', true);
            $request->session()->put('control_room_user', $username);
            $request->session()->put('control_room_role', $account['role']);
            $request->session()->put('control_room_home_route', $account['redirect_route']);

            return redirect()->route($account['redirect_route']);
        }

        return back()
            ->withInput($request->only('username'))
            ->withErrors(['username' => 'Invalid staff username or password.']);
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget([
            'control_room_authenticated',
            'control_room_user',
            'control_room_role',
            'control_room_home_route',
        ]);

        return redirect()->route('control-room.login');
    }

    public function index(Request $request): View|RedirectResponse
    {
        return $this->renderControlRoomSection($request, 'overview');
    }

    public function fleet(Request $request): View|RedirectResponse
    {
        return $this->renderControlRoomSection($request, 'fleet');
    }

    public function reports(Request $request): View|RedirectResponse
    {
        return $this->renderControlRoomSection($request, 'reports');
    }

    public function flowBalancePage(Request $request): View|RedirectResponse
    {
        return $this->renderControlRoomSection($request, 'flow-balance');
    }

    public function dispatchPage(Request $request): View|RedirectResponse
    {
        return $this->renderControlRoomSection($request, 'dispatch');
    }

    public function timekeeperLogsPage(Request $request): View|RedirectResponse
    {
        return $this->renderControlRoomSection($request, 'timekeeper-logs');
    }

    private function renderControlRoomSection(Request $request, string $activeSection): View|RedirectResponse
    {
        if ($request->session()->get('control_room_authenticated') !== true) {
            return redirect()->route('control-room.login');
        }

        if ($request->session()->get('control_room_home_route') === 'stand-portal.index') {
            return redirect()->route('stand-portal.index');
        }

        return view('control-room.index', [
            'activeSection' => $activeSection,
            'summary' => $this->buildSummary(),
            'flowBalance' => $this->buildFlowBalanceSnapshot(),
        ]);
    }

    public function standPortal(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('control_room_authenticated') !== true) {
            return redirect()->route('control-room.login');
        }

        return view('control-room.stand-portal', [
            'summary' => $this->buildSummary(),
            'routes' => BusRoute::orderBy('route_number')->get(),
        ]);
    }

    public function listTimekeeperLogs(): JsonResponse
    {
        $summary = $this->buildSummary();

        return response()->json([
            'status' => 'ok',
            'timekeeper_kpis' => $summary['timekeeper_kpis'],
            'timekeeper_logs' => $summary['timekeeper_logs'],
        ]);
    }

    public function storeTimekeeperLog(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bus_stand_name' => ['required', 'string', 'min:2', 'max:120'],
            'officer_badge_id' => ['required', 'string', 'min:2', 'max:80'],
            'log_event_type' => ['required', 'string', 'in:Stand Departure,Stand Arrival,Mid-Route Checkpoint,Turn Cancelled / Breakdown'],
            'route_number' => ['required', 'string', 'max:20'],
            'corridor_direction' => ['required', 'string', 'min:2', 'max:160'],
            'bus_plate' => ['required', 'string', 'min:2', 'max:32'],
            'operator_sector' => ['required', 'string', 'in:SLTB Bus,Private Bus'],
            'turn_number' => ['nullable', 'string', 'max:40'],
            'waybill_serial' => ['nullable', 'string', 'max:64'],
            'driver_info' => ['nullable', 'string', 'max:120'],
            'conductor_info' => ['nullable', 'string', 'max:120'],
            'scheduled_time' => ['nullable', 'string', 'max:24'],
            'crowd_level' => ['required', 'string', 'in:low,medium,high,overcrowded'],
            'headway_remarks' => ['nullable', 'string', 'max:500'],
        ], [
            'bus_plate.required' => 'Bus Registration Plate is mandatory (e.g., WP NB-7741).',
            'bus_stand_name.required' => 'Bus Stand / Terminal Name is required.',
            'officer_badge_id.required' => 'Timekeeper Officer Name / Stand ID is required.',
        ]);

        $actualNow = now();
        $scheduledInput = trim((string) ($validated['scheduled_time'] ?? ''));
        $varianceStatus = 'On-Time';
        $varianceMinutes = 0;

        if ($scheduledInput !== '') {
            try {
                $sched = Carbon::parse($actualNow->format('Y-m-d') . ' ' . $scheduledInput, $actualNow->timezone);
                $diffMins = (int) round(($actualNow->timestamp - $sched->timestamp) / 60);
                $varianceMinutes = $diffMins;
                if ($diffMins > 2) {
                    $varianceStatus = "Delayed by {$diffMins} min";
                } elseif ($diffMins < -2) {
                    $varianceStatus = 'Early by ' . abs($diffMins) . ' min';
                } else {
                    $varianceStatus = 'On-Time';
                }
            } catch (\Throwable) {
                $varianceStatus = 'On-Time';
                $varianceMinutes = 0;
            }
        }

        $normalizedPlate = strtoupper(trim((string) preg_replace('/\s+/', '-', $validated['bus_plate'])));
        $routeNum = trim((string) $validated['route_number']);
        $standName = trim((string) $validated['bus_stand_name']);
        $direction = trim((string) $validated['corridor_direction']);

        // Snap stand coordinates cleanly to Sri Lankan terminal or route corridor stop
        $standCoords = [
            'pettah' => [6.9355, 79.8500],
            'maharagama' => [6.8473, 79.9265],
            'kottawa' => [6.8415, 79.9652],
            'moratuwa' => [6.7730, 79.8816],
            'kandy' => [7.2906, 80.6337],
            'galle' => [6.0329, 80.2168],
            'nugegoda' => [6.8726, 79.8886],
            'homagama' => [6.8440, 80.0024],
            'matara' => [5.9485, 80.5353],
        ];
        $lat = 6.9355;
        $lng = 79.8500;
        $route = BusRoute::with('stops')->where('route_number', $routeNum)->first();
        $matchedStop = BusStop::whereRaw('LOWER(name) LIKE ?', ['%' . strtolower(explode(' ', $standName)[0]) . '%'])->first();
        if ($matchedStop) {
            $lat = (float) $matchedStop->lat;
            $lng = (float) $matchedStop->lng;
        } else {
            $lowerStand = strtolower($standName);
            $snapped = false;
            foreach ($standCoords as $key => $pair) {
                if (str_contains($lowerStand, $key)) {
                    [$lat, $lng] = $pair;
                    $snapped = true;
                    break;
                }
            }
            if (! $snapped && $route && $route->stops->isNotEmpty()) {
                $firstStop = $route->stops->first();
                $lat = (float) $firstStop->lat;
                $lng = (float) $firstStop->lng;
            }
        }

        $log = TimekeeperLog::create([
            'log_code' => 'TK-' . strtoupper(Str::random(6)),
            'bus_stand_name' => $standName,
            'officer_badge_id' => trim((string) $validated['officer_badge_id']),
            'log_event_type' => $validated['log_event_type'],
            'route_number' => $routeNum,
            'corridor_direction' => $direction,
            'bus_plate' => $normalizedPlate,
            'operator_sector' => $validated['operator_sector'],
            'turn_number' => isset($validated['turn_number']) && trim($validated['turn_number']) !== '' ? trim($validated['turn_number']) : null,
            'waybill_serial' => isset($validated['waybill_serial']) && trim($validated['waybill_serial']) !== '' ? trim($validated['waybill_serial']) : null,
            'driver_info' => isset($validated['driver_info']) && trim($validated['driver_info']) !== '' ? trim($validated['driver_info']) : null,
            'conductor_info' => isset($validated['conductor_info']) && trim($validated['conductor_info']) !== '' ? trim($validated['conductor_info']) : null,
            'scheduled_time' => $scheduledInput !== '' ? $scheduledInput : null,
            'actual_logged_at' => $actualNow,
            'variance_status' => $varianceStatus,
            'variance_minutes' => $varianceMinutes,
            'crowd_level' => $validated['crowd_level'],
            'headway_remarks' => isset($validated['headway_remarks']) && trim($validated['headway_remarks']) !== '' ? trim($validated['headway_remarks']) : null,
            'latitude' => $lat,
            'longitude' => $lng,
        ]);

        // Instant Real-Time Sync to Commuter Active Tracked Buses (active_buses)
        $targetRoute = $route ?? BusRoute::first();
        $activeBus = null;
        if ($targetRoute) {
            $plateKey = strtoupper((string) preg_replace('/[^A-Z0-9]/i', '', $normalizedPlate));
            $existingBus = ActiveBus::all()->first(fn (ActiveBus $b) => strtoupper((string) preg_replace('/[^A-Z0-9]/i', '', $b->bus_code)) === $plateKey);

            $busPayload = [
                'bus_route_id' => $targetRoute->id,
                'direction' => $direction,
                'nearest_landmark' => $standName,
                'crowd_level' => $validated['crowd_level'],
                'data_source' => 'TIMEKEEPER_VERIFIED',
                'predicted_lat' => $lat,
                'predicted_lng' => $lng,
                'confidence' => 0.99,
                'eta_next_stop_minutes' => 4,
                'last_reported_at' => $actualNow,
            ];

            if ($existingBus) {
                $existingBus->update($busPayload);
                $activeBus = $existingBus->fresh();
            } else {
                $activeBus = ActiveBus::create(array_merge(['bus_code' => $normalizedPlate], $busPayload));
            }
        }

        return response()->json([
            'status' => 'ok',
            'message' => "Official {$validated['operator_sector']} Stand Log ({$log->log_code}) synced live to Commuter Fleet & Control Room.",
            'log' => $this->formatTimekeeperLog($log),
            'bus' => $activeBus,
        ]);
    }

    private function formatTimekeeperLog(TimekeeperLog $log): array
    {
        $ts = $log->actual_logged_at ?? $log->created_at ?? now();

        return [
            'id' => $log->id,
            'log_code' => $log->log_code,
            'date' => $ts->format('Y-m-d'),
            'actual_time' => $ts->format('h:i:s A'),
            'bus_stand_name' => $log->bus_stand_name,
            'officer_badge_id' => $log->officer_badge_id,
            'log_event_type' => $log->log_event_type,
            'route_number' => $log->route_number,
            'corridor_direction' => $log->corridor_direction,
            'bus_plate' => $log->bus_plate,
            'operator_sector' => $log->operator_sector,
            'turn_number' => $log->turn_number,
            'waybill_serial' => $log->waybill_serial,
            'driver_info' => $log->driver_info,
            'conductor_info' => $log->conductor_info,
            'scheduled_time' => $log->scheduled_time,
            'variance_status' => $log->variance_status,
            'variance_minutes' => (int) $log->variance_minutes,
            'crowd_level' => $log->crowd_level,
            'headway_remarks' => $log->headway_remarks,
            'created_human' => $ts->diffForHumans(),
        ];
    }

    public function dashboardData(): JsonResponse
    {
        return response()->json($this->buildSummary());
    }

    public function flowBalanceData(Request $request): JsonResponse
    {
        return response()->json($this->buildFlowBalanceSnapshot(
            (string) $request->query('route_number', '138'),
            (string) $request->query('weather', 'clear'),
            (string) $request->query('special_event', 'none'),
        ));
    }

    public function dispatchRecommendations(): JsonResponse
    {
        return response()->json($this->flowBalance->getDispatchRecommendations());
    }

    public function dispatchSimulate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'route_number' => ['nullable', 'string', 'max:20'],
            'reserve_buses' => ['nullable', 'integer', 'min:1', 'max:4'],
            'headway_hold_minutes' => ['nullable', 'integer', 'min:0', 'max:20'],
            'base_left_behind' => ['nullable', 'integer', 'min:0', 'max:500'],
            'base_wait_minutes' => ['nullable', 'integer', 'min:1', 'max:120'],
        ]);

        return response()->json($this->flowBalance->simulateDispatch($validated));
    }

    public function dispatchApprove(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recommendation_id' => ['nullable', 'string', 'max:64'],
            'route_number' => ['required', 'string', 'max:20'],
            'corridor' => ['nullable', 'string', 'max:160'],
            'sector' => ['nullable', 'string', 'max:64'],
            'recommended_action' => ['required', 'string', 'max:255'],
            'reserve_buses' => ['nullable', 'integer', 'min:1', 'max:4'],
            'headway_hold_minutes' => ['nullable', 'integer', 'min:0', 'max:20'],
        ]);

        $decision = $this->flowBalance->approveDispatch($validated);

        return response()->json([
            'status' => 'approved',
            'decision' => $decision,
            'recommendations' => $this->flowBalance->getDispatchRecommendations(),
        ]);
    }

    private function buildFlowBalanceSnapshot(string $routeNumber = '138', string $weather = 'clear', string $specialEvent = 'none'): array
    {
        return [
            'fleet_context' => FlowBalanceService::CBSL_PULSE_2025_FLEET_CONTEXT,
            'queue_debt_default' => $this->flowBalance->computeQueueDebt(['Q_t' => 20, 'A_t' => 15, 'B_t' => 8, 'route' => $routeNumber, 'stop' => 'Pannipitiya']),
            'capacity_exchange' => $this->flowBalance->getCapacityExchange(),
            'dispatch' => $this->flowBalance->getDispatchRecommendations(),
            'crowd_predictions' => $this->flowBalance->getCrowdPredictions($routeNumber, $weather, $specialEvent),
            'recent_left_behind' => $this->flowBalance->listRecentLeftBehind(15),
            'trust_summary' => $this->flowBalance->getTrustSummary($routeNumber),
        ];
    }

    public function updateSltbIncidentStatus(Request $request, SltbIncidentReport $incident): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:NEW_INCIDENT,UNDER_REVIEW,DISPATCHED_ACTION,RESOLVED'],
        ]);

        $incident->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'status' => 'ok',
            'incident' => [
                'id' => $incident->id,
                'ticket_code' => $incident->ticket_code,
                'status' => $incident->status,
            ],
        ]);
    }

    public function updateLeftBehindStatus(Request $request, UnservedPassengerDemand $demand): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:NEW_INCIDENT,SURGE_ALERT,pending,verified,UNDER_REVIEW,DISPATCHED_ACTION,RESOLVED'],
        ]);

        $mapped = in_array($validated['status'], ['RESOLVED', 'verified', 'DISPATCHED_ACTION'], true)
            ? 'verified'
            : 'pending';

        $demand->update([
            'verification' => $mapped,
        ]);

        return response()->json([
            'status' => 'ok',
            'demand' => [
                'id' => $demand->id,
                'verification' => $demand->verification,
            ],
        ]);
    }

    private function buildSummary(): array
    {
        $routes = BusRoute::with(['stops', 'activeBuses', 'reports'])->orderBy('route_number')->get();
        $allBuses = ActiveBus::with('route')->orderByDesc('last_reported_at')->get();
        $recentReports = CommuterReport::latest()->limit(15)->get();
        $sltbIncidents = SltbIncidentReport::latest()->limit(30)->get();
        $leftBehindReports = UnservedPassengerDemand::latest('id')->limit(30)->get();
        $timekeeperLogs = TimekeeperLog::latest('actual_logged_at')->limit(50)->get();
        $communityTotals = AnonymousCommunityProfile::pluck('points_total', 'anonymous_device_hash');

        $crowdHeatAlerts = [];
        $shortageWarnings = [];
        $routeSummaries = [];

        foreach ($routes as $route) {
            $buses = $route->activeBuses;
            $highOrOver = $buses->whereIn('crowd_level', ['high', 'overcrowded']);

            foreach ($highOrOver as $bus) {
                $crowdHeatAlerts[] = [
                    'route_number' => $route->route_number,
                    'bus_code' => $bus->bus_code,
                    'landmark' => $bus->nearest_landmark,
                    'direction' => $bus->direction,
                    'crowd_level' => $bus->crowd_level,
                    'severity' => $bus->crowd_level === 'overcrowded' ? 'critical' : 'warning',
                    'reported_ago' => $bus->last_reported_at->diffForHumans(),
                ];
            }

            $lowOrMediumCount = $buses->whereIn('crowd_level', ['low', 'medium'])->count();
            $inboundCount = $buses->filter(fn ($b) => str_contains(strtolower($b->direction), strtolower($route->origin)))->count();
            $outboundCount = $buses->count() - $inboundCount;

            if ($buses->count() < 3 || $lowOrMediumCount === 0 || $inboundCount === 0 || $outboundCount === 0) {
                $reason = $lowOrMediumCount === 0
                    ? 'Zero low/medium capacity buses available — dispatch relief SLTB/NTC unit.'
                    : ($inboundCount === 0 || $outboundCount === 0
                        ? "Directional headway gap detected (Inbound: {$inboundCount}, Outbound: {$outboundCount})."
                        : 'Fewer than 3 active crowd-tracked units on corridor.');

                $shortageWarnings[] = [
                    'route_number' => $route->route_number,
                    'route_name' => $route->name,
                    'active_count' => $buses->count(),
                    'reason' => $reason,
                    'recommended_action' => "Deploy standby bus from {$route->origin} / {$route->destination} depot.",
                ];
            }

            $routeSummaries[] = [
                'route_number' => $route->route_number,
                'name' => $route->name,
                'origin' => $route->origin,
                'destination' => $route->destination,
                'provinces' => $route->provinces ?? 'Sri Lanka',
                'color_hex' => $route->color_hex,
                'active_bus_count' => $buses->count(),
                'overcrowded_count' => $buses->where('crowd_level', 'overcrowded')->count(),
                'high_crowd_count' => $buses->where('crowd_level', 'high')->count(),
                'reports_count' => $route->reports->count(),
                'stops_count' => $route->stops->count(),
            ];
        }

        return [
            'agent_online' => $this->agents->isHealthy(),
            'kpis' => [
                'active_buses' => $allBuses->count(),
                'live_verified_buses' => $allBuses->where('data_source', 'LIVE_CROWD_VERIFIED')->count(),
                'baseline_buses' => $allBuses->where('data_source', '!=', 'LIVE_CROWD_VERIFIED')->count(),
                'total_reports' => $sltbIncidents->count() + $leftBehindReports->count(),
                'privacy_shielded_scans' => SltbIncidentReport::where('privacy_shield_applied', true)->count(),
                'crowd_alerts' => count($crowdHeatAlerts),
                'shortage_warnings' => count($shortageWarnings),
                'sltb_new_incidents' => SltbIncidentReport::where('status', 'NEW_INCIDENT')->count()
                    + UnservedPassengerDemand::where('verification', 'pending')->count(),
            ],
            'route_summaries' => $routeSummaries,
            'crowd_heat_alerts' => $crowdHeatAlerts,
            'shortage_warnings' => $shortageWarnings,
            'active_buses' => $allBuses->map(fn (ActiveBus $b) => [
                'bus_code' => $b->bus_code,
                'route_number' => $b->route->route_number,
                'route_color' => $b->route->color_hex,
                'direction' => $b->direction,
                'nearest_landmark' => $b->nearest_landmark,
                'crowd_level' => $b->crowd_level,
                'data_source' => $b->data_source ?? 'BASELINE_SCHEDULE',
                'predicted_lat' => $b->predicted_lat,
                'predicted_lng' => $b->predicted_lng,
                'confidence' => $b->confidence,
                'eta_next_stop_minutes' => $b->eta_next_stop_minutes,
                'last_reported_human' => $b->last_reported_at->diffForHumans(),
            ])->values()->all(),
            'recent_reports' => $recentReports->map(fn (CommuterReport $r) => [
                'id' => $r->id,
                'route_number' => $r->route_number,
                'modality' => $r->modality,
                'raw_input' => $r->raw_input,
                'nearest_landmark' => $r->nearest_landmark,
                'detected_destination' => $r->detected_destination,
                'crowd_level' => $r->crowd_level,
                'confidence' => $r->confidence,
                'privacy_shield_applied' => $r->privacy_shield_applied,
                'privacy_mask_count' => $r->privacy_mask_count,
                'created_human' => $r->created_at->diffForHumans(),
            ])->values()->all(),
            'sltb_incidents' => $sltbIncidents->map(fn (SltbIncidentReport $inc) => [
                'id' => $inc->id,
                'ticket_code' => $inc->ticket_code,
                'bus_plate' => $inc->bus_plate,
                'route_number' => $inc->route_number,
                'incident_types' => $inc->incident_types ?? [],
                'severity' => $inc->severity,
                'incident_location' => $inc->incident_location,
                'description' => $inc->description,
                'photo_evidence' => $inc->photo_evidence,
                'privacy_shield_applied' => (bool) $inc->privacy_shield_applied,
                'privacy_masked_faces' => (int) $inc->privacy_masked_faces,
                'anonymous_device_hash' => $inc->anonymous_device_hash,
                'anonymous_hash_short' => substr((string) $inc->anonymous_device_hash, 0, 8) . '...',
                'status' => $inc->status,
                'created_at_iso' => $inc->created_at?->toIso8601String(),
                'created_human' => $inc->created_at?->diffForHumans() ?? 'Just now',
            ])->values()->all(),
            'sltb_unified_feed' => collect()
                ->merge($sltbIncidents->map(function (SltbIncidentReport $inc) use ($communityTotals) {
                    $ts = $inc->created_at ?? now();
                    $hash = (string) $inc->anonymous_device_hash;
                    return [
                        'item_kind' => 'sltb_incident',
                        'item_id' => $inc->id,
                        'ticket_code' => $inc->ticket_code,
                        'report_type' => 'Safety / Harassment Incident',
                        'date' => $ts->format('Y-m-d'),
                        'time' => $ts->format('h:i:s A'),
                        'sort_epoch' => $ts->timestamp,
                        'route_number' => $inc->route_number ?: 'SLTB',
                        'route_and_location' => ($inc->route_number ? "Route {$inc->route_number} • " : '') . ($inc->incident_location ?: 'Sri Lanka Bus Corridor'),
                        'bus_plate' => $inc->bus_plate,
                        'incident_badges' => $inc->incident_types ?? [],
                        'details_summary' => $inc->description ?: implode(', ', $inc->incident_types ?? []),
                        'severity' => $inc->severity,
                        'anonymous_hash_short' => substr($hash, 0, 8) . '...',
                        'community_points_awarded' => (int) ($inc->community_points_awarded ?? 20),
                        'community_points_total' => (int) ($communityTotals[$hash] ?? ($inc->community_points_awarded ?? 20)),
                        'photo_evidence' => $inc->photo_evidence,
                        'privacy_masked_faces' => (int) $inc->privacy_masked_faces,
                        'status' => $inc->status,
                        'created_human' => $ts->diffForHumans(),
                    ];
                }))
                ->merge($leftBehindReports->map(function (UnservedPassengerDemand $lb) use ($communityTotals) {
                    $ts = $lb->reported_at ?? $lb->created_at ?? now();
                    $hash = (string) ($lb->anonymous_device_hash ?? '');
                    $isVoice = $lb->reporter_source === 'voice_rescue';
                    $typeLabel = $isVoice ? 'Voice Help Alert' : 'Left-Behind / Bus Full';
                    $situation = $lb->crowd_situation ?: ($lb->event === 'BUS_SKIPPED' ? 'Bus Skipped Stop' : 'Bus Full / No Space');
                    return [
                        'item_kind' => 'left_behind',
                        'item_id' => $lb->id,
                        'ticket_code' => 'LB-' . str_pad((string) $lb->id, 4, '0', STR_PAD_LEFT),
                        'report_type' => $typeLabel,
                        'date' => $ts->format('Y-m-d'),
                        'time' => $ts->format('h:i:s A'),
                        'sort_epoch' => $ts->timestamp,
                        'route_number' => $lb->route,
                        'route_and_location' => "Route {$lb->route} • {$lb->stop} → {$lb->direction}",
                        'bus_plate' => $lb->bus_plate ?: 'Not Required / N/A',
                        'incident_badges' => array_filter([$lb->event, $situation, "{$lb->left_behind_range} Stranded"]),
                        'details_summary' => $lb->raw_input ?: "{$situation} • {$lb->left_behind_range} passengers stranded (~{$lb->estimated_count} pax)",
                        'severity' => $isVoice ? 'emergency' : 'high',
                        'anonymous_hash_short' => $hash !== '' ? substr($hash, 0, 8) . '...' : 'anon',
                        'community_points_awarded' => (int) ($lb->community_points_awarded ?? 15),
                        'community_points_total' => $hash !== '' ? (int) ($communityTotals[$hash] ?? ($lb->community_points_awarded ?? 15)) : (int) ($lb->community_points_awarded ?? 15),
                        'photo_evidence' => null,
                        'privacy_masked_faces' => 0,
                        'status' => $lb->verification === 'verified' ? 'VERIFIED' : ($isVoice ? 'SURGE_ALERT' : 'NEW_INCIDENT'),
                        'created_human' => $ts->diffForHumans(),
                    ];
                }))
                ->sortByDesc('sort_epoch')
                ->take(40)
                ->values()
                ->all(),
            'timekeeper_kpis' => [
                'total_logs_today' => TimekeeperLog::whereDate('actual_logged_at', now()->toDateString())->count(),
                'total_logs' => TimekeeperLog::count(),
                'sltb_departures' => TimekeeperLog::where('operator_sector', 'SLTB Bus')->count(),
                'private_departures' => TimekeeperLog::where('operator_sector', 'Private Bus')->count(),
                'delayed_headway_alerts' => TimekeeperLog::where(function ($q) {
                    $q->where('variance_minutes', '>', 2)
                        ->orWhere('crowd_level', 'overcrowded')
                        ->orWhere('log_event_type', 'Turn Cancelled / Breakdown');
                })->count(),
            ],
            'timekeeper_logs' => $timekeeperLogs->map(fn (TimekeeperLog $log) => $this->formatTimekeeperLog($log))->values()->all(),
        ];
    }
}