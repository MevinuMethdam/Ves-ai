@extends('layouts.ves')

@section('title', 'Ves AI — NTC / SLTB Government Control Room')

@section('content')
<style>
    /* Matches Commuter Page Floating Glass Pill Sidebar Exactly */
    .vrs-floating-sidebar {
        position: fixed;
        left: 1.25rem;
        top: 13.5rem;
        z-index: 1000;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        align-items: flex-start;
    }

    #control-map {
        position: relative;
        z-index: 1;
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
        background: rgba(255, 255, 255, 0.55);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.75);
        color: #475569;
        cursor: pointer;
        overflow: hidden;
        text-decoration: none;
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.06);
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
        background: rgba(255, 255, 255, 0.92);
        border-color: rgba(255, 255, 255, 0.95);
        color: #1e293b;
        box-shadow: 0 12px 32px -8px rgba(31, 38, 135, 0.14);
    }

    .vrs-nav-icon:hover .vrs-nav-label {
        opacity: 1;
        transform: translateX(0);
    }

    .vrs-nav-icon.active {
        background: linear-gradient(135deg, #6366f1 0%, #3b82f6 55%, #38bdf8 100%);
        color: #ffffff;
        border-color: rgba(255, 255, 255, 0.35);
        box-shadow: 0 12px 24px -8px rgba(99, 102, 241, 0.45);
    }

    .vrs-nav-icon.active:hover {
        background: linear-gradient(135deg, #4f46e5 0%, #2563eb 55%, #0ea5e9 100%);
        color: #ffffff;
        border-color: rgba(255, 255, 255, 0.45);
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
        [
            'key' => 'timekeeper-logs',
            'label' => 'Timekeeper Stand Logs',
            'route' => route('control-room.timekeeper-logs'),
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
            @elseif($item['key'] === 'timekeeper-logs')
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="8" height="4" x="8" y="2" rx="1" ry="1"/>
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                    <path d="M12 11v4"/>
                    <path d="M12 15l2 2"/>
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
               class="px-3.5 py-2 rounded-full text-xs font-bold whitespace-nowrap transition {{ $isActive ? 'bg-gradient-to-r from-indigo-500 via-blue-500 to-sky-400 text-white shadow-[0_8px_20px_-6px_rgba(99,102,241,0.45)]' : 'bg-white/50 backdrop-blur-xl text-[#1e293b] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)]' }}">
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</div>

<div class="max-w-7xl mx-auto md:pl-24 px-4 sm:px-6 py-5">
    <!-- Frosted Glass Main Canvas Wrapper -->
    <div class="relative font-sans z-0 min-h-[calc(100vh-7rem)] bg-slate-50/80 backdrop-blur-[24px] rounded-[32px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] overflow-hidden p-6 sm:p-7">
        <!-- Subtle Dot Pattern & Ambient Radial Glows -->
        <div class="absolute inset-0 z-[-3] opacity-[0.03] pointer-events-none mix-blend-multiply"
             style="background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjQiIGhlaWdodD0iMjQiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMiIgY3k9IjIiIHI9IjEuNSIgZmlsbD0iIzBmMzQ2MCIvPjwvc3ZnPg==');">
        </div>
        <div class="absolute top-[-20%] left-[-10%] w-[60vw] h-[60vw] rounded-full bg-gradient-to-br from-sky-200/25 to-slate-300/20 blur-[120px] pointer-events-none z-[-2]"></div>
        <div class="absolute bottom-[-20%] right-[-10%] w-[70vw] h-[70vw] rounded-full bg-gradient-to-tl from-indigo-200/20 to-sky-200/25 blur-[140px] pointer-events-none z-[-2]"></div>

        <div class="relative z-10 w-full flex flex-col gap-6">
            @if($section === 'overview')
                <!-- Top Glass Welcome & Command Banner -->
                <div class="relative overflow-hidden bg-white/30 backdrop-blur-2xl px-7 py-6 rounded-[32px] shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] border border-white/50 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                    <div class="absolute top-[-50%] right-[-5%] w-[300px] h-[300px] bg-gradient-to-br from-sky-200/30 to-indigo-200/20 rounded-full blur-[60px] pointer-events-none"></div>
                    <div class="absolute bottom-[-50%] right-[18%] w-[200px] h-[200px] bg-gradient-to-br from-slate-200/35 to-sky-200/25 rounded-full blur-[50px] pointer-events-none"></div>

                    <div class="relative z-10">
                        <div class="flex flex-wrap items-center gap-2.5 mb-2">
                            <span class="px-3 py-1 rounded-full bg-sky-500/15 text-sky-700 text-[11px] font-bold tracking-wide border border-sky-400/30 backdrop-blur-sm">
                                GOVERNMENT DIGITALISATION
                            </span>
                            <span class="text-[12px] font-semibold text-slate-500">NTC / SLTB Operations Command</span>
                        </div>
                        <h1 class="text-[22px] sm:text-[26px] font-bold text-[#1e293b] tracking-tight leading-tight">
                            Public Transit Crowd &amp; Headway Control Room
                        </h1>
                        <p class="text-[13px] sm:text-[14px] text-slate-600 font-medium max-w-2xl leading-relaxed mt-1.5">
                            Distinguishing live crowd-verified telemetry from baseline schedules across all <strong class="text-sky-600">9 provinces</strong> of Sri Lanka.
                        </p>
                    </div>

                    <div class="relative z-10 flex flex-wrap items-center gap-2.5 shrink-0">
                        <span id="cr-agent-status" class="px-3.5 py-2 rounded-2xl bg-white/50 backdrop-blur-md border border-white/70 text-[12px] font-semibold text-[#1e293b] shadow-sm">
                            {{ $summary['agent_online'] ? '🟢 ADK Multi-Agent Online' : '🟡 Local Telemetry Mode' }}
                        </span>
                        <button type="button" id="cr-reset-empty-btn" class="px-3.5 py-2 rounded-2xl bg-rose-500/90 hover:bg-rose-600 text-white font-bold text-[12px] shadow-[0_8px_20px_-6px_rgba(244,63,94,0.45)] border border-rose-400/50 transition cursor-pointer">
                            Reset to 100% Live Empty Mode
                        </button>
                        <button type="button" id="cr-restore-baseline-btn" class="px-3.5 py-2 rounded-2xl bg-white/50 hover:bg-white/75 backdrop-blur-md text-[#1e293b] font-semibold text-[12px] border border-white/70 shadow-sm transition cursor-pointer">
                            Restore Baseline Fleet
                        </button>
                        <button type="button" id="cr-refresh-btn" class="px-4 py-2 rounded-2xl bg-sky-500/90 hover:bg-sky-600 text-white font-bold text-[12px] shadow-[0_10px_25px_-5px_rgba(2,132,199,0.35)] border border-sky-400/50 transition cursor-pointer">
                            Sync
                        </button>
                    </div>
                </div>

                <!-- KPI Strip (Glass Stat Cards + Indigo/Sky Hero Card) -->
                <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
                    <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                        <p class="text-[13px] font-medium text-slate-500 leading-tight">Active Fleet</p>
                        <p id="kpi-active-buses" class="text-[24px] font-bold text-[#1e293b] tracking-tight mt-2">{{ $summary['kpis']['active_buses'] }}</p>
                    </div>
                    <div class="relative overflow-hidden bg-gradient-to-br from-indigo-500 via-blue-500 to-sky-400 p-5 rounded-[24px] text-white shadow-[0_16px_32px_-12px_rgba(99,102,241,0.4)] hover:-translate-y-1 transition-transform duration-300 cursor-default border border-white/25">
                        <div class="absolute top-[-35%] right-[-25%] w-[110px] h-[110px] rounded-full border-[16px] border-white/10 pointer-events-none"></div>
                        <p class="relative z-10 text-[12px] font-semibold text-white/90 leading-tight">🟢 Live Crowd Verified</p>
                        <p id="kpi-live-buses" class="relative z-10 text-[24px] font-extrabold text-white tracking-tight mt-2 drop-shadow-sm">{{ $summary['kpis']['live_verified_buses'] }}</p>
                    </div>
                    <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                        <p class="text-[13px] font-medium text-slate-500 leading-tight">🕒 Baseline Schedule</p>
                        <p id="kpi-baseline-buses" class="text-[24px] font-bold text-[#1e293b] tracking-tight mt-2">{{ $summary['kpis']['baseline_buses'] }}</p>
                    </div>
                    <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                        <p class="text-[13px] font-medium text-slate-500 leading-tight">Privacy-Shielded Scans</p>
                        <p id="kpi-shielded-scans" class="text-[24px] font-bold text-teal-600 tracking-tight mt-2">{{ $summary['kpis']['privacy_shielded_scans'] }}</p>
                    </div>
                    <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                        <p class="text-[13px] font-medium text-slate-500 leading-tight">Crowd Heat Alerts</p>
                        <p id="kpi-crowd-alerts" class="text-[24px] font-bold text-amber-600 tracking-tight mt-2">{{ $summary['kpis']['crowd_alerts'] }}</p>
                    </div>
                    <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                        <p class="text-[13px] font-medium text-slate-500 leading-tight">Shortage Warnings</p>
                        <p id="kpi-shortages" class="text-[24px] font-bold text-rose-600 tracking-tight mt-2">{{ $summary['kpis']['shortage_warnings'] }}</p>
                    </div>
                </div>

                <!-- Alerts Row: Bus Shortage Warnings + Crowd Heat Alerts -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white/40 backdrop-blur-xl rounded-[28px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-[16px] font-bold text-[#1e293b] tracking-tight flex items-center gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.6)]"></span>
                                <span>Bus Shortage &amp; Headway Gap Warnings</span>
                            </h2>
                            <span class="text-[11px] font-semibold text-slate-400">SLTB / NTC Dispatch</span>
                        </div>
                        <div id="shortage-warnings-list" class="space-y-3">
                            @forelse($summary['shortage_warnings'] as $warning)
                                <div class="p-4 rounded-[20px] border border-rose-200/70 bg-rose-50/50 backdrop-blur-sm space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-[13px] text-[#1e293b]">Route {{ $warning['route_number'] }} — {{ $warning['route_name'] }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-rose-500 text-white text-[11px] font-bold shadow-sm">{{ $warning['active_count'] }} Active</span>
                                    </div>
                                    <p class="text-[12px] text-rose-700 font-medium">{{ $warning['reason'] }}</p>
                                    <p class="text-[11px] font-semibold text-slate-600">Recommended Action: {{ $warning['recommended_action'] }}</p>
                                </div>
                            @empty
                                <p class="text-[12px] font-medium text-emerald-700 bg-emerald-100/50 backdrop-blur-sm border border-emerald-200/60 rounded-[20px] p-4">All monitored corridors have balanced bus frequency.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-white/40 backdrop-blur-xl rounded-[28px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-[16px] font-bold text-[#1e293b] tracking-tight flex items-center gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shadow-[0_0_8px_rgba(245,158,11,0.6)]"></span>
                                <span>Crowd Heat Alerts</span>
                            </h2>
                            <span class="text-[11px] font-semibold text-slate-400">High &amp; Overcrowded Units</span>
                        </div>
                        <div id="crowd-heat-list" class="space-y-3">
                            @forelse($summary['crowd_heat_alerts'] as $alert)
                                <div class="p-4 rounded-[20px] border {{ $alert['severity'] === 'critical' ? 'border-rose-200/70 bg-rose-50/50' : 'border-amber-200/70 bg-amber-50/50' }} backdrop-blur-sm flex items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full bg-sky-500/90 text-white font-bold text-[11px]">Route {{ $alert['route_number'] }}</span>
                                            <span class="font-bold text-[13px] text-[#1e293b]">{{ $alert['bus_code'] }}</span>
                                            <span class="text-[12px] text-slate-600">at <strong>{{ $alert['landmark'] }}</strong></span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 font-medium mt-1">{{ $alert['direction'] }} • Reported {{ $alert['reported_ago'] }}</p>
                                    </div>
                                    <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase shadow-sm {{ $alert['severity'] === 'critical' ? 'bg-rose-500 text-white' : 'bg-amber-500 text-white' }}">
                                        {{ $alert['crowd_level'] }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-[12px] font-medium text-slate-500 bg-white/40 rounded-[20px] p-4 border border-white/50">No high-crowd alerts right now.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Dedicated Live SLTB Passenger Safety, Left-Behind & Voice Rescue Table (Glass Table Theme) -->
                <div class="bg-white/30 backdrop-blur-2xl rounded-[32px] shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] border border-white/50 overflow-hidden flex flex-col">
                    <div class="p-7 pb-5 border-b border-white/30 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse shadow-[0_0_8px_rgba(244,63,94,0.6)]"></span>
                            <div>
                                <h2 class="text-[18px] font-bold text-[#1e293b] tracking-tight">Live SLTB Passenger Safety &amp; Incident Feed</h2>
                                <p class="text-[13px] text-slate-500 mt-0.5 font-medium">100% real-time commuter submissions (Left-Behind, Voice Help &amp; Safety Incidents) — auto-captured timestamps &amp; SHA-256 IDs.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span id="cr-sltb-new-count" class="px-3 py-1 rounded-full bg-rose-500/90 text-white text-[11px] font-bold shadow-sm">
                                {{ $summary['kpis']['sltb_new_incidents'] ?? 0 }} NEW_INCIDENT
                            </span>
                            <span class="text-[12px] font-medium text-slate-500">Auto-syncs every 5s</span>
                        </div>
                    </div>
                    <div id="cr-sltb-incident-feed" class="overflow-x-auto max-h-[460px] overflow-y-auto px-6 py-4"></div>
                </div>
            @endif

            @if($section === 'fleet')
                <!-- Fleet Map + Active Bus Source Breakdown -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-7 bg-white/40 backdrop-blur-xl rounded-[28px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] overflow-hidden">
                        <div class="px-4 py-3 bg-white/40 backdrop-blur-md border-b border-white/40 flex flex-wrap items-center gap-2.5 text-[11px]">
                            <span class="font-bold text-slate-500 uppercase tracking-wider text-[10px]">Flow Overlays:</span>
                            <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-amber-700"><input type="checkbox" class="cr-flow-overlay accent-amber-500" value="passenger_queue_heatmap" checked>Queue Heatmap</label>
                            <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-emerald-700"><input type="checkbox" class="cr-flow-overlay accent-emerald-500" value="bus_occupancy">Bus Occupancy</label>
                            <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-rose-700"><input type="checkbox" class="cr-flow-overlay accent-rose-500" value="left_behind_zones" checked>Left-Behind Zones</label>
                            <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-red-700"><input type="checkbox" class="cr-flow-overlay accent-red-500" value="capacity_deficit_zones">Capacity Deficit</label>
                            <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-indigo-700"><input type="checkbox" class="cr-flow-overlay accent-indigo-500" value="bus_bunching_zones" checked>Bus Bunching Zones</label>
                            <label class="inline-flex items-center gap-1 cursor-pointer font-semibold text-sky-700"><input type="checkbox" class="cr-flow-overlay accent-sky-500" value="predicted_demand_zones">Predicted Demand</label>
                        </div>
                        <div id="control-map" class="w-full h-[380px]"></div>
                    </div>

                    <div class="lg:col-span-5 bg-white/40 backdrop-blur-xl rounded-[28px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-[16px] font-bold text-[#1e293b] tracking-tight">Active Fleet Telemetry &amp; Data Source</h2>
                            <button type="button" id="cr-refresh-btn" class="px-3.5 py-1.5 rounded-2xl bg-sky-500/90 hover:bg-sky-600 text-white font-bold text-[12px] shadow-[0_8px_20px_-6px_rgba(2,132,199,0.4)] border border-sky-400/50 transition cursor-pointer">
                                Sync
                            </button>
                        </div>
                        <div id="fleet-source-list" class="space-y-2.5 max-h-[360px] overflow-y-auto pr-1"></div>
                    </div>
                </div>

                <!-- Corridor Health Matrix -->
                <div class="bg-white/40 backdrop-blur-xl rounded-[28px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] p-6 space-y-4">
                    <h2 class="text-[17px] font-bold text-[#1e293b] tracking-tight">Corridor Health Matrix</h2>
                    <div id="route-matrix" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach($summary['route_summaries'] as $r)
                            <div class="p-4 rounded-[24px] border border-white/60 bg-white/45 backdrop-blur-md shadow-[0_8px_32px_0_rgba(31,38,135,0.04)] hover:-translate-y-1 transition-transform duration-300">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-[14px] text-[#1e293b]">Route {{ $r['route_number'] }}</span>
                                    <span class="text-[12px] font-semibold text-slate-600">{{ $r['active_bus_count'] }} Buses</span>
                                </div>
                                <p class="text-[12px] font-semibold text-slate-700 mt-1">{{ $r['origin'] }} ↔ {{ $r['destination'] }}</p>
                                <p class="text-[11px] text-sky-600 font-semibold mt-0.5">{{ $r['provinces'] ?? 'Sri Lanka' }}</p>
                                <div class="flex flex-wrap gap-1.5 mt-3 text-[10px] font-bold">
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100/70 text-rose-700">Over: {{ $r['overcrowded_count'] }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100/70 text-amber-700">High: {{ $r['high_crowd_count'] }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-white/60 text-slate-600 border border-white/60">Reports: {{ $r['reports_count'] }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($section === 'reports')
                <!-- Dedicated Live SLTB Passenger Safety, Left-Behind & Voice Rescue Table (Glass Table Theme) -->
                <div class="bg-white/30 backdrop-blur-2xl rounded-[32px] shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] border border-white/50 overflow-hidden flex flex-col">
                    <div class="p-7 pb-5 border-b border-white/30 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse shadow-[0_0_8px_rgba(244,63,94,0.6)]"></span>
                            <div>
                                <h2 class="text-[18px] font-bold text-[#1e293b] tracking-tight">Live SLTB Passenger Safety &amp; Incident Feed</h2>
                                <p class="text-[13px] text-slate-500 mt-0.5 font-medium">Real-time Left-Behind, Voice Help &amp; SLTB Safety submissions with tamper-proof timestamps.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span id="cr-sltb-new-count" class="px-3 py-1 rounded-full bg-rose-500/90 text-white text-[11px] font-bold shadow-sm">
                                {{ $summary['kpis']['sltb_new_incidents'] ?? 0 }} NEW_INCIDENT
                            </span>
                            <span class="text-[12px] font-medium text-slate-500">Auto-syncs every 5s</span>
                        </div>
                    </div>
                    <div id="cr-sltb-incident-feed" class="overflow-x-auto px-6 py-4"></div>
                </div>

                <!-- Real-Time Commuter Reports Table (Glass Table Theme) -->
                <div class="bg-white/30 backdrop-blur-2xl rounded-[32px] shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] border border-white/50 overflow-hidden flex flex-col">
                    <div class="p-7 pb-5 border-b border-white/30 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="text-[18px] font-bold text-[#1e293b] tracking-tight">Real-Time Commuter &amp; Camera Reports</h2>
                            <p class="text-[13px] text-slate-500 mt-0.5 font-medium">Live crowd telemetry reports directly from commuters</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-[12px] font-medium text-slate-500">Auto-syncs every 10s</span>
                            <button type="button" id="cr-refresh-btn" class="px-3.5 py-1.5 rounded-2xl bg-sky-500/90 hover:bg-sky-600 text-white font-bold text-[12px] shadow-[0_8px_20px_-6px_rgba(2,132,199,0.4)] border border-sky-400/50 transition cursor-pointer">
                                Sync
                            </button>
                        </div>
                    </div>
                    <div class="overflow-x-auto px-8 py-4">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Route</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Modality</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Landmark &rarr; Dest</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Crowd</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Privacy Shield</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Report</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Time</th>
                                </tr>
                            </thead>
                            <tbody id="reports-table-body"></tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if($section === 'flow-balance')
                <!-- VES AI – FLOW BALANCE LK: GLASS WELCOME-STYLE HERO BANNER -->
                <div class="relative overflow-hidden bg-white/30 backdrop-blur-2xl px-7 py-6 rounded-[32px] shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] border border-white/50 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                    <div class="absolute top-[-50%] right-[-5%] w-[300px] h-[300px] bg-gradient-to-br from-sky-200/30 to-indigo-200/20 rounded-full blur-[60px] pointer-events-none"></div>
                    <div class="absolute bottom-[-50%] right-[18%] w-[200px] h-[200px] bg-gradient-to-br from-slate-200/35 to-sky-200/25 rounded-full blur-[50px] pointer-events-none"></div>

                    <div class="relative z-10">
                        <div class="flex flex-wrap items-center gap-2.5 mb-2">
                            <span class="px-3 py-1 rounded-full bg-sky-500/15 text-sky-700 text-[11px] font-bold tracking-wide border border-sky-400/30">VES AI – FLOW BALANCE LK</span>
                            <span class="text-[12px] font-semibold text-slate-500">Combined Public + Private Bus Capacity Balancing</span>
                        </div>
                        <h2 class="text-[20px] sm:text-[24px] font-bold text-[#1e293b] tracking-tight leading-tight">National Passenger Demand &amp; Bus Capacity Balancing Network</h2>
                        <p class="text-[13px] text-slate-600 font-medium mt-1.5 max-w-2xl leading-relaxed">CBSL PULSE 2025 Fleet Context: integrating both <strong class="text-sky-600">SLTB &amp; Private operators</strong> into unified human-in-the-loop headway optimization.</p>
                    </div>

                    <div class="relative z-10 grid grid-cols-3 gap-3 shrink-0 text-center">
                        <div class="rounded-[20px] bg-white/50 backdrop-blur-md border border-white/70 px-4 py-3 shadow-sm">
                            <span class="text-[11px] font-semibold text-slate-500 block">SLTB Daily Fleet</span>
                            <strong class="text-[20px] font-bold text-[#1e293b]">{{ number_format($flowBalance['fleet_context']['sltb_daily_fleet']) }}</strong>
                        </div>
                        <div class="rounded-[20px] bg-white/50 backdrop-blur-md border border-white/70 px-4 py-3 shadow-sm">
                            <span class="text-[11px] font-semibold text-slate-500 block">Private Daily Fleet</span>
                            <strong class="text-[20px] font-bold text-sky-600">{{ number_format($flowBalance['fleet_context']['private_daily_fleet']) }}</strong>
                        </div>
                        <div class="rounded-[20px] bg-gradient-to-br from-indigo-500 via-blue-500 to-sky-400 border border-white/25 px-4 py-3 text-white shadow-[0_12px_24px_-8px_rgba(99,102,241,0.4)]">
                            <span class="text-[11px] font-semibold text-white/85 block">Combined Total</span>
                            <strong class="text-[20px] font-extrabold text-white">{{ number_format($flowBalance['fleet_context']['total_daily_fleet']) }}</strong>
                        </div>
                    </div>
                </div>

                <!-- Queue Debt Simulator + Segment Pressure Matrix -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <!-- Interactive Queue Debt Simulator (Formula: Q_{t+1} = max(0, Q_t + A_t - B_t)) -->
                    <div class="lg:col-span-5 bg-white/40 backdrop-blur-xl rounded-[28px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] p-6 space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-[16px] font-bold text-[#1e293b] tracking-tight">Queue Debt Simulator</h3>
                                <p class="text-[12px] text-sky-600 font-medium mt-0.5">Illustrative simulation alongside live stop backlog metrics</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-white/60 backdrop-blur-sm border border-white/70 text-[#1e293b] font-mono text-[10px] font-bold">Q_{t+1} = max(0, Q_t + A_t - B_t)</span>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5 text-xs">
                            <div class="rounded-[20px] border border-white/60 bg-white/45 backdrop-blur-sm p-3 space-y-1.5">
                                <label for="qd-qt" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Initial queue (Q_t)</label>
                                <input id="qd-qt" type="number" min="0" max="500" value="{{ $flowBalance['queue_debt_default']['Q_t'] }}"
                                    class="w-full rounded-xl border border-white/70 bg-white/70 px-2.5 py-1 text-base font-extrabold text-[#1e293b] outline-none focus:ring-2 focus:ring-sky-500/30">
                                <input id="qd-qt-range" type="range" min="0" max="100" value="{{ $flowBalance['queue_debt_default']['Q_t'] }}" class="w-full accent-indigo-500">
                            </div>
                            <div class="rounded-[20px] border border-white/60 bg-white/45 backdrop-blur-sm p-3 space-y-1.5">
                                <label for="qd-at" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">New arrivals (A_t)</label>
                                <input id="qd-at" type="number" min="0" max="500" value="{{ $flowBalance['queue_debt_default']['A_t'] }}"
                                    class="w-full rounded-xl border border-white/70 bg-white/70 px-2.5 py-1 text-base font-extrabold text-[#1e293b] outline-none focus:ring-2 focus:ring-sky-500/30">
                                <input id="qd-at-range" type="range" min="0" max="100" value="{{ $flowBalance['queue_debt_default']['A_t'] }}" class="w-full accent-sky-500">
                            </div>
                            <div class="rounded-[20px] border border-white/60 bg-white/45 backdrop-blur-sm p-3 space-y-1.5">
                                <label for="qd-bt" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Boarded (B_t)</label>
                                <input id="qd-bt" type="number" min="0" max="500" value="{{ $flowBalance['queue_debt_default']['B_t'] }}"
                                    class="w-full rounded-xl border border-white/70 bg-white/70 px-2.5 py-1 text-base font-extrabold text-[#1e293b] outline-none focus:ring-2 focus:ring-sky-500/30">
                                <input id="qd-bt-range" type="range" min="0" max="100" value="{{ $flowBalance['queue_debt_default']['B_t'] }}" class="w-full accent-emerald-500">
                            </div>
                        </div>

                        <!-- Gradient Hero Result Card -->
                        <div class="relative overflow-hidden rounded-[24px] bg-gradient-to-br from-indigo-500 via-blue-500 to-sky-400 text-white p-4 shadow-[0_16px_32px_-12px_rgba(99,102,241,0.4)] border border-white/25 flex items-center justify-between gap-3">
                            <div class="absolute top-[-30%] right-[-10%] w-[130px] h-[130px] rounded-full border-[18px] border-white/10 pointer-events-none"></div>
                            <div class="relative z-10">
                                <span class="text-[10px] font-bold uppercase tracking-widest text-white/80 block">Remaining queue (Q_{t+1})</span>
                                <span id="qd-result-next" class="font-extrabold text-3xl text-white drop-shadow-sm">{{ $flowBalance['queue_debt_default']['Q_t_next'] }}</span>
                                <span class="text-xs text-white/90 ml-1 font-medium">unserved passengers</span>
                            </div>
                            <div class="relative z-10 text-right">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block">Min Next-Bus Cap Needed</span>
                                <strong id="qd-result-cap" class="text-sm font-extrabold text-white">{{ $flowBalance['queue_debt_default']['min_required_next_bus_capacity'] }} pax</strong>
                                <p id="qd-result-vehicle" class="text-[11px] text-white/90 font-medium mt-0.5">{{ $flowBalance['queue_debt_default']['recommended_vehicle_type'] }}</p>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-[12px] font-bold text-[#1e293b] mb-2">Live Left-Behind Stop Backlog (unserved_passenger_demands)</h4>
                            <div id="cr-leftbehind-feed" class="space-y-2 max-h-40 overflow-y-auto text-xs">
                                @forelse($flowBalance['recent_left_behind'] as $lb)
                                    <div class="p-2.5 rounded-2xl border border-rose-200/70 bg-rose-50/50 backdrop-blur-sm flex items-center justify-between gap-2">
                                        <span class="text-[#1e293b]"><strong>Route {{ $lb['route'] }}</strong> • {{ $lb['stop'] }} ({{ $lb['direction'] }}) • {{ $lb['event'] }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-bold">{{ $lb['left_behind_range'] }}</span>
                                    </div>
                                @empty
                                    <p class="text-[12px] text-slate-500 bg-white/40 rounded-2xl p-3 border border-white/50">No live left-behind events yet — commuters can report from /commuter.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- Bus Capacity Exchange & Segment Pressure Matrix (Glass Table Theme) -->
                    <div class="lg:col-span-7 bg-white/30 backdrop-blur-2xl rounded-[32px] border border-white/50 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] p-7 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-[18px] font-bold text-[#1e293b] tracking-tight">Bus Capacity Exchange &amp; Segment Pressure Matrix</h3>
                                <p class="text-[13px] text-slate-500 mt-0.5 font-medium">Comparing segment-level passenger demand vs available bus capacity across active Sri Lankan corridors.</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-sky-500/15 text-sky-700 border border-sky-400/30 text-[11px] font-bold">GIS + Demand Sync</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr>
                                        <th class="pb-3.5 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Bus Segment</th>
                                        <th class="pb-3.5 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Route / Sector</th>
                                        <th class="pb-3.5 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Estimated Demand</th>
                                        <th class="pb-3.5 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Available Capacity</th>
                                        <th class="pb-3.5 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="cr-capacity-exchange-body">
                                    @foreach($flowBalance['capacity_exchange']['segments'] as $seg)
                                        <tr class="hover:bg-white/20 transition-colors border-b border-white/20 last:border-0">
                                            <td class="py-3.5 text-[13px] font-bold text-[#1e293b]">{{ $seg['segment'] }}</td>
                                            <td class="py-3.5 text-[13px] font-medium text-slate-600">Rt {{ $seg['route'] }} • {{ $seg['sector_mix'] }}</td>
                                            <td class="py-3.5 text-[13px] font-bold text-[#1e293b]">{{ $seg['estimated_demand'] }} @if($seg['live_left_behind'] > 0)<span class="text-[11px] text-rose-600 font-semibold">(+{{ $seg['live_left_behind'] }} left)</span>@endif</td>
                                            <td class="py-3.5 text-[13px] font-semibold text-slate-700">{{ $seg['available_capacity'] }}</td>
                                            <td class="py-3.5">
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $seg['status'] === 'Balanced' ? 'bg-emerald-100/60 text-emerald-700' : 'bg-rose-100/60 text-rose-700' }}">{{ $seg['status'] }}</span>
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
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-6 bg-white/40 backdrop-blur-xl rounded-[28px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h3 class="text-[16px] font-bold text-[#1e293b] tracking-tight">AI Dispatch Recommendations &amp; Bus Bunching</h3>
                                <p class="text-[12px] text-slate-500 mt-0.5 font-medium">Human-in-the-loop officer confirmation required — AI never auto-dispatches vehicles.</p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-amber-100/60 text-amber-700 text-[11px] font-semibold backdrop-blur-sm">Officer Approval Required</span>
                        </div>

                        <div id="cr-dispatch-recs-list" class="space-y-3">
                            @foreach($flowBalance['dispatch']['recommendations'] as $rec)
                                <div class="p-4 rounded-[22px] border border-white/60 bg-white/45 backdrop-blur-md space-y-2 shadow-sm">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-[13px] text-[#1e293b]">{{ $rec['headline'] }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $rec['priority'] === 'critical' ? 'bg-rose-500 text-white' : 'bg-amber-500 text-white' }}">{{ $rec['issue_type'] }}</span>
                                    </div>
                                    <p class="text-[12px] text-slate-600 font-medium">{{ $rec['detail'] }}</p>
                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1.5">
                                        <span class="text-[12px] font-semibold text-sky-700">🚌 {{ $rec['recommended_action'] }}</span>
                                        <button type="button"
                                            class="cr-approve-dispatch-btn px-3.5 py-1.5 rounded-xl bg-sky-500/90 hover:bg-sky-600 text-white font-bold text-[11px] shadow-[0_8px_20px_-6px_rgba(2,132,199,0.4)] border border-sky-400/50 transition cursor-pointer"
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
                        <div id="cr-dispatch-approved-log" class="text-[12px] text-emerald-700 space-y-1.5"></div>
                    </div>

                    <div class="lg:col-span-6 bg-white/30 backdrop-blur-2xl rounded-[32px] border border-white/50 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] p-7 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-[18px] font-bold text-[#1e293b] tracking-tight">Before vs. Simulated After Impact</h3>
                                <p class="text-[13px] text-slate-500 mt-0.5 font-medium">Same-fleet capacity rebalancing across all 6 Flow Balance evaluation KPIs.</p>
                            </div>
                            <div class="flex items-center gap-2 text-xs">
                                <select id="sim-reserve-buses" class="rounded-xl border border-white/60 bg-white/50 backdrop-blur-sm px-2.5 py-1.5 text-[12px] font-semibold text-[#1e293b] outline-none">
                                    <option value="1">1 Reserve Bus</option>
                                    <option value="2">2 Reserve Buses</option>
                                </select>
                                <select id="sim-headway-hold" class="rounded-xl border border-white/60 bg-white/50 backdrop-blur-sm px-2.5 py-1.5 text-[12px] font-semibold text-[#1e293b] outline-none">
                                    <option value="5">+5m Headway Sync</option>
                                    <option value="8">+8m Headway Sync</option>
                                </select>
                                <button type="button" id="cr-run-sim-btn" class="px-3.5 py-1.5 rounded-xl bg-sky-500/90 hover:bg-sky-600 text-white font-bold text-[12px] shadow-sm border border-sky-400/50 cursor-pointer transition">Simulate</button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr>
                                        <th class="pb-3.5 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Evaluation Metric (KPI)</th>
                                        <th class="pb-3.5 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Before</th>
                                        <th class="pb-3.5 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Simulated After</th>
                                        <th class="pb-3.5 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Impact</th>
                                    </tr>
                                </thead>
                                <tbody id="cr-sim-kpi-body">
                                    @foreach($flowBalance['dispatch']['default_simulation']['kpis'] as $kpi)
                                        <tr class="hover:bg-white/20 transition-colors border-b border-white/20 last:border-0">
                                            <td class="py-3 text-[13px] font-semibold text-[#1e293b]">{{ $kpi['label'] }}</td>
                                            <td class="py-3 text-[13px] text-rose-600 font-bold">{{ $kpi['before'] }}</td>
                                            <td class="py-3 text-[13px] text-emerald-600 font-bold">{{ $kpi['simulated'] }}</td>
                                            <td class="py-3 text-[12px] font-semibold text-sky-600">{{ $kpi['delta'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="text-[11px] text-slate-500 italic">{{ $flowBalance['dispatch']['default_simulation']['disclaimer'] }}</p>
                    </div>
                </div>

                <!-- Predictive Crowd Intelligence (Hourly Bar Chart) + Live Crowd Trust Hero Card -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-8 bg-white/30 backdrop-blur-2xl rounded-[32px] border border-white/50 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] p-7 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-[17px] font-bold text-[#1e293b] tracking-tight">Predictive Crowd Intelligence &amp; Hourly Demand Forecast</h3>
                                <p class="text-[13px] text-slate-500 mt-0.5 font-medium">Morning peak (7:00–8:30 AM), school dismissal (1:30–2:30 PM), evening peak (4:30–6:30 PM) + rain/event multipliers.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <select id="pred-route" class="rounded-xl border border-white/60 bg-white/50 backdrop-blur-sm px-2.5 py-1.5 text-[12px] font-semibold text-[#1e293b] outline-none">
                                    <option value="138">Route 138</option>
                                    <option value="01">Route 01</option>
                                    <option value="122">Route 122</option>
                                    <option value="02">Route 02</option>
                                </select>
                                <select id="pred-weather" class="rounded-xl border border-white/60 bg-white/50 backdrop-blur-sm px-2.5 py-1.5 text-[12px] font-semibold text-[#1e293b] outline-none">
                                    <option value="clear">☀️ Clear Weather</option>
                                    <option value="rain">🌧️ Rain Surge (1.28x)</option>
                                </select>
                                <select id="pred-event" class="rounded-xl border border-white/60 bg-white/50 backdrop-blur-sm px-2.5 py-1.5 text-[12px] font-semibold text-[#1e293b] outline-none">
                                    <option value="none">Normal Day</option>
                                    <option value="cricket_match">🏟️ Event / Exam (1.25x)</option>
                                </select>
                            </div>
                        </div>

                        <div id="cr-hourly-chart" class="h-44 flex items-end gap-1.5 pt-4 pb-2 px-3 rounded-[24px] bg-white/40 backdrop-blur-sm border border-white/60">
                            @foreach($flowBalance['crowd_predictions']['hourly_curve'] as $pt)
                                @php
                                    $barColor = $pt['risk'] === 'critical' ? 'bg-rose-500' : ($pt['risk'] === 'high' ? 'bg-amber-500' : ($pt['risk'] === 'moderate' ? 'bg-sky-400' : 'bg-emerald-400'));
                                    $heightPct = min(100, max(6, round(($pt['demand_index'] / 135) * 100)));
                                @endphp
                                <div class="flex-1 flex flex-col items-center justify-end h-full gap-1 group" title="{{ $pt['hour'] }} • {{ $pt['phase'] }} (Index {{ $pt['demand_index'] }})">
                                    <span class="text-[9px] font-bold text-slate-600 hidden sm:inline">{{ $pt['demand_index'] }}</span>
                                    <div class="w-full rounded-t-lg {{ $barColor }} transition-all duration-300" style="height: {{ $heightPct }}%"></div>
                                    <span class="text-[9px] font-semibold text-slate-500 rotate-0">{{ substr($pt['hour'], 0, 2) }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div id="cr-pred-alerts" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            @foreach($flowBalance['crowd_predictions']['proactive_alerts'] as $al)
                                <div class="p-3.5 rounded-[20px] border {{ $al['severity'] === 'critical' ? 'border-rose-200/70 bg-rose-50/50' : 'border-amber-200/70 bg-amber-50/50' }} backdrop-blur-sm text-xs">
                                    <p class="font-bold text-[#1e293b] leading-snug">{{ $al['title'] }}</p>
                                    <p class="text-[11px] text-slate-500 font-medium mt-1">{{ $al['window'] }} • {{ $al['driver'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Responsible AI Trust & 10-Min Deduplication Card (Indigo-Blue-Sky Hero Glass Card) -->
                    <div class="lg:col-span-4 relative overflow-hidden bg-gradient-to-br from-indigo-500 via-blue-500 to-sky-400 text-white rounded-[28px] border border-white/25 shadow-[0_16px_32px_-12px_rgba(99,102,241,0.4)] p-6 space-y-4 flex flex-col justify-between">
                        <div class="absolute top-[-30%] right-[-20%] w-[220px] h-[220px] rounded-full border-[26px] border-white/10 pointer-events-none"></div>
                        <div class="absolute bottom-[-25%] left-[-20%] w-[260px] h-[260px] rounded-full border-[32px] border-white/5 pointer-events-none"></div>

                        <div class="relative z-10 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-[16px] font-bold text-white tracking-tight">Live Crowd Intelligence Trust</h3>
                                <span id="cr-trust-tier" class="px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-sm text-white border border-white/30 text-[10px] font-bold">{{ $flowBalance['trust_summary']['confidence_tier'] }} confidence</span>
                            </div>
                            <p class="text-[12px] text-white/85 leading-relaxed">10-minute deduplication window groups concurrent passenger sightings so 100 duplicate reports never trigger 100 false dispatches.</p>

                            <div class="grid grid-cols-2 gap-2.5 text-xs pt-1">
                                <div class="rounded-[18px] bg-white/15 backdrop-blur-md border border-white/25 p-3">
                                    <span class="text-[10px] text-white/80 font-semibold block">Total Reports</span>
                                    <strong id="cr-trust-total" class="text-xl font-extrabold text-white">{{ $flowBalance['trust_summary']['total_reports'] }}</strong>
                                </div>
                                <div class="rounded-[18px] bg-white/15 backdrop-blur-md border border-white/25 p-3">
                                    <span class="text-[10px] text-white/80 font-semibold block">Independent Reports</span>
                                    <strong id="cr-trust-indep" class="text-xl font-extrabold text-white">{{ $flowBalance['trust_summary']['independent_reports'] }}</strong>
                                </div>
                                <div class="rounded-[18px] bg-white/15 backdrop-blur-md border border-white/25 p-3">
                                    <span class="text-[10px] text-white/80 font-semibold block">Grouped Duplicates</span>
                                    <strong id="cr-trust-dups" class="text-xl font-extrabold text-white">{{ $flowBalance['trust_summary']['grouped_duplicates'] }}</strong>
                                </div>
                                <div class="rounded-[18px] bg-white/15 backdrop-blur-md border border-white/25 p-3">
                                    <span class="text-[10px] text-white/80 font-semibold block">Newest Report Age</span>
                                    <strong id="cr-trust-age" class="text-xl font-extrabold text-white">{{ $flowBalance['trust_summary']['age_newest_minutes'] }} min</strong>
                                </div>
                            </div>
                        </div>

                        <div class="relative z-10 rounded-[18px] bg-white/15 backdrop-blur-md border border-white/25 p-3.5 text-[11px] space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="text-white/85 font-medium">Operator / Crew Verified:</span>
                                <span id="cr-trust-crew" class="font-bold text-white">{{ $flowBalance['trust_summary']['operator_crew_verified'] ? '🟢 Verified' : '⏳ Pending Crew Sync' }}</span>
                            </div>
                            <p class="text-[10px] text-white/80">Non-GPS buses are labeled <strong class="text-white">Last-Seen Location + Confidence</strong> (estimated via OSRM road geometry).</p>
                        </div>
                    </div>
                </div>
            @endif

            @if($section === 'timekeeper-logs')
                @php $tkKpis = $summary['timekeeper_kpis'] ?? []; @endphp
                <!-- Dedicated Timekeeper Stand Logs Glass Welcome Banner -->
                <div class="relative overflow-hidden bg-white/30 backdrop-blur-2xl px-7 py-6 rounded-[32px] shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] border border-white/50 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="absolute top-[-50%] right-[-5%] w-[300px] h-[300px] bg-gradient-to-br from-sky-200/30 to-indigo-200/20 rounded-full blur-[60px] pointer-events-none"></div>
                    <div class="absolute bottom-[-50%] right-[18%] w-[200px] h-[200px] bg-gradient-to-br from-slate-200/35 to-sky-200/25 rounded-full blur-[50px] pointer-events-none"></div>

                    <div class="relative z-10">
                        <div class="flex items-center gap-2.5 mb-2">
                            <span class="px-3 py-1 rounded-full bg-sky-500/15 text-sky-700 text-[11px] font-bold tracking-wide border border-sky-400/30">
                                OFFICIAL TERMINAL AUDIT
                            </span>
                            <span class="text-[12px] font-semibold text-slate-500">SLTB &amp; Private Bus Stand Timekeepers</span>
                        </div>
                        <h1 class="text-[22px] sm:text-[26px] font-bold text-[#1e293b] tracking-tight leading-tight">Timekeeper Stand Logs &amp; Dispatch Verification</h1>
                        <p class="text-[13px] sm:text-[14px] text-slate-600 font-medium mt-1.5">100% real-time stand arrivals, departures, turn numbers, waybills &amp; headway delays synced live from terminal officers.</p>
                    </div>
                    <div class="relative z-10 flex items-center gap-3 shrink-0">
                        <span class="text-[12px] font-semibold text-emerald-600 bg-emerald-100/50 backdrop-blur-sm px-3 py-1.5 rounded-full">Auto-syncs every 5s</span>
                        <button type="button" id="cr-refresh-btn" class="px-4 py-2 rounded-2xl bg-sky-500/90 hover:bg-sky-600 text-white font-bold text-[12px] shadow-[0_10px_25px_-5px_rgba(2,132,199,0.35)] border border-sky-400/50 transition cursor-pointer">
                            Sync
                        </button>
                    </div>
                </div>

                <!-- Real-Time Timekeeper KPI Summary Cards (Glass Stat Cards) -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                        <p class="text-[13px] font-medium text-slate-500 leading-tight">Total Real-Time Stand Logs Today</p>
                        <p id="tk-kpi-total" class="text-[24px] font-bold text-[#1e293b] tracking-tight mt-2">{{ $tkKpis['total_logs_today'] ?? 0 }}</p>
                    </div>
                    <div class="relative overflow-hidden bg-gradient-to-br from-indigo-500 via-blue-500 to-sky-400 p-5 rounded-[24px] text-white shadow-[0_16px_32px_-12px_rgba(99,102,241,0.4)] hover:-translate-y-1 transition-transform duration-300 cursor-default border border-white/25">
                        <div class="absolute top-[-35%] right-[-25%] w-[110px] h-[110px] rounded-full border-[16px] border-white/10 pointer-events-none"></div>
                        <p class="relative z-10 text-[13px] font-semibold text-white/90 leading-tight">SLTB Departures</p>
                        <p id="tk-kpi-sltb" class="relative z-10 text-[24px] font-extrabold text-white tracking-tight mt-2 drop-shadow-sm">{{ $tkKpis['sltb_departures'] ?? 0 }}</p>
                    </div>
                    <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                        <p class="text-[13px] font-medium text-slate-500 leading-tight">Private Departures</p>
                        <p id="tk-kpi-private" class="text-[24px] font-bold text-sky-600 tracking-tight mt-2">{{ $tkKpis['private_departures'] ?? 0 }}</p>
                    </div>
                    <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                        <p class="text-[13px] font-medium text-slate-500 leading-tight">Delayed / Headway Alerts</p>
                        <p id="tk-kpi-delayed" class="text-[24px] font-bold text-rose-600 tracking-tight mt-2">{{ $tkKpis['delayed_headway_alerts'] ?? 0 }}</p>
                    </div>
                </div>

                <!-- Search & Filter Official Timekeeper Stand Logbook Table (Glass Table Theme) -->
                <div class="bg-white/30 backdrop-blur-2xl rounded-[32px] shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] border border-white/50 overflow-hidden flex flex-col">
                    <div class="p-8 pb-6 border-b border-white/30 flex flex-wrap gap-6 items-end justify-between">
                        <div>
                            <h2 class="text-[18px] font-bold text-[#1e293b] tracking-tight">Official Timekeeper Stand Logbook Table</h2>
                            <p class="text-[13px] text-slate-500 mt-0.5 font-medium">Real-time records only — search by Plate, Route, Stand, Turn, Waybill, Crew, or Officer ID.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <input type="text" id="cr-tk-search" placeholder="Search logs..."
                                   class="px-3.5 py-2 bg-white/40 backdrop-blur-sm border border-white/50 rounded-xl text-[12px] font-medium text-slate-700 outline-none focus:ring-2 focus:ring-sky-500/20 shadow-sm">
                            <select id="cr-tk-sector" class="px-3 py-2 bg-white/40 backdrop-blur-sm border border-white/50 rounded-xl text-[12px] font-semibold text-slate-700 outline-none focus:ring-2 focus:ring-sky-500/20 cursor-pointer shadow-sm">
                                <option value="all">All Sectors</option>
                                <option value="SLTB Bus">SLTB Bus</option>
                                <option value="Private Bus">Private Bus</option>
                            </select>
                            <select id="cr-tk-event" class="px-3 py-2 bg-white/40 backdrop-blur-sm border border-white/50 rounded-xl text-[12px] font-semibold text-slate-700 outline-none focus:ring-2 focus:ring-sky-500/20 cursor-pointer shadow-sm">
                                <option value="all">All Events</option>
                                <option value="Stand Departure">Stand Departure</option>
                                <option value="Stand Arrival">Stand Arrival</option>
                                <option value="Mid-Route Checkpoint">Mid-Route Checkpoint</option>
                                <option value="Turn Cancelled / Breakdown">Turn Cancelled / Breakdown</option>
                            </select>
                        </div>
                    </div>

                    <div class="overflow-x-auto px-8 py-4">
                        <table class="w-full text-left border-collapse min-w-[1120px]">
                            <thead>
                                <tr>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Date &amp; Actual Time</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Bus Stand / Terminal</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Route &amp; Direction</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Bus Plate &amp; Sector (SLTB/Private)</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Turn &amp; Waybill No.</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Crew (Driver / Conductor)</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Scheduled vs. Actual (Delay Status)</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Departure Crowd Load</th>
                                    <th class="pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Timekeeper Officer ID</th>
                                </tr>
                            </thead>
                            <tbody id="cr-tk-table-body"></tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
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
                fleetList.innerHTML = `<div class="p-5 text-center rounded-[20px] border border-dashed border-white/70 bg-white/40 backdrop-blur-sm text-[12px] font-medium text-slate-600">No buses on map (100% Live Empty Mode). Waiting for live commuter sightings...</div>`;
            } else {
                fleetList.innerHTML = summary.active_buses.map(bus => {
                    const isLive = bus.data_source === 'LIVE_CROWD_VERIFIED';
                    const badge = isLive
                        ? '<span class="px-2.5 py-0.5 rounded-full bg-emerald-100/70 text-emerald-700 text-[10px] font-bold">🟢 LIVE_CROWD_VERIFIED</span>'
                        : '<span class="px-2.5 py-0.5 rounded-full bg-white/60 text-slate-600 border border-white/60 text-[10px] font-semibold">🕒 BASELINE_SCHEDULE</span>';
                    return `
                        <div class="p-3.5 rounded-[20px] border ${isLive ? 'border-emerald-200/80 bg-emerald-50/45' : 'border-white/60 bg-white/45'} backdrop-blur-sm flex items-center justify-between gap-2 transition-colors hover:bg-white/60">
                            <div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded-full bg-sky-500/90 text-white font-bold text-[11px]">${bus.route_number}</span>
                                    <span class="font-bold text-[13px] text-[#1e293b]">${bus.bus_code}</span>
                                    ${badge}
                                </div>
                                <p class="text-[11px] font-medium text-slate-600 mt-1">${bus.nearest_landmark} • ${bus.direction} • ${bus.last_reported_human}</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase text-white shadow-sm" style="background:${crowdColors[bus.crowd_level] || '#F59E0B'}">${bus.crowd_level}</span>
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
                <tr class="group hover:bg-white/25 transition-colors border-b border-white/20 last:border-0">
                    <td class="py-4 font-bold text-[13px] text-[#1e293b]">${rep.route_number}</td>
                    <td class="py-4 capitalize text-[13px] font-medium text-slate-700">${(rep.modality || '').replace('_', ' ')}</td>
                    <td class="py-4 text-[13px] font-medium text-slate-700">${rep.nearest_landmark || ''} &rarr; ${rep.detected_destination || ''}</td>
                    <td class="py-4 capitalize text-[13px] font-bold text-[#1e293b]">${rep.crowd_level}</td>
                    <td class="py-4 text-[12px]">${rep.privacy_shield_applied ? `<span class="px-2.5 py-0.5 rounded-full bg-emerald-100/70 text-emerald-700 font-semibold">🛡️ ${rep.privacy_mask_count} masked</span>` : '<span class="text-slate-400">N/A (text/voice)</span>'}</td>
                    <td class="py-4 max-w-xs truncate text-[13px] font-medium text-slate-600">${rep.raw_input || ''}</td>
                    <td class="py-4 text-[12px] font-medium text-slate-500">${rep.created_human}</td>
                </tr>
            `).join('');
        }

        const sltbFeed = document.getElementById('cr-sltb-incident-feed');
        const sltbCountBadge = document.getElementById('cr-sltb-new-count');
        if (sltbCountBadge) {
            const newCnt = summary.kpis?.sltb_new_incidents ?? (summary.sltb_unified_feed || []).filter(i => i.status === 'NEW_INCIDENT' || i.status === 'SURGE_ALERT').length;
            sltbCountBadge.textContent = `${newCnt} NEW_INCIDENT`;
        }
        if (sltbFeed) {
            const items = Array.isArray(summary.sltb_unified_feed) && summary.sltb_unified_feed.length > 0
                ? summary.sltb_unified_feed
                : (summary.sltb_incidents || []).map(inc => ({
                    item_kind: 'sltb_incident',
                    item_id: inc.id,
                    ticket_code: inc.ticket_code,
                    report_type: 'Safety / Harassment Incident',
                    date: (inc.created_at_iso || '').slice(0, 10) || '—',
                    time: inc.created_human || '—',
                    route_and_location: (inc.route_number ? `Route ${inc.route_number} • ` : '') + (inc.incident_location || 'Sri Lanka'),
                    bus_plate: inc.bus_plate || 'Not Required / N/A',
                    incident_badges: inc.incident_types || [],
                    details_summary: inc.description || '',
                    severity: inc.severity,
                    anonymous_hash_short: inc.anonymous_hash_short || 'anon',
                    community_points_awarded: 20,
                    community_points_total: 20,
                    photo_evidence: inc.photo_evidence,
                    privacy_masked_faces: inc.privacy_masked_faces || 0,
                    status: inc.status,
                }));

            if (items.length === 0) {
                sltbFeed.innerHTML = '<div class="py-12 text-center text-[13px] font-medium text-slate-500">No live commuter, left-behind, or safety incident submissions yet. Zero dummy records displayed — real user reports appear automatically in real time.</div>';
            } else {
                const escHtml = (v) => String(v ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
                const sevClass = (sev) => {
                    if (sev === 'emergency' || sev === 'critical') return 'bg-rose-100/70 text-rose-700 border-rose-200/60';
                    if (sev === 'high') return 'bg-orange-100/70 text-orange-700 border-orange-200/60';
                    if (sev === 'medium') return 'bg-amber-100/70 text-amber-700 border-amber-200/60';
                    return 'bg-emerald-100/70 text-emerald-700 border-emerald-200/60';
                };
                const typeBadgeClass = (tp) => {
                    if (String(tp).includes('Safety')) return 'bg-rose-500/90 text-white';
                    if (String(tp).includes('Voice')) return 'bg-indigo-500/90 text-white';
                    return 'bg-sky-500/90 text-white';
                };
                const statusBadge = (st) => {
                    if (st === 'RESOLVED' || st === 'VERIFIED') return 'bg-emerald-100/70 text-emerald-700 border-emerald-200/60';
                    if (st === 'DISPATCHED_ACTION') return 'bg-sky-100/70 text-sky-700 border-sky-200/60';
                    if (st === 'UNDER_REVIEW') return 'bg-amber-100/70 text-amber-700 border-amber-200/60';
                    return 'bg-rose-500/90 text-white border-rose-400/50';
                };

                const rowsHtml = items.map(inc => {
                    const badgesHtml = (inc.incident_badges || []).map(t =>
                        `<span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold border ${sevClass(inc.severity)}">${escHtml(t)}</span>`
                    ).join(' ');
                    const photoHtml = inc.photo_evidence
                        ? `<button type="button" class="cr-view-evidence-btn group inline-flex items-center gap-1.5 rounded-xl border border-white/60 bg-white/50 backdrop-blur-sm p-1 shadow-sm cursor-pointer mb-1.5" data-src="${escHtml(inc.photo_evidence)}" title="Inspect privacy-shielded evidence">
                               <img src="${escHtml(inc.photo_evidence)}" alt="Evidence" class="w-12 h-8 object-cover rounded-lg">
                               <span class="text-[9px] font-bold text-emerald-700 pr-1">${inc.privacy_masked_faces > 0 ? `${inc.privacy_masked_faces} blurred` : 'Photo'}</span>
                           </button>`
                        : '';
                    const isPlateMissing = !inc.bus_plate || inc.bus_plate === 'Not Required / N/A';
                    const selectOptions = inc.item_kind === 'left_behind'
                        ? `<option value="pending" ${['NEW_INCIDENT', 'SURGE_ALERT', 'pending'].includes(inc.status) ? 'selected' : ''}>SURGE_ALERT</option>
                           <option value="DISPATCHED_ACTION" ${inc.status === 'DISPATCHED_ACTION' ? 'selected' : ''}>DISPATCHED_ACTION</option>
                           <option value="RESOLVED" ${['RESOLVED', 'VERIFIED'].includes(inc.status) ? 'selected' : ''}>VERIFIED</option>`
                        : `<option value="NEW_INCIDENT" ${inc.status === 'NEW_INCIDENT' ? 'selected' : ''}>NEW_INCIDENT</option>
                           <option value="UNDER_REVIEW" ${inc.status === 'UNDER_REVIEW' ? 'selected' : ''}>UNDER_REVIEW</option>
                           <option value="DISPATCHED_ACTION" ${inc.status === 'DISPATCHED_ACTION' ? 'selected' : ''}>DISPATCHED_ACTION</option>
                           <option value="RESOLVED" ${inc.status === 'RESOLVED' ? 'selected' : ''}>RESOLVED</option>`;

                    return `
                        <tr class="group hover:bg-white/25 transition-colors border-b border-white/20 last:border-0 align-top">
                            <td class="px-3 py-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold shadow-sm ${typeBadgeClass(inc.report_type)}">${escHtml(inc.report_type)}</span>
                                <div class="text-[10px] font-semibold text-slate-400 mt-1.5">${escHtml(inc.ticket_code)}</div>
                            </td>
                            <td class="px-3 py-4 whitespace-nowrap font-bold text-[13px] text-[#1e293b]">${escHtml(inc.date)}</td>
                            <td class="px-3 py-4 whitespace-nowrap font-semibold text-[13px] text-slate-600">${escHtml(inc.time)}</td>
                            <td class="px-3 py-4 font-semibold text-[13px] text-slate-700 min-w-[170px]">${escHtml(inc.route_and_location)}</td>
                            <td class="px-3 py-4 whitespace-nowrap">
                                ${isPlateMissing
                                    ? '<span class="px-2.5 py-0.5 rounded-full bg-white/50 text-slate-500 border border-white/60 font-semibold text-[11px]">Not Required / N/A</span>'
                                    : `<span class="px-3 py-1 rounded-full bg-sky-500/90 text-white font-bold text-[11px] shadow-sm">${escHtml(inc.bus_plate)}</span>`}
                            </td>
                            <td class="px-3 py-4 min-w-[240px] space-y-1.5">
                                <div class="flex flex-wrap gap-1">${badgesHtml}</div>
                                ${inc.details_summary ? `<p class="text-[12px] text-slate-600 font-medium leading-snug">${escHtml(inc.details_summary)}</p>` : ''}
                            </td>
                            <td class="px-3 py-4 whitespace-nowrap">
                                <code class="px-2 py-0.5 rounded-lg bg-white/50 border border-white/60 text-[#1e293b] font-semibold text-[11px]">${escHtml(inc.anonymous_hash_short)}</code>
                                <div class="text-[11px] font-bold text-emerald-600 mt-1">+${escHtml(inc.community_points_awarded)} pts (${escHtml(inc.community_points_total)} total)</div>
                            </td>
                            <td class="px-3 py-4 whitespace-nowrap">
                                ${photoHtml}
                                <div class="flex flex-col gap-1.5">
                                    <span class="inline-block w-fit px-2.5 py-0.5 rounded-full text-[10px] font-bold border ${statusBadge(inc.status)}">${escHtml(inc.status)}</span>
                                    <select class="cr-sltb-status-select rounded-xl border border-white/60 bg-white/50 backdrop-blur-sm px-2.5 py-1 text-[11px] font-bold text-[#1e293b] cursor-pointer outline-none" data-item-kind="${escHtml(inc.item_kind)}" data-incident-id="${inc.item_id}">
                                        ${selectOptions}
                                    </select>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');

                sltbFeed.innerHTML = `
                    <table class="w-full text-left border-collapse min-w-[1060px]">
                        <thead class="sticky top-0 z-10">
                            <tr>
                                <th class="px-3 pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Report Type</th>
                                <th class="px-3 pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Date</th>
                                <th class="px-3 pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Time</th>
                                <th class="px-3 pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Route &amp; Bus Halt / Location</th>
                                <th class="px-3 pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Bus Registration Plate</th>
                                <th class="px-3 pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Crowd Situation / Incident Details &amp; Stranded Count</th>
                                <th class="px-3 pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Anonymous Device Hash &amp; Community Points</th>
                                <th class="px-3 pb-4 pt-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-white/30">Evidence / Status</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                `;

                sltbFeed.querySelectorAll('.cr-sltb-status-select').forEach(sel => {
                    sel.addEventListener('change', async () => {
                        const incId = sel.dataset.incidentId;
                        const kind = sel.dataset.itemKind;
                        const url = kind === 'left_behind'
                            ? `/api/control-room/left-behind/${incId}/status`
                            : `/api/control-room/sltb-incidents/${incId}/status`;
                        sel.disabled = true;
                        try {
                            await fetch(url, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                                body: JSON.stringify({ status: sel.value }),
                            });
                            await refreshSummary();
                        } finally {
                            sel.disabled = false;
                        }
                    });
                });

                sltbFeed.querySelectorAll('.cr-view-evidence-btn').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const src = btn.dataset.src;
                        if (!src) return;
                        const modal = document.createElement('div');
                        modal.className = 'fixed inset-0 z-50 bg-black/30 backdrop-blur-md flex items-center justify-center p-4';
                        modal.innerHTML = `<div class="bg-white/80 backdrop-blur-2xl rounded-[32px] p-6 max-w-2xl w-full shadow-[0_16px_40px_0_rgba(31,38,135,0.2)] border border-white space-y-3"><div class="flex items-center justify-between"><span class="text-[14px] font-bold text-[#1e293b]">Privacy-Shielded Incident Evidence</span><button type="button" class="px-3 py-1 rounded-full bg-white/60 hover:bg-white text-xs font-bold text-slate-700 border border-white/70 cursor-pointer">Close</button></div><img src="${src}" alt="Incident Evidence Preview" class="w-full max-h-[75vh] object-contain rounded-2xl bg-white/40"></div>`;
                        modal.addEventListener('click', (ev) => {
                            if (ev.target === modal || ev.target.closest('button')) modal.remove();
                        });
                        document.body.appendChild(modal);
                    });
                });
            }
        }

        renderTimekeeperLogsSection(summary);
    }

    let latestSummarySnapshot = @json($summary);
    function renderTimekeeperLogsSection(summary) {
        latestSummarySnapshot = summary || latestSummarySnapshot || {};
        const tk = latestSummarySnapshot.timekeeper_kpis || {};
        const setTxt = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };
        setTxt('tk-kpi-total', tk.total_logs_today ?? 0);
        setTxt('tk-kpi-sltb', tk.sltb_departures ?? 0);
        setTxt('tk-kpi-private', tk.private_departures ?? 0);
        setTxt('tk-kpi-delayed', tk.delayed_headway_alerts ?? 0);

        const tkBody = document.getElementById('cr-tk-table-body');
        if (!tkBody) return;

        const q = (document.getElementById('cr-tk-search')?.value || '').trim().toLowerCase();
        const sectorFilter = document.getElementById('cr-tk-sector')?.value || 'all';
        const eventFilter = document.getElementById('cr-tk-event')?.value || 'all';

        const logs = (latestSummarySnapshot.timekeeper_logs || []).filter(log => {
            if (sectorFilter !== 'all' && log.operator_sector !== sectorFilter) return false;
            if (eventFilter !== 'all' && log.log_event_type !== eventFilter) return false;
            if (q) {
                const hay = `${log.log_code} ${log.bus_stand_name} ${log.route_number} ${log.corridor_direction} ${log.bus_plate} ${log.operator_sector} ${log.turn_number || ''} ${log.waybill_serial || ''} ${log.driver_info || ''} ${log.conductor_info || ''} ${log.officer_badge_id} ${log.headway_remarks || ''}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });

        if (logs.length === 0) {
            tkBody.innerHTML = '<tr><td colspan="9" class="py-12 text-center text-[13px] font-medium text-slate-500">No real-time Timekeeper stand logs recorded yet. Submitted entries from /stand-portal appear here immediately with zero dummy data.</td></tr>';
            return;
        }

        const escHtml = (v) => String(v ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
        const crowdPill = (lvl) => {
            const c = crowdColors[lvl] || '#F59E0B';
            return `<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase text-white shadow-sm" style="background:${c}">${escHtml(lvl)}</span>`;
        };

        tkBody.innerHTML = logs.map(log => `
            <tr class="group hover:bg-white/25 transition-colors border-b border-white/20 last:border-0 align-top">
                <td class="py-4 whitespace-nowrap">
                    <div class="font-bold text-[13px] text-[#1e293b]">${escHtml(log.date)}</div>
                    <div class="text-[12px] font-medium text-slate-600">${escHtml(log.actual_time)}</div>
                </td>
                <td class="py-4">
                    <div class="font-bold text-[13px] text-[#1e293b]">${escHtml(log.bus_stand_name)}</div>
                    <div class="text-[11px] font-semibold text-sky-600">${escHtml(log.log_event_type)}</div>
                </td>
                <td class="py-4">
                    <span class="px-2.5 py-0.5 rounded-full bg-sky-500/90 text-white font-bold text-[11px]">Route ${escHtml(log.route_number)}</span>
                    <div class="text-[12px] font-medium text-slate-600 mt-1">${escHtml(log.corridor_direction)}</div>
                </td>
                <td class="py-4 whitespace-nowrap">
                    <div class="font-bold text-[13px] text-[#1e293b]">${escHtml(log.bus_plate)}</div>
                    <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold ${log.operator_sector === 'SLTB Bus' ? 'bg-amber-100/70 text-amber-700' : 'bg-indigo-100/70 text-indigo-700'}">${escHtml(log.operator_sector)}</span>
                </td>
                <td class="py-4 whitespace-nowrap">
                    <div class="font-semibold text-[13px] text-[#1e293b]">${escHtml(log.turn_number || '—')}</div>
                    <div class="text-[12px] text-slate-500">${escHtml(log.waybill_serial || '—')}</div>
                </td>
                <td class="py-4">
                    <div class="text-[12px] text-slate-700 font-medium">D: ${escHtml(log.driver_info || '—')}</div>
                    <div class="text-[12px] text-slate-500">C: ${escHtml(log.conductor_info || '—')}</div>
                </td>
                <td class="py-4 whitespace-nowrap">
                    <div class="text-[11px] text-slate-500 font-medium">Sched: ${escHtml(log.scheduled_time || 'Unscheduled')}</div>
                    <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold ${Number(log.variance_minutes) > 2 ? 'bg-rose-100/70 text-rose-700' : 'bg-emerald-100/70 text-emerald-700'}">${escHtml(log.variance_status)}</span>
                </td>
                <td class="py-4 whitespace-nowrap">
                    ${crowdPill(log.crowd_level)}
                    ${log.headway_remarks ? `<div class="text-[11px] text-slate-600 mt-1 max-w-[180px] whitespace-normal">${escHtml(log.headway_remarks)}</div>` : ''}
                </td>
                <td class="py-4 whitespace-nowrap">
                    <div class="font-bold text-[13px] text-[#1e293b]">${escHtml(log.officer_badge_id)}</div>
                    <div class="text-[10px] text-slate-400 font-medium">${escHtml(log.log_code)}</div>
                </td>
            </tr>
        `).join('');
    }

    ['cr-tk-search', 'cr-tk-sector', 'cr-tk-event'].forEach(id => {
        document.getElementById(id)?.addEventListener('input', () => renderTimekeeperLogsSection(latestSummarySnapshot));
        document.getElementById(id)?.addEventListener('change', () => renderTimekeeperLogsSection(latestSummarySnapshot));
    });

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
            <tr class="hover:bg-white/20 transition-colors border-b border-white/20 last:border-0">
                <td class="py-3 text-[13px] font-semibold text-[#1e293b]">${k.label}</td>
                <td class="py-3 text-[13px] text-rose-600 font-bold">${k.before}</td>
                <td class="py-3 text-[13px] text-emerald-600 font-bold">${k.simulated}</td>
                <td class="py-3 text-[12px] font-semibold text-sky-600">${k.delta}</td>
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
                    btn.className = 'px-3.5 py-1.5 rounded-xl bg-emerald-100/80 text-emerald-700 border border-emerald-200/70 font-bold text-[11px]';
                    const logEl = document.getElementById('cr-dispatch-approved-log');
                    if (logEl && data.decision) {
                        logEl.innerHTML = `<div class="p-3 rounded-2xl bg-emerald-100/50 backdrop-blur-sm border border-emerald-200/60 font-medium">✓ Logged ${data.decision.recommendation_id} (Route ${data.decision.route_number}) by ${data.decision.approved_by}</div>` + logEl.innerHTML;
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
                    const barColor = pt.risk === 'critical' ? 'bg-rose-500' : (pt.risk === 'high' ? 'bg-amber-500' : (pt.risk === 'moderate' ? 'bg-sky-400' : 'bg-emerald-400'));
                    const hPct = Math.min(100, Math.max(6, Math.round((pt.demand_index / 135) * 100)));
                    return `<div class="flex-1 flex flex-col items-center justify-end h-full gap-1" title="${pt.hour} • ${pt.phase} (Index ${pt.demand_index})"><span class="text-[9px] font-bold text-slate-600 hidden sm:inline">${pt.demand_index}</span><div class="w-full rounded-t-lg ${barColor} transition-all duration-300" style="height:${hPct}%"></div><span class="text-[9px] font-semibold text-slate-500">${pt.hour.slice(0, 2)}</span></div>`;
                }).join('');
            }
            const alertsEl = document.getElementById('cr-pred-alerts');
            if (alertsEl && pred.proactive_alerts) {
                alertsEl.innerHTML = pred.proactive_alerts.slice(0, 3).map(al => `
                    <div class="p-3.5 rounded-[20px] border ${al.severity === 'critical' ? 'border-rose-200/70 bg-rose-50/50' : 'border-amber-200/70 bg-amber-50/50'} backdrop-blur-sm text-xs">
                        <p class="font-bold text-[#1e293b] leading-snug">${al.title}</p>
                        <p class="text-[11px] text-slate-500 font-medium mt-1">${al.window} • {{ $al['driver'] ?? '' }}</p>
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
                    <tr class="hover:bg-white/20 transition-colors border-b border-white/20 last:border-0">
                        <td class="py-3.5 text-[13px] font-bold text-[#1e293b]">${seg.segment}</td>
                        <td class="py-3.5 text-[13px] font-medium text-slate-600">Rt ${seg.route} • ${seg.sector_mix}</td>
                        <td class="py-3.5 text-[13px] font-bold text-[#1e293b]">${seg.estimated_demand}${seg.live_left_behind > 0 ? ` <span class="text-[11px] text-rose-600 font-semibold">(+${seg.live_left_behind} left)</span>` : ''}</td>
                        <td class="py-3.5 text-[13px] font-semibold text-slate-700">${seg.available_capacity}</td>
                        <td class="py-3.5"><span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold ${seg.status === 'Balanced' ? 'bg-emerald-100/60 text-emerald-700' : 'bg-rose-100/60 text-rose-700'}">${seg.status}</span></td>
                    </tr>
                `).join('');
            }

            const lbFeed = document.getElementById('cr-leftbehind-feed');
            if (lbFeed && currentFlowBalance.recent_left_behind) {
                lbFeed.innerHTML = currentFlowBalance.recent_left_behind.length
                    ? currentFlowBalance.recent_left_behind.map(lb => `<div class="p-2.5 rounded-2xl border border-rose-200/70 bg-rose-50/50 backdrop-blur-sm flex items-center justify-between gap-2"><span class="text-[#1e293b]"><strong>Route ${lb.route}</strong> • ${lb.stop} (${lb.direction}) • ${lb.event}</span><span class="px-2.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-bold">${lb.left_behind_range}</span></div>`).join('')
                    : '<p class="text-[12px] text-slate-500 bg-white/40 rounded-2xl p-3 border border-white/50">No live left-behind events yet — commuters can report from /commuter.</p>';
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
    }, 5000);
})();
</script>
@endpush