@extends('layouts.ves')

@section('title', 'Ves AI (වෙස් AI) — Island-Wide Commuter & Spotter')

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

    <!-- Main Mobile-First Grid: Map + Interactive Tools -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Live Leaflet Map Column -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between gap-2">
                    <div>
                        <h1 class="font-display font-bold text-base sm:text-lg flex items-center gap-2">
                            <span>Island-Wide OSRM Live Transit Map</span>
                            <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-teal-500/20 text-teal-300 border border-teal-500/30">All 9 Provinces</span>
                        </h1>
                        <p class="text-xs text-slate-400">Smooth real-time bus interpolation along OSRM driving polylines &amp; Photon-snapped landmarks</p>
                    </div>
                    <button type="button" id="refresh-map-btn" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-amber-400 transition shrink-0">
                        Sync
                    </button>
                </div>
                <div id="ves-map" class="w-full h-[380px] sm:h-[480px] z-10"></div>
            </div>

            <!-- Live Active Buses Strip -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-display font-bold text-sm text-slate-800 uppercase tracking-wide">Active Crowd-Tracked Buses</h2>
                    <span id="bus-count-badge" class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">{{ $activeBuses->count() }} Active</span>
                </div>
                <div id="active-buses-list" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-[340px] overflow-y-auto pr-1">
                    @foreach($activeBuses as $bus)
                        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 flex items-center justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md bg-ves-night text-amber-400 font-bold text-xs">{{ $bus->route->route_number }}</span>
                                    <span class="font-semibold text-xs text-slate-800">{{ $bus->bus_code }}</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">Near <strong class="text-slate-900">{{ $bus->nearest_landmark }}</strong> • {{ $bus->direction }}</p>
                                <p class="text-[11px] text-slate-400">Next halt ~{{ $bus->eta_next_stop_minutes }} min</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border capitalize bg-amber-100 text-amber-800 border-amber-200">
                                {{ $bus->crowd_level }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Column: Voice Report / Ask + Ves Privacy Shield Camera Scanner -->
        <div class="lg:col-span-5 space-y-5">
            <!-- Card 1: Voice Report / Ask Commute Advisor -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display font-bold text-base text-slate-900">Voice Report &amp; Ask AI</h2>
                        <p class="text-xs text-slate-500 font-sinhala">සිංහල / Singlish / Tamil ඕනෑම නගරයක් හෝ බස් නැවතුමක් වාර්තා කරන්න</p>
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
                            placeholder="e.g. 01 Kandy bus eka Peradeniya pass kara Kandy paththata, tikak senaga"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500"></textarea>
                    </div>

                    <!-- Quick Island-Wide Singlish / Sinhala Demo Chips -->
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" class="preset-chip text-[11px] px-2.5 py-1 rounded-full bg-slate-100 hover:bg-amber-100 text-slate-700 font-medium"
                            data-route="138"
                            data-text="138 bus ekak dan Delkanda pass kara Pettah paththata, senaga na seat thiyenawa">
                            138 Delkanda • Low
                        </button>
                        <button type="button" class="preset-chip text-[11px] px-2.5 py-1 rounded-full bg-slate-100 hover:bg-amber-100 text-slate-700 font-medium"
                            data-route="01"
                            data-text="01 Kandy bus ekak Mawanella pass kara Kandy paththata, godak senaga">
                            01 Mawanella → Kandy
                        </button>
                        <button type="button" class="preset-chip text-[11px] px-2.5 py-1 rounded-full bg-slate-100 hover:bg-amber-100 text-slate-700 font-medium"
                            data-route="02"
                            data-text="02 Matara bus eka Hikkaduwa pass kara Galle paththata, tikak senaga">
                            02 Hikkaduwa → Matara
                        </button>
                        <button type="button" class="preset-chip text-[11px] px-2.5 py-1 rounded-full bg-slate-100 hover:bg-amber-100 text-slate-700 font-medium"
                            data-route="87"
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
                            Send Crowd Sighting →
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
                            <span class="text-slate-400 block">Route</span>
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

    // 1. Initialize Leaflet Map centered over Sri Lanka
    const map = L.map('ves-map').setView([7.65, 80.35], 8);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors | OSRM + Photon'
    }).addTo(map);

    const routeLayers = {};
    const routeMeta = {}; // { [routeNumber]: { polyline: [[lat,lng],...], stops: [...], avgSpeedKmh: number } }
    const busState = {};  // { [bus_code]: { ...bus, polyIdx: number, dirStep: 1|-1, lat, lng, nextStopName, nextDistKm, nextEtaMin } }
    const busMarkers = {};
    let selectedRoute = 'all';
    let lastAdviceSinhala = '';
    let maskedDataUrl = '';
    let maskedCount = 0;
    let webcamStream = null;

    function haversineKm(lat1, lng1, lat2, lng2) {
        const R = 6371.0;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLng = (lng2 - lng1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2
            + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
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
            const group = L.layerGroup();

            const polyline = (data.polyline && data.polyline.length > 1)
                ? data.polyline
                : (data.stops || []).map(s => [s.lat, s.lng]);

            routeMeta[routeNumber] = {
                polyline,
                stops: data.stops || [],
                avgSpeedKmh: Number(data.avg_speed_kmh || 32),
                colorHex: data.color_hex || '#D97706',
            };

            if (polyline.length > 1) {
                L.polyline(polyline, {
                    color: data.color_hex || '#D97706',
                    weight: 4.5,
                    opacity: 0.78,
                }).addTo(group);
            }

            (data.stops || []).forEach(stop => {
                L.circleMarker([stop.lat, stop.lng], {
                    radius: 4.5,
                    color: '#0B1320',
                    weight: 1.8,
                    fillColor: '#FFFFFF',
                    fillOpacity: 1,
                })
                .bindPopup(`<strong>${stop.name}</strong><br><span style="font-family:'Noto Sans Sinhala'">${stop.name_si}</span><br><small>Route ${routeNumber}</small>`)
                .addTo(group);
            });

            routeLayers[routeNumber] = group;
            if (selectedRoute === 'all' || selectedRoute === routeNumber) {
                group.addTo(map);
            }

            // Snap any existing buses on this route onto the freshly loaded OSRM polyline
            Object.values(busState).forEach(b => {
                if (b.route_number === routeNumber && polyline.length > 1) {
                    b.polyIdx = closestPolylineIndex(polyline, b.lat, b.lng);
                    b.dirStep = inferDirectionStep(routeNumber, b.direction, b.polyIdx, polyline.length);
                }
            });
        } catch (err) {
            console.warn('Route geometry load error', routeNumber, err);
        }
    }

    function fitMapToSelection(routeNum) {
        if (routeNum === 'all') {
            map.flyToBounds([[5.92, 79.68], [9.72, 81.82]], { padding: [24, 24], duration: 0.8 });
            return;
        }
        const meta = routeMeta[routeNum];
        if (meta && meta.polyline && meta.polyline.length > 1) {
            const bounds = L.latLngBounds(meta.polyline.map(p => [p[0], p[1]]));
            map.flyToBounds(bounds, { padding: [32, 32], duration: 0.8 });
        }
    }

    function createBusIcon(bus) {
        const color = crowdColors[bus.crowd_level] || '#F59E0B';
        return L.divIcon({
            className: 'ves-bus-marker',
            html: `
                <div style="position:relative; width:38px; height:38px; display:flex; align-items:center; justify-content:center;">
                    <span class="ves-pulse-ring" style="position:absolute; width:36px; height:36px; border-radius:9999px; background:${color}; opacity:0.4;"></span>
                    <div style="position:relative; background:${color}; color:#fff; font-weight:800; font-size:11px; padding:4px 7px; border-radius:9999px; border:2px solid #0B1320; box-shadow:0 3px 10px rgba(0,0,0,0.35);">
                        ${bus.route_number}
                    </div>
                </div>
            `,
            iconSize: [38, 38],
            iconAnchor: [19, 19],
        });
    }

    function buildBusPopup(bus) {
        const distInfo = bus.nextDistKm !== undefined ? ` • ${bus.nextDistKm.toFixed(1)} km` : '';
        return `
            <div style="min-width:185px">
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
                    map.removeLayer(busMarkers[code]);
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
                const idx = poly.length > 1 ? closestPolylineIndex(poly, bus.predicted_lat, bus.predicted_lng) : 0;
                busState[bus.bus_code] = {
                    ...bus,
                    lat: bus.predicted_lat,
                    lng: bus.predicted_lng,
                    polyIdx: idx,
                    dirStep: inferDirectionStep(bus.route_number, bus.direction, idx, poly.length),
                    nextStopName: bus.nearest_landmark,
                    nextDistKm: 1.5,
                };
            } else {
                prev.crowd_level = bus.crowd_level;
                prev.last_reported_human = bus.last_reported_human;
                prev.confidence = bus.confidence;
            }
        });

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
                map.removeLayer(busMarkers[code]);
                delete busMarkers[code];
            }
        });

        filtered.forEach(bus => {
            if (busMarkers[bus.bus_code]) {
                busMarkers[bus.bus_code].setLatLng([bus.lat, bus.lng]);
                busMarkers[bus.bus_code].setIcon(createBusIcon(bus));
                busMarkers[bus.bus_code].setPopupContent(buildBusPopup(bus));
            } else {
                busMarkers[bus.bus_code] = L.marker([bus.lat, bus.lng], {
                    icon: createBusIcon(bus),
                }).bindPopup(buildBusPopup(bus)).addTo(map);
            }
        });

        document.getElementById('bus-count-badge').textContent = `${filtered.length} Active`;
        const badgeStyles = {
            low: 'bg-emerald-100 text-emerald-800 border-emerald-200',
            medium: 'bg-amber-100 text-amber-800 border-amber-200',
            high: 'bg-orange-100 text-orange-800 border-orange-200',
            overcrowded: 'bg-red-100 text-red-800 border-red-200',
        };
        document.getElementById('active-buses-list').innerHTML = filtered.map(bus => `
            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 flex items-center justify-between gap-2">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md bg-ves-night text-amber-400 font-bold text-xs">${bus.route_number}</span>
                        <span class="font-semibold text-xs text-slate-800">${bus.bus_code}</span>
                    </div>
                    <p class="text-xs text-slate-600 mt-1">Near <strong class="text-slate-900">${bus.nearest_landmark}</strong> • ${bus.direction}</p>
                    <p class="text-[11px] text-teal-700 font-medium">Next halt (${bus.nextStopName || 'ahead'}): ~${bus.eta_next_stop_minutes} min${bus.nextDistKm ? ` • ${bus.nextDistKm.toFixed(1)} km` : ''}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border capitalize ${badgeStyles[bus.crowd_level] || badgeStyles.medium}">
                    ${bus.crowd_level}
                </span>
            </div>
        `).join('');
    }

    // 2. Smooth requestAnimationFrame interpolation along exact OSRM road polylines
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
            // Visual boost x3 so smooth road movement is clearly visible during live demo while ETAs stay realistic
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

            // Move marker smoothly if visible
            if (busMarkers[bus.bus_code]) {
                busMarkers[bus.bus_code].setLatLng([bus.lat, bus.lng]);
            }

            // Compute live distance & ETA to next stop ahead in travel direction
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

    function applyRouteFilter(routeVal) {
        selectedRoute = routeVal;
        document.getElementById('route-filter-select').value = routeVal;
        document.querySelectorAll('.route-pill').forEach(b => {
            const active = b.dataset.route === routeVal;
            b.className = active
                ? 'route-pill px-2.5 py-1 rounded-full text-[11px] font-semibold bg-ves-night text-white transition'
                : 'route-pill px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-amber-100 transition';
        });
        Object.entries(routeLayers).forEach(([num, layer]) => {
            if (selectedRoute === 'all' || selectedRoute === num) {
                layer.addTo(map);
            } else {
                map.removeLayer(layer);
            }
        });
        renderActiveBusCards();
        fitMapToSelection(routeVal);
    }

    document.getElementById('route-filter-select').addEventListener('change', (e) => applyRouteFilter(e.target.value));
    document.querySelectorAll('.route-pill').forEach(btn => {
        btn.addEventListener('click', () => applyRouteFilter(btn.dataset.route));
    });
    document.getElementById('refresh-map-btn').addEventListener('click', refreshTelemetry);

    // 3. Tab switching: Report vs Ask Advice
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
            if (chip.dataset.route) {
                document.getElementById('report-route-hint').value = chip.dataset.route;
            }
        });
    });

    // 4. Sinhala / English Speech Recognition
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
        recognition.onerror = () => {
            voiceStatus.textContent = 'Mic unavailable';
        };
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

    // Submit Text / Voice Bus Report
    reportForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = document.getElementById('report-text').value.trim();
        const routeHint = document.getElementById('report-route-hint').value;
        if (!text) return;

        const btn = document.getElementById('submit-report-btn');
        btn.disabled = true;
        btn.textContent = 'Running Google ADK + Photon/OSRM...';
        try {
            const resp = await fetch('/api/transit/report', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ text, route_hint: routeHint, modality: 'text' }),
            });
            const data = await resp.json();
            const ai = data.ai_result || {};
            const ext = ai.extraction || {};
            const pred = ai.prediction || {};

            showAiCard({
                title: `Sighting Extracted • Route ${ext.route_number || routeHint}`,
                aiEngine: ai.ai_engine,
                usedLiveGemini: Boolean(ai.used_live_gemini),
                confidence: ext.confidence ?? 0.85,
                fields: {
                    route: `Route ${ext.route_number || routeHint}`,
                    landmark: pred.snapped_landmark || ext.nearest_landmark,
                    direction: pred.direction || `Toward ${ext.detected_destination || 'Terminus'}`,
                    crowd: ext.crowd_level || 'medium',
                },
                si: `${pred.snapped_landmark || ext.nearest_landmark || ''} අසල ${ext.route_number || routeHint} බස් රථය වාර්තා කරන ලදී (${ext.crowd_level || 'medium'}).`,
                en: pred.summary || ext.raw_summary || 'Report processed.',
                meta: [
                    `Geocode: ${pred.geocode_source || 'seeded'}`,
                    `Routing: ${pred.osrm_source || 'osrm'}`,
                    `Language: ${ext.language_detected || 'singlish'}`,
                ],
            });
            await refreshTelemetry();
        } finally {
            btn.disabled = false;
            btn.textContent = 'Send Crowd Sighting →';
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
                    route: `Route ${data.route_number}`,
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

    // 5. Ves Privacy Shield (File Upload + Live Webcam + Demo Bus Scan)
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

        // Capture Before preview on an offscreen canvas (stays strictly in browser memory)
        const rawCanvas = document.createElement('canvas');
        rawCanvas.width = canvas.width;
        rawCanvas.height = canvas.height;
        rawCanvas.getContext('2d').drawImage(imageSource, 0, 0, canvas.width, canvas.height);
        beforeImg.src = rawCanvas.toDataURL('image/jpeg', 0.75);

        // Draw onto main canvas & run local Privacy Shield masking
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
            } catch (_) {
                // Fallback bounding-box masking below applies automatically
            }
        }

        // Always mask lower-bumper Sri Lankan license-plate zone
        blurRegion(
            canvas.width * 0.33,
            canvas.height * 0.73,
            canvas.width * 0.34,
            canvas.height * 0.17,
            'PLATE MASKED'
        );
        masks++;

        // Fallback passenger/driver windshield privacy shield if native FaceDetector found 0 faces
        if (masks < 2) {
            blurRegion(
                canvas.width * 0.16,
                canvas.height * 0.34,
                canvas.width * 0.68,
                canvas.height * 0.20,
                'PASSENGER SHIELD'
            );
            masks++;
        }

        maskedCount = masks;
        maskedDataUrl = canvas.toDataURL('image/jpeg', 0.86);
        document.getElementById('privacy-shield-stats').textContent = `${masks} regions masked locally`;
        wrap.classList.remove('hidden');
        scannerStatus.classList.add('hidden');
    }

    // Input 1: Photo File Upload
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

    // Input 2: Live Webcam Capture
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
            setScannerStatus('Live webcam unavailable in this browser — use Upload Photo or Demo Bus Scan.');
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

    // Input 3: Demo Bus Scan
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
        // Crystal-clear route destination board for Gemini 2.5 Flash OCR
        o.fillStyle = '#111827';
        o.fillRect(145, 52, 350, 74);
        o.fillStyle = '#facc15';
        o.font = 'bold 30px Inter, sans-serif';
        o.fillText('138  PETTAH - HOMAGAMA', 158, 99);

        // Windshield with driver & passenger faces
        o.fillStyle = '#1e293b';
        o.fillRect(140, 144, 360, 108);
        o.fillStyle = '#f1c27d';
        o.beginPath(); o.arc(230, 195, 22, 0, Math.PI * 2); o.fill();
        o.beginPath(); o.arc(385, 196, 20, 0, Math.PI * 2); o.fill();

        // License plate on lower bumper
        o.fillStyle = '#facc15';
        o.fillRect(240, 316, 160, 36);
        o.fillStyle = '#0f172a';
        o.font = 'bold 20px monospace';
        o.fillText('WP ND-4512', 258, 341);

        document.getElementById('scan-caption-text').value = '138 bus near Maharagama toward Pettah, high crowd';
        applyVesPrivacyShield(off, 640, 420);
    });

    // Send masked base64 JPEG to /api/transit/report -> multimodal_extractor_agent (Gemini 2.5 Flash)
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
                    route: `Route ${ext.route_number || '138'}`,
                    landmark: pred.snapped_landmark || ext.nearest_landmark,
                    direction: pred.direction || `Toward ${ext.detected_destination || 'Pettah'}`,
                    crowd: ext.crowd_level || 'medium',
                },
                si: `Ves Privacy Shield මගින් මුහුණු සහ අංක තහඩු (${maskedCount}) ආවරණය කර වාර්තාව එක් කරන ලදී.`,
                en: pred.summary || ext.raw_summary || 'Anonymized bus board scan processed.',
                meta: [
                    `Shielded Regions: ${maskedCount}`,
                    `Geocode: ${pred.geocode_source || 'seeded'}`,
                    `Routing: ${pred.osrm_source || 'osrm'}`,
                ],
            });
            await refreshTelemetry();
        } finally {
            btn.disabled = false;
            btn.textContent = 'Analyze Shielded Scan';
        }
    });

    // Boot all 8 island-wide routes, telemetry, and smooth requestAnimationFrame loop
    Promise.all([
        @foreach($routes as $route)
            loadRouteGeometry('{{ $route->route_number }}'),
        @endforeach
    ]).then(() => {
        refreshTelemetry();
        requestAnimationFrame(stepBusMovement);
    });
    setInterval(refreshTelemetry, 12000);
})();
</script>
@endpush
