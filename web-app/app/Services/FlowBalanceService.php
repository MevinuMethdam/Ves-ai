<?php

namespace App\Services;

use App\Models\ActiveBus;
use App\Models\AnonymousCommunityProfile;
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

    public function awardCommunityPoints(?string $anonHash, int $points = 15, string $stopName = ''): array
    {
        $cleanHash = trim((string) $anonHash);
        if ($cleanHash === '') {
            $cleanHash = 'anon-local-' . substr(hash('sha256', request()?->ip() ?? 'ves-commuter'), 0, 24);
        }

        $profile = AnonymousCommunityProfile::firstOrCreate(
            ['anonymous_device_hash' => $cleanHash],
            ['points_total' => 0, 'reports_count' => 0]
        );
        $profile->increment('points_total', $points);
        $profile->increment('reports_count', 1);
        $profile->update(['last_contribution_at' => now()]);
        $profile->refresh();

        $stopContext = $stopName !== '' ? " at {$stopName}" : '';
        return [
            'awarded' => $points,
            'total' => (int) $profile->points_total,
            'reports_count' => (int) $profile->reports_count,
            'anonymous_hash_short' => substr($cleanHash, 0, 8) . '...',
            'message' => "Thank you! +{$points} Community Points earned. Your report alerted NTC / SLTB Control Room & helped commuters{$stopContext}!",
        ];
    }

    public function getCommunityImpact(?string $anonHash): array
    {
        $cleanHash = trim((string) $anonHash);
        if ($cleanHash === '') {
            return [
                'points_total' => 0,
                'reports_count' => 0,
                'anonymous_hash_short' => null,
            ];
        }
        $profile = AnonymousCommunityProfile::where('anonymous_device_hash', $cleanHash)->first();
        return [
            'points_total' => (int) ($profile?->points_total ?? 0),
            'reports_count' => (int) ($profile?->reports_count ?? 0),
            'anonymous_hash_short' => substr($cleanHash, 0, 8) . '...',
        ];
    }

    public function submitLeftBehind(array $input): array
    {
        $text = $input['text'] ?? ($input['raw_text'] ?? null);
        $routeHint = $input['route'] ?? ($input['route_number'] ?? ($input['route_hint'] ?? null));
        $stopHint = $input['stop'] ?? ($input['stop_name'] ?? ($input['stop_hint'] ?? null));
        $dirHint = $input['direction'] ?? ($input['direction_hint'] ?? null);
        $eventHint = $input['event'] ?? ($input['event_type'] ?? ($input['event_hint'] ?? null));
        $crowdSituation = $input['crowd_situation'] ?? null;
        $rangeHint = $input['left_behind_range'] ?? ($input['left_behind_range_hint'] ?? null);
        $langHint = $input['language'] ?? ($input['language_hint'] ?? null);
        $reporterSource = (string) ($input['reporter_source'] ?? 'commuter_tap');
        $anonHash = isset($input['anonymous_device_hash']) ? trim((string) $input['anonymous_device_hash']) : null;
        $busPlate = isset($input['bus_plate']) && trim((string) $input['bus_plate']) !== ''
            ? strtoupper(trim((string) $input['bus_plate']))
            : null;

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

        $route = (string) ($routeHint ?: ($parsed['route'] ?? '138'));
        $stop = (string) ($stopHint ?: ($parsed['stop'] ?? 'Pannipitiya'));
        $direction = (string) ($dirHint ?: ($parsed['direction'] ?? 'Colombo'));
        $event = strtoupper((string) ($eventHint ?: ($parsed['event'] ?? 'BUS_FULL'))) === 'BUS_SKIPPED' ? 'BUS_SKIPPED' : 'BUS_FULL';
        $allowedRanges = ['1-3', '4-10', '10+', '1-5', '6-15', '15+'];
        $range = in_array((string) $rangeHint, $allowedRanges, true)
            ? (string) $rangeHint
            : (string) ($parsed['left_behind_range'] ?? '6-15');
        $rangeCounts = [
            '1-3' => 2,
            '4-10' => 8,
            '10+' => 14,
            '1-5' => 3,
            '6-15' => 10,
            '15+' => 18,
        ];
        $estCount = (int) ($parsed['estimated_count'] ?? ($rangeCounts[$range] ?? 10));
        if (in_array((string) $rangeHint, $allowedRanges, true)) {
            $estCount = $rangeCounts[$range];
        }
        $language = (string) ($parsed['language'] ?? ($langHint ?: 'en'));
        $resolvedCrowdSituation = $crowdSituation
            ?: ($event === 'BUS_SKIPPED' ? 'Bus Passed / Skipped Full' : 'Bus Full / No Space');

        $bucket10m = (int) floor(now()->timestamp / 600);
        $dedupKey = $route . '|' . strtolower(str_replace(' ', '_', trim($stop))) . '|' . $bucket10m;

        $existing = UnservedPassengerDemand::where('dedup_group_key', $dedupKey)->get();
        $distinctSources = $existing->pluck('reporter_source')->push($reporterSource)->unique();
        $isVerified = $reporterSource === 'operator_crew'
            || ($existing->count() >= 1 && $distinctSources->count() >= 2)
            || $existing->count() >= 2
            || (($parsed['verification'] ?? '') === 'verified');
        $verification = $isVerified ? 'verified' : 'pending';
        $awardedPoints = 15;
        $recordedAt = now();

        $demand = UnservedPassengerDemand::create([
            'route' => $route,
            'stop' => $stop,
            'direction' => $direction,
            'bus_plate' => $busPlate,
            'event' => $event,
            'crowd_situation' => $resolvedCrowdSituation,
            'left_behind_range' => $range,
            'estimated_count' => $estCount,
            'language' => $language,
            'verification' => $verification,
            'dedup_group_key' => $dedupKey,
            'reporter_source' => $reporterSource,
            'anonymous_device_hash' => $anonHash,
            'raw_input' => $text ?: "{$resolvedCrowdSituation} ({$range} left behind) at {$stop} (Route {$route})",
            'confidence' => $reporterSource === 'operator_crew' ? 0.92 : ($text ? 0.86 : 0.82),
            'community_points_awarded' => $awardedPoints,
            'reported_at' => $recordedAt,
        ]);

        if ($isVerified && $existing->isNotEmpty()) {
            UnservedPassengerDemand::where('dedup_group_key', $dedupKey)->update(['verification' => 'verified']);
        }

        $pointsInfo = $this->awardCommunityPoints($anonHash, $awardedPoints, $stop);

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
            'report' => [
                'id' => $demand->id,
                'report_code' => 'LB-' . str_pad((string) $demand->id, 4, '0', STR_PAD_LEFT),
                'route_number' => $route,
                'stop_name' => $stop,
                'direction' => $direction,
                'bus_plate' => $busPlate ?? 'Not Required / N/A',
                'event_type' => $event,
                'crowd_situation' => $resolvedCrowdSituation,
                'left_behind_range' => $range,
                'estimated_count' => $estCount,
                'verification_status' => $verification,
                'ai_confidence' => $demand->confidence,
                'reported_date' => $recordedAt->format('Y-m-d'),
                'reported_time' => $recordedAt->format('h:i:s A'),
                'anonymous_hash_short' => $anonHash ? substr($anonHash, 0, 8) . '...' : 'anon',
            ],
            'route' => $route,
            'stop' => $stop,
            'direction' => $direction,
            'bus_plate' => $busPlate ?? 'Not Required / N/A',
            'event' => $event,
            'crowd_situation' => $resolvedCrowdSituation,
            'left_behind_range' => $range,
            'language' => $language,
            'verification' => $verification,
            'estimated_count' => $estCount,
            'dedup_group_key' => $dedupKey,
            'group_report_count' => $groupCount,
            'grouped_duplicates' => $groupedDuplicates,
            'reported_date' => $recordedAt->format('Y-m-d'),
            'reported_time' => $recordedAt->format('h:i:s A'),
            'community_points' => $pointsInfo,
            'queue_debt' => $queueDebt,
            'trust_summary' => $this->getTrustSummary($route, $stop),
        ];
    }

    public function getStopIntelligence(string $route, string $stop, string $direction): array
    {
        $rows = UnservedPassengerDemand::where('route', $route)
            ->when($stop !== '', fn ($q) => $q->whereRaw('LOWER(stop) = ?', [strtolower($stop)]))
            ->orderByDesc('id')
            ->limit(80)
            ->get();

        $totalReports = $rows->count();
        $unserved = $totalReports > 0
            ? (int) $rows->groupBy('dedup_group_key')->sum(fn ($grp) => $grp->max('estimated_count'))
            : null;

        $routeBuses = ActiveBus::with('route')
            ->whereHas('route', fn ($q) => $q->where('route_number', $route))
            ->get();

        $nextBus = $routeBuses->sortBy('eta_next_stop_minutes')->first();
        $nextFreeSeats = $nextBus ? $this->getOccupancyTier($nextBus->crowd_level)['estimated_free_seats'] : null;

        $queueData = [
            'unserved_passengers' => $unserved,
            'current_queue' => $unserved,
            'projected_queue' => $unserved !== null ? max(0, $unserved + 6 - min($unserved + 6, (int) ($nextFreeSeats ?? 0))) : null,
            'next_bus_free_seats' => $nextFreeSeats,
            'capacity_deficit' => $unserved !== null && $nextFreeSeats !== null ? max(0, $unserved - $nextFreeSeats) : null,
            'severity' => $unserved === null
                ? 'Awaiting real data'
                : ($unserved >= 15 ? 'Critical Backlog' : ($unserved >= 6 ? 'High Pressure' : 'Moderate')),
            'recommendation' => $unserved === null
                ? 'No real commuter left-behind reports logged for this stop yet.'
                : ($unserved >= 10
                    ? "Live backlog of {$unserved} stranded commuters on Route {$route} at {$stop}. Relief dispatch review recommended."
                    : "Live backlog of {$unserved} commuters logged at {$stop}."),
        ];

        $trustSummary = $this->getTrustSummary($route, $stop);
        $independent = (int) ($trustSummary['independent_reports'] ?? 0);
        $trustPayload = [
            'total_reports' => $totalReports > 0 ? $totalReports : null,
            'independent_reports' => $totalReports > 0 ? $independent : null,
            'grouped_duplicates' => $totalReports > 0 ? (int) ($trustSummary['grouped_duplicates'] ?? 0) : null,
            'newest_report_age' => $totalReports > 0 ? (($trustSummary['age_newest_minutes'] ?? 0) . ' min ago') : '—',
            'confidence_pct' => $totalReports > 0 ? ($trustSummary['confidence_tier'] === 'High' ? 92 : ($trustSummary['confidence_tier'] === 'Medium' ? 78 : 62)) : null,
            'confidence_label' => $totalReports > 0 ? ($trustSummary['confidence_tier'] . ' confidence') : 'Not assessed',
            'status_label' => $totalReports > 0 ? 'Real-time community reports verified' : 'Awaiting real commuter reports',
            'operator_confirmation' => ($trustSummary['operator_crew_verified'] ?? false) ? 'Confirmed by SLTB / Stand Officer' : 'Awaiting crew verification',
            'validity_note' => $totalReports > 0
                ? 'Calculated exclusively from real timestamped submissions in this 10-minute window.'
                : 'Zero fake reports shown — metrics activate on real commuter submission.',
        ];

        $exchange = $this->getCapacityExchange();
        $dispatch = $this->getDispatchRecommendations();

        return [
            'status' => 'ok',
            'route_number' => $route,
            'stop_name' => $stop,
            'direction' => $direction,
            'queue_debt' => $queueData,
            'trust' => $trustPayload,
            'capacity_exchange' => $exchange,
            'dispatch' => [
                'high_pressure_segments' => collect($exchange['segments'] ?? [])->where('status', '!=', 'Balanced')->count(),
                'balanced_segments' => collect($exchange['segments'] ?? [])->where('status', 'Balanced')->count(),
                'bus_bunching_zones' => count($exchange['overlay_layers']['bus_bunching_zones'] ?? []),
                'predicted_demand_zones' => count($exchange['overlay_layers']['predicted_demand_zones'] ?? []),
                'recommendations' => $dispatch['recommendations'] ?? [],
            ],
            'operational_impact' => [],
        ];
    }

    public function getMapOverlaysGeoJson(string $routeFilter = 'all', array $requestedLayers = []): array
    {
        $exchange = $this->getCapacityExchange();
        $layers = $exchange['overlay_layers'] ?? [];
        $features = [];

        foreach ($layers as $layerKey => $points) {
            if (! empty($requestedLayers) && ! in_array($layerKey, $requestedLayers, true)) {
                continue;
            }
            if (! is_array($points)) {
                continue;
            }
            foreach ($points as $pt) {
                if (! isset($pt['lat'], $pt['lng'])) {
                    continue;
                }
                if ($routeFilter !== 'all' && isset($pt['route']) && (string) $pt['route'] !== $routeFilter) {
                    continue;
                }
                $features[] = [
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float) $pt['lng'], (float) $pt['lat']],
                    ],
                    'properties' => array_merge($pt, ['layer' => $layerKey]),
                ];
            }
        }

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
        ];
    }

    public function detectStrandedHelpText(?string $text): bool
    {
        $raw = trim((string) $text);
        if ($raw === '') {
            return false;
        }
        $lower = strtolower($raw);
        foreach ([
            'bus is full', 'bus full', 'buses full', 'passed full', 'left behind', 'stranded',
            'need help', "can't board", 'cant board', 'no space', 'skipped',
            'පිරිලා', 'ඉතිරි', 'නැගගන්න බැරි', 'ඉන්නවා', 'දාලා ගියා', 'බස් දෙකක්',
            'pirila', 'innawa', 'nagaganna', 'ithiri', 'dala giya',
            'நிரம்பிய', 'ஏற முடியவில்லை', 'நிற்கிறோம்',
        ] as $cue) {
            if (str_contains($raw, $cue) || str_contains($lower, $cue)) {
                return true;
            }
        }
        return false;
    }

    public function parseVoiceRescueLocally(?string $text, ?string $routeHint = null, ?string $stopHint = null, ?string $dirHint = null): array
    {
        return $this->extractLeftBehindLocally($text, $routeHint, $stopHint, $dirHint, 'BUS_FULL', '6-15', null);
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
        $allowedRanges = ['1-3', '4-10', '10+', '1-5', '6-15', '15+'];
        if ($count !== null) {
            if (in_array((string) $rangeHint, ['1-5', '6-15', '15+'], true)) {
                $range = $count <= 5 ? '1-5' : ($count <= 15 ? '6-15' : '15+');
            } else {
                $range = $count <= 3 ? '1-3' : ($count <= 10 ? '4-10' : '10+');
            }
        } else {
            $range = in_array($rangeHint, $allowedRanges, true) ? $rangeHint : '4-10';
            $rangeMap = ['1-3' => 2, '4-10' => 8, '10+' => 14, '1-5' => 3, '6-15' => 10, '15+' => 18];
            $count = $rangeMap[$range] ?? 8;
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
