<?php

namespace App\Http\Controllers;

use App\Models\ActiveBus;
use App\Models\BusRoute;
use App\Models\CommuterReport;
use App\Services\FlowBalanceService;
use App\Services\VesAiAgentClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);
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

    private function buildSummary(): array
    {
        $routes = BusRoute::with(['stops', 'activeBuses', 'reports'])->orderBy('route_number')->get();
        $allBuses = ActiveBus::with('route')->orderByDesc('last_reported_at')->get();
        $recentReports = CommuterReport::latest()->limit(15)->get();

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
                'total_reports' => CommuterReport::count(),
                'privacy_shielded_scans' => CommuterReport::where('privacy_shield_applied', true)->count(),
                'crowd_alerts' => count($crowdHeatAlerts),
                'shortage_warnings' => count($shortageWarnings),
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
        ];
    }
}