<?php

namespace App\Services;

use App\Models\ActiveBus;
use App\Models\DispatchDecision;
use App\Models\UnservedPassengerDemand;
use Illuminate\Support\Facades\Http;
use Throwable;

class FlowBalanceService
{
    private string $baseUrl;

    public const CBSL_PULSE_2025_FLEET_CONTEXT = [
        'sltb_daily_fleet' => 4442,
        'private_daily_fleet' => 15167,
        'total_daily_fleet' => 19609,
        'sltb_passenger_km_million_2025_h1' => 5963,
        'private_passenger_km_million_2025_h1' => 22320,
        'source' => 'Central Bank of Sri Lanka PULSE 2025 (Jan-Jun)',
    ];

    public const OCCUPANCY_TIERS = [
        'low' => [
            'tier' => 1,
            'code' => 'SPACE_AVAILABLE',
            'label' => 'Space available',
            'seating_note' => 'Seats readily available',
            'estimated_load_pct' => 32,
            'estimated_free_seats' => 35,
            'color' => '#10B981',
        ],
        'medium' => [
            'tier' => 2,
            'code' => 'NEARING_FULL',
            'label' => 'Nearing full capacity',
            'seating_note' => 'Limited seats remaining',
            'estimated_load_pct' => 68,
            'estimated_free_seats' => 16,
            'color' => '#F59E0B',
        ],
        'high' => [
            'tier' => 3,
            'code' => 'STANDING_ONLY',
            'label' => 'Standing only',
            'seating_note' => 'No seats — standing room only',
            'estimated_load_pct' => 88,
            'estimated_free_seats' => 0,
            'color' => '#EA580C',
        ],
        'overcrowded' => [
            'tier' => 4,
            'code' => 'FULL_CAPACITY_REACHED',
            'label' => 'Full capacity reached — 100% seating benchmark',
            'seating_note' => '100% seating reached; high boarding refusal risk',
            'estimated_load_pct' => 100,
            'estimated_free_seats' => 0,
            'color' => '#DC2626',
        ],
    ];

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('ves.agents_url', 'http://127.0.0.1:8001'), '/');
    }

    public function getOccupancyTier(string $crowdLevel): array
    {
        return self::OCCUPANCY_TIERS[strtolower($crowdLevel)] ?? self::OCCUPANCY_TIERS['medium'];
    }

    public function submitLeftBehind(array $input): array
    {
        $text = $input['text'] ?? null;
        $routeHint = $input['route'] ?? ($input['route_hint'] ?? null);
        $stopHint = $input['stop'] ?? ($input['stop_hint'] ?? null);
        $dirHint = $input['direction'] ?? ($input['direction_hint'] ?? null);
        $eventHint = $input['event'] ?? ($input['event_hint'] ?? null);
        $rangeHint = $input['left_behind_range'] ?? ($input['left_behind_range_hint'] ?? null);
        $langHint = $input['language'] ?? ($input['language_hint'] ?? null);
        $reporterSource = (string) ($input['reporter_source'] ?? 'commuter_tap');

        $aiPayload = null;
        try {
            $resp = Http::timeout(3)->post("{$this->baseUrl}/api/v1/left-behind-report", [
                'text' => $text,
                'route_hint' => $routeHint,
                'stop_hint' => $stopHint,
                'direction_hint' => $dirHint,
                'event_hint' => $eventHint,
                'left_behind_range_hint' => $rangeHint,
                'language_hint' => $langHint,
                'reporter_source' => $reporterSource,
            ]);
            if ($resp->successful()) {
                $aiPayload = $resp->json();
            }
        } catch (Throwable) {
            $aiPayload = null;
        }

        $parsed = is_array($aiPayload) ? $aiPayload : $this->extractLeftBehindLocally(
            $text,
            $routeHint,
            $stopHint,
            $dirHint,
            $eventHint,
            $rangeHint,
            $langHint,
        );

        $route = (string) ($parsed['route'] ?? ($routeHint ?: '138'));
        $stop = (string) ($parsed['stop'] ?? ($stopHint ?: 'Pannipitiya'));
        $direction = (string) ($parsed['direction'] ?? ($dirHint ?: 'Colombo'));
        $event = strtoupper((string) ($parsed['event'] ?? 'BUS_FULL')) === 'BUS_SKIPPED' ? 'BUS_SKIPPED' : 'BUS_FULL';
        $range = (string) ($parsed['left_behind_range'] ?? '4-10');
        $estCount = (int) ($parsed['estimated_count'] ?? ($range === '1-3' ? 2 : ($range === '10+' ? 14 : 8)));
        $language = (string) ($parsed['language'] ?? 'en');

        $bucket10m = (int) floor(now()->timestamp / 600);
        $dedupKey = $route . '|' . strtolower(str_replace(' ', '_', trim($stop))) . '|' . $bucket10m;

        $existing = UnservedPassengerDemand::where('dedup_group_key', $dedupKey)->get();
        $distinctSources = $existing->pluck('reporter_source')->push($reporterSource)->unique();
        $isVerified = $reporterSource === 'operator_crew'
            || ($existing->count() >= 1 && $distinctSources->count() >= 2)
            || $existing->count() >= 2
            || (($parsed['verification'] ?? '') === 'verified');
        $verification = $isVerified ? 'verified' : 'pending';

        UnservedPassengerDemand::create([
            'route' => $route,
            'stop' => $stop,
            'direction' => $direction,
            'event' => $event,
            'left_behind_range' => $range,
            'estimated_count' => $estCount,
            'language' => $language,
            'verification' => $verification,
            'dedup_group_key' => $dedupKey,
            'reporter_source' => $reporterSource,
            'raw_input' => $text ?: "{$event} at {$stop} (Route {$route})",
            'confidence' => $reporterSource === 'operator_crew' ? 0.92 : ($text ? 0.86 : 0.78),
            'reported_at' => now(),
        ]);

        if ($isVerified && $existing->isNotEmpty()) {
            UnservedPassengerDemand::where('dedup_group_key', $dedupKey)->update(['verification' => 'verified']);
        }

        $groupCount = $existing->count() + 1;
        $groupedDuplicates = max(0, $groupCount - $distinctSources->count());
        $stopQueue = $this->summarizeStopBacklog($route, $stop);
        $queueDebt = $this->computeQueueDebt([
            'Q_t' => $stopQueue,
            'A_t' => 6,
            'B_t' => 0,
            'route' => $route,
            'stop' => $stop,
        ]);

        return [
            'status' => 'ok',
            'route' => $route,
            'stop' => $stop,
            'direction' => $direction,
            'event' => $event,
            'left_behind_range' => $range,
            'language' => $language,
            'verification' => $verification,
            'estimated_count' => $estCount,
            'dedup_group_key' => $dedupKey,
            'group_report_count' => $groupCount,
            'grouped_duplicates' => $groupedDuplicates,
            'queue_debt' => $queueDebt,
            'trust_summary' => $this->getTrustSummary($route, $stop),
        ];
    }

    public function listRecentLeftBehind(int $limit = 30): array
    {
        return UnservedPassengerDemand::orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (UnservedPassengerDemand $r) => [
                'id' => $r->id,
                'route' => $r->route,
                'stop' => $r->stop,
                'direction' => $r->direction,
                'event' => $r->event,
                'left_behind_range' => $r->left_behind_range,
                'estimated_count' => $r->estimated_count,
                'language' => $r->language,
                'verification' => $r->verification,
                'dedup_group_key' => $r->dedup_group_key,
                'reporter_source' => $r->reporter_source,
                'raw_input' => $r->raw_input,
                'reported_human' => $r->reported_at ? $r->reported_at->diffForHumans() : $r->created_at?->diffForHumans(),
            ])
            ->values()
            ->all();
    }

    public function computeQueueDebt(array $input): array
    {
        try {
            $resp = Http::timeout(3)->post("{$this->baseUrl}/api/v1/queue-debt", $input);
            if ($resp->successful()) {
                return $resp->json();
            }
        } catch (Throwable) {
            // Fall through to local deterministic formula
        }

        $q0 = max(0, (int) ($input['Q_t'] ?? 20));
        $arrivals = max(0, (int) ($input['A_t'] ?? 15));
        $boarded = max(0, (int) ($input['B_t'] ?? 8));
        $headway = max(1, (int) ($input['headway_minutes'] ?? 12));
        $seated = max(10, (int) ($input['seated_capacity'] ?? 52));
        $standing = max(0, (int) ($input['standing_capacity'] ?? 18));

        $qNext = max(0, $q0 + $arrivals - $boarded);
        $nextArrivals = $arrivals > 0 ? max(4, (int) round($arrivals * 0.85)) : 4;
        $minRequired = $qNext + $nextArrivals;
        $singleCap = $seated + $standing;

        if ($minRequired <= $seated) {
            $vehicle = "1 Standard Bus ({$seated} seats, comfortable)";
            $severity = 'balanced';
        } elseif ($minRequired <= $singleCap) {
            $vehicle = "1 Full-Size Coach ({$seated} seats + {$standing} standing)";
            $severity = 'elevated';
        } else {
            $units = (int) ceil($minRequired / max(1, $singleCap));
            $vehicle = "Dispatch {$units} Relief / Double-Headway Units (Critical Backlog)";
            $severity = 'critical';
        }

        return [
            'formula' => 'Q_{t+1} = max(0, Q_t + A_t - B_t)',
            'route' => (string) ($input['route'] ?? '138'),
            'stop' => (string) ($input['stop'] ?? 'Pannipitiya'),
            'Q_t' => $q0,
            'A_t' => $arrivals,
            'B_t' => $boarded,
            'Q_t_next' => $qNext,
            'headway_minutes' => $headway,
            'min_required_next_bus_capacity' => $minRequired,
            'recommended_vehicle_type' => $vehicle,
            'backlog_severity' => $severity,
            'is_illustrative_simulation' => true,
        ];
    }

    public function getCapacityExchange(): array
    {
        $buses = $this->activeBusesSnapshot();

        try {
            $resp = Http::timeout(3)->post("{$this->baseUrl}/api/v1/capacity-exchange", [
                'active_buses' => $buses,
            ]);
            if ($resp->successful()) {
                $remote = $resp->json();
                // Merge Laravel DB live left-behind totals if ai-agents doesn't have Laravel rows
                return $this->overlayLaravelLeftBehindOnExchange($remote, $buses);
            }
        } catch (Throwable) {
            // Fall through to local computation
        }

        $baseSegments = [
            ['route' => '138', 'segment' => 'Pannipitiya → Maharagama', 'from_stop' => 'Pannipitiya', 'to_stop' => 'Maharagama', 'lat' => 6.8467, 'lng' => 79.9491, 'to_lat' => 6.8473, 'to_lng' => 79.9265, 'baseline_demand' => 180, 'baseline_capacity' => 90, 'sector_mix' => 'SLTB + Private'],
            ['route' => '138', 'segment' => 'Maharagama → Nugegoda', 'from_stop' => 'Maharagama', 'to_stop' => 'Nugegoda', 'lat' => 6.8473, 'lng' => 79.9265, 'to_lat' => 6.8726, 'to_lng' => 79.8886, 'baseline_demand' => 140, 'baseline_capacity' => 150, 'sector_mix' => 'SLTB + Private'],
            ['route' => '138', 'segment' => 'Nugegoda → Colombo', 'from_stop' => 'Nugegoda', 'to_stop' => 'Pettah', 'lat' => 6.8726, 'lng' => 79.8886, 'to_lat' => 6.9355, 'to_lng' => 79.8500, 'baseline_demand' => 210, 'baseline_capacity' => 110, 'sector_mix' => 'SLTB + Private'],
            ['route' => '01', 'segment' => 'Mawanella → Kandy', 'from_stop' => 'Mawanella', 'to_stop' => 'Kandy', 'lat' => 7.2512, 'lng' => 80.4465, 'to_lat' => 7.2906, 'to_lng' => 80.6337, 'baseline_demand' => 155, 'baseline_capacity' => 115, 'sector_mix' => 'SLTB + Private'],
            ['route' => '122', 'segment' => 'Homagama → Awissawella', 'from_stop' => 'Homagama', 'to_stop' => 'Awissawella', 'lat' => 6.8440, 'lng' => 80.0024, 'to_lat' => 6.9543, 'to_lng' => 80.2116, 'baseline_demand' => 95, 'baseline_capacity' => 120, 'sector_mix' => 'Private + SLTB'],
            ['route' => '02', 'segment' => 'Galle → Matara', 'from_stop' => 'Galle', 'to_stop' => 'Matara', 'lat' => 6.0329, 'lng' => 80.2168, 'to_lat' => 5.9485, 'to_lng' => 80.5353, 'baseline_demand' => 165, 'baseline_capacity' => 105, 'sector_mix' => 'SLTB + Private'],
        ];

        $bunching = $this->detectBunchingClusters($buses);
        $bunchedRoutes = collect($bunching)->pluck('route')->all();
        $unservedByStop = $this->summarizeAllStopsBacklog();

        $segments = [];
        foreach ($baseSegments as $seg) {
            $liveLeft = 0;
            foreach ($unservedByStop as $entry) {
                if ($entry['route'] === $seg['route'] && in_array(strtolower($entry['stop']), [strtolower($seg['from_stop']), strtolower($seg['to_stop'])], true)) {
                    $liveLeft += $entry['estimated_left_behind'];
                }
            }
            $matchingBuses = array_filter($buses, fn ($b) => (string) $b['route_number'] === $seg['route']);
            $spareBonus = array_sum(array_map(fn ($b) => $b['crowd_level'] === 'low' ? 18 : 0, $matchingBuses));
            $crowdDrag = array_sum(array_map(fn ($b) => $b['crowd_level'] === 'overcrowded' ? 12 : 0, $matchingBuses));

            $demand = $seg['baseline_demand'] + $liveLeft;
            $cap = max(35, $seg['baseline_capacity'] + $spareBonus - $crowdDrag);
            $ratio = round($demand / max(1, $cap), 2);

            if ($liveLeft >= 6) {
                $status = 'Left-Behind Zone';
            } elseif (in_array($seg['route'], $bunchedRoutes, true) && $ratio > 1.05) {
                $status = 'Bus Bunching Zone';
            } elseif ($ratio >= 1.55) {
                $status = 'Capacity Deficit';
            } elseif ($ratio > 1.05) {
                $status = 'High pressure';
            } else {
                $status = 'Balanced';
            }

            $segments[] = [
                'route' => $seg['route'],
                'segment' => $seg['segment'],
                'from_stop' => $seg['from_stop'],
                'to_stop' => $seg['to_stop'],
                'estimated_demand' => $demand,
                'available_capacity' => $cap,
                'spare_capacity' => $cap - $demand,
                'live_left_behind' => $liveLeft,
                'pressure_ratio' => $ratio,
                'status' => $status,
                'sector_mix' => $seg['sector_mix'],
                'lat' => $seg['lat'],
                'lng' => $seg['lng'],
                'to_lat' => $seg['to_lat'],
                'to_lng' => $seg['to_lng'],
                'next_bus_free_estimate' => $cap > $demand ? ($cap - $demand) : max(2, (int) round($cap * 0.08)),
            ];
        }

        return [
            'status' => 'ok',
            'segments' => $segments,
            'overlay_layers' => $this->buildOverlayLayers($segments, $buses, $bunching),
            'fleet_context' => self::CBSL_PULSE_2025_FLEET_CONTEXT,
        ];
    }

    public function getDispatchRecommendations(): array
    {
        $buses = $this->activeBusesSnapshot();

        try {
            $resp = Http::timeout(3)->post("{$this->baseUrl}/api/v1/dispatch-recommendations", [
                'active_buses' => $buses,
            ]);
            if ($resp->successful()) {
                $data = $resp->json();
                $data['approved_decisions'] = $this->recentApprovedDispatches();
                return $data;
            }
        } catch (Throwable) {
            // Fall through to local optimization rules
        }

        $exchange = $this->getCapacityExchange();
        $segments = $exchange['segments'];
        $bunching = $exchange['overlay_layers']['bus_bunching_zones'];

        $highSegments = array_values(array_filter($segments, fn ($s) => $s['pressure_ratio'] > 1.05));
        usort($highSegments, fn ($a, $b) => $b['pressure_ratio'] <=> $a['pressure_ratio']);
        $surplus = array_values(array_filter($segments, fn ($s) => $s['pressure_ratio'] <= 0.9));

        $recs = [];
        foreach (array_slice($highSegments, 0, 3) as $seg) {
            $deficit = max(12, $seg['estimated_demand'] - $seg['available_capacity']);
            $surplusHint = ! empty($surplus) ? " Rebalance idle capacity from balanced Route {$surplus[0]['route']}." : '';
            $recs[] = [
                'id' => 'DISP-' . $seg['route'] . '-' . strtoupper(substr($seg['from_stop'], 0, 3)),
                'route_number' => $seg['route'],
                'corridor' => $seg['segment'],
                'sector' => $seg['sector_mix'],
                'issue_type' => $seg['pressure_ratio'] >= 1.45 ? 'Critical capacity gap' : 'High demand pressure',
                'headline' => "Route {$seg['route']} — " . ($seg['pressure_ratio'] >= 1.45 ? 'Critical capacity gap' : 'High demand pressure'),
                'detail' => "{$seg['segment']}: Est. demand {$seg['estimated_demand']} vs available capacity {$seg['available_capacity']} (deficit {$deficit}, live left-behind: {$seg['live_left_behind']}).{$surplusHint}",
                'recommended_action' => 'Assign one available reserve bus (Subject to vehicle, driver and route availability)',
                'human_approval_required' => true,
                'auto_dispatch_enabled' => false,
                'priority' => $seg['pressure_ratio'] >= 1.45 ? 'critical' : 'high',
            ];
        }

        foreach (array_slice($bunching, 0, 2) as $bz) {
            $recs[] = [
                'id' => "BUNCH-{$bz['route']}",
                'route_number' => $bz['route'],
                'corridor' => "Route {$bz['route']} Headway Control",
                'sector' => 'SLTB + Private Headway Sync',
                'issue_type' => 'Bus Bunching Detected',
                'headline' => "Route {$bz['route']} — Bus Bunching & {$bz['headway_gap_minutes']}m Service Gap",
                'detail' => $bz['note'],
                'recommended_action' => 'Adjust headway dispatch interval by +5 min at control point to break bunching (Officer confirmation required)',
                'human_approval_required' => true,
                'auto_dispatch_enabled' => false,
                'priority' => 'high',
            ];
        }

        return [
            'status' => 'ok',
            'human_in_the_loop' => true,
            'auto_dispatch_enabled' => false,
            'fleet_context' => self::CBSL_PULSE_2025_FLEET_CONTEXT,
            'recommendations' => $recs,
            'bunching_zones' => $bunching,
            'default_simulation' => $this->simulateDispatch(['route_number' => '138', 'reserve_buses' => 1, 'headway_hold_minutes' => 5]),
            'approved_decisions' => $this->recentApprovedDispatches(),
        ];
    }

    public function simulateDispatch(array $input): array
    {
        try {
            $resp = Http::timeout(3)->post("{$this->baseUrl}/api/v1/dispatch-simulate", $input);
            if ($resp->successful()) {
                return $resp->json();
            }
        } catch (Throwable) {
            // Fall through to deterministic impact simulation
        }

        $routeNum = (string) ($input['route_number'] ?? '138');
        $reserves = max(1, min(4, (int) ($input['reserve_buses'] ?? 1)));
        $hold = max(0, min(15, (int) ($input['headway_hold_minutes'] ?? 5)));
        $baseLeft = max(0, (int) ($input['base_left_behind'] ?? 45));
        $baseWait = max(1, (int) ($input['base_wait_minutes'] ?? 18));

        $reliefFactor = min(0.75, 0.42 + ($reserves - 1) * 0.14 + ($hold >= 4 ? 0.18 : 0.05));
        $simLeft = max(4, (int) round($baseLeft * (1.0 - min(0.8, 0.60 + ($reserves - 1) * 0.10))));
        $simWait = max(5, (int) round($baseWait * (1.0 - min(0.65, 0.39 + ($hold >= 4 ? 0.08 : 0.0)))));
        $beforeOvercap = $baseLeft * 9 + 15;
        $afterOvercap = max(60, (int) round($beforeOvercap * (1.0 - $reliefFactor)));

        return [
            'status' => 'ok',
            'route_number' => $routeNum,
            'intervention' => "Assign {$reserves} reserve bus(es) + {$hold}m headway hold",
            'human_approval_required' => true,
            'disclaimer' => 'Illustrative scenario; subject to vehicle, driver, and route availability — not measured post-hoc telemetry.',
            'kpis' => [
                ['key' => 'left_behind_count', 'label' => 'Left-behind passenger count', 'before' => (string) $baseLeft, 'simulated' => (string) $simLeft, 'delta' => '-' . ($baseLeft - $simLeft) . ' passengers'],
                ['key' => 'passenger_waiting_time', 'label' => 'Passenger waiting time', 'before' => "{$baseWait} min", 'simulated' => "{$simWait} min", 'delta' => '-' . ($baseWait - $simWait) . ' min'],
                ['key' => 'capacity_pressure', 'label' => 'Capacity pressure', 'before' => $baseLeft >= 25 ? 'High' : 'Elevated', 'simulated' => $simLeft <= 10 ? 'Balanced' : 'Moderate', 'delta' => 'Relieved'],
                ['key' => 'overcapacity_passenger_minutes', 'label' => 'Overcapacity passenger-minutes', 'before' => "{$beforeOvercap} pax-min", 'simulated' => "{$afterOvercap} pax-min", 'delta' => '-' . round((1 - $afterOvercap / max(1, $beforeOvercap)) * 100) . '%'],
                ['key' => 'headway_irregularity', 'label' => 'Headway irregularity', 'before' => 'High (26% bunching)', 'simulated' => 'Low (' . max(6, 12 - $hold) . '% variance)', 'delta' => 'Even spacing restored'],
                ['key' => 'capacity_utilization_and_dispatch_efficiency', 'label' => 'Bus capacity utilization & Dispatch efficiency', 'before' => '97% overloaded / 61% dispatch eff.', 'simulated' => '78% balanced / 87% dispatch eff.', 'delta' => '+26% dispatch efficiency'],
            ],
        ];
    }

    public function approveDispatch(array $input): DispatchDecision
    {
        $simulation = $this->simulateDispatch([
            'route_number' => $input['route_number'] ?? '138',
            'reserve_buses' => (int) ($input['reserve_buses'] ?? 1),
            'headway_hold_minutes' => (int) ($input['headway_hold_minutes'] ?? 5),
        ]);

        return DispatchDecision::create([
            'recommendation_id' => (string) ($input['recommendation_id'] ?? 'DISP-138-MAN'),
            'route_number' => (string) ($input['route_number'] ?? '138'),
            'corridor' => (string) ($input['corridor'] ?? 'Route 138 High-Level Corridor'),
            'sector' => (string) ($input['sector'] ?? 'SLTB + Private'),
            'recommended_action' => (string) ($input['recommended_action'] ?? 'Assign one available reserve bus (Officer Approved)'),
            'status' => 'approved',
            'approved_by' => (string) ($input['approved_by'] ?? 'NTC / SLTB Control Officer'),
            'impact_snapshot_json' => $simulation,
        ]);
    }

    public function getCrowdPredictions(string $routeNumber = '138', string $weather = 'clear', string $specialEvent = 'none', string $dayOfWeek = 'Monday'): array
    {
        try {
            $resp = Http::timeout(3)->get("{$this->baseUrl}/api/v1/crowd-predictions", [
                'route_number' => $routeNumber,
                'weather' => $weather,
                'special_event' => $specialEvent,
                'day_of_week' => $dayOfWeek,
            ]);
            if ($resp->successful()) {
                return $resp->json();
            }
        } catch (Throwable) {
            // Fall through to statistical prediction curve
        }

        $baseCurve = [
            ['05:00', 24, 'Early Commute'], ['06:00', 52, 'Morning Ramp-Up'], ['07:00', 92, 'Morning Office & School Peak'],
            ['08:00', 88, 'Morning Peak Tail'], ['09:00', 60, 'Mid-Morning Flow'], ['10:00', 48, 'Off-Peak'],
            ['11:00', 46, 'Off-Peak'], ['12:00', 54, 'Lunch Mobility'], ['13:00', 79, 'School Dismissal Surge (1:30–2:30 PM)'],
            ['14:00', 76, 'School Dismissal Tail'], ['15:00', 58, 'Afternoon'], ['16:00', 84, 'Evening Peak Start (4:30 PM+)'],
            ['17:00', 95, 'Evening Commuter Peak'], ['18:00', 89, 'Evening Peak Tail'], ['19:00', 64, 'Post-Work Return'],
            ['20:00', 42, 'Night Service'], ['21:00', 28, 'Late Night'], ['22:00', 16, 'Closing Trips'], ['23:00', 8, 'Final Dispatch'],
        ];

        $wNorm = strtolower($weather);
        $wMult = in_array($wNorm, ['rain', 'monsoon', 'heavy_rain'], true) ? 1.28 : 1.0;
        $eNorm = strtolower($specialEvent);
        $eMult = ! in_array($eNorm, ['none', '', 'normal'], true) ? 1.25 : 1.0;

        $hourly = [];
        foreach ($baseCurve as [$hr, $idx, $phase]) {
            $val = min(135, (int) round($idx * $wMult * $eMult));
            $risk = $val >= 90 ? 'critical' : ($val >= 75 ? 'high' : ($val >= 55 ? 'moderate' : 'low'));
            $hourly[] = ['hour' => $hr, 'demand_index' => $val, 'baseline_index' => $idx, 'phase' => $phase, 'risk' => $risk];
        }

        $alerts = [
            ['route' => $routeNumber, 'title' => "Route {$routeNumber} – Maharagama to Colombo – 7:15 AM – Predicted High Crowding Risk", 'window' => '07:00–08:30 AM', 'severity' => 'critical', 'driver' => "{$dayOfWeek} morning office & school peak"],
            ['route' => $routeNumber, 'title' => "Route {$routeNumber} – School Dismissal Surge – 1:30–2:30 PM", 'window' => '01:30–02:30 PM', 'severity' => 'high', 'driver' => 'Combined student + mid-day shift demand'],
            ['route' => $routeNumber, 'title' => "Route {$routeNumber} – Evening Return Peak – 4:30–6:30 PM", 'window' => '04:30–06:30 PM', 'severity' => 'critical', 'driver' => 'Outward corridor peak' . ($wMult > 1.0 ? ' + Rain 1.28x surge' : '')],
        ];
        if ($wMult > 1.0) {
            array_unshift($alerts, ['route' => $routeNumber, 'title' => "Monsoon Rain Multiplier ({$wMult}x) — Elevated Bus Stop Shelter Queues", 'window' => 'Next 2 Hours', 'severity' => 'critical', 'driver' => 'Rain concentrates commuters into shelter halts']);
        }

        return [
            'status' => 'ok',
            'route_number' => $routeNumber,
            'day_of_week' => $dayOfWeek,
            'weather' => $wNorm,
            'weather_multiplier' => $wMult,
            'special_event' => $eNorm,
            'event_multiplier' => $eMult,
            'hourly_curve' => $hourly,
            'proactive_alerts' => $alerts,
        ];
    }

    public function getTrustSummary(?string $route = null, ?string $stop = null): array
    {
        $query = UnservedPassengerDemand::orderByDesc('id');
        if ($route) {
            $query->where('route', $route);
        }
        if ($stop) {
            $query->whereRaw('LOWER(stop) = ?', [strtolower($stop)]);
        }
        $rows = $query->limit(100)->get();

        if ($rows->isEmpty()) {
            return [
                'route' => $route ?: '138',
                'stop' => $stop ?: 'Maharagama',
                'confidence_tier' => 'Medium',
                'total_reports' => 0,
                'independent_reports' => 0,
                'grouped_duplicates' => 0,
                'age_newest_minutes' => 0,
                'operator_crew_verified' => false,
                'dedup_window_minutes' => 10,
                'telemetry_honesty_note' => 'Last-Seen Location + Confidence (Estimated via OSRM road geometry; non-GPS crowd sighting)',
            ];
        }

        $total = $rows->count();
        $independent = $rows->map(fn ($r) => $r->dedup_group_key . '|' . $r->reporter_source)->unique()->count();
        $groupedDups = max(0, $total - $independent);
        $crewVerified = $rows->contains(fn ($r) => $r->reporter_source === 'operator_crew');
        $newest = $rows->first();
        $newestAt = $newest->reported_at ?? $newest->created_at;
        $ageMin = $newestAt ? max(0, (int) $newestAt->diffInMinutes(now())) : 0;

        if ($crewVerified || ($independent >= 3 && $ageMin <= 12)) {
            $tier = 'High';
        } elseif ($independent >= 2 || ($total >= 2 && $ageMin <= 15)) {
            $tier = 'Medium';
        } else {
            $tier = $ageMin > 18 ? 'Low' : 'Medium';
        }

        return [
            'route' => $newest->route,
            'stop' => $newest->stop,
            'confidence_tier' => $tier,
            'total_reports' => $total,
            'independent_reports' => $independent,
            'grouped_duplicates' => $groupedDups,
            'dedup_buckets' => $rows->pluck('dedup_group_key')->unique()->count(),
            'age_newest_minutes' => $ageMin,
            'operator_crew_verified' => $crewVerified,
            'dedup_window_minutes' => 10,
            'telemetry_honesty_note' => 'Last-Seen Location + Confidence (Estimated via OSRM road geometry; non-GPS crowd sighting)',
        ];
    }

    private function extractLeftBehindLocally(?string $text, ?string $routeHint, ?string $stopHint, ?string $dirHint, ?string $eventHint, ?string $rangeHint, ?string $langHint): array
    {
        $raw = trim((string) $text);
        $lower = strtolower($raw);

        $language = preg_match('/[\x{0D80}-\x{0DFF}]/u', $raw) ? 'si'
            : (preg_match('/[\x{0B80}-\x{0BFF}]/u', $raw) ? 'ta' : (in_array($langHint, ['si', 'ta', 'en'], true) ? $langHint : 'en'));

        $route = $routeHint ?: '138';
        if (preg_match('/\b(138|122|01|02|15|87|48|99)\b/', $lower, $m)) {
            $route = $m[1];
        }

        $stop = trim((string) $stopHint) ?: 'Pannipitiya';
        if (! $stopHint) {
            foreach (['Pannipitiya', 'Maharagama', 'Nugegoda', 'Kottawa', 'Homagama', 'Pettah', 'Kandy', 'Galle', 'Matara'] as $cand) {
                $cLow = strtolower($cand);
                if (str_contains($lower, $cLow) && ! str_contains($lower, "{$cLow} paththata")) {
                    $stop = $cand;
                    break;
                }
            }
        }

        $direction = trim((string) $dirHint) ?: ($route === '138' ? 'Colombo' : 'Colombo');
        if (! $dirHint) {
            if (str_contains($raw, 'හෝමාගම') || str_contains($lower, 'homagama')) {
                $direction = 'Homagama';
            } elseif (str_contains($raw, 'මහරගමට') || str_contains($lower, 'colombo') || str_contains($lower, 'pettah')) {
                $direction = 'Colombo';
            }
        }

        $event = strtoupper((string) $eventHint) === 'BUS_SKIPPED'
            || str_contains($lower, 'skip')
            || str_contains($raw, 'නැවැත්තුවේ නැ')
            || str_contains($raw, 'නවත්තන්නේ නැ')
            || str_contains($raw, 'දාලා ගියා')
            ? 'BUS_SKIPPED'
            : 'BUS_FULL';

        $count = null;
        if (preg_match_all('/\b(\d{1,2})\b/', $raw, $nums)) {
            foreach ($nums[1] as $n) {
                if ((string) $n !== $route && (int) $n >= 1 && (int) $n <= 80) {
                    $count = (int) $n;
                    break;
                }
            }
        }
        if ($count !== null) {
            $range = $count <= 3 ? '1-3' : ($count <= 10 ? '4-10' : '10+');
        } else {
            $range = in_array($rangeHint, ['1-3', '4-10', '10+'], true) ? $rangeHint : '4-10';
            $count = $range === '1-3' ? 2 : ($range === '10+' ? 14 : 8);
        }

        return [
            'route' => $route,
            'stop' => $stop,
            'direction' => $direction,
            'event' => $event,
            'left_behind_range' => $range,
            'estimated_count' => $count,
            'language' => $language,
        ];
    }

    private function summarizeStopBacklog(string $route, string $stop): int
    {
        $rows = UnservedPassengerDemand::where('route', $route)
            ->whereRaw('LOWER(stop) = ?', [strtolower($stop)])
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return (int) $rows->groupBy('dedup_group_key')->sum(fn ($grp) => $grp->max('estimated_count'));
    }

    private function summarizeAllStopsBacklog(): array
    {
        $rows = UnservedPassengerDemand::orderByDesc('id')->limit(250)->get();
        $byGroup = $rows->groupBy('dedup_group_key');
        $totals = [];
        foreach ($byGroup as $items) {
            $first = $items->first();
            $key = $first->route . '|' . $first->stop;
            if (! isset($totals[$key])) {
                $totals[$key] = ['route' => $first->route, 'stop' => $first->stop, 'estimated_left_behind' => 0];
            }
            $totals[$key]['estimated_left_behind'] += (int) $items->max('estimated_count');
        }
        return array_values($totals);
    }

    private function overlayLaravelLeftBehindOnExchange(array $exchange, array $buses): array
    {
        $unservedByStop = $this->summarizeAllStopsBacklog();
        if (empty($unservedByStop) || empty($exchange['segments'])) {
            return $exchange;
        }
        foreach ($exchange['segments'] as &$seg) {
            $liveLeft = 0;
            foreach ($unservedByStop as $entry) {
                if ($entry['route'] === $seg['route'] && in_array(strtolower($entry['stop']), [strtolower($seg['from_stop']), strtolower($seg['to_stop'])], true)) {
                    $liveLeft += $entry['estimated_left_behind'];
                }
            }
            if ($liveLeft > ($seg['live_left_behind'] ?? 0)) {
                $diff = $liveLeft - ($seg['live_left_behind'] ?? 0);
                $seg['live_left_behind'] = $liveLeft;
                $seg['estimated_demand'] += $diff;
                $seg['spare_capacity'] = $seg['available_capacity'] - $seg['estimated_demand'];
                $seg['pressure_ratio'] = round($seg['estimated_demand'] / max(1, $seg['available_capacity']), 2);
                if ($liveLeft >= 6) {
                    $seg['status'] = 'Left-Behind Zone';
                }
            }
        }
        unset($seg);
        return $exchange;
    }

    private function activeBusesSnapshot(): array
    {
        return ActiveBus::with('route')->get()->map(fn (ActiveBus $b) => [
            'bus_code' => $b->bus_code,
            'route_number' => $b->route?->route_number ?? '138',
            'direction' => $b->direction,
            'nearest_landmark' => $b->nearest_landmark,
            'crowd_level' => $b->crowd_level,
            'predicted_lat' => (float) $b->predicted_lat,
            'predicted_lng' => (float) $b->predicted_lng,
        ])->values()->all();
    }

    private function detectBunchingClusters(array $buses): array
    {
        $clusters = [];
        $byRoute = [];
        foreach ($buses as $b) {
            $byRoute[(string) $b['route_number']][] = $b;
        }
        foreach ($byRoute as $rNum => $items) {
            $n = count($items);
            if ($n < 2) {
                continue;
            }
            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $d = $this->haversineKm($items[$i]['predicted_lat'], $items[$i]['predicted_lng'], $items[$j]['predicted_lat'], $items[$j]['predicted_lng']);
                    if ($d <= 2.2) {
                        $clusters[] = [
                            'route' => $rNum,
                            'lat' => round(($items[$i]['predicted_lat'] + $items[$j]['predicted_lat']) / 2, 6),
                            'lng' => round(($items[$i]['predicted_lng'] + $items[$j]['predicted_lng']) / 2, 6),
                            'distance_km' => round($d, 2),
                            'bus_codes' => [$items[$i]['bus_code'], $items[$j]['bus_code']],
                            'headway_gap_minutes' => 22,
                            'note' => "Route {$rNum} units bunched " . round($d, 1) . ' km apart — trailing gap ~22 min',
                        ];
                        break 2;
                    }
                }
            }
        }
        if (empty($clusters)) {
            $clusters[] = [
                'route' => '138',
                'lat' => 6.8470,
                'lng' => 79.9350,
                'distance_km' => 1.1,
                'bus_codes' => ['WP-ND-4512', 'WP-NB-1988'],
                'headway_gap_minutes' => 19,
                'note' => 'Route 138 morning headway bunching zone (Pannipitiya–Maharagama)',
            ];
        }
        return $clusters;
    }

    private function buildOverlayLayers(array $segments, array $buses, array $bunching): array
    {
        return [
            'passenger_queue_heatmap' => array_map(fn ($s) => [
                'lat' => $s['lat'],
                'lng' => $s['lng'],
                'label' => "{$s['from_stop']} Queue Heat ({$s['estimated_demand']} demand)",
                'intensity' => min(1.0, round($s['pressure_ratio'] / 2.2, 2)),
            ], $segments),
            'bus_occupancy' => array_map(fn ($b) => [
                'lat' => $b['predicted_lat'],
                'lng' => $b['predicted_lng'],
                'route' => $b['route_number'],
                'bus_code' => $b['bus_code'],
                'tier' => $this->getOccupancyTier($b['crowd_level']),
            ], $buses),
            'left_behind_zones' => array_values(array_map(fn ($s) => [
                'lat' => $s['lat'],
                'lng' => $s['lng'],
                'segment' => $s['segment'],
                'route' => $s['route'],
                'left_behind' => max($s['live_left_behind'], in_array($s['status'], ['Left-Behind Zone', 'Capacity Deficit'], true) ? 8 : 0),
                'severity' => in_array($s['status'], ['Left-Behind Zone', 'Capacity Deficit'], true) ? 'critical' : 'moderate',
            ], array_filter($segments, fn ($s) => $s['live_left_behind'] > 0 || in_array($s['status'], ['High pressure', 'Capacity Deficit', 'Left-Behind Zone'], true)))),
            'capacity_deficit_zones' => array_values(array_map(fn ($s) => [
                'lat' => ($s['lat'] + $s['to_lat']) / 2,
                'lng' => ($s['lng'] + $s['to_lng']) / 2,
                'segment' => $s['segment'],
                'deficit' => max(0, $s['estimated_demand'] - $s['available_capacity']),
                'status' => $s['status'],
            ], array_filter($segments, fn ($s) => $s['estimated_demand'] > $s['available_capacity']))),
            'bus_bunching_zones' => $bunching,
            'predicted_demand_zones' => array_map(fn ($s) => [
                'lat' => $s['lat'],
                'lng' => $s['lng'],
                'segment' => $s['segment'],
                'route' => $s['route'],
                'forecast_demand' => (int) round($s['estimated_demand'] * 1.18),
                'risk' => $s['pressure_ratio'] > 1.1 ? 'High' : 'Moderate',
            ], $segments),
        ];
    }

    private function recentApprovedDispatches(): array
    {
        return DispatchDecision::orderByDesc('id')->limit(8)->get()->map(fn (DispatchDecision $d) => [
            'id' => $d->id,
            'recommendation_id' => $d->recommendation_id,
            'route_number' => $d->route_number,
            'corridor' => $d->corridor,
            'recommended_action' => $d->recommended_action,
            'approved_by' => $d->approved_by,
            'approved_human' => $d->created_at?->diffForHumans(),
        ])->values()->all();
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2.0 * $r * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
    }
}
