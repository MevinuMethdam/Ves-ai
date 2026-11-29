@extends('layouts.ves')

@section('title', 'Ves AI — NTC / SLTB Government Control Room')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-5 space-y-6">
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
            <p class="text-xs sm:text-sm text-slate-400">Real-time crowd heat alerts, bus shortage detection, and privacy-shielded commuter telemetry across Western Province corridors.</p>
        </div>
        <div class="flex items-center gap-3">
            <span id="cr-agent-status" class="px-3 py-1.5 rounded-xl bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-300">
                {{ $summary['agent_online'] ? '🟢 ADK Multi-Agent Online' : '🟡 Local Telemetry Mode' }}
            </span>
            <button type="button" id="cr-refresh-btn" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow transition">
                Sync Live Telemetry
            </button>
        </div>
    </div>

    <!-- KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Active Tracked Buses</p>
            <p id="kpi-active-buses" class="font-display font-bold text-2xl text-slate-900 mt-1">{{ $summary['kpis']['active_buses'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Commuter Reports</p>
            <p id="kpi-total-reports" class="font-display font-bold text-2xl text-slate-900 mt-1">{{ $summary['kpis']['total_reports'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-emerald-200 bg-emerald-50/40 shadow-sm">
            <p class="text-xs font-semibold text-emerald-700">Privacy-Shielded Scans</p>
            <p id="kpi-shielded-scans" class="font-display font-bold text-2xl text-emerald-800 mt-1">{{ $summary['kpis']['privacy_shielded_scans'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-orange-200 bg-orange-50/40 shadow-sm">
            <p class="text-xs font-semibold text-orange-700">Crowd Heat Alerts</p>
            <p id="kpi-crowd-alerts" class="font-display font-bold text-2xl text-orange-700 mt-1">{{ $summary['kpis']['crowd_alerts'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-red-200 bg-red-50/40 shadow-sm col-span-2 lg:col-span-1">
            <p class="text-xs font-semibold text-red-700">Shortage Warnings</p>
            <p id="kpi-shortages" class="font-display font-bold text-2xl text-red-700 mt-1">{{ $summary['kpis']['shortage_warnings'] }}</p>
        </div>
    </div>

    <!-- Alerts Row: Bus Shortage Warnings + Crowd Heat Alerts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- Bus Shortage Warnings -->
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

        <!-- Crowd Heat Alerts -->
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

    <!-- Fleet Map + Route Summary Matrix -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between">
                <h2 class="font-display font-bold text-sm">Island-Wide Fleet Overview Map</h2>
                <span class="text-[11px] text-slate-400">All 9 Provinces • 8 Intercity &amp; Metro Corridors</span>
            </div>
            <div id="control-map" class="w-full h-[380px]"></div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
            <h2 class="font-display font-bold text-base text-slate-900">Corridor Health Matrix</h2>
            <div id="route-matrix" class="space-y-3 max-h-[360px] overflow-y-auto pr-1">
                @foreach($summary['route_summaries'] as $r)
                    <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-sm text-slate-900">Route {{ $r['route_number'] }} • {{ $r['origin'] }} ↔ {{ $r['destination'] }}</span>
                            <span class="text-xs font-semibold text-slate-600">{{ $r['active_bus_count'] }} Buses</span>
                        </div>
                        <p class="text-[11px] text-teal-700 font-semibold">{{ $r['provinces'] ?? 'Sri Lanka' }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $r['name'] }}</p>
                        <div class="flex flex-wrap gap-2 mt-2 text-[11px] font-semibold">
                            <span class="px-2 py-0.5 rounded bg-red-100 text-red-800">Overcrowded: {{ $r['overcrowded_count'] }}</span>
                            <span class="px-2 py-0.5 rounded bg-orange-100 text-orange-800">High: {{ $r['high_crowd_count'] }}</span>
                            <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700">Reports: {{ $r['reports_count'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Real-Time Commuter Reports Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-display font-bold text-base text-slate-900">Real-Time Commuter &amp; Camera Reports</h2>
            <span class="text-xs text-slate-500">Auto-syncs every 10s</span>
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
                <tbody id="reports-table-body" class="divide-y divide-slate-100">
                    @foreach($summary['recent_reports'] as $rep)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $rep['route_number'] }}</td>
                            <td class="px-4 py-3 capitalize">{{ str_replace('_', ' ', $rep['modality']) }}</td>
                            <td class="px-4 py-3">{{ $rep['nearest_landmark'] }} &rarr; {{ $rep['detected_destination'] }}</td>
                            <td class="px-4 py-3 capitalize font-semibold">{{ $rep['crowd_level'] }}</td>
                            <td class="px-4 py-3">
                                @if($rep['privacy_shield_applied'])
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold">🛡️ {{ $rep['privacy_mask_count'] }} masked</span>
                                @else
                                    <span class="text-slate-400">N/A (text/voice)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 max-w-xs truncate text-slate-600">{{ $rep['raw_input'] }}</td>
                            <td class="px-4 py-3 text-slate-400">{{ $rep['created_human'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const crowdColors = {
        low: '#10B981',
        medium: '#F59E0B',
        high: '#EA580C',
        overcrowded: '#DC2626',
    };

    const map = L.map('control-map').setView([7.65, 80.35], 8);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const busLayer = L.layerGroup().addTo(map);

    async function loadRoute(routeNumber) {
        try {
            const resp = await fetch(`/api/transit/routes/${routeNumber}/geometry`);
            const data = await resp.json();
            if (data.polyline?.length > 1) {
                L.polyline(data.polyline, { color: data.color_hex || '#D97706', weight: 3.5, opacity: 0.72 }).addTo(map);
            }
        } catch (_) {}
    }

    function renderControlRoom(summary) {
        document.getElementById('kpi-active-buses').textContent = summary.kpis.active_buses;
        document.getElementById('kpi-total-reports').textContent = summary.kpis.total_reports;
        document.getElementById('kpi-shielded-scans').textContent = summary.kpis.privacy_shielded_scans;
        document.getElementById('kpi-crowd-alerts').textContent = summary.kpis.crowd_alerts;
        document.getElementById('kpi-shortages').textContent = summary.kpis.shortage_warnings;
        document.getElementById('cr-agent-status').textContent = summary.agent_online
            ? '🟢 ADK Multi-Agent Online'
            : '🟡 Local Telemetry Mode';

        busLayer.clearLayers();
        (summary.active_buses || []).forEach(bus => {
            const c = crowdColors[bus.crowd_level] || '#F59E0B';
            L.circleMarker([bus.predicted_lat, bus.predicted_lng], {
                radius: 9,
                color: '#0B1320',
                weight: 2,
                fillColor: c,
                fillOpacity: 0.95,
            }).bindPopup(`<b>Route ${bus.route_number}</b> (${bus.bus_code})<br>${bus.nearest_landmark} • ${bus.crowd_level}`).addTo(busLayer);
        });

        const tbody = document.getElementById('reports-table-body');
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

    async function refreshSummary() {
        try {
            const resp = await fetch('/api/control-room/summary');
            const summary = await resp.json();
            renderControlRoom(summary);
        } catch (err) {
            console.warn('Control room sync error', err);
        }
    }

    document.getElementById('cr-refresh-btn').addEventListener('click', refreshSummary);
    @foreach($summary['route_summaries'] as $r)
        loadRoute('{{ $r['route_number'] }}');
    @endforeach
    renderControlRoom(@json($summary));
    setInterval(refreshSummary, 10000);
})();
</script>
@endpush
