@extends('layouts.ves')

@section('title', 'Ves AI — NTC / SLTB Government Control Room')

@section('content')
<style>
    /* Matches Commuter Page Floating Glass Pill Sidebar Exactly */
    .vrs-floating-sidebar {
        position: fixed;
        left: 1.25rem;
        top: 13.5rem;
        z-index: 40;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        align-items: flex-start;
    }

    @media (max-width: 767px) {
        .vrs-floating-sidebar {
            display: none;
        }
    }

    .vrs-nav-icon {
        display: inline-flex;
        align-items: center;
        justify-content: flex-start;
        height: 42px;
        min-width: 42px;
        max-width: 42px;
        padding: 0 11px;
        border-radius: 50px;
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.9);
        color: #475569;
        cursor: pointer;
        overflow: hidden;
        text-decoration: none;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
        transition:
            max-width 0.38s cubic-bezier(0.25, 1, 0.5, 1),
            background 0.25s ease,
            color 0.25s ease,
            border-color 0.25s ease,
            box-shadow 0.25s ease;
    }

    .vrs-nav-icon svg {
        width: 18px;
        height: 18px;
        min-width: 18px;
        flex-shrink: 0;
        transition: transform 0.25s ease;
    }

    .vrs-nav-label {
        margin-left: 10px;
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: -0.01em;
        white-space: nowrap;
        opacity: 0;
        transform: translateX(-6px);
        transition:
            opacity 0.24s ease 0.06s,
            transform 0.3s cubic-bezier(0.25, 1, 0.5, 1);
    }

    .vrs-nav-icon:hover {
        max-width: 240px;
        background: rgba(255, 255, 255, 0.98);
        border-color: rgba(203, 213, 225, 0.95);
        color: #0f172a;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.14);
    }

    .vrs-nav-icon:hover .vrs-nav-label {
        opacity: 1;
        transform: translateX(0);
    }

    .vrs-nav-icon.active {
        background: #475569;
        color: #ffffff;
        border-color: #475569;
        box-shadow: 0 6px 18px rgba(71, 85, 105, 0.35);
    }

    .vrs-nav-icon.active:hover {
        background: #334155;
        color: #ffffff;
        border-color: #334155;
    }
</style>

@php
    $section = $activeSection ?? 'overview';
    $navItems = [
        [
            'key' => 'overview',
            'label' => 'Command & Alerts',
            'route' => route('control-room.index'),
        ],
        [
            'key' => 'fleet',
            'label' => 'Fleet Map & Matrix',
            'route' => route('control-room.fleet'),
        ],
        [
            'key' => 'reports',
            'label' => 'Live Reports',
            'route' => route('control-room.reports'),
        ],
        [
            'key' => 'flow-balance',
            'label' => 'Flow Balance & Queue',
            'route' => route('control-room.flow-balance'),
        ],
        [
            'key' => 'dispatch',
            'label' => 'Dispatch & AI Forecast',
            'route' => route('control-room.dispatch'),
        ],
    ];
@endphp

<!-- Left Floating Expandable Glass Pill Sidebar (Matches Commuter Sidebar Position & Behavior) -->
<aside aria-label="Control Room Sections" class="vrs-floating-sidebar">
    @foreach($navItems as $item)
        @php $isActive = $section === $item['key']; @endphp
        <a href="{{ $item['route'] }}"
           title="{{ $item['label'] }}"
           class="vrs-nav-icon {{ $isActive ? 'active' : '' }}">
            @if($item['key'] === 'overview')
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>
                    <path d="M12 8v4"/>
                    <path d="M12 16h.01"/>
                </svg>
            @elseif($item['key'] === 'fleet')
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
                    <circle cx="12" cy="10" r="3"/>
                </svg>
            @elseif($item['key'] === 'reports')
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/>
                    <circle cx="12" cy="13" r="3"/>
                </svg>
            @elseif($item['key'] === 'flow-balance')
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M8 6v6"/>
                    <path d="M15 6v6"/>
                    <path d="M2 12h19.6"/>
                    <path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/>
                    <circle cx="7" cy="18" r="2"/>
                    <path d="M9 18h5"/>
                    <circle cx="16" cy="18" r="2"/>
                </svg>
            @elseif($item['key'] === 'dispatch')
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                </svg>
            @endif
            <span class="vrs-nav-label">{{ $item['label'] }}</span>
        </a>
    @endforeach
</aside>

<!-- Mobile Horizontal Section Switcher -->
<div class="md:hidden max-w-7xl mx-auto px-4 pt-4">
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        @foreach($navItems as $item)
            @php $isActive = $section === $item['key']; @endphp
            <a href="{{ $item['route'] }}"
               class="px-3.5 py-2 rounded-full text-xs font-bold whitespace-nowrap transition {{ $isActive ? 'bg-[#465061] text-white shadow' : 'bg-white text-slate-700 border border-slate-200' }}">
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</div>

