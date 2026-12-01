@extends('layouts.ves')

@section('title', 'Ves AI (වෙස් AI) — Island-Wide Commuter & Spotter')

@push('styles')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<style>
    #ves-map-viewport {
        position: relative;
        overflow: hidden;
        background: #e2e8f0;
    }
    .maplibregl-marker {
        position: absolute !important;
        top: 0;
        left: 0;
    }
    .maplibregl-ctrl-top-left {
        top: 10px;
        left: 10px;
    }
    .ves-speech-bubble {
        position: relative;
        filter: drop-shadow(0 4px 10px rgba(15, 23, 42, 0.28));
        pointer-events: none;
    }
    .ves-speech-bubble::after {
        content: '';
        position: absolute;
        left: 50%;
        bottom: -6px;
        transform: translateX(-50%);
        border-width: 6px 6px 0 6px;
        border-style: solid;
    }
    .ves-speech-indigo::after {
        border-color: #4F46E5 transparent transparent transparent;
    }
    .ves-speech-white::after {
        border-color: #FFFFFF transparent transparent transparent;
    }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-3 sm:px-6 py-4 space-y-5">
    <!-- Top Route Filter Dropdown & Crowd Legend Bar -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-3.5 sm:p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <label for="route-filter-select" class="text-xs font-bold uppercase tracking-wider text-slate-500">Island Corridor:</label>
            <select id="route-filter-select" class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs sm:text-sm font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500">
                <option value="all">🇱🇰 All Island Routes (All 9 Provinces)</option>
                @foreach($routes as $route)
                    <option value="{{ $route->route_number }}">
                        Route {{ $route->route_number }} • {{ $route->origin }} ↔ {{ $route->destination }} ({{ $route->provinces }})
                    </option>
                @endforeach
            </select>
            <div class="hidden xl:flex items-center gap-1.5">
                @foreach($routes->take(4) as $route)
                    <button type="button" data-route="{{ $route->route_number }}"
                        class="route-pill px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-amber-100 transition">
                        {{ $route->route_number }}: {{ $route->destination }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
            <span class="font-semibold text-slate-500">Crowd:</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-500"></span> Low</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-500"></span> Medium</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-orange-600"></span> High</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-red-600"></span> Overcrowded</span>
        </div>
    </div>

    <!-- Main Mobile-First Grid: WebGL 3D Map + Interactive Tools -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Live MapLibre GL JS 3D Vector Map Column -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-4 py-3 bg-slate-900 text-white flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 class="font-display font-bold text-base sm:text-lg flex items-center gap-2">
                            <span>Island-Wide 3D Vector Transit Map</span>
                            <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-teal-500/20 text-teal-300 border border-teal-500/30">MapLibre 3D</span>
                        </h1>
                        <p class="text-xs text-slate-400">Real OSM halts (Overpass), 3D buildings &amp; road-snapped OSRM walking nav</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" id="gps-walk-btn"
                            class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-xs font-bold text-white shadow transition">
                            📍 My GPS &amp; Walk to Nearest Halt
                        </button>
                        <button type="button" id="demo-gps-btn" title="Simulate GPS near Nugegoda if browser GPS is blocked"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-[11px] font-semibold text-blue-300 transition">
                            Demo GPS
                        </button>
                        <button type="button" id="refresh-map-btn" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-amber-400 transition">
                            Sync
                        </button>
                    </div>
                </div>

                <!-- Edge-to-Edge WebGL Map Viewport -->
                <div id="ves-map-viewport" class="h-[440px] sm:h-[540px]">
                    <div id="ves-map" class="w-full h-full"></div>

                    <!-- Google Maps Style Top Turn-by-Turn Green Navigation Banner -->
                    <div id="gmaps-top-banner" class="hidden pointer-events-auto absolute top-3 left-14 right-3 z-20 space-y-1.5">
                        <div class="bg-[#0F5132] text-white rounded-2xl px-4 py-3 shadow-2xl border border-emerald-400/30 flex items-center gap-3.5">
                            <div id="gmaps-arrow" class="w-11 h-11 rounded-xl bg-[#0B3D26] flex items-center justify-center text-2xl font-extrabold text-white shrink-0 shadow-inner">
                                ↑
                            </div>
                            <div class="min-w-0 flex-1">
                                <p id="gmaps-step-distance" class="text-[11px] font-bold uppercase tracking-wider text-emerald-200">Walk 120 m</p>
                                <p id="gmaps-primary-step" class="text-sm sm:text-base font-bold text-white leading-snug truncate">Head towards nearest bus halt</p>
                            </div>
                        </div>
                        <div id="gmaps-then-pill" class="hidden inline-flex items-center gap-1.5 bg-[#0A3622] text-emerald-100 text-xs font-semibold px-3 py-1.5 rounded-xl shadow-lg border border-emerald-500/20">
                            <span class="text-emerald-300 font-bold">Then</span>
                            <span id="gmaps-then-arrow" class="text-sm font-bold text-white">↰</span>
                            <span id="gmaps-then-text" class="truncate max-w-[230px]">Turn left</span>
                        </div>
                    </div>

                    <!-- Floating Right-Edge Circular Map Controls (Compass, Voice Mute, 3D/2D) -->
                    <div class="absolute bottom-24 right-3 z-20 flex flex-col items-end gap-2">
                        <button type="button" id="nav-compass-btn" title="Reset Map Bearing to North"
                            class="w-10 h-10 rounded-full bg-white hover:bg-slate-50 shadow-xl border border-slate-200 flex items-center justify-center transition">
                            <svg id="nav-compass-needle" class="w-5 h-5 transition-transform duration-300" viewBox="0 0 24 24" fill="none">
                                <polygon points="12,3 15.5,12 12,10.5 8.5,12" fill="#DC2626"/>
                                <polygon points="12,21 15.5,12 12,13.5 8.5,12" fill="#94A3B8"/>
                            </svg>
                        </button>
                        <button type="button" id="nav-voice-btn" title="Toggle Spoken Turn-by-Turn Guidance"
                            class="w-10 h-10 rounded-full bg-white hover:bg-slate-50 text-slate-700 shadow-xl border border-slate-200 flex items-center justify-center text-sm transition">
                            <span id="nav-voice-icon">🔇</span>
                        </button>
                        <button type="button" id="toggle-3d-btn" title="Toggle 3D Perspective View"
                            class="bg-white hover:bg-slate-50 text-slate-800 font-extrabold text-xs px-3 py-2 rounded-full shadow-xl border border-slate-200 inline-flex items-center gap-1 transition">
                            <span id="toggle-3d-label">3D Nav</span>
                        </button>
                    </div>

                    <!-- Floating White Re-centre Pill (Bottom-Left) -->
                    <button type="button" id="recenter-nav-btn"
                        class="hidden absolute bottom-24 left-3 z-20 bg-white hover:bg-slate-50 text-slate-900 font-bold text-xs px-3.5 py-2 rounded-full shadow-xl border border-slate-200 inline-flex items-center gap-1.5 transition">
                        <span class="text-blue-600 text-sm">⌖</span>
                        <span>Re-centre</span>
                    </button>

                    <!-- Google Maps Style Bottom White Navigation Summary Sheet -->
                    <div id="gmaps-bottom-sheet" class="hidden absolute bottom-3 left-3 right-3 z-20 bg-white rounded-2xl px-3.5 py-3 shadow-2xl border border-slate-200 flex items-center justify-between gap-3">
                        <button type="button" id="stop-walk-btn" title="Stop Navigation"
                            class="w-10 h-10 rounded-full bg-slate-100 hover:bg-rose-100 text-slate-700 hover:text-rose-700 font-extrabold text-base flex items-center justify-center shrink-0 transition">
                            ✕
                        </button>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline gap-2">
                                <span id="walk-eta-mins" class="text-lg sm:text-xl font-extrabold text-[#0F5132]">-- min</span>
                                <span id="walk-target-name" class="text-xs font-semibold text-slate-600 truncate">Nearest Bus Halt</span>
                            </div>
                            <p id="walk-eta-meta" class="text-xs text-slate-500 font-medium truncate">-- m • Arrival --:--</p>
                        </div>
                        <button type="button" id="nav-report-here-btn"
                            class="px-3 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-sm shrink-0 transition">
                            Report Bus Here
                        </button>
                    </div>
                </div>
            </div>

            <!-- Live Active Buses Strip + Transparent Data Source Mode Controls -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h2 class="font-display font-bold text-sm text-slate-800 uppercase tracking-wide">Active Tracked Buses</h2>
                        <span id="bus-count-badge" class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">{{ $activeBuses->count() }} Active</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" id="reset-empty-btn"
                            class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold transition">
                            Reset to 100% Live Empty Mode
                        </button>
                        <button type="button" id="restore-baseline-btn"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-[11px] font-semibold transition">
                            Restore Baseline Fleet
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">🟢 LIVE_CROWD_VERIFIED</span>
                    <span class="text-slate-400">vs</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">🕒 BASELINE_SCHEDULE</span>
                </div>

                <div id="active-buses-list" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-[340px] overflow-y-auto pr-1"></div>
            </div>
        </div>

        <!-- Right Column: Voice Report / Ask + Ves Privacy Shield Camera Scanner -->
        <div class="lg:col-span-5 space-y-5">
            <!-- Card 1: Voice Report / Ask Commute Advisor -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display font-bold text-base text-slate-900">Voice Report &amp; Ask AI</h2>
                        <p class="text-xs text-slate-500 font-sinhala">සිංහල / Singlish / Tamil ඕනෑම නගරයක් හෝ බස් අංකයක් වාර්තා කරන්න</p>
                    </div>
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                        <button type="button" id="tab-report-btn" class="px-3 py-1.5 rounded-lg bg-ves-night text-white transition">Report Bus</button>
                        <button type="button" id="tab-ask-btn" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition">Ask Advice</button>
                    </div>
                </div>

                <!-- Voice Recorder + Speech-to-Text Bar -->
                <div class="flex flex-wrap items-center gap-2 bg-amber-50 border border-amber-200/80 rounded-xl p-3">
                    <button type="button" id="voice-record-btn"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/>
                        </svg>
                        <span id="voice-btn-label">Tap to Speak (සිංහල / EN)</span>
                    </button>
                    <select id="speech-lang" class="text-xs rounded-lg border border-amber-300 bg-white px-2.5 py-2 font-medium text-slate-700">
                        <option value="si-LK">සිංහල (si-LK)</option>
                        <option value="en-LK">English (en-LK)</option>
                        <option value="ta-LK">தமிழ் (ta-LK)</option>
                    </select>
                    <span id="voice-status" class="text-[11px] text-amber-800 font-medium">Ready</span>
                </div>

                <!-- Panel A: Report Bus Sighting -->
                <form id="report-bus-form" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Sighting Report (Any Sri Lankan City, Junction, or Halt)</label>
                        <textarea id="report-text" rows="2"
                            placeholder="e.g. 138 bus ekak dan Maharagama pass kara Pettah paththata"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500"></textarea>
                    </div>

                    <!-- Direct Bus Sighting Details (Optional) -->
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Direct Bus Sighting Details (Optional)</span>
                            <span class="text-[10px] font-semibold text-emerald-700">Marks LIVE_CROWD_VERIFIED</span>
                        </div>

                        <div>
                            <label for="report-bus-plate" class="block text-[11px] font-semibold text-slate-600 mb-1">Bus Registration Plate (updates exact bus or adds new)</label>
                            <input id="report-bus-plate" list="active-bus-plates" type="text"
                                placeholder="e.g. WP NB-1988, SP ND-7402, WP ND-4512"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-mono uppercase focus:outline-none focus:ring-2 focus:ring-amber-500">
                            <datalist id="active-bus-plates">
                                @foreach($activeBuses as $bus)
                                    <option value="{{ $bus->bus_code }}">Route {{ $bus->route->route_number }} • {{ $bus->nearest_landmark }}</option>
                                @endforeach
                            </datalist>
                        </div>

                        <div>
                            <span class="block text-[11px] font-semibold text-slate-600 mb-1">Quick Crowd Status</span>
                            <div class="flex flex-wrap gap-1.5" id="crowd-pill-group">
                                <button type="button" data-crowd="" class="crowd-pill px-2.5 py-1 rounded-full text-[11px] font-bold bg-ves-night text-white transition">Auto</button>
                                <button type="button" data-crowd="low" class="crowd-pill px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 hover:bg-emerald-200 transition">Low (Seats)</button>
                                <button type="button" data-crowd="medium" class="crowd-pill px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 hover:bg-amber-200 transition">Medium</button>
                                <button type="button" data-crowd="high" class="crowd-pill px-2.5 py-1 rounded-full text-[11px] font-semibold bg-orange-100 text-orange-800 hover:bg-orange-200 transition">High</button>
                                <button type="button" data-crowd="overcrowded" class="crowd-pill px-2.5 py-1 rounded-full text-[11px] font-semibold bg-red-100 text-red-800 hover:bg-red-200 transition">Overcrowded</button>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Island-Wide Singlish / Sinhala Demo Chips -->
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" class="preset-chip text-[11px] px-2.5 py-1 rounded-full bg-slate-100 hover:bg-amber-100 text-slate-700 font-medium"
                            data-route="138" data-plate="WP-NC-8810" data-crowd="low"
                            data-text="138 bus ekak dan Delkanda pass kara Pettah paththata, senaga na seat thiyenawa">
                            138 Delkanda • WP-NC-8810
                        </button>
                        <button type="button" class="preset-chip text-[11px] px-2.5 py-1 rounded-full bg-slate-100 hover:bg-amber-100 text-slate-700 font-medium"
                            data-route="01" data-plate="CP-NC-9021" data-crowd="high"
                            data-text="01 Kandy bus ekak Mawanella pass kara Kandy paththata, godak senaga">
                            01 Mawanella → Kandy
                        </button>
                        <button type="button" class="preset-chip text-[11px] px-2.5 py-1 rounded-full bg-slate-100 hover:bg-amber-100 text-slate-700 font-medium"
                            data-route="87" data-plate="NP-NA-8701" data-crowd="low"
                            data-text="87 Jaffna bus passed Vavuniya toward Jaffna, low crowd">
                            87 Vavuniya → Jaffna
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <select id="report-route-hint" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700">
                            @foreach($routes as $route)
                                <option value="{{ $route->route_number }}">Route {{ $route->route_number }}</option>
                            @endforeach
                        </select>
                        <button type="submit" id="submit-report-btn"
                            class="flex-1 py-2.5 px-4 rounded-xl bg-ves-night hover:bg-slate-800 text-amber-400 font-bold text-sm shadow transition">
                            Send Live Sighting →
                        </button>
                    </div>
                </form>

                <!-- Panel B: Ask Commute Advisor -->
                <form id="ask-advice-form" class="space-y-3 hidden">
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Route</label>
                            <select id="advice-route" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs font-semibold">
                                @foreach($routes as $route)
                                    <option value="{{ $route->route_number }}">Route {{ $route->route_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Waiting At</label>
                            <select id="advice-origin" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs">
                                @foreach($uniqueStops as $stop)
                                    <option value="{{ $stop->name }}" {{ $stop->name === 'Nugegoda' ? 'selected' : '' }}>{{ $stop->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Going To</label>
                            <select id="advice-dest" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs">
                                @foreach($uniqueStops as $stop)
                                    <option value="{{ $stop->name }}" {{ $stop->name === 'Pettah' ? 'selected' : '' }}>{{ $stop->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <input type="text" id="advice-query" placeholder="Optional: Is there a less crowded bus coming soon?"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <button type="submit" id="submit-advice-btn"
                        class="w-full py-2.5 px-4 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-sm shadow transition">
                        Ask Commute Advisor (Sinhala + English)
                    </button>
                </form>

                <!-- Full Gemini AI Extraction & Confidence Result Card -->
                <div id="ai-response-card" class="hidden rounded-xl border border-teal-200 bg-teal-50/70 p-3.5 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-teal-900" id="ai-response-title">Ves AI Result</span>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span id="ai-engine-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-white"></span>
                            <span id="ai-confidence-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"></span>
                            <button type="button" id="speak-advice-btn" class="hidden text-[11px] font-semibold px-2.5 py-0.5 rounded-lg bg-teal-600 text-white hover:bg-teal-700">
                                🔊 Speak
                            </button>
                        </div>
                    </div>

                    <!-- Structured Fields Grid -->
                    <div id="ai-structured-grid" class="hidden grid grid-cols-2 gap-2 text-[11px]">
                        <div class="rounded-lg bg-white border border-teal-100 px-2.5 py-1.5">
                            <span class="text-slate-400 block">Route &amp; Plate</span>
                            <strong id="ai-field-route" class="text-slate-900 text-xs"></strong>
                        </div>
                        <div class="rounded-lg bg-white border border-teal-100 px-2.5 py-1.5">
                            <span class="text-slate-400 block">Snapped Landmark</span>
                            <strong id="ai-field-landmark" class="text-slate-900 text-xs"></strong>
                        </div>
                        <div class="rounded-lg bg-white border border-teal-100 px-2.5 py-1.5">
                            <span class="text-slate-400 block">Direction</span>
                            <strong id="ai-field-direction" class="text-slate-900 text-xs"></strong>
                        </div>
                        <div class="rounded-lg bg-white border border-teal-100 px-2.5 py-1.5">
                            <span class="text-slate-400 block">Crowd Level</span>
                            <strong id="ai-field-crowd" class="text-slate-900 text-xs uppercase"></strong>
                        </div>
                    </div>

                    <p id="ai-response-si" class="font-sinhala text-sm text-slate-900 font-medium"></p>
                    <p id="ai-response-en" class="text-xs text-slate-700"></p>
                    <div id="ai-response-meta" class="text-[11px] text-slate-500 flex flex-wrap gap-1.5 pt-0.5"></div>
                </div>
            </div>

            <!-- Card 2: Scan Bus Board + Ves Privacy Shield -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 space-y-3.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="font-display font-bold text-base text-slate-900">Scan Bus Board</h2>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                VES PRIVACY SHIELD
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Faces &amp; license plates are auto-blurred locally on HTML5 Canvas <strong>before</strong> upload to Gemini 2.5 Flash.
                        </p>
                    </div>
                </div>

                <!-- 3 Scanner Actions: File Upload, Live Webcam, Demo Bus Scan -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <label for="bus-camera-input" class="cursor-pointer inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-sm transition">
                        <span>📁 Upload Photo</span>
                        <input id="bus-camera-input" type="file" accept="image/*" class="hidden">
                    </label>
                    <button type="button" id="open-webcam-btn"
                        class="px-3 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-sm transition">
                        📷 Live Webcam
                    </button>
                    <button type="button" id="demo-bus-board-btn"
                        class="px-3 py-2.5 rounded-xl border border-slate-300 hover:bg-slate-100 text-xs font-semibold text-slate-700 transition">
                        🚌 Demo Bus Scan
                    </button>
                </div>

                <!-- Live Webcam Preview Panel -->
                <div id="webcam-panel" class="hidden space-y-2 rounded-xl border border-slate-300 bg-slate-950 p-2.5">
                    <video id="webcam-video" autoplay playsinline muted class="w-full rounded-lg max-h-56 object-cover bg-black"></video>
                    <div class="flex items-center justify-between gap-2">
                        <button type="button" id="capture-webcam-btn" class="flex-1 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs">
                            Capture &amp; Apply Privacy Shield
                        </button>
                        <button type="button" id="close-webcam-btn" class="px-3 py-2 rounded-lg bg-slate-800 text-slate-300 text-xs font-semibold">
                            Close
                        </button>
                    </div>
                </div>
                <p id="scanner-status" class="text-[11px] text-slate-500 hidden"></p>

                <!-- Before / After Privacy Shield Preview -->
                <div id="privacy-canvas-wrap" class="hidden space-y-2.5">
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-emerald-900">🛡️ Privacy Shield Active: Faces &amp; Plate Masked</span>
                        <span id="privacy-shield-stats" class="text-[11px] font-semibold text-emerald-700">0 regions masked locally</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 items-start">
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-1.5">
                            <p class="text-[10px] font-bold text-slate-500 uppercase mb-1">Before (Local Only)</p>
                            <img id="privacy-before-preview" alt="Raw local preview" class="w-full h-auto rounded border border-slate-200 block">
                        </div>
                        <div class="sm:col-span-2 rounded-lg border border-emerald-300 bg-slate-950 p-1.5">
                            <p class="text-[10px] font-bold text-emerald-400 uppercase mb-1">After (Masked &rarr; Sent to Gemini)</p>
                            <canvas id="privacy-shield-canvas" class="w-full h-auto rounded block"></canvas>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <input type="text" id="scan-caption-text" placeholder="Optional note (e.g. near Maharagama)"
                            class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <button type="button" id="upload-shielded-btn"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow transition">
                            Analyze Shielded Scan
                        </button>
                    </div>
                </div>
            </div>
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

    // 1. Initialize Edge-to-Edge MapLibre GL JS 3D Vector Map
    const PRIMARY_STYLE = 'https://tiles.openfreemap.org/styles/bright';
    const FALLBACK_STYLE = 'https://basemaps.cartocdn.com/gl/voyager-gl-style/style.json';
    let usedFallbackStyle = false;

    const map = new maplibregl.Map({
        container: 'ves-map',
        style: PRIMARY_STYLE,
        center: [80.35, 7.65],
        zoom: 7.4,
        pitch: 0,
        bearing: 0,
        antialias: true,
    });
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-left');

    map.on('error', (err) => {
        if (!usedFallbackStyle && err?.error?.message?.toLowerCase().includes('style')) {
            usedFallbackStyle = true;
            map.setStyle(FALLBACK_STYLE);
        }
    });

    // Core data structures
    const routeMeta = {}; // { [routeNumber]: { polyline: [[lat,lng],...], stops: [...], avgSpeedKmh, colorHex } }
    const busState = {};
    const busMarkers = {};
    const haltMarkers = [];
    const walkCalloutMarkers = [];
    let loadedHalts = [];
    let styleReady = false;

    let selectedRoute = 'all';
    let selectedCrowdOverride = '';
    let lastAdviceSinhala = '';
    let maskedDataUrl = '';
    let maskedCount = 0;
    let webcamStream = null;

    // 3D Nav & GPS state
    let is3DMode = false;
    let voiceMuted = true;
    let navBearingDeg = 0;
    let gpsWatchId = null;
    let userLat = null;
    let userLng = null;
    let userHeadingDeg = 0;
    let userGpsMarker = null;
    let userAvatarEl = null;
    let activeWalkTarget = null;
    let lastWalkPolyline = null;
    let lastWalkFetchAt = 0;

    function haversineKm(lat1, lng1, lat2, lng2) {
        const R = 6371.0;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLng = (lng2 - lng1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2
            + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function computeBearingDeg(lat1, lng1, lat2, lng2) {
        const p1 = lat1 * Math.PI / 180;
        const p2 = lat2 * Math.PI / 180;
        const dl = (lng2 - lng1) * Math.PI / 180;
        const y = Math.sin(dl) * Math.cos(p2);
        const x = Math.cos(p1) * Math.sin(p2) - Math.sin(p1) * Math.cos(p2) * Math.cos(dl);
        return ((Math.atan2(y, x) * 180 / Math.PI) + 360) % 360;
    }

    function toLngLat(coord) {
        if (!Array.isArray(coord) || coord.length < 2) return [79.8612, 6.9271];
        let c0 = Number(coord[0]);
        let c1 = Number(coord[1]);
        // Auto-swap [lat, lng] -> [lng, lat] when first element is Sri Lankan latitude (< 20)
        if (c0 < 20 && c1 > 60) {
            [c0, c1] = [c1, c0];
        }
        const lng = Math.min(81.9, Math.max(79.5, c0));
        const lat = Math.min(9.9, Math.max(5.9, c1));
        return [lng, lat];
    }

    function toLatLng(coord) {
        const [lng, lat] = toLngLat(coord);
        return [lat, lng];
    }

    function toLngLatList(poly) {
        return (poly || []).map(p => toLngLat(p));
    }

    function isInsideSriLanka(lng, lat) {
        return lng >= 79.5 && lng <= 81.9 && lat >= 5.9 && lat <= 9.9;
    }

    // Add 3D Fill-Extrusion Buildings & Vector GeoJSON Sources/Layers
    function ensureVectorLayers() {
        if (!map.isStyleLoaded()) return;
        styleReady = true;

        // 1. 3D Extruded Buildings Layer
        try {
            if (!map.getLayer('ves-3d-buildings')) {
                const style = map.getStyle();
                const layers = style?.layers || [];
                const sources = style?.sources || {};
                const vectorSourceId = Object.keys(sources).find(k => sources[k].type === 'vector');
                const labelLayer = layers.find(l => l.type === 'symbol' && l.layout?.['text-field']);

                if (vectorSourceId) {
                    map.addLayer({
                        id: 'ves-3d-buildings',
                        source: vectorSourceId,
                        'source-layer': 'building',
                        type: 'fill-extrusion',
                        minzoom: 14.5,
                        paint: {
                            'fill-extrusion-color': '#cbd5e1',
                            'fill-extrusion-height': ['coalesce', ['get', 'render_height'], ['get', 'height'], 12],
                            'fill-extrusion-base': ['coalesce', ['get', 'render_min_height'], ['get', 'min_height'], 0],
                            'fill-extrusion-opacity': 0.72,
                        },
                    }, labelLayer ? labelLayer.id : undefined);
                }
            }
        } catch (_) {}

        // 2. Island & Seeded Bus Route GeoJSON Layers
        if (!map.getSource('ves-island-routes')) {
            map.addSource('ves-island-routes', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
            map.addLayer({
                id: 'ves-island-routes-line',
                type: 'line',
                source: 'ves-island-routes',
                layout: { 'line-cap': 'round', 'line-join': 'round' },
                paint: { 'line-color': ['coalesce', ['get', 'color'], '#0284C7'], 'line-width': 3, 'line-opacity': 0.45 },
            });
        }

        if (!map.getSource('ves-corridor-routes')) {
            map.addSource('ves-corridor-routes', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
            map.addLayer({
                id: 'ves-corridor-routes-line',
                type: 'line',
                source: 'ves-corridor-routes',
                layout: { 'line-cap': 'round', 'line-join': 'round' },
                paint: { 'line-color': ['coalesce', ['get', 'color'], '#D97706'], 'line-width': 4.5, 'line-opacity': 0.8 },
            });
        }

        if (!map.getSource('ves-corridor-stops')) {
            map.addSource('ves-corridor-stops', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
            map.addLayer({
                id: 'ves-corridor-stops-circle',
                type: 'circle',
                source: 'ves-corridor-stops',
                paint: {
                    'circle-radius': 4.5,
                    'circle-color': '#FFFFFF',
                    'circle-stroke-color': '#0B1320',
                    'circle-stroke-width': 2,
                },
            });
            map.on('click', 'ves-corridor-stops-circle', (e) => {
                const feat = e.features?.[0];
                if (!feat) return;
                const p = feat.properties;
                const [lng, lat] = feat.geometry.coordinates;
                new maplibregl.Popup({ offset: 12 })
                    .setLngLat([lng, lat])
                    .setHTML(`
                        <div style="min-width:155px">
                            <strong>${p.name}</strong><br>
                            <span style="font-family:'Noto Sans Sinhala'">${p.name_si || ''}</span><br>
                            <small>Route ${p.route_number}</small><br>
                            <button type="button" onclick="window.__vesWalkTo(${lat}, ${lng}, '${String(p.name).replace(/'/g, "\\'")}', '${p.route_number}')"
                                style="margin-top:6px; background:#4F46E5; color:#fff; border:none; padding:4px 8px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer;">
                                🚶 Walk Here
                            </button>
                        </div>
                    `)
                    .addTo(map);
            });
        }

        // 3. Vibrant Indigo-Blue Walk Navigation Route Ribbon
        if (!map.getSource('ves-walk-route')) {
            map.addSource('ves-walk-route', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
            map.addLayer({
                id: 'ves-walk-casing',
                type: 'line',
                source: 'ves-walk-route',
                layout: { 'line-cap': 'round', 'line-join': 'round' },
                paint: { 'line-color': '#312E81', 'line-width': 11, 'line-opacity': 0.95 },
            });
            map.addLayer({
                id: 'ves-walk-core',
                type: 'line',
                source: 'ves-walk-route',
                layout: { 'line-cap': 'round', 'line-join': 'round' },
                paint: { 'line-color': '#4F46E5', 'line-width': 6.5, 'line-opacity': 1 },
            });
        }

        // 4. User GPS Accuracy Halo Circle
        if (!map.getSource('ves-user-halo')) {
            map.addSource('ves-user-halo', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
            map.addLayer({
                id: 'ves-user-halo-circle',
                type: 'circle',
                source: 'ves-user-halo',
                paint: {
                    'circle-radius': 28,
                    'circle-color': '#3B82F6',
                    'circle-opacity': 0.16,
                    'circle-stroke-color': '#2563EB',
                    'circle-stroke-width': 1.5,
                    'circle-stroke-opacity': 0.5,
                },
            });
        }

        renderCorridorGeoJson();
    }

    map.on('style.load', () => {
        ensureVectorLayers();
    });

    map.on('rotate', () => {
        const needle = document.getElementById('nav-compass-needle');
        if (needle) {
            needle.style.transform = `rotate(${-map.getBearing()}deg)`;
        }
        updateAvatarRotation();
    });

    function set3DMode(enabled, bearingDeg = navBearingDeg) {
        is3DMode = Boolean(enabled);
        if (typeof bearingDeg === 'number' && !Number.isNaN(bearingDeg)) {
            navBearingDeg = bearingDeg;
        }
        const btn = document.getElementById('toggle-3d-btn');
        const lbl = document.getElementById('toggle-3d-label');

        if (is3DMode) {
            btn.className = 'bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs px-3 py-2 rounded-full shadow-xl border border-indigo-400 inline-flex items-center gap-1 transition';
            lbl.textContent = '2D Flat';
            map.easeTo({
                pitch: 62,
                bearing: navBearingDeg,
                zoom: Math.max(map.getZoom(), 17.2),
                duration: 850,
            });
        } else {
            btn.className = 'bg-white hover:bg-slate-50 text-slate-800 font-extrabold text-xs px-3 py-2 rounded-full shadow-xl border border-slate-200 inline-flex items-center gap-1 transition';
            lbl.textContent = '3D Nav';
            map.easeTo({
                pitch: 0,
                bearing: 0,
                duration: 750,
            });
        }
    }

    document.getElementById('toggle-3d-btn').addEventListener('click', () => set3DMode(!is3DMode, navBearingDeg));
    document.getElementById('nav-compass-btn').addEventListener('click', () => {
        map.easeTo({ bearing: 0, duration: 500 });
    });
    document.getElementById('nav-voice-btn').addEventListener('click', () => {
        voiceMuted = !voiceMuted;
        document.getElementById('nav-voice-icon').textContent = voiceMuted ? '🔇' : '🔊';
    });

    function renderCorridorGeoJson() {
        if (!styleReady) return;
        const lineFeatures = [];
        const stopFeatures = [];
        Object.entries(routeMeta).forEach(([num, meta]) => {
            if (selectedRoute !== 'all' && selectedRoute !== num) return;
            if (meta.polyline?.length > 1) {
                lineFeatures.push({
                    type: 'Feature',
                    properties: { route_number: num, color: meta.colorHex },
                    geometry: { type: 'LineString', coordinates: toLngLatList(meta.polyline) },
                });
            }
            (meta.stops || []).forEach(s => {
                stopFeatures.push({
                    type: 'Feature',
                    properties: { route_number: num, name: s.name, name_si: s.name_si || '' },
                    geometry: { type: 'Point', coordinates: toLngLat([s.lat, s.lng]) },
                });
            });
        });

        map.getSource('ves-corridor-routes')?.setData({ type: 'FeatureCollection', features: lineFeatures });
        map.getSource('ves-corridor-stops')?.setData({ type: 'FeatureCollection', features: stopFeatures });
    }

    function closestPolylineIndex(polyline, lat, lng) {
        let bestIdx = 0;
        let bestDist = Infinity;
        for (let i = 0; i < polyline.length; i++) {
            const d = (polyline[i][0] - lat) ** 2 + (polyline[i][1] - lng) ** 2;
            if (d < bestDist) {
                bestDist = d;
                bestIdx = i;
            }
        }
        return bestIdx;
    }

    function inferDirectionStep(routeNumber, directionText, currentIdx, polyLen) {
        const meta = routeMeta[routeNumber];
        if (!meta || !meta.stops || meta.stops.length < 2) return 1;
        const dirLower = (directionText || '').toLowerCase();
        const originName = meta.stops[0].name.toLowerCase();
        const destName = meta.stops[meta.stops.length - 1].name.toLowerCase();
        if (dirLower.includes(originName) && !dirLower.includes(destName)) return -1;
        if (dirLower.includes(destName)) return 1;
        return currentIdx > polyLen / 2 ? -1 : 1;
    }

    async function loadRouteGeometry(routeNumber) {
        try {
            const resp = await fetch(`/api/transit/routes/${routeNumber}/geometry`);
            const data = await resp.json();
            const rawPoly = (data.polyline && data.polyline.length > 1)
                ? data.polyline
                : (data.stops || []).map(s => [s.lat, s.lng]);
            const polyline = rawPoly.map(p => toLatLng(p));

            routeMeta[routeNumber] = {
                polyline,
                stops: (data.stops || []).map(s => {
                    const [lng, lat] = toLngLat([s.lat, s.lng]);
                    return { ...s, lat, lng };
                }),
                avgSpeedKmh: Number(data.avg_speed_kmh || 32),
                colorHex: data.color_hex || '#D97706',
            };
            renderCorridorGeoJson();

            Object.values(busState).forEach(b => {
                if (b.route_number === routeNumber && polyline.length > 1) {
                    b.polyIdx = closestPolylineIndex(polyline, b.lat, b.lng);
                    b.lat = polyline[b.polyIdx][0];
                    b.lng = polyline[b.polyIdx][1];
                    b.dirStep = inferDirectionStep(routeNumber, b.direction, b.polyIdx, polyline.length);
                    if (busMarkers[b.bus_code]) {
                        busMarkers[b.bus_code].setLngLat(toLngLat([b.lat, b.lng]));
                    }
                }
            });
        } catch (err) {
            console.warn('Route geometry load error', routeNumber, err);
        }
    }

    async function loadIslandBusNetwork() {
        try {
            const resp = await fetch('/api/transit/island-bus-network');
            const data = await resp.json();
            if (!styleReady) return;
            const features = [];
            (data.routes || []).forEach(r => {
                (r.polylines || []).forEach(seg => {
                    if (seg.length >= 2) {
                        features.push({
                            type: 'Feature',
                            properties: { route_number: r.route_number, color: r.color_hex || '#0284C7' },
                            geometry: { type: 'LineString', coordinates: toLngLatList(seg) },
                        });
                    }
                });
            });
            map.getSource('ves-island-routes')?.setData({ type: 'FeatureCollection', features });
        } catch (_) {}
    }

    // Load Real OSM Overpass Bus Halts & Local Routes around coordinates
    async function loadNearbyTransit(lat, lng, radius = 2500) {
        try {
            const resp = await fetch(`/api/transit/nearby-halts?lat=${lat}&lng=${lng}&radius=${radius}`);
            const data = await resp.json();
            loadedHalts = data.halts || [];

            haltMarkers.forEach(m => m.remove());
            haltMarkers.length = 0;

            loadedHalts.forEach(halt => {
                const routesArr = halt.routes || [];
                const routeBadges = routesArr.length
                    ? `<div style="margin-top:4px; display:flex; flex-wrap:wrap; gap:3px;">${routesArr.slice(0, 8).map(rn => `<span style="background:#0F172A; color:#FBBF24; padding:1px 5px; border-radius:4px; font-size:10px; font-weight:700;">${rn}</span>`).join('')}</div>`
                    : `<div style="font-size:10px; color:#64748b; margin-top:2px;">Sri Lanka OSM Bus Halt</div>`;

                const safeName = String(halt.name || 'Bus Halt').replace(/'/g, "\\'");
                const firstRoute = routesArr.length ? String(routesArr[0]).replace(/'/g, "\\'") : '';

                const el = document.createElement('div');
                el.style.cssText = 'background:#0F5132; color:#fff; width:26px; height:26px; border-radius:8px; border:2px solid #fff; display:flex; align-items:center; justify-content:center; font-size:13px; box-shadow:0 3px 10px rgba(0,0,0,0.35); cursor:pointer;';
                el.textContent = '🚌';

                const popup = new maplibregl.Popup({ offset: 14 }).setHTML(`
                    <div style="min-width:195px">
                        <div style="font-weight:700; font-size:12px;">🚌 ${halt.name}</div>
                        ${halt.name_si ? `<div style="font-size:11px; font-family:'Noto Sans Sinhala'">${halt.name_si}</div>` : ''}
                        ${routeBadges}
                        <div style="font-size:10px; color:#64748b; margin-top:3px;">${halt.distance_m !== undefined ? `${halt.distance_m} m away • ` : ''}${halt.source}</div>
                        <div style="margin-top:7px; display:flex; flex-wrap:wrap; gap:5px;">
                            <button type="button" onclick="window.__vesWalkTo(${halt.lat}, ${halt.lng}, '${safeName}', '${firstRoute}')"
                                style="background:#4F46E5; color:#fff; border:none; padding:4px 8px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer;">
                                🚶 Walk Here
                            </button>
                            <button type="button" onclick="window.__vesReportAtHalt('${safeName}', '${firstRoute}')"
                                style="background:#F59E0B; color:#0F172A; border:none; padding:4px 8px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer;">
                                📝 Report Bus Here
                            </button>
                        </div>
                    </div>
                `);

                const marker = new maplibregl.Marker({ element: el })
                    .setLngLat(toLngLat([halt.lat, halt.lng]))
                    .setPopup(popup)
                    .addTo(map);

                el.addEventListener('click', () => {
                    if (userLat !== null && userLng !== null) {
                        lastWalkFetchAt = 0;
                        updateWalkingRoute(halt.lat, halt.lng, halt.name, firstRoute);
                    }
                });

                haltMarkers.push(marker);
            });
            return loadedHalts;
        } catch (err) {
            console.warn('Nearby transit load failed', err);
            return [];
        }
    }

    let moveEndTimer = null;
    map.on('moveend', () => {
        if (map.getZoom() < 12) return;
        clearTimeout(moveEndTimer);
        moveEndTimer = setTimeout(() => {
            const c = map.getCenter();
            loadNearbyTransit(c.lat, c.lng, 2500);
        }, 700);
    });

    // Click ANY point on map -> snap to nearest road/footpath and launch 3D walking nav
    map.on('click', async (e) => {
        if (e.originalEvent?.target?.closest?.('.maplibregl-marker, .maplibregl-popup, button')) {
            return;
        }
        try {
            const resp = await fetch(`/api/transit/snap-walk-point?lat=${e.lngLat.lat}&lng=${e.lngLat.lng}`);
            const snapped = await resp.json();
            const targetLat = snapped.lat ?? e.lngLat.lat;
            const targetLng = snapped.lng ?? e.lngLat.lng;
            const label = snapped.name || 'Selected Bus Point';
            if (userLat === null || userLng === null) {
                const c = map.getCenter();
                await setUserGpsPosition(c.lat, c.lng, 35, false);
            }
            lastWalkFetchAt = 0;
            updateWalkingRoute(targetLat, targetLng, label, '');
        } catch (_) {}
    });

    window.__vesReportAtHalt = (haltName, routeNum) => {
        tabReport.click();
        const routePrefix = routeNum ? `${routeNum} ` : '138 ';
        document.getElementById('report-text').value = `${routePrefix}bus ekak dan ${haltName} halt eka pass kara`;
        if (routeNum) {
            const sel = document.getElementById('report-route-hint');
            if ([...sel.options].some(o => o.value === routeNum)) {
                sel.value = routeNum;
            }
        }
        document.getElementById('report-bus-form').scrollIntoView({ behavior: 'smooth', block: 'center' });
        document.getElementById('report-text').focus();
    };

    function maneuverArrow(type, modifier) {
        const m = (modifier || '').toLowerCase();
        const t = (type || '').toLowerCase();
        if (t === 'arrive') return '🏁';
        if (m.includes('sharp left')) return '↙';
        if (m.includes('slight left')) return '↖';
        if (m.includes('left')) return '↰';
        if (m.includes('sharp right')) return '↘';
        if (m.includes('slight right')) return '↗';
        if (m.includes('right')) return '↱';
        if (m.includes('uturn')) return '↺';
        return '↑';
    }

    // Direct browser OSRM backup if backend proxy ever falls back to Haversine
    async function fetchDirectOsrmWalkFallback(fromLat, fromLng, toLat, toLng) {
        const urls = [
            [`https://routing.openstreetmap.de/routed-foot/route/v1/foot/${fromLng},${fromLat};${toLng},${toLat}?overview=full&geometries=geojson&steps=true`, 'osrm_foot_direct', false],
            [`https://router.project-osrm.org/route/v1/driving/${fromLng},${fromLat};${toLng},${toLat}?overview=full&geometries=geojson&steps=true`, 'osrm_street_direct', true],
        ];
        for (const [url, src, rescale] of urls) {
            try {
                const r = await fetch(url);
                if (!r.ok) continue;
                const d = await r.json();
                const r0 = d.routes?.[0];
                if (!r0) continue;
                const distM = Math.round(r0.distance || 0);
                const durMin = rescale ? Math.max(1, Math.round(((distM / 1000) / 4.8) * 60)) : Math.max(1, Math.round((r0.duration || 60) / 60));
                const poly = (r0.geometry?.coordinates || []).map(pt => [pt[1], pt[0]]);
                const steps = [];
                (r0.legs || []).forEach(leg => (leg.steps || []).forEach(st => {
                    const m = st.maneuver || {};
                    const road = (st.name || '').trim() || 'footpath';
                    steps.push({
                        type: (m.type || 'walk').replace('_', ' '),
                        modifier: m.modifier || '',
                        instruction: m.type === 'depart' ? `Head ${m.modifier || 'forward'} towards ${road}` : `Continue onto ${road}`,
                        distance_m: Math.round(st.distance || 0),
                        name: road,
                        ref: (st.ref || '').trim(),
                        location: m.location ? [m.location[1], m.location[0]] : null,
                    });
                }));
                return { osrm_source: src, distance_m: distM, duration_minutes: durMin, polyline: poly, steps };
            } catch (_) {}
        }
        return null;
    }

    function extractRoadBadgeCode(steps, fallbackLabel) {
        for (const st of steps || []) {
            if (st.ref) return st.ref;
            const match = String(st.name || '').match(/\b([AB]\d{1,3})\b/i);
            if (match) return match[1].toUpperCase();
        }
        const firstRoad = (steps?.[0]?.name || fallbackLabel || 'Walk Route').trim();
        return firstRoad.length > 18 ? `${firstRoad.slice(0, 16)}…` : firstRoad;
    }

    // Google Maps-Style Live 3D Walking Navigation
    async function updateWalkingRoute(toLat, toLng, label, firstRoute = '') {
        if (userLat === null || userLng === null) return;
        activeWalkTarget = { lat: toLat, lng: toLng, name: label, firstRoute };

        const now = Date.now();
        if (now - lastWalkFetchAt < 2500) return;
        lastWalkFetchAt = now;

        document.getElementById('gmaps-top-banner').classList.remove('hidden');
        document.getElementById('gmaps-bottom-sheet').classList.remove('hidden');
        document.getElementById('recenter-nav-btn').classList.remove('hidden');
        document.getElementById('walk-target-name').textContent = label;

        try {
            const resp = await fetch(`/api/transit/walk-route?from_lat=${userLat}&from_lng=${userLng}&to_lat=${toLat}&to_lng=${toLng}`);
            let data = await resp.json();

            if (data.osrm_source === 'haversine_foot_fallback') {
                const direct = await fetchDirectOsrmWalkFallback(userLat, userLng, toLat, toLng);
                if (direct) data = direct;
            }

            const poly = data.polyline || [[userLat, userLng], [toLat, toLng]];
            lastWalkPolyline = poly;

            // Update GeoJSON Indigo-Blue Route Ribbon
            if (styleReady && map.getSource('ves-walk-route')) {
                map.getSource('ves-walk-route').setData({
                    type: 'FeatureCollection',
                    features: [{
                        type: 'Feature',
                        properties: {},
                        geometry: { type: 'LineString', coordinates: toLngLatList(poly) },
                    }],
                });
            }

            // Clear previous speech-bubble callout markers
            walkCalloutMarkers.forEach(m => m.remove());
            walkCalloutMarkers.length = 0;

            const distDisplay = data.distance_m >= 1000
                ? `${(data.distance_m / 1000).toFixed(2)} km`
                : `${data.distance_m} m`;

            // 1. Speech-Bubble Road Code / Name Callout (Indigo pill with tail)
            if (poly.length >= 2) {
                const roadIdx = Math.max(1, Math.floor(poly.length * 0.68));
                const roadPt = poly[Math.min(roadIdx, poly.length - 1)];
                const roadBadge = extractRoadBadgeCode(data.steps, label);
                const roadEl = document.createElement('div');
                roadEl.className = 'ves-speech-bubble ves-speech-indigo';
                roadEl.style.cssText = 'background:#4F46E5; color:#FFFFFF; padding:4px 10px; border-radius:10px; font-size:12px; font-weight:800; white-space:nowrap;';
                roadEl.textContent = roadBadge;
                walkCalloutMarkers.push(
                    new maplibregl.Marker({ element: roadEl, anchor: 'bottom', offset: [0, -8] })
                        .setLngLat(toLngLat(roadPt))
                        .addTo(map)
                );

                // 2. Speech-Bubble ETA Callout (White pill with tail)
                const etaIdx = Math.floor(poly.length * 0.38);
                const etaPt = poly[etaIdx];
                const etaEl = document.createElement('div');
                etaEl.className = 'ves-speech-bubble ves-speech-white';
                etaEl.style.cssText = 'background:#FFFFFF; color:#0F172A; border:1.5px solid #E2E8F0; padding:4px 10px; border-radius:12px; font-size:11px; font-weight:800; white-space:nowrap;';
                etaEl.textContent = `🚶 ${data.duration_minutes} min • ${distDisplay}`;
                walkCalloutMarkers.push(
                    new maplibregl.Marker({ element: etaEl, anchor: 'bottom', offset: [0, -8] })
                        .setLngLat(toLngLat(etaPt))
                        .addTo(map)
                );

                // Destination halt pin
                const destEl = document.createElement('div');
                destEl.style.cssText = 'width:18px; height:18px; border-radius:9999px; background:#0F5132; border:3px solid #FFFFFF; box-shadow:0 3px 10px rgba(0,0,0,0.4);';
                walkCalloutMarkers.push(
                    new maplibregl.Marker({ element: destEl })
                        .setLngLat(toLngLat([toLat, toLng]))
                        .setPopup(new maplibregl.Popup({ offset: 12 }).setHTML(`🚌 <b>${label}</b>`))
                        .addTo(map)
                );

                const nextPt = poly.length >= 2 ? poly[1] : [toLat, toLng];
                const stepBearing = computeBearingDeg(poly[0][0], poly[0][1], nextPt[0], nextPt[1]);
                userHeadingDeg = stepBearing;
                navBearingDeg = stepBearing;
                is3DMode = true;
                updateAvatarRotation();

                document.getElementById('toggle-3d-btn').className = 'bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs px-3 py-2 rounded-full shadow-xl border border-indigo-400 inline-flex items-center gap-1 transition';
                document.getElementById('toggle-3d-label').textContent = '2D Flat';

                const bounds = new maplibregl.LngLatBounds([userLng, userLat], [toLng, toLat]);
                poly.forEach(p => bounds.extend([p[1], p[0]]));
                map.fitBounds(bounds, {
                    padding: { top: 120, bottom: 130, left: 60, right: 65 },
                    maxZoom: 18,
                    pitch: 62,
                    bearing: stepBearing,
                    duration: 950,
                });
            }

            const arrivalDate = new Date(Date.now() + (data.duration_minutes || 1) * 60000);
            const arrivalStr = arrivalDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            document.getElementById('walk-eta-mins').textContent = `${data.duration_minutes} min`;
            document.getElementById('walk-eta-meta').textContent = `${distDisplay} • Arrival ${arrivalStr}`;

            const steps = data.steps || [];
            const s0 = steps[0] || { type: 'depart', modifier: 'straight', distance_m: data.distance_m, instruction: `towards ${label}` };
            document.getElementById('gmaps-arrow').textContent = maneuverArrow(s0.type, s0.modifier);
            document.getElementById('gmaps-step-distance').textContent = `${s0.distance_m || data.distance_m} m • ${data.osrm_source}`;
            document.getElementById('gmaps-primary-step').textContent = s0.instruction;

            const thenPill = document.getElementById('gmaps-then-pill');
            if (steps.length > 1) {
                const s1 = steps[1];
                document.getElementById('gmaps-then-arrow').textContent = maneuverArrow(s1.type, s1.modifier);
                document.getElementById('gmaps-then-text').textContent = s1.instruction;
                thenPill.classList.remove('hidden');
            } else {
                thenPill.classList.add('hidden');
            }

            if (!voiceMuted && 'speechSynthesis' in window && s0.instruction) {
                const utter = new SpeechSynthesisUtterance(s0.instruction);
                utter.lang = 'en-LK';
                window.speechSynthesis.speak(utter);
            }
        } catch (err) {
            document.getElementById('gmaps-primary-step').textContent = 'Unable to compute walking route right now.';
        }
    }

    window.__vesWalkTo = (lat, lng, name, firstRoute = '') => {
        if (userLat === null || userLng === null) {
            const c = map.getCenter();
            setUserGpsPosition(c.lat, c.lng, 40, false);
        }
        lastWalkFetchAt = 0;
        updateWalkingRoute(lat, lng, name, firstRoute);
    };

    // 3D Isometric Commuter/Vehicle Avatar SVG Element
    function buildIsometricAvatarEl() {
        const wrap = document.createElement('div');
        wrap.style.cssText = 'width:48px; height:48px; display:flex; align-items:center; justify-content:center; filter:drop-shadow(0 8px 10px rgba(15,23,42,0.45));';
        wrap.innerHTML = `
            <svg viewBox="0 0 64 64" width="46" height="46" style="transition:transform 0.35s ease-out;">
                <ellipse cx="32" cy="52" rx="18" ry="7" fill="rgba(15,23,42,0.28)"/>
                <path d="M16 36 L32 14 L48 36 L44 46 L20 46 Z" fill="#F8FAFC" stroke="#1E293B" stroke-width="2.5" stroke-linejoin="round"/>
                <path d="M21 32 L32 18 L43 32 Z" fill="#38BDF8" stroke="#0284C7" stroke-width="1.5"/>
                <path d="M32 14 L32 46" stroke="rgba(148,163,184,0.35)" stroke-width="1.5"/>
                <circle cx="24" cy="44" r="3.5" fill="#0F172A"/>
                <circle cx="40" cy="44" r="3.5" fill="#0F172A"/>
            </svg>
        `;
        return wrap;
    }

    function updateAvatarRotation() {
        if (!userAvatarEl) return;
        const svg = userAvatarEl.querySelector('svg');
        if (svg) {
            svg.style.transform = `rotate(${userHeadingDeg - map.getBearing()}deg)`;
        }
    }

    async function setUserGpsPosition(lat, lng, accuracy = 25, autoNearest = true, heading = null) {
        userLat = lat;
        userLng = lng;
        if (typeof heading === 'number' && !Number.isNaN(heading)) {
            userHeadingDeg = heading;
        }

        if (styleReady && map.getSource('ves-user-halo')) {
            map.getSource('ves-user-halo').setData({
                type: 'FeatureCollection',
                features: [{ type: 'Feature', geometry: { type: 'Point', coordinates: toLngLat([lat, lng]) } }],
            });
        }

        if (userGpsMarker) {
            userGpsMarker.setLngLat(toLngLat([lat, lng]));
            updateAvatarRotation();
        } else {
            userAvatarEl = buildIsometricAvatarEl();
            userGpsMarker = new maplibregl.Marker({ element: userAvatarEl, anchor: 'center' })
                .setLngLat(toLngLat([lat, lng]))
                .setPopup(new maplibregl.Popup({ offset: 14 }).setHTML('📍 Your Live GPS Position'))
                .addTo(map);
            updateAvatarRotation();
        }

        if (autoNearest && !activeWalkTarget) {
            map.flyTo({ center: [lng, lat], zoom: 16, duration: 750 });
            const halts = await loadNearbyTransit(lat, lng, 2500);
            if (halts.length > 0) {
                const closest = halts.find(h => (h.distance_m ?? 9999) <= 1500) || halts[0];
                const firstRoute = (closest.routes && closest.routes[0]) ? closest.routes[0] : '';
                lastWalkFetchAt = 0;
                updateWalkingRoute(closest.lat, closest.lng, closest.name, firstRoute);
            }
        } else if (activeWalkTarget) {
            updateWalkingRoute(activeWalkTarget.lat, activeWalkTarget.lng, activeWalkTarget.name, activeWalkTarget.firstRoute || '');
        }
    }

    document.getElementById('gps-walk-btn').addEventListener('click', () => {
        if (!navigator.geolocation) {
            setUserGpsPosition(6.7951, 79.9009, 30, true);
            return;
        }
        activeWalkTarget = null;
        if (gpsWatchId !== null) {
            navigator.geolocation.clearWatch(gpsWatchId);
        }
        gpsWatchId = navigator.geolocation.watchPosition(
            (pos) => setUserGpsPosition(
                pos.coords.latitude,
                pos.coords.longitude,
                pos.coords.accuracy,
                !activeWalkTarget,
                pos.coords.heading
            ),
            () => setUserGpsPosition(6.7951, 79.9009, 30, true),
            { enableHighAccuracy: true, maximumAge: 4000, timeout: 7000 }
        );
    });

    document.getElementById('demo-gps-btn').addEventListener('click', () => {
        activeWalkTarget = null;
        setUserGpsPosition(6.8705, 79.8895, 22, true, 15);
    });

    document.getElementById('recenter-nav-btn').addEventListener('click', () => {
        if (lastWalkPolyline && lastWalkPolyline.length > 1) {
            const bounds = new maplibregl.LngLatBounds([userLng, userLat], [activeWalkTarget.lng, activeWalkTarget.lat]);
            lastWalkPolyline.forEach(p => bounds.extend([p[1], p[0]]));
            map.fitBounds(bounds, {
                padding: { top: 120, bottom: 130, left: 60, right: 65 },
                maxZoom: 18,
                pitch: is3DMode ? 62 : 0,
                bearing: is3DMode ? navBearingDeg : 0,
                duration: 700,
            });
        } else if (userLat !== null && userLng !== null) {
            map.flyTo({ center: [userLng, userLat], zoom: 17, pitch: is3DMode ? 62 : 0, duration: 700 });
        }
    });

    document.getElementById('nav-report-here-btn').addEventListener('click', () => {
        if (!activeWalkTarget) return;
        window.__vesReportAtHalt(activeWalkTarget.name, activeWalkTarget.firstRoute || '');
    });

    document.getElementById('stop-walk-btn').addEventListener('click', () => {
        activeWalkTarget = null;
        lastWalkPolyline = null;
        walkCalloutMarkers.forEach(m => m.remove());
        walkCalloutMarkers.length = 0;
        if (styleReady && map.getSource('ves-walk-route')) {
            map.getSource('ves-walk-route').setData({ type: 'FeatureCollection', features: [] });
        }
        document.getElementById('gmaps-top-banner').classList.add('hidden');
        document.getElementById('gmaps-bottom-sheet').classList.add('hidden');
        document.getElementById('recenter-nav-btn').classList.add('hidden');
        set3DMode(false, 0);
        if (gpsWatchId !== null) {
            navigator.geolocation.clearWatch(gpsWatchId);
            gpsWatchId = null;
        }
    });

    function fitMapToSelection(routeNum) {
        if (routeNum === 'all') {
            map.fitBounds([[79.68, 5.92], [81.82, 9.72]], { padding: 30, pitch: 0, bearing: 0, duration: 800 });
            return;
        }
        const meta = routeMeta[routeNum];
        if (meta && meta.polyline && meta.polyline.length > 1) {
            const firstLngLat = toLngLat(meta.polyline[0]);
            const bounds = new maplibregl.LngLatBounds(firstLngLat, firstLngLat);
            meta.polyline.forEach(p => bounds.extend(toLngLat(p)));
            map.fitBounds(bounds, { padding: 45, pitch: 0, bearing: 0, duration: 800 });
        }
    }

    function createBusMarkerEl(bus) {
        const color = crowdColors[bus.crowd_level] || '#F59E0B';
        const isLive = bus.data_source === 'LIVE_CROWD_VERIFIED';
        const border = isLive ? '#10B981' : '#0B1320';
        const el = document.createElement('div');
        // Keep root marker element free of position:relative so MapLibre's .maplibregl-marker position:absolute works cleanly
        el.style.cssText = 'width:40px; height:40px; display:flex; align-items:center; justify-content:center; cursor:pointer;';
        el.innerHTML = `
            <div style="position:relative; width:40px; height:40px; display:flex; align-items:center; justify-content:center;">
                <span class="ves-pulse-ring" style="position:absolute; width:36px; height:36px; border-radius:9999px; background:${color}; opacity:${isLive ? 0.55 : 0.25};"></span>
                <div style="position:relative; background:${color}; color:#fff; font-weight:800; font-size:11px; padding:4px 7px; border-radius:9999px; border:2.5px solid ${border}; box-shadow:0 3px 10px rgba(0,0,0,0.35);">
                    ${bus.route_number}
                </div>
            </div>
        `;
        return el;
    }

    function sourceBadgeHtml(dataSource) {
        if (dataSource === 'LIVE_CROWD_VERIFIED') {
            return `<span style="background:#D1FAE5; color:#065F46; padding:2px 6px; border-radius:9999px; font-weight:700; font-size:10px;">🟢 LIVE_CROWD_VERIFIED</span>`;
        }
        return `<span style="background:#F1F5F9; color:#475569; padding:2px 6px; border-radius:9999px; font-weight:600; font-size:10px;">🕒 BASELINE_SCHEDULE</span>`;
    }

    function buildBusPopup(bus) {
        const distInfo = bus.nextDistKm !== undefined ? ` • ${bus.nextDistKm.toFixed(1)} km` : '';
        return `
            <div style="min-width:195px">
                <div style="margin-bottom:4px;">${sourceBadgeHtml(bus.data_source)}</div>
                <div style="font-weight:700; font-size:13px;">Route ${bus.route_number} • ${bus.bus_code}</div>
                <div style="font-size:12px; color:#334155;">Near <b>${bus.nearest_landmark}</b> (${bus.direction})</div>
                <div style="font-size:11px; margin-top:4px;">Crowd: <b style="text-transform:uppercase; color:${crowdColors[bus.crowd_level]}">${bus.crowd_level}</b></div>
                <div style="font-size:11px; color:#0f766e; font-weight:600;">Next halt ${bus.nextStopName || 'ahead'}: ~${bus.eta_next_stop_minutes} min${distInfo}</div>
                <div style="font-size:10px; color:#64748b;">Reported ${bus.last_reported_human}</div>
            </div>
        `;
    }

    function syncBusState(buses) {
        const incomingCodes = new Set(buses.map(b => b.bus_code));
        Object.keys(busState).forEach(code => {
            if (!incomingCodes.has(code)) {
                delete busState[code];
                if (busMarkers[code]) {
                    busMarkers[code].remove();
                    delete busMarkers[code];
                }
            }
        });

        buses.forEach(bus => {
            const meta = routeMeta[bus.route_number];
            const prev = busState[bus.bus_code];
            const landmarkChanged = !prev || prev.nearest_landmark !== bus.nearest_landmark || prev.direction !== bus.direction;

            if (!prev || landmarkChanged) {
                const poly = meta?.polyline || [];
                const [normLng, normLat] = toLngLat([bus.predicted_lat, bus.predicted_lng]);
                const idx = poly.length > 1 ? closestPolylineIndex(poly, normLat, normLng) : 0;
                const snappedLat = poly.length > 1 ? poly[idx][0] : normLat;
                const snappedLng = poly.length > 1 ? poly[idx][1] : normLng;
                busState[bus.bus_code] = {
                    ...bus,
                    lat: snappedLat,
                    lng: snappedLng,
                    polyIdx: idx,
                    dirStep: inferDirectionStep(bus.route_number, bus.direction, idx, poly.length),
                    nextStopName: bus.nearest_landmark,
                    nextDistKm: 1.5,
                };
            } else {
                prev.crowd_level = bus.crowd_level;
                prev.data_source = bus.data_source;
                prev.last_reported_human = bus.last_reported_human;
                prev.confidence = bus.confidence;
            }
        });

        const dl = document.getElementById('active-bus-plates');
        if (dl) {
            dl.innerHTML = buses.map(b => `<option value="${b.bus_code}">Route ${b.route_number} • ${b.nearest_landmark}</option>`).join('');
        }
        renderActiveBusCards();
    }

    function renderActiveBusCards() {
        const buses = Object.values(busState);
        const filtered = selectedRoute === 'all'
            ? buses
            : buses.filter(b => b.route_number === selectedRoute);

        const activeCodes = new Set(filtered.map(b => b.bus_code));
        Object.keys(busMarkers).forEach(code => {
            if (!activeCodes.has(code)) {
                busMarkers[code].remove();
                delete busMarkers[code];
            }
        });

        filtered.forEach(bus => {
            const lngLat = toLngLat([bus.lat, bus.lng]);
            if (!isInsideSriLanka(lngLat[0], lngLat[1])) return;

            if (busMarkers[bus.bus_code]) {
                busMarkers[bus.bus_code].setLngLat(lngLat);
                busMarkers[bus.bus_code].getPopup().setHTML(buildBusPopup(bus));
            } else {
                const popup = new maplibregl.Popup({ offset: 18 }).setHTML(buildBusPopup(bus));
                busMarkers[bus.bus_code] = new maplibregl.Marker({ element: createBusMarkerEl(bus), anchor: 'center' })
                    .setLngLat(lngLat)
                    .setPopup(popup)
                    .addTo(map);
            }
        });

        document.getElementById('bus-count-badge').textContent = `${filtered.length} Active`;
        const badgeStyles = {
            low: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            medium: 'bg-amber-100 text-amber-800 border-amber-200',
            high: 'bg-orange-100 text-orange-800 border-orange-200',
            overcrowded: 'bg-red-100 text-red-800 border-red-200',
        };

        if (filtered.length === 0) {
            document.getElementById('active-buses-list').innerHTML = `
                <div class="col-span-2 p-5 text-center rounded-xl border border-dashed border-slate-300 bg-slate-50">
                    <p class="text-sm font-bold text-slate-700">100% Live Empty Mode Active</p>
                    <p class="text-xs text-slate-500 mt-1">Submit a voice, text, plate, or camera report to populate live crowd-verified buses.</p>
                </div>
            `;
            return;
        }

        document.getElementById('active-buses-list').innerHTML = filtered.map(bus => {
            const isLive = bus.data_source === 'LIVE_CROWD_VERIFIED';
            const dsBadge = isLive
                ? '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-bold">🟢 LIVE</span>'
                : '<span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 text-[9px] font-semibold">🕒 BASELINE</span>';
            return `
                <div class="p-3 rounded-xl border ${isLive ? 'border-emerald-300 bg-emerald-50/30' : 'border-slate-200 bg-slate-50/70'} flex items-center justify-between gap-2">
                    <div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-ves-night text-amber-400 font-bold text-xs">${bus.route_number}</span>
                            <span class="font-semibold text-xs text-slate-800">${bus.bus_code}</span>
                            ${dsBadge}
                        </div>
                        <p class="text-xs text-slate-600 mt-1">Near <strong class="text-slate-900">${bus.nearest_landmark}</strong> • ${bus.direction}</p>
                        <p class="text-[11px] text-teal-700 font-medium">Next halt (${bus.nextStopName || 'ahead'}): ~${bus.eta_next_stop_minutes} min${bus.nextDistKm ? ` • ${bus.nextDistKm.toFixed(1)} km` : ''}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border capitalize ${badgeStyles[bus.crowd_level] || badgeStyles.medium}">
                        ${bus.crowd_level}
                    </span>
                </div>
            `;
        }).join('');
    }

    // Smooth requestAnimationFrame interpolation along exact OSRM road polylines
    let lastFrameTs = performance.now();
    let lastUiTextTs = 0;

    function stepBusMovement(nowTs) {
        const dtSec = Math.min(0.25, (nowTs - lastFrameTs) / 1000);
        lastFrameTs = nowTs;

        Object.values(busState).forEach(bus => {
            const meta = routeMeta[bus.route_number];
            const poly = meta?.polyline;
            if (!poly || poly.length < 2) return;

            const speedKmh = Number(bus.avg_speed_kmh || meta.avgSpeedKmh || 32);
            let remainingKm = (speedKmh / 3600) * dtSec * 3.0;

            let safety = 0;
            while (remainingKm > 0 && safety < 25) {
                safety++;
                let nextIdx = bus.polyIdx + bus.dirStep;
                if (nextIdx >= poly.length || nextIdx < 0) {
                    bus.dirStep *= -1;
                    nextIdx = bus.polyIdx + bus.dirStep;
                }
                const target = poly[nextIdx];
                const segKm = Math.max(0.001, haversineKm(bus.lat, bus.lng, target[0], target[1]));
                if (remainingKm >= segKm) {
                    bus.lat = target[0];
                    bus.lng = target[1];
                    bus.polyIdx = nextIdx;
                    remainingKm -= segKm;
                } else {
                    const ratio = remainingKm / segKm;
                    bus.lat += (target[0] - bus.lat) * ratio;
                    bus.lng += (target[1] - bus.lng) * ratio;
                    remainingKm = 0;
                }
            }

            if (busMarkers[bus.bus_code]) {
                const [safeLng, safeLat] = toLngLat([bus.lat, bus.lng]);
                if (isInsideSriLanka(safeLng, safeLat)) {
                    busMarkers[bus.bus_code].setLngLat([safeLng, safeLat]);
                }
            }

            if (nowTs - lastUiTextTs >= 1000 && meta.stops?.length) {
                let bestStop = meta.stops[0];
                let minStopDist = Infinity;
                meta.stops.forEach(s => {
                    const d = haversineKm(bus.lat, bus.lng, s.lat, s.lng);
                    if (d < minStopDist) {
                        minStopDist = d;
                        bestStop = s;
                    }
                });
                const stopIdx = meta.stops.findIndex(s => s.name === bestStop.name);
                const nextStopIdx = Math.min(meta.stops.length - 1, Math.max(0, stopIdx + (bus.dirStep > 0 ? 1 : -1)));
                const targetStop = meta.stops[nextStopIdx] || bestStop;
                const dKm = haversineKm(bus.lat, bus.lng, targetStop.lat, targetStop.lng);
                bus.nextStopName = targetStop.name;
                bus.nextDistKm = dKm;
                bus.eta_next_stop_minutes = Math.max(1, Math.round((dKm / speedKmh) * 60));
            }
        });

        if (nowTs - lastUiTextTs >= 1000) {
            lastUiTextTs = nowTs;
            renderActiveBusCards();
        }
        requestAnimationFrame(stepBusMovement);
    }

    async function refreshTelemetry() {
        try {
            const resp = await fetch('/api/transit/telemetry');
            const data = await resp.json();
            syncBusState(data.active_buses || []);
            const pill = document.getElementById('header-agent-pill');
            if (pill) {
                pill.innerHTML = data.agent_online
                    ? '<span class="w-2 h-2 rounded-full bg-emerald-400"></span><span>ADK Online</span>'
                    : '<span class="w-2 h-2 rounded-full bg-amber-400"></span><span>ADK Fallback</span>';
            }
        } catch (err) {
            console.warn('Telemetry refresh failed', err);
        }
    }

    document.getElementById('reset-empty-btn').addEventListener('click', async () => {
        await fetch('/api/transit/fleet/reset-empty', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
        await refreshTelemetry();
    });

    document.getElementById('restore-baseline-btn').addEventListener('click', async () => {
        await fetch('/api/transit/fleet/restore-baseline', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
        await refreshTelemetry();
    });

    function applyRouteFilter(routeVal) {
        selectedRoute = routeVal;
        document.getElementById('route-filter-select').value = routeVal;
        document.querySelectorAll('.route-pill').forEach(b => {
            const active = b.dataset.route === routeVal;
            b.className = active
                ? 'route-pill px-2.5 py-1 rounded-full text-[11px] font-semibold bg-ves-night text-white transition'
                : 'route-pill px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-amber-100 transition';
        });
        if (styleReady && map.getLayer('ves-island-routes-line')) {
            map.setLayoutProperty('ves-island-routes-line', 'visibility', routeVal === 'all' ? 'visible' : 'none');
        }
        renderCorridorGeoJson();
        renderActiveBusCards();
        fitMapToSelection(routeVal);
    }

    document.getElementById('route-filter-select').addEventListener('change', (e) => applyRouteFilter(e.target.value));
    document.querySelectorAll('.route-pill').forEach(btn => {
        btn.addEventListener('click', () => applyRouteFilter(btn.dataset.route));
    });
    document.getElementById('refresh-map-btn').addEventListener('click', refreshTelemetry);

    // Crowd Override Pill Selector
    function selectCrowdPill(val) {
        selectedCrowdOverride = val;
        document.querySelectorAll('.crowd-pill').forEach(btn => {
            const isSel = btn.dataset.crowd === val;
            btn.classList.toggle('ring-2', isSel);
            btn.classList.toggle('ring-slate-900', isSel);
            btn.classList.toggle('scale-105', isSel);
        });
    }
    document.querySelectorAll('.crowd-pill').forEach(btn => {
        btn.addEventListener('click', () => selectCrowdPill(btn.dataset.crowd));
    });

    // Tab switching: Report vs Ask Advice
    const tabReport = document.getElementById('tab-report-btn');
    const tabAsk = document.getElementById('tab-ask-btn');
    const reportForm = document.getElementById('report-bus-form');
    const askForm = document.getElementById('ask-advice-form');
    let activeTab = 'report';

    tabReport.addEventListener('click', () => {
        activeTab = 'report';
        tabReport.className = 'px-3 py-1.5 rounded-lg bg-ves-night text-white transition';
        tabAsk.className = 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition';
        reportForm.classList.remove('hidden');
        askForm.classList.add('hidden');
    });

    tabAsk.addEventListener('click', () => {
        activeTab = 'ask';
        tabAsk.className = 'px-3 py-1.5 rounded-lg bg-teal-600 text-white transition';
        tabReport.className = 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition';
        askForm.classList.remove('hidden');
        reportForm.classList.add('hidden');
    });

    document.querySelectorAll('.preset-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            document.getElementById('report-text').value = chip.dataset.text;
            if (chip.dataset.route) document.getElementById('report-route-hint').value = chip.dataset.route;
            if (chip.dataset.plate) document.getElementById('report-bus-plate').value = chip.dataset.plate;
            if (chip.dataset.crowd !== undefined) selectCrowdPill(chip.dataset.crowd);
        });
    });

    // Speech Recognition
    const voiceBtn = document.getElementById('voice-record-btn');
    const voiceLabel = document.getElementById('voice-btn-label');
    const voiceStatus = document.getElementById('voice-status');
    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    let recognition = null;
    let listening = false;

    voiceBtn.addEventListener('click', () => {
        if (!SpeechRec) {
            voiceStatus.textContent = 'Speech API unavailable — type or tap preset.';
            return;
        }
        if (listening && recognition) {
            recognition.stop();
            return;
        }
        recognition = new SpeechRec();
        recognition.lang = document.getElementById('speech-lang').value;
        recognition.interimResults = true;
        recognition.continuous = false;

        recognition.onstart = () => {
            listening = true;
            voiceLabel.textContent = 'Listening... Tap to Stop';
            voiceStatus.textContent = 'Recording voice...';
            voiceBtn.classList.add('bg-red-500', 'text-white');
        };
        recognition.onresult = (event) => {
            const transcript = Array.from(event.results).map(r => r[0].transcript).join(' ');
            if (activeTab === 'report') {
                document.getElementById('report-text').value = transcript;
            } else {
                document.getElementById('advice-query').value = transcript;
            }
            voiceStatus.textContent = 'Captured transcript';
        };
        recognition.onerror = () => { voiceStatus.textContent = 'Mic unavailable'; };
        recognition.onend = () => {
            listening = false;
            voiceLabel.textContent = 'Tap to Speak (සිංහල / EN)';
            voiceBtn.classList.remove('bg-red-500', 'text-white');
        };
        recognition.start();
    });

    function showAiCard({ title, aiEngine, usedLiveGemini, confidence, fields, si, en, meta }) {
        const card = document.getElementById('ai-response-card');
        card.classList.remove('hidden');
        document.getElementById('ai-response-title').textContent = title;

        const engineBadge = document.getElementById('ai-engine-badge');
        const engineLabel = aiEngine || (usedLiveGemini ? 'Gemini 2.5 Flash Live' : 'Local Fallback');
        engineBadge.textContent = usedLiveGemini ? `✨ ${engineLabel}` : `⚡ ${engineLabel}`;
        engineBadge.className = usedLiveGemini
            ? 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-600 text-white'
            : 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500 text-slate-950';

        const confBadge = document.getElementById('ai-confidence-badge');
        if (confidence !== undefined && confidence !== null) {
            confBadge.textContent = `Confidence: ${Math.round(confidence * 100)}%`;
            confBadge.classList.remove('hidden');
        } else {
            confBadge.classList.add('hidden');
        }

        const grid = document.getElementById('ai-structured-grid');
        if (fields) {
            grid.classList.remove('hidden');
            document.getElementById('ai-field-route').textContent = fields.route || '-';
            document.getElementById('ai-field-landmark').textContent = fields.landmark || '-';
            document.getElementById('ai-field-direction').textContent = fields.direction || '-';
            document.getElementById('ai-field-crowd').textContent = fields.crowd || '-';
        } else {
            grid.classList.add('hidden');
        }

        document.getElementById('ai-response-si').textContent = si || '';
        document.getElementById('ai-response-en').textContent = en || '';
        document.getElementById('ai-response-meta').innerHTML = (meta || [])
            .map(m => `<span class="px-2 py-0.5 rounded bg-white border border-teal-200">${m}</span>`).join('');

        const speakBtn = document.getElementById('speak-advice-btn');
        if (si) {
            lastAdviceSinhala = si;
            speakBtn.classList.remove('hidden');
        } else {
            speakBtn.classList.add('hidden');
        }
    }

    document.getElementById('speak-advice-btn').addEventListener('click', () => {
        if ('speechSynthesis' in window && lastAdviceSinhala) {
            const utter = new SpeechSynthesisUtterance(lastAdviceSinhala);
            utter.lang = 'si-LK';
            window.speechSynthesis.speak(utter);
        }
    });

    // Submit Text / Voice / Plate Bus Report
    reportForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = document.getElementById('report-text').value.trim();
        const routeHint = document.getElementById('report-route-hint').value;
        const busPlate = document.getElementById('report-bus-plate').value.trim();
        if (!text && !busPlate) return;

        const btn = document.getElementById('submit-report-btn');
        btn.disabled = true;
        btn.textContent = 'Running Google ADK + Photon/OSRM...';
        try {
            const resp = await fetch('/api/transit/report', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    text,
                    route_hint: routeHint,
                    bus_plate: busPlate || null,
                    crowd_override: selectedCrowdOverride || null,
                    modality: 'text',
                }),
            });
            const data = await resp.json();
            const ai = data.ai_result || {};
            const ext = ai.extraction || {};
            const pred = ai.prediction || {};
            const plateStr = ext.bus_plate || data.bus?.bus_code || '';

            showAiCard({
                title: `LIVE_CROWD_VERIFIED • Route ${ext.route_number || routeHint}`,
                aiEngine: ai.ai_engine,
                usedLiveGemini: Boolean(ai.used_live_gemini),
                confidence: ext.confidence ?? 0.85,
                fields: {
                    route: `Route ${ext.route_number || routeHint}${plateStr ? ` (${plateStr})` : ''}`,
                    landmark: pred.snapped_landmark || ext.nearest_landmark,
                    direction: pred.direction || `Toward ${ext.detected_destination || 'Terminus'}`,
                    crowd: ext.crowd_level || 'medium',
                },
                si: `${pred.snapped_landmark || ext.nearest_landmark || ''} අසල ${ext.route_number || routeHint} ${plateStr ? `(${plateStr}) ` : ''}බස් රථය සජීවීව යාවත්කාලීන කරන ලදී.`,
                en: pred.summary || ext.raw_summary || 'Live sighting updated.',
                meta: [
                    `Source: LIVE_CROWD_VERIFIED`,
                    `Geocode: ${pred.geocode_source || 'seeded'}`,
                    `Routing: ${pred.osrm_source || 'osrm'}`,
                ],
            });
            await refreshTelemetry();
        } finally {
            btn.disabled = false;
            btn.textContent = 'Send Live Sighting →';
        }
    });

    // Submit Ask Advice
    askForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('submit-advice-btn');
        btn.disabled = true;
        btn.textContent = 'Evaluating Buses via OSRM + ADK...';
        try {
            const resp = await fetch('/api/transit/advice', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    route_number: document.getElementById('advice-route').value,
                    origin_stop: document.getElementById('advice-origin').value,
                    destination_stop: document.getElementById('advice-dest').value,
                    query_text: document.getElementById('advice-query').value.trim(),
                }),
            });
            const data = await resp.json();
            showAiCard({
                title: `Commute Advisor • Route ${data.route_number}`,
                aiEngine: data.ai_engine,
                usedLiveGemini: Boolean(data.used_live_gemini),
                confidence: data.recommended_bus ? 0.92 : null,
                fields: data.recommended_bus ? {
                    route: `Route ${data.route_number} (${data.recommended_bus.bus_id})`,
                    landmark: data.recommended_bus.nearest_landmark,
                    direction: `To ${data.destination_stop}`,
                    crowd: `${data.recommended_bus.crowd_level} (~${data.recommended_bus.eta_minutes}m)`,
                } : null,
                si: data.advice_si,
                en: data.advice_en,
                meta: [
                    `Boarding: ${data.origin_stop}`,
                    `Destination: ${data.destination_stop}`,
                    data.recommended_bus ? `Best Bus: ${data.recommended_bus.bus_id}` : 'No buses nearby',
                ],
            });
        } finally {
            btn.disabled = false;
            btn.textContent = 'Ask Commute Advisor (Sinhala + English)';
        }
    });

    // Ves Privacy Shield (File Upload + Live Webcam + Demo Bus Scan)
    const canvas = document.getElementById('privacy-shield-canvas');
    const ctx = canvas.getContext('2d');
    const wrap = document.getElementById('privacy-canvas-wrap');
    const beforeImg = document.getElementById('privacy-before-preview');
    const scannerStatus = document.getElementById('scanner-status');

    function setScannerStatus(msg) {
        scannerStatus.textContent = msg;
        scannerStatus.classList.remove('hidden');
    }

    function blurRegion(x, y, w, h, label) {
        const rx = Math.max(0, Math.round(x));
        const ry = Math.max(0, Math.round(y));
        const rw = Math.max(4, Math.round(w));
        const rh = Math.max(4, Math.round(h));

        const tmp = document.createElement('canvas');
        tmp.width = rw;
        tmp.height = rh;
        const tctx = tmp.getContext('2d');
        tctx.filter = 'blur(16px)';
        tctx.drawImage(canvas, rx, ry, rw, rh, 0, 0, rw, rh);
        ctx.drawImage(tmp, rx, ry);

        ctx.save();
        ctx.strokeStyle = '#10B981';
        ctx.lineWidth = 2;
        ctx.setLineDash([5, 4]);
        ctx.strokeRect(rx, ry, rw, rh);
        ctx.fillStyle = 'rgba(11, 19, 32, 0.85)';
        ctx.fillRect(rx, Math.max(0, ry - 18), Math.min(rw, 130), 18);
        ctx.fillStyle = '#34D399';
        ctx.font = 'bold 10px Inter, sans-serif';
        ctx.fillText(`🛡️ ${label}`, rx + 5, Math.max(12, ry - 5));
        ctx.restore();
    }

    async function applyVesPrivacyShield(imageSource, rawWidth, rawHeight) {
        const srcW = rawWidth || imageSource.naturalWidth || imageSource.videoWidth || imageSource.width || 640;
        const srcH = rawHeight || imageSource.naturalHeight || imageSource.videoHeight || imageSource.height || 420;
        const maxW = 720;
        const scale = Math.min(1, maxW / srcW);

        canvas.width = Math.round(srcW * scale);
        canvas.height = Math.round(srcH * scale);

        const rawCanvas = document.createElement('canvas');
        rawCanvas.width = canvas.width;
        rawCanvas.height = canvas.height;
        rawCanvas.getContext('2d').drawImage(imageSource, 0, 0, canvas.width, canvas.height);
        beforeImg.src = rawCanvas.toDataURL('image/jpeg', 0.75);

        ctx.drawImage(imageSource, 0, 0, canvas.width, canvas.height);
        let masks = 0;

        if ('FaceDetector' in window) {
            try {
                const detector = new window.FaceDetector({ fastMode: true, maxDetectedFaces: 10 });
                const faces = await detector.detect(canvas);
                faces.forEach(face => {
                    const b = face.boundingBox;
                    blurRegion(b.x - 6, b.y - 6, b.width + 12, b.height + 12, 'FACE MASKED');
                    masks++;
                });
            } catch (_) {}
        }

        blurRegion(canvas.width * 0.33, canvas.height * 0.73, canvas.width * 0.34, canvas.height * 0.17, 'PLATE MASKED');
        masks++;

        if (masks < 2) {
            blurRegion(canvas.width * 0.16, canvas.height * 0.34, canvas.width * 0.68, canvas.height * 0.20, 'PASSENGER SHIELD');
            masks++;
        }

        maskedCount = masks;
        maskedDataUrl = canvas.toDataURL('image/jpeg', 0.86);
        document.getElementById('privacy-shield-stats').textContent = `${masks} regions masked locally`;
        wrap.classList.remove('hidden');
        scannerStatus.classList.add('hidden');
    }

    document.getElementById('bus-camera-input').addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        setScannerStatus('Applying client-side Ves Privacy Shield...');
        const reader = new FileReader();
        reader.onload = () => {
            const img = new Image();
            img.onload = () => applyVesPrivacyShield(img, img.naturalWidth, img.naturalHeight);
            img.src = String(reader.result);
        };
        reader.readAsDataURL(file);
        e.target.value = '';
    });

    const webcamPanel = document.getElementById('webcam-panel');
    const webcamVideo = document.getElementById('webcam-video');

    function stopWebcam() {
        if (webcamStream) {
            webcamStream.getTracks().forEach(t => t.stop());
            webcamStream = null;
        }
        webcamPanel.classList.add('hidden');
    }

    document.getElementById('open-webcam-btn').addEventListener('click', async () => {
        if (!navigator.mediaDevices?.getUserMedia) {
            setScannerStatus('Live webcam unavailable — use Upload Photo or Demo Bus Scan.');
            return;
        }
        try {
            webcamStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            webcamVideo.srcObject = webcamStream;
            webcamPanel.classList.remove('hidden');
            scannerStatus.classList.add('hidden');
        } catch (err) {
            setScannerStatus('Camera permission denied or no camera detected — use Upload Photo or Demo Bus Scan.');
        }
    });

    document.getElementById('capture-webcam-btn').addEventListener('click', () => {
        if (!webcamVideo.videoWidth) return;
        applyVesPrivacyShield(webcamVideo, webcamVideo.videoWidth, webcamVideo.videoHeight);
        stopWebcam();
    });

    document.getElementById('close-webcam-btn').addEventListener('click', stopWebcam);

    document.getElementById('demo-bus-board-btn').addEventListener('click', () => {
        const off = document.createElement('canvas');
        off.width = 640;
        off.height = 420;
        const o = off.getContext('2d');

        o.fillStyle = '#0f172a';
        o.fillRect(0, 0, 640, 420);
        o.fillStyle = '#334155';
        o.fillRect(0, 310, 640, 110);

        o.fillStyle = '#dc2626';
        o.fillRect(110, 36, 420, 314);
        o.fillStyle = '#111827';
        o.fillRect(145, 52, 350, 74);
        o.fillStyle = '#facc15';
        o.font = 'bold 30px Inter, sans-serif';
        o.fillText('138  PETTAH - HOMAGAMA', 158, 99);

        o.fillStyle = '#1e293b';
        o.fillRect(140, 144, 360, 108);
        o.fillStyle = '#f1c27d';
        o.beginPath(); o.arc(230, 195, 22, 0, Math.PI * 2); o.fill();
        o.beginPath(); o.arc(385, 196, 20, 0, Math.PI * 2); o.fill();

        o.fillStyle = '#facc15';
        o.fillRect(240, 316, 160, 36);
        o.fillStyle = '#0f172a';
        o.font = 'bold 20px monospace';
        o.fillText('WP ND-4512', 258, 341);

        document.getElementById('scan-caption-text').value = '138 bus near Maharagama toward Pettah, high crowd';
        applyVesPrivacyShield(off, 640, 420);
    });

    document.getElementById('upload-shielded-btn').addEventListener('click', async () => {
        if (!maskedDataUrl) return;
        const btn = document.getElementById('upload-shielded-btn');
        btn.disabled = true;
        btn.textContent = 'Analyzing via Gemini 2.5 Flash...';

        try {
            const resp = await fetch('/api/transit/report', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    image_base64: maskedDataUrl,
                    text: document.getElementById('scan-caption-text').value.trim(),
                    bus_plate: document.getElementById('report-bus-plate').value.trim() || null,
                    crowd_override: selectedCrowdOverride || null,
                    modality: 'camera_scan',
                    privacy_shield_applied: true,
                    privacy_mask_count: maskedCount,
                }),
            });
            const data = await resp.json();
            const ai = data.ai_result || {};
            const ext = ai.extraction || {};
            const pred = ai.prediction || {};

            showAiCard({
                title: `Privacy-Shielded Scan • Route ${ext.route_number || '138'}`,
                aiEngine: ai.ai_engine,
                usedLiveGemini: Boolean(ai.used_live_gemini),
                confidence: ext.confidence ?? 0.85,
                fields: {
                    route: `Route ${ext.route_number || '138'}${ext.bus_plate ? ` (${ext.bus_plate})` : ''}`,
                    landmark: pred.snapped_landmark || ext.nearest_landmark,
                    direction: pred.direction || `Toward ${ext.detected_destination || 'Pettah'}`,
                    crowd: ext.crowd_level || 'medium',
                },
                si: `Ves Privacy Shield මගින් මුහුණු සහ අංක තහඩු (${maskedCount}) ආවරණය කර වාර්තාව එක් කරන ලදී.`,
                en: pred.summary || ext.raw_summary || 'Anonymized bus board scan processed.',
                meta: [
                    `Source: LIVE_CROWD_VERIFIED`,
                    `Shielded Regions: ${maskedCount}`,
                    `Geocode: ${pred.geocode_source || 'seeded'}`,
                ],
            });
            await refreshTelemetry();
        } finally {
            btn.disabled = false;
            btn.textContent = 'Analyze Shielded Scan';
        }
    });

    // Boot routes, island network, real OSM halts, telemetry & smooth animation once MapLibre loads
    map.on('load', () => {
        ensureVectorLayers();
        Promise.all([
            @foreach($routes as $route)
                loadRouteGeometry('{{ $route->route_number }}'),
            @endforeach
            loadIslandBusNetwork(),
            loadNearbyTransit(6.8726, 79.8886, 2500),
        ]).then(() => {
            refreshTelemetry();
            requestAnimationFrame(stepBusMovement);
        });
    });
    setInterval(refreshTelemetry, 12000);
})();
</script>
@endpush