<div class="max-w-7xl mx-auto md:pl-24 px-4 sm:px-6 py-5 space-y-6">
    @if($section === 'overview')
        <!-- Top Header Banner -->
        <div class="bg-ves-night text-white rounded-2xl p-5 shadow-lg border border-slate-800 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="px-2.5 py-0.5 rounded-full bg-teal-500/20 text-teal-300 text-[11px] font-bold border border-teal-500/30">
                        GOVERNMENT DIGITALISATION
                    </span>
                    <span class="text-xs text-slate-400">NTC / SLTB Operations Command</span>
                </div>
                <h1 class="font-display font-bold text-xl sm:text-2xl mt-1.5">Public Transit Crowd &amp; Headway Control Room</h1>
                <p class="text-xs sm:text-sm text-slate-400">Distinguishing live crowd-verified telemetry from baseline schedules across all 9 provinces of Sri Lanka.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span id="cr-agent-status" class="px-3 py-1.5 rounded-xl bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-300">
                    {{ $summary['agent_online'] ? '🟢 ADK Multi-Agent Online' : '🟡 Local Telemetry Mode' }}
                </span>
                <button type="button" id="cr-reset-empty-btn" class="px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs shadow transition cursor-pointer">
                    Reset to 100% Live Empty Mode
                </button>
                <button type="button" id="cr-restore-baseline-btn" class="px-3 py-2 rounded-xl bg-slate-700 hover:bg-slate-600 text-slate-100 font-semibold text-xs transition cursor-pointer">
                    Restore Baseline Fleet
                </button>
                <button type="button" id="cr-refresh-btn" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow transition cursor-pointer">
                    Sync
                </button>
            </div>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-3.5">
            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <p class="text-xs font-semibold text-slate-500">Active Fleet</p>
                <p id="kpi-active-buses" class="font-display font-bold text-2xl text-slate-900 mt-1">{{ $summary['kpis']['active_buses'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-emerald-200 bg-emerald-50/50 shadow-sm">
                <p class="text-xs font-semibold text-emerald-700">🟢 Live Crowd Verified</p>
                <p id="kpi-live-buses" class="font-display font-bold text-2xl text-emerald-800 mt-1">{{ $summary['kpis']['live_verified_buses'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <p class="text-xs font-semibold text-slate-500">🕒 Baseline Schedule</p>
                <p id="kpi-baseline-buses" class="font-display font-bold text-2xl text-slate-700 mt-1">{{ $summary['kpis']['baseline_buses'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <p class="text-xs font-semibold text-slate-500">Privacy-Shielded Scans</p>
                <p id="kpi-shielded-scans" class="font-display font-bold text-2xl text-teal-800 mt-1">{{ $summary['kpis']['privacy_shielded_scans'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-orange-200 bg-orange-50/40 shadow-sm">
                <p class="text-xs font-semibold text-orange-700">Crowd Heat Alerts</p>
                <p id="kpi-crowd-alerts" class="font-display font-bold text-2xl text-orange-700 mt-1">{{ $summary['kpis']['crowd_alerts'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-red-200 bg-red-50/40 shadow-sm">
                <p class="text-xs font-semibold text-red-700">Shortage Warnings</p>
                <p id="kpi-shortages" class="font-display font-bold text-2xl text-red-700 mt-1">{{ $summary['kpis']['shortage_warnings'] }}</p>
            </div>
        </div>

        <!-- Alerts Row: Bus Shortage Warnings + Crowd Heat Alerts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold text-base text-slate-900 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-red-600"></span>
                        <span>Bus Shortage &amp; Headway Gap Warnings</span>
                    </h2>
                    <span class="text-xs text-slate-400">SLTB / NTC Dispatch</span>
                </div>
                <div id="shortage-warnings-list" class="space-y-2.5">
                    @forelse($summary['shortage_warnings'] as $warning)
                        <div class="p-3.5 rounded-xl border border-red-200 bg-red-50/70 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-sm text-red-900">Route {{ $warning['route_number'] }} — {{ $warning['route_name'] }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-red-600 text-white text-[11px] font-bold">{{ $warning['active_count'] }} Active</span>
                            </div>
                            <p class="text-xs text-red-800">{{ $warning['reason'] }}</p>
                            <p class="text-[11px] font-semibold text-slate-700">Recommended Action: {{ $warning['recommended_action'] }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl p-3">All monitored corridors have balanced bus frequency.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold text-base text-slate-900 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span>
                        <span>Crowd Heat Alerts</span>
                    </h2>
                    <span class="text-xs text-slate-400">High &amp; Overcrowded Units</span>
                </div>
                <div id="crowd-heat-list" class="space-y-2.5">
                    @forelse($summary['crowd_heat_alerts'] as $alert)
                        <div class="p-3.5 rounded-xl border {{ $alert['severity'] === 'critical' ? 'border-red-200 bg-red-50/60' : 'border-orange-200 bg-orange-50/60' }} flex items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-ves-night text-amber-400 font-bold text-xs">Route {{ $alert['route_number'] }}</span>
                                    <span class="font-bold text-xs text-slate-900">{{ $alert['bus_code'] }}</span>
                                    <span class="text-xs text-slate-600">at <strong>{{ $alert['landmark'] }}</strong></span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1">{{ $alert['direction'] }} • Reported {{ $alert['reported_ago'] }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase {{ $alert['severity'] === 'critical' ? 'bg-red-600 text-white' : 'bg-orange-500 text-white' }}">
                                {{ $alert['crowd_level'] }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No high-crowd alerts right now.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if($section === 'fleet')
        <!-- Fleet Map + Active Bus Source Breakdown -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between">
                    <h2 class="font-display font-bold text-sm">Island-Wide Fleet Overview Map</h2>
                    <span class="text-[11px] text-slate-400">All 9 Provinces • 8 Intercity &amp; Metro Corridors</span>
                </div>
                <div class="px-3 py-2 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Flow Overlays:</span>
                    <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-amber-800"><input type="checkbox" class="cr-flow-overlay accent-amber-600" value="passenger_queue_heatmap" checked>Queue Heatmap</label>
                    <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-emerald-800"><input type="checkbox" class="cr-flow-overlay accent-emerald-600" value="bus_occupancy">Bus Occupancy</label>
                    <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-rose-800"><input type="checkbox" class="cr-flow-overlay accent-rose-600" value="left_behind_zones" checked>Left-Behind Zones</label>
                    <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-red-800"><input type="checkbox" class="cr-flow-overlay accent-red-600" value="capacity_deficit_zones">Capacity Deficit</label>
                    <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-purple-800"><input type="checkbox" class="cr-flow-overlay accent-purple-600" value="bus_bunching_zones" checked>Bus Bunching Zones</label>
                    <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-sky-800"><input type="checkbox" class="cr-flow-overlay accent-sky-600" value="predicted_demand_zones">Predicted Demand</label>
                </div>
                <div id="control-map" class="w-full h-[380px]"></div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-display font-bold text-base text-slate-900">Active Fleet Telemetry &amp; Data Source</h2>
                    <button type="button" id="cr-refresh-btn" class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow transition cursor-pointer">
                        Sync
                    </button>
                </div>
                <div id="fleet-source-list" class="space-y-2.5 max-h-[360px] overflow-y-auto pr-1"></div>
            </div>
        </div>

        <!-- Corridor Health Matrix -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h2 class="font-display font-bold text-base text-slate-900">Corridor Health Matrix</h2>
            <div id="route-matrix" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($summary['route_summaries'] as $r)
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-sm text-slate-900">Route {{ $r['route_number'] }}</span>
                            <span class="text-xs font-semibold text-slate-600">{{ $r['active_bus_count'] }} Buses</span>
                        </div>
                        <p class="text-[11px] font-semibold text-slate-700 mt-0.5">{{ $r['origin'] }} ↔ {{ $r['destination'] }}</p>
                        <p class="text-[11px] text-teal-700 font-semibold">{{ $r['provinces'] ?? 'Sri Lanka' }}</p>
                        <div class="flex flex-wrap gap-1.5 mt-2 text-[10px] font-semibold">
                            <span class="px-2 py-0.5 rounded bg-red-100 text-red-800">Over: {{ $r['overcrowded_count'] }}</span>
                            <span class="px-2 py-0.5 rounded bg-orange-100 text-orange-800">High: {{ $r['high_crowd_count'] }}</span>
                            <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700">Reports: {{ $r['reports_count'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if($section === 'reports')
        <!-- Real-Time Commuter Reports Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="font-display font-bold text-base text-slate-900">Real-Time Commuter &amp; Camera Reports</h2>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500">Auto-syncs every 10s</span>
                    <button type="button" id="cr-refresh-btn" class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow transition cursor-pointer">
                        Sync
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">Route</th>
                            <th class="px-4 py-3">Modality</th>
                            <th class="px-4 py-3">Landmark &rarr; Dest</th>
                            <th class="px-4 py-3">Crowd</th>
                            <th class="px-4 py-3">Privacy Shield</th>
                            <th class="px-4 py-3">Report</th>
                            <th class="px-4 py-3">Time</th>
                        </tr>
                    </thead>
                    <tbody id="reports-table-body" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </div>
    @endif

    @if($section === 'flow-balance')
        <!-- VES AI – FLOW BALANCE LK: DEMAND, QUEUE DEBT, CAPACITY & DISPATCH HUB -->
        <div class="bg-gradient-to-r from-slate-900 via-slate-900 to-indigo-950 text-white rounded-2xl p-5 border border-slate-800 shadow-lg flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-[10px] font-bold border border-amber-400/30">VES AI – FLOW BALANCE LK</span>
                    <span class="text-xs text-slate-300">Combined Public + Private Bus Capacity Balancing</span>
                </div>
                <h2 class="font-display font-bold text-lg sm:text-xl mt-1">National Passenger Demand &amp; Bus Capacity Balancing Network</h2>
                <p class="text-xs text-slate-400">CBSL PULSE 2025 Fleet Context: integrating both SLTB &amp; Private operators into unified human-in-the-loop headway optimization.</p>
            </div>
            <div class="grid grid-cols-3 gap-2.5 shrink-0 text-center">
                <div class="rounded-xl bg-slate-800/80 border border-slate-700 px-3 py-2">
                    <span class="text-[10px] text-slate-400 block">SLTB Daily Fleet</span>
                    <strong class="font-display text-lg text-amber-300">{{ number_format($flowBalance['fleet_context']['sltb_daily_fleet']) }}</strong>
                </div>
                <div class="rounded-xl bg-slate-800/80 border border-slate-700 px-3 py-2">
                    <span class="text-[10px] text-slate-400 block">Private Daily Fleet</span>
                    <strong class="font-display text-lg text-sky-300">{{ number_format($flowBalance['fleet_context']['private_daily_fleet']) }}</strong>
                </div>
                <div class="rounded-xl bg-indigo-900/60 border border-indigo-700 px-3 py-2">
                    <span class="text-[10px] text-indigo-200 block">Combined Total</span>
                    <strong class="font-display text-lg text-white">{{ number_format($flowBalance['fleet_context']['total_daily_fleet']) }}</strong>
                </div>
            </div>
        </div>

        <!-- Queue Debt Simulator + Segment Pressure Matrix -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Interactive Queue Debt Simulator (Formula: Q_{t+1} = max(0, Q_t + A_t - B_t)) -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="font-display font-bold text-base text-slate-900">Queue Debt Simulator</h3>
                        <p class="text-[11px] text-amber-700 font-semibold">Illustrative simulation alongside live stop backlog metrics</p>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-slate-900 text-emerald-300 font-mono text-[10px] font-bold">Q_{t+1} = max(0, Q_t + A_t - B_t)</span>
                </div>

                <div class="grid grid-cols-3 gap-2.5 text-xs">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-1">
                        <label for="qd-qt" class="block text-[10px] font-bold text-slate-600">Initial queue (Q_t)</label>
                        <input id="qd-qt" type="number" min="0" max="500" value="{{ $flowBalance['queue_debt_default']['Q_t'] }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-base font-extrabold text-slate-900">
                        <input id="qd-qt-range" type="range" min="0" max="100" value="{{ $flowBalance['queue_debt_default']['Q_t'] }}" class="w-full accent-slate-900">
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-1">
                        <label for="qd-at" class="block text-[10px] font-bold text-slate-600">New arrivals (A_t)</label>
                        <input id="qd-at" type="number" min="0" max="500" value="{{ $flowBalance['queue_debt_default']['A_t'] }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-base font-extrabold text-slate-900">
                        <input id="qd-at-range" type="range" min="0" max="100" value="{{ $flowBalance['queue_debt_default']['A_t'] }}" class="w-full accent-blue-600">
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-1">
                        <label for="qd-bt" class="block text-[10px] font-bold text-slate-600">Boarded (B_t)</label>
                        <input id="qd-bt" type="number" min="0" max="500" value="{{ $flowBalance['queue_debt_default']['B_t'] }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-base font-extrabold text-slate-900">
                        <input id="qd-bt-range" type="range" min="0" max="100" value="{{ $flowBalance['queue_debt_default']['B_t'] }}" class="w-full accent-emerald-600">
                    </div>
                </div>

                <div class="rounded-xl bg-slate-900 text-white p-3.5 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 block">Remaining queue (Q_{t+1})</span>
                        <span id="qd-result-next" class="font-display font-bold text-3xl text-rose-400">{{ $flowBalance['queue_debt_default']['Q_t_next'] }}</span>
                        <span class="text-xs text-slate-300 ml-1">unserved passengers</span>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] text-slate-400 block">Min Next-Bus Cap Needed</span>
                        <strong id="qd-result-cap" class="text-sm text-emerald-300">{{ $flowBalance['queue_debt_default']['min_required_next_bus_capacity'] }} pax</strong>
                        <p id="qd-result-vehicle" class="text-[10px] text-slate-300 mt-0.5">{{ $flowBalance['queue_debt_default']['recommended_vehicle_type'] }}</p>
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-bold text-slate-700 mb-1.5">Live Left-Behind Stop Backlog (unserved_passenger_demands)</h4>
                    <div id="cr-leftbehind-feed" class="space-y-1.5 max-h-40 overflow-y-auto text-xs">
                        @forelse($flowBalance['recent_left_behind'] as $lb)
                            <div class="p-2 rounded-lg border border-rose-200 bg-rose-50/60 flex items-center justify-between gap-2">
                                <span><strong>Route {{ $lb['route'] }}</strong> • {{ $lb['stop'] }} ({{ $lb['direction'] }}) • {{ $lb['event'] }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold">{{ $lb['left_behind_range'] }}</span>
                            </div>
                        @empty
                            <p class="text-[11px] text-slate-500 bg-slate-50 rounded-lg p-2 border border-slate-200">No live left-behind events yet — commuters can report from /commuter.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Bus Capacity Exchange & Segment Pressure Matrix -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-display font-bold text-base text-slate-900">Bus Capacity Exchange &amp; Segment Pressure Matrix</h3>
                        <p class="text-xs text-slate-500">Comparing segment-level passenger demand vs available bus capacity across active Sri Lankan corridors.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-sky-100 text-sky-900 text-[10px] font-bold">GIS + Demand Sync</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[10px]">
                            <tr>
                                <th class="px-3 py-2.5">Bus Segment</th>
                                <th class="px-3 py-2.5">Route / Sector</th>
                                <th class="px-3 py-2.5">Estimated Demand</th>
                                <th class="px-3 py-2.5">Available Capacity</th>
                                <th class="px-3 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody id="cr-capacity-exchange-body" class="divide-y divide-slate-100">
                            @foreach($flowBalance['capacity_exchange']['segments'] as $seg)
                                <tr>
                                    <td class="px-3 py-2.5 font-bold text-slate-900">{{ $seg['segment'] }}</td>
                                    <td class="px-3 py-2.5 text-slate-600">Rt {{ $seg['route'] }} • {{ $seg['sector_mix'] }}</td>
                                    <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $seg['estimated_demand'] }} @if($seg['live_left_behind'] > 0)<span class="text-[10px] text-rose-600">(+{{ $seg['live_left_behind'] }} left)</span>@endif</td>
                                    <td class="px-3 py-2.5 font-semibold text-slate-800">{{ $seg['available_capacity'] }}</td>
                                    <td class="px-3 py-2.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $seg['status'] === 'Balanced' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $seg['status'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if($section === 'dispatch')
        <!-- Human-in-the-Loop Dispatch Optimizer + Before vs Simulated After Comparison -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="font-display font-bold text-base text-slate-900">AI Dispatch Recommendations &amp; Bus Bunching</h3>
                        <p class="text-xs text-slate-500">Human-in-the-loop officer confirmation required — AI never auto-dispatches vehicles.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 text-[10px] font-bold">Officer Approval Required</span>
                </div>

                <div id="cr-dispatch-recs-list" class="space-y-2.5">
                    @foreach($flowBalance['dispatch']['recommendations'] as $rec)
                        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-xs text-slate-900">{{ $rec['headline'] }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $rec['priority'] === 'critical' ? 'bg-red-600 text-white' : 'bg-amber-500 text-white' }}">{{ $rec['issue_type'] }}</span>
                            </div>
                            <p class="text-[11px] text-slate-600">{{ $rec['detail'] }}</p>
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <span class="text-[11px] font-semibold text-indigo-900">🚌 {{ $rec['recommended_action'] }}</span>
                                <button type="button"
                                    class="cr-approve-dispatch-btn px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-sm transition cursor-pointer"
                                    data-id="{{ $rec['id'] }}"
                                    data-route="{{ $rec['route_number'] }}"
                                    data-corridor="{{ $rec['corridor'] }}"
                                    data-sector="{{ $rec['sector'] }}"
                                    data-action="{{ $rec['recommended_action'] }}">
                                    ✓ Approve &amp; Log Dispatch
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div id="cr-dispatch-approved-log" class="text-[11px] text-emerald-800 space-y-1"></div>
            </div>

            <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-display font-bold text-base text-slate-900">Before vs. Simulated After Impact</h3>
                        <p class="text-xs text-slate-500">Same-fleet capacity rebalancing across all 6 Flow Balance evaluation KPIs.</p>
                    </div>
                    <div class="flex items-center gap-1.5 text-xs">
                        <select id="sim-reserve-buses" class="rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold">
                            <option value="1">1 Reserve Bus</option>
                            <option value="2">2 Reserve Buses</option>
                        </select>
                        <select id="sim-headway-hold" class="rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold">
                            <option value="5">+5m Headway Sync</option>
                            <option value="8">+8m Headway Sync</option>
                        </select>
                        <button type="button" id="cr-run-sim-btn" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs cursor-pointer">Simulate</button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[10px]">
                            <tr>
                                <th class="px-3 py-2">Evaluation Metric (KPI)</th>
                                <th class="px-3 py-2">Before</th>
                                <th class="px-3 py-2">Simulated After</th>
                                <th class="px-3 py-2">Impact</th>
                            </tr>
                        </thead>
                        <tbody id="cr-sim-kpi-body" class="divide-y divide-slate-100">
                            @foreach($flowBalance['dispatch']['default_simulation']['kpis'] as $kpi)
                                <tr>
                                    <td class="px-3 py-2 font-semibold text-slate-800">{{ $kpi['label'] }}</td>
                                    <td class="px-3 py-2 text-rose-700 font-bold">{{ $kpi['before'] }}</td>
                                    <td class="px-3 py-2 text-emerald-700 font-bold">{{ $kpi['simulated'] }}</td>
                                    <td class="px-3 py-2 text-[11px] font-semibold text-indigo-700">{{ $kpi['delta'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-[10px] text-slate-400 italic">{{ $flowBalance['dispatch']['default_simulation']['disclaimer'] }}</p>
            </div>
        </div>

        <!-- Predictive Crowd Intelligence (Hourly Bar Chart) + Live Crowd Trust Card -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-display font-bold text-base text-slate-900">Predictive Crowd Intelligence &amp; Hourly Demand Forecast</h3>
                        <p class="text-xs text-slate-500">Morning peak (7:00–8:30 AM), school dismissal (1:30–2:30 PM), evening peak (4:30–6:30 PM) + rain/event multipliers.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <select id="pred-route" class="rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold">
                            <option value="138">Route 138</option>
                            <option value="01">Route 01</option>
                            <option value="122">Route 122</option>
                            <option value="02">Route 02</option>
                        </select>
                        <select id="pred-weather" class="rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold">
                            <option value="clear">☀️ Clear Weather</option>
                            <option value="rain">🌧️ Rain Surge (1.28x)</option>
                        </select>
                        <select id="pred-event" class="rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold">
                            <option value="none">Normal Day</option>
                            <option value="cricket_match">🏟️ Event / Exam (1.25x)</option>
                        </select>
                    </div>
                </div>

                <div id="cr-hourly-chart" class="h-44 flex items-end gap-1.5 pt-4 pb-1 px-2 rounded-xl bg-slate-50 border border-slate-200">
                    @foreach($flowBalance['crowd_predictions']['hourly_curve'] as $pt)
                        @php
                            $barColor = $pt['risk'] === 'critical' ? 'bg-red-600' : ($pt['risk'] === 'high' ? 'bg-orange-500' : ($pt['risk'] === 'moderate' ? 'bg-amber-400' : 'bg-emerald-500'));
                            $heightPct = min(100, max(6, round(($pt['demand_index'] / 135) * 100)));
                        @endphp
                        <div class="flex-1 flex flex-col items-center justify-end h-full gap-1 group" title="{{ $pt['hour'] }} • {{ $pt['phase'] }} (Index {{ $pt['demand_index'] }})">
                            <span class="text-[9px] font-bold text-slate-600 hidden sm:inline">{{ $pt['demand_index'] }}</span>
                            <div class="w-full rounded-t {{ $barColor }} transition-all duration-300" style="height: {{ $heightPct }}%"></div>
                            <span class="text-[8px] font-semibold text-slate-500 rotate-0">{{ substr($pt['hour'], 0, 2) }}</span>
                        </div>
                    @endforeach
                </div>

                <div id="cr-pred-alerts" class="grid grid-cols-1 md:grid-cols-3 gap-2">
                    @foreach($flowBalance['crowd_predictions']['proactive_alerts'] as $al)
                        <div class="p-2.5 rounded-xl border {{ $al['severity'] === 'critical' ? 'border-red-200 bg-red-50/70' : 'border-orange-200 bg-orange-50/70' }} text-xs">
                            <p class="font-bold text-slate-900 leading-snug">{{ $al['title'] }}</p>
                            <p class="text-[10px] text-slate-600 mt-1">{{ $al['window'] }} • {{ $al['driver'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Responsible AI Trust & 10-Min Deduplication Card -->
            <div class="lg:col-span-4 bg-slate-950 text-white rounded-2xl border border-slate-800 shadow-sm p-5 space-y-3 flex flex-col justify-between">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-display font-bold text-base">Live Crowd Intelligence Trust</h3>
                        <span id="cr-trust-tier" class="px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/30 text-[10px] font-bold">{{ $flowBalance['trust_summary']['confidence_tier'] }} confidence</span>
                    </div>
                    <p class="text-xs text-slate-400">10-minute deduplication window groups concurrent passenger sightings so 100 duplicate reports never trigger 100 false dispatches.</p>

                    <div class="grid grid-cols-2 gap-2.5 text-xs pt-1">
                        <div class="rounded-xl bg-slate-900 border border-slate-800 p-3">
                            <span class="text-[10px] text-slate-400 block">Total Reports</span>
                            <strong id="cr-trust-total" class="text-xl text-white">{{ $flowBalance['trust_summary']['total_reports'] }}</strong>
                        </div>
                        <div class="rounded-xl bg-slate-900 border border-slate-800 p-3">
                            <span class="text-[10px] text-slate-400 block">Independent Reports</span>
                            <strong id="cr-trust-indep" class="text-xl text-emerald-400">{{ $flowBalance['trust_summary']['independent_reports'] }}</strong>
                        </div>
                        <div class="rounded-xl bg-slate-900 border border-slate-800 p-3">
                            <span class="text-[10px] text-slate-400 block">Grouped Duplicates</span>
                            <strong id="cr-trust-dups" class="text-xl text-amber-300">{{ $flowBalance['trust_summary']['grouped_duplicates'] }}</strong>
                        </div>
                        <div class="rounded-xl bg-slate-900 border border-slate-800 p-3">
                            <span class="text-[10px] text-slate-400 block">Newest Report Age</span>
                            <strong id="cr-trust-age" class="text-xl text-sky-300">{{ $flowBalance['trust_summary']['age_newest_minutes'] }} min</strong>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl bg-slate-900/90 border border-slate-800 p-3 text-[11px] space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Operator / Crew Verified:</span>
                        <span id="cr-trust-crew" class="font-bold text-slate-200">{{ $flowBalance['trust_summary']['operator_crew_verified'] ? '🟢 Verified' : '⏳ Pending Crew Sync' }}</span>
                    </div>
                    <p class="text-[10px] text-slate-400">Non-GPS buses are labeled <strong class="text-slate-200">Last-Seen Location + Confidence</strong> (estimated via OSRM road geometry).</p>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const crowdColors = {
        low: '#10B981',
        medium: '#F59E0B',
        high: '#EA580C',
        overcrowded: '#DC2626',
    };

    const mapContainer = document.getElementById('control-map');
    const map = mapContainer ? L.map('control-map').setView([7.65, 80.35], 8) : null;
    if (map) {
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);
    }

    const busLayer = map ? L.layerGroup().addTo(map) : null;
    const flowLayer = map ? L.layerGroup().addTo(map) : null;
    let currentFlowBalance = @json($flowBalance);

    async function loadRoute(routeNumber) {
        if (!map) return;
        try {
            const resp = await fetch(`/api/transit/routes/${routeNumber}/geometry`);
            const data = await resp.json();
            if (data.polyline?.length > 1) {
                L.polyline(data.polyline, { color: data.color_hex || '#D97706', weight: 3.5, opacity: 0.72 }).addTo(map);
            }
        } catch (_) {}
    }

    function renderControlRoom(summary) {
        const setElText = (id, value) => {
            const el = document.getElementById(id);
            if (el) el.textContent = value;
        };

        setElText('kpi-active-buses', summary.kpis.active_buses);
        setElText('kpi-live-buses', summary.kpis.live_verified_buses);
        setElText('kpi-baseline-buses', summary.kpis.baseline_buses);
        setElText('kpi-shielded-scans', summary.kpis.privacy_shielded_scans);
        setElText('kpi-crowd-alerts', summary.kpis.crowd_alerts);
        setElText('kpi-shortages', summary.kpis.shortage_warnings);
        setElText('cr-agent-status', summary.agent_online
            ? '🟢 ADK Multi-Agent Online'
            : '🟡 Local Telemetry Mode');

        const fleetList = document.getElementById('fleet-source-list');
        if (fleetList) {
            if (!summary.active_buses || summary.active_buses.length === 0) {
                fleetList.innerHTML = `<div class="p-4 text-center rounded-xl border border-dashed border-slate-300 bg-slate-50 text-xs text-slate-600">No buses on map (100% Live Empty Mode). Waiting for live commuter sightings...</div>`;
            } else {
                fleetList.innerHTML = summary.active_buses.map(bus => {
                    const isLive = bus.data_source === 'LIVE_CROWD_VERIFIED';
                    const badge = isLive
                        ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">🟢 LIVE_CROWD_VERIFIED</span>'
                        : '<span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 text-[10px] font-semibold">🕒 BASELINE_SCHEDULE</span>';
                    return `
                        <div class="p-3 rounded-xl border ${isLive ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200 bg-slate-50'} flex items-center justify-between gap-2">
                            <div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded bg-ves-night text-amber-400 font-bold text-xs">${bus.route_number}</span>
                                    <span class="font-bold text-xs text-slate-900">${bus.bus_code}</span>
                                    ${badge}
                                </div>
                                <p class="text-[11px] text-slate-600 mt-1">${bus.nearest_landmark} • ${bus.direction} • ${bus.last_reported_human}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase text-white" style="background:${crowdColors[bus.crowd_level] || '#F59E0B'}">${bus.crowd_level}</span>
                        </div>
                    `;
                }).join('');
            }
        }

        if (busLayer) {
            busLayer.clearLayers();
            (summary.active_buses || []).forEach(bus => {
                const c = crowdColors[bus.crowd_level] || '#F59E0B';
                const isLive = bus.data_source === 'LIVE_CROWD_VERIFIED';
                L.circleMarker([bus.predicted_lat, bus.predicted_lng], {
                    radius: isLive ? 10 : 8,
                    color: isLive ? '#10B981' : '#0B1320',
                    weight: isLive ? 3 : 2,
                    fillColor: c,
                    fillOpacity: 0.95,
                }).bindPopup(`<b>Route ${bus.route_number}</b> (${bus.bus_code})<br>${bus.data_source}<br>${bus.nearest_landmark} • ${bus.crowd_level}`).addTo(busLayer);
            });
        }

        const tbody = document.getElementById('reports-table-body');
        if (tbody) {
            tbody.innerHTML = (summary.recent_reports || []).map(rep => `
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-bold text-slate-900">${rep.route_number}</td>
                    <td class="px-4 py-3 capitalize">${(rep.modality || '').replace('_', ' ')}</td>
                    <td class="px-4 py-3">${rep.nearest_landmark || ''} &rarr; ${rep.detected_destination || ''}</td>
                    <td class="px-4 py-3 capitalize font-semibold">${rep.crowd_level}</td>
                    <td class="px-4 py-3">${rep.privacy_shield_applied ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold">🛡️ ${rep.privacy_mask_count} masked</span>` : '<span class="text-slate-400">N/A (text/voice)</span>'}</td>
                    <td class="px-4 py-3 max-w-xs truncate text-slate-600">${rep.raw_input || ''}</td>
                    <td class="px-4 py-3 text-slate-400">${rep.created_human}</td>
                </tr>
            `).join('');
        }
    }

    async function refreshSummary() {
        try {
            const resp = await fetch('/api/control-room/summary');
            const summary = await resp.json();
            renderControlRoom(summary);
        } catch (err) {
            console.warn('Control room sync error', err);
        }
    }

    document.getElementById('cr-reset-empty-btn')?.addEventListener('click', async () => {
        await fetch('/api/transit/fleet/reset-empty', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
        await refreshSummary();
    });

    document.getElementById('cr-restore-baseline-btn')?.addEventListener('click', async () => {
        await fetch('/api/transit/fleet/restore-baseline', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
        await refreshSummary();
    });

    document.getElementById('cr-refresh-btn')?.addEventListener('click', () => {
        refreshSummary();
        refreshFlowBalance();
    });

    // Flow Balance LK Controllers (Overlays, Queue Debt Simulator, Dispatch Optimizer & Crowd Predictions)
    function renderCrOverlays() {
        if (!flowLayer) return;
        flowLayer.clearLayers();
        const layers = currentFlowBalance?.capacity_exchange?.overlay_layers || {};
        const enabled = Array.from(document.querySelectorAll('.cr-flow-overlay:checked')).map(el => el.value);
        const palette = {
            passenger_queue_heatmap: '#F59E0B',
            bus_occupancy: '#10B981',
            left_behind_zones: '#E11D48',
            capacity_deficit_zones: '#DC2626',
            bus_bunching_zones: '#9333EA',
            predicted_demand_zones: '#0284C7',
        };
        enabled.forEach(key => {
            (layers[key] || []).forEach(pt => {
                if (pt.lat === undefined || pt.lng === undefined) return;
                const col = pt.tier?.color || palette[key] || '#0284C7';
                L.circleMarker([pt.lat, pt.lng], {
                    radius: 15,
                    color: col,
                    weight: 2,
                    fillColor: col,
                    fillOpacity: 0.28,
                }).bindPopup(`<b>${key.replaceAll('_', ' ').toUpperCase()}</b><br>${pt.label || pt.segment || pt.note || ''}`).addTo(flowLayer);
            });
        });
    }

    document.querySelectorAll('.cr-flow-overlay').forEach(cb => cb.addEventListener('change', renderCrOverlays));

    let qdTimer = null;
    async function syncQueueDebt(source = 'number') {
        const qtEl = document.getElementById('qd-qt');
        const atEl = document.getElementById('qd-at');
        const btEl = document.getElementById('qd-bt');
        const qtR = document.getElementById('qd-qt-range');
        const atR = document.getElementById('qd-at-range');
        const btR = document.getElementById('qd-bt-range');
        if (!qtEl || !atEl || !btEl) return;

        if (source === 'range') {
            qtEl.value = qtR.value;
            atEl.value = atR.value;
            btEl.value = btR.value;
        } else {
            qtR.value = Math.min(100, Number(qtEl.value || 0));
            atR.value = Math.min(100, Number(atEl.value || 0));
            btR.value = Math.min(100, Number(btEl.value || 0));
        }

        const q0 = Math.max(0, Number(qtEl.value || 0));
        const a0 = Math.max(0, Number(atEl.value || 0));
        const b0 = Math.max(0, Number(btEl.value || 0));
        const nextEl = document.getElementById('qd-result-next');
        if (nextEl) nextEl.textContent = Math.max(0, q0 + a0 - b0);

        clearTimeout(qdTimer);
        qdTimer = setTimeout(async () => {
            try {
                const resp = await fetch('/api/transit/queue-debt', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ Q_t: q0, A_t: a0, B_t: b0, route: '138', stop: 'Pannipitiya' }),
                });
                const d = await resp.json();
                if (nextEl) nextEl.textContent = d.Q_t_next;
                const capEl = document.getElementById('qd-result-cap');
                const vehEl = document.getElementById('qd-result-vehicle');
                if (capEl) capEl.textContent = `${d.min_required_next_bus_capacity} pax`;
                if (vehEl) vehEl.textContent = d.recommended_vehicle_type;
            } catch (_) {}
        }, 120);
    }

    ['qd-qt', 'qd-at', 'qd-bt'].forEach(id => document.getElementById(id)?.addEventListener('input', () => syncQueueDebt('number')));
    ['qd-qt-range', 'qd-at-range', 'qd-bt-range'].forEach(id => document.getElementById(id)?.addEventListener('input', () => syncQueueDebt('range')));

    function renderSimKpis(sim) {
        const tbody = document.getElementById('cr-sim-kpi-body');
        if (!tbody || !sim?.kpis) return;
        tbody.innerHTML = sim.kpis.map(k => `
            <tr>
                <td class="px-3 py-2 font-semibold text-slate-800">${k.label}</td>
                <td class="px-3 py-2 text-rose-700 font-bold">${k.before}</td>
                <td class="px-3 py-2 text-emerald-700 font-bold">${k.simulated}</td>
                <td class="px-3 py-2 text-[11px] font-semibold text-indigo-700">${k.delta}</td>
            </tr>
        `).join('');
    }

    document.getElementById('cr-run-sim-btn')?.addEventListener('click', async () => {
        const reserveBuses = Number(document.getElementById('sim-reserve-buses').value || 1);
        const headwayHold = Number(document.getElementById('sim-headway-hold').value || 5);
        const resp = await fetch('/api/control-room/dispatch-simulate', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ route_number: '138', reserve_buses: reserveBuses, headway_hold_minutes: headwayHold }),
        });
        renderSimKpis(await resp.json());
    });

    function bindDispatchApproveButtons() {
        document.querySelectorAll('.cr-approve-dispatch-btn').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                btn.textContent = 'Logging Officer Approval...';
                try {
                    const resp = await fetch('/api/control-room/dispatch-approve', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({
                            recommendation_id: btn.dataset.id,
                            route_number: btn.dataset.route,
                            corridor: btn.dataset.corridor,
                            sector: btn.dataset.sector,
                            recommended_action: btn.dataset.action,
                        }),
                    });
                    const data = await resp.json();
                    btn.textContent = '✓ Officer Approved';
                    btn.className = 'px-3 py-1 rounded-lg bg-slate-800 text-emerald-300 font-bold text-[11px]';
                    const logEl = document.getElementById('cr-dispatch-approved-log');
                    if (logEl && data.decision) {
                        logEl.innerHTML = `<div class="p-2 rounded-lg bg-emerald-50 border border-emerald-200">✓ Logged ${data.decision.recommendation_id} (Route ${data.decision.route_number}) by ${data.decision.approved_by}</div>` + logEl.innerHTML;
                    }
                } catch (_) {
                    btn.disabled = false;
                    btn.textContent = '✓ Approve & Log Dispatch';
                }
            });
        });
    }

    async function refreshCrowdPredictions() {
        const route = document.getElementById('pred-route')?.value || '138';
        const weather = document.getElementById('pred-weather')?.value || 'clear';
        const specialEvent = document.getElementById('pred-event')?.value || 'none';
        try {
            const resp = await fetch(`/api/transit/crowd-predictions?route_number=${encodeURIComponent(route)}&weather=${encodeURIComponent(weather)}&special_event=${encodeURIComponent(specialEvent)}`);
            const pred = await resp.json();
            const chartEl = document.getElementById('cr-hourly-chart');
            if (chartEl && pred.hourly_curve) {
                chartEl.innerHTML = pred.hourly_curve.map(pt => {
                    const barColor = pt.risk === 'critical' ? 'bg-red-600' : (pt.risk === 'high' ? 'bg-orange-500' : (pt.risk === 'moderate' ? 'bg-amber-400' : 'bg-emerald-500'));
                    const hPct = Math.min(100, Math.max(6, Math.round((pt.demand_index / 135) * 100)));
                    return `<div class="flex-1 flex flex-col items-center justify-end h-full gap-1" title="${pt.hour} • ${pt.phase} (Index ${pt.demand_index})"><span class="text-[9px] font-bold text-slate-600 hidden sm:inline">${pt.demand_index}</span><div class="w-full rounded-t ${barColor} transition-all duration-300" style="height:${hPct}%"></div><span class="text-[8px] font-semibold text-slate-500">${pt.hour.slice(0, 2)}</span></div>`;
                }).join('');
            }
            const alertsEl = document.getElementById('cr-pred-alerts');
            if (alertsEl && pred.proactive_alerts) {
                alertsEl.innerHTML = pred.proactive_alerts.slice(0, 3).map(al => `
                    <div class="p-2.5 rounded-xl border ${al.severity === 'critical' ? 'border-red-200 bg-red-50/70' : 'border-orange-200 bg-orange-50/70'} text-xs">
                        <p class="font-bold text-slate-900 leading-snug">${al.title}</p>
                        <p class="text-[10px] text-slate-600 mt-1">${al.window} • {{ $al['driver'] ?? '' }}</p>
                    </div>
                `).join('');
            }
        } catch (_) {}
    }

    ['pred-route', 'pred-weather', 'pred-event'].forEach(id => document.getElementById(id)?.addEventListener('change', refreshCrowdPredictions));

    async function refreshFlowBalance() {
        try {
            const resp = await fetch('/api/control-room/flow-balance');
            currentFlowBalance = await resp.json();
            renderCrOverlays();

            const exBody = document.getElementById('cr-capacity-exchange-body');
            if (exBody && currentFlowBalance.capacity_exchange?.segments) {
                exBody.innerHTML = currentFlowBalance.capacity_exchange.segments.map(seg => `
                    <tr>
                        <td class="px-3 py-2.5 font-bold text-slate-900">${seg.segment}</td>
                        <td class="px-3 py-2.5 text-slate-600">Rt ${seg.route} • ${seg.sector_mix}</td>
                        <td class="px-3 py-2.5 font-semibold text-slate-900">${seg.estimated_demand}${seg.live_left_behind > 0 ? ` <span class="text-[10px] text-rose-600">(+${seg.live_left_behind} left)</span>` : ''}</td>
                        <td class="px-3 py-2.5 font-semibold text-slate-800">${seg.available_capacity}</td>
                        <td class="px-3 py-2.5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${seg.status === 'Balanced' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${seg.status}</span></td>
                    </tr>
                `).join('');
            }

            const lbFeed = document.getElementById('cr-leftbehind-feed');
            if (lbFeed && currentFlowBalance.recent_left_behind) {
                lbFeed.innerHTML = currentFlowBalance.recent_left_behind.length
                    ? currentFlowBalance.recent_left_behind.map(lb => `<div class="p-2 rounded-lg border border-rose-200 bg-rose-50/60 flex items-center justify-between gap-2"><span><strong>Route ${lb.route}</strong> • ${lb.stop} (${lb.direction}) • ${lb.event}</span><span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold">${lb.left_behind_range}</span></div>`).join('')
                    : '<p class="text-[11px] text-slate-500 bg-slate-50 rounded-lg p-2 border border-slate-200">No live left-behind events yet — commuters can report from /commuter.</p>';
            }

            const t = currentFlowBalance.trust_summary;
            if (t) {
                const tierEl = document.getElementById('cr-trust-tier');
                const totEl = document.getElementById('cr-trust-total');
                const indEl = document.getElementById('cr-trust-indep');
                const dupEl = document.getElementById('cr-trust-dups');
                const ageEl = document.getElementById('cr-trust-age');
                const crewEl = document.getElementById('cr-trust-crew');
                if (tierEl) tierEl.textContent = `${t.confidence_tier} confidence`;
                if (totEl) totEl.textContent = t.total_reports;
                if (indEl) indEl.textContent = t.independent_reports;
                if (dupEl) dupEl.textContent = t.grouped_duplicates;
                if (ageEl) ageEl.textContent = `${t.age_newest_minutes} min`;
                if (crewEl) crewEl.textContent = t.operator_crew_verified ? '🟢 Verified' : '⏳ Pending Crew Sync';
            }
        } catch (_) {}
    }

    if (map) {
        @foreach($summary['route_summaries'] as $r)
            loadRoute('{{ $r['route_number'] }}');
        @endforeach
    }
    renderControlRoom(@json($summary));
    renderCrOverlays();
    bindDispatchApproveButtons();
    setInterval(() => {
        refreshSummary();
        refreshFlowBalance();
    }, 10000);
})();
</script>
@endpush