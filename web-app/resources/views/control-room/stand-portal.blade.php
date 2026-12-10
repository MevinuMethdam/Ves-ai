@extends('layouts.ves')

@section('title', 'Ves ai — Timekeeper, Bus Crew & Stand Officer Portal')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
    <!-- Top Dark Command Banner -->
    <div class="bg-ves-night text-white rounded-3xl p-6 sm:p-8 shadow-xl border border-slate-800 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-[11px] font-bold tracking-wider uppercase border border-amber-500/30">
                    Stand Operations • SLTB &amp; Private
                </span>
                <span class="text-xs text-slate-400">
                    Signed in as <strong class="text-white">{{ session('control_room_user', 'stand_officer') }}</strong>
                </span>
            </div>
            <h1 class="font-display font-bold text-2xl sm:text-3xl tracking-tight text-white">
                Timekeeper, Bus Crew &amp; Stand Officer Portal
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 max-w-2xl">
                Log bus stand arrivals &amp; departures, verify live passenger load levels, and sync SLTB &amp; Private corridor headway in real time.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-800/90 border border-slate-700 text-xs font-semibold text-teal-300">
                <span class="w-2 h-2 rounded-full bg-teal-400 animate-pulse"></span>
                Stand Telemetry Live
            </span>
            <button type="button" onclick="window.location.reload()" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow transition cursor-pointer">
                Refresh Board
            </button>
        </div>
    </div>

    <!-- KPI Summary Row -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Active Corridor Units</p>
            <p class="text-2xl font-display font-bold text-slate-900 mt-1">{{ $summary['kpis']['active_buses'] ?? 0 }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">SLTB &amp; Private tracked</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-emerald-200/80 shadow-sm">
            <p class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wide">Stand Verified</p>
            <p class="text-2xl font-display font-bold text-emerald-600 mt-1">{{ $summary['kpis']['live_verified_buses'] ?? 0 }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Crew / Officer confirmed</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-amber-200/80 shadow-sm">
            <p class="text-[11px] font-semibold text-amber-700 uppercase tracking-wide">High Load Alerts</p>
            <p class="text-2xl font-display font-bold text-amber-600 mt-1">{{ $summary['kpis']['crowd_alerts'] ?? 0 }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Needs headway spacing</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-rose-200/80 shadow-sm">
            <p class="text-[11px] font-semibold text-rose-700 uppercase tracking-wide">Headway Gaps</p>
            <p class="text-2xl font-display font-bold text-rose-600 mt-1">{{ $summary['kpis']['shortage_warnings'] ?? 0 }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Stand dispatch required</p>
        </div>
    </div>

    <!-- Main Two-Column Operations Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left Column: Quick Stand Check-In / Crew Crowd Update Form -->
        <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-5">
            <div class="border-b border-slate-100 pb-3.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-sky-600">Stand &amp; Crew Entry</span>
                <h2 class="font-display font-bold text-lg text-slate-900">Log Bus Departure / Crowd Load</h2>
                <p class="text-xs text-slate-500 mt-0.5">Broadcast official stand departure or onboard crowd density to commuters.</p>
            </div>

            <div id="stand-log-feedback" class="hidden p-3 rounded-xl text-xs font-semibold"></div>

            <form id="stand-dispatch-form" class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="stand-route" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Route Number</label>
                        <input type="text" id="stand-route" value="138" required placeholder="e.g. 138, 01, 122"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-800 focus:outline-none focus:border-sky-500">
                    </div>
                    <div>
                        <label for="stand-operator" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Operator Type</label>
                        <select id="stand-operator" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-800 bg-white focus:outline-none focus:border-sky-500">
                            <option value="SLTB">SLTB Bus</option>
                            <option value="Private">Private Bus</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="stand-plate" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Bus Plate / Code</label>
                        <input type="text" id="stand-plate" placeholder="e.g. WP-NC-4512"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-800 focus:outline-none focus:border-sky-500">
                    </div>
                    <div>
                        <label for="stand-landmark" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Bus Stand / Halt</label>
                        <input type="text" id="stand-landmark" value="Pettah Central Stand" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-800 focus:outline-none focus:border-sky-500">
                    </div>
                </div>

                <div>
                    <label for="stand-crowd" class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Verified Passenger Load</label>
                    <select id="stand-crowd" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-800 bg-white focus:outline-none focus:border-sky-500">
                        <option value="low">Low (Seats Available)</option>
                        <option value="medium" selected>Medium (Comfortable Standing)</option>
                        <option value="high">High (Near Capacity)</option>
                        <option value="overcrowded">Full / Overcrowded (Dispatch Next Unit)</option>
                    </select>
                </div>

                <button type="submit" id="stand-submit-btn"
                        class="w-full py-3 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-sm shadow-sm transition cursor-pointer">
                    Publish Stand &amp; Crew Update
                </button>
            </form>
        </div>

        <!-- Right Column: Live Stand Bay & Active Fleet Board -->
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm flex flex-col justify-between space-y-4">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5 mb-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-teal-600">Live Corridor Bay</span>
                        <h2 class="font-display font-bold text-lg text-slate-900">Active SLTB &amp; Private Fleet Status</h2>
                    </div>
                    <span class="text-xs font-semibold text-slate-500">{{ count($summary['active_buses'] ?? []) }} Units</span>
                </div>

                <div class="space-y-2.5 max-h-[360px] overflow-y-auto pr-1">
                    @forelse (($summary['active_buses'] ?? []) as $bus)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-2xl border border-slate-100 bg-slate-50/70 hover:bg-slate-50 transition">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md text-xs font-bold text-white" style="background-color: {{ $bus['route_color'] ?? '#0284c7' }}">
                                        Route {{ $bus['route_number'] }}
                                    </span>
                                    <span class="text-sm font-bold text-slate-900 truncate">{{ $bus['bus_code'] }}</span>
                                    <span class="text-[11px] text-slate-500 truncate">• {{ $bus['nearest_landmark'] }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Direction: <strong class="text-slate-700">{{ $bus['direction'] }}</strong> • Updated {{ $bus['last_reported_human'] }}
                                </p>
                            </div>

                            @php
                                $crowd = $bus['crowd_level'] ?? 'medium';
                                $badgeClass = match($crowd) {
                                    'low' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                    'medium' => 'bg-amber-100 text-amber-800 border-amber-200',
                                    'high' => 'bg-orange-100 text-orange-800 border-orange-200',
                                    default => 'bg-rose-100 text-rose-800 border-rose-200',
                                };
                            @endphp
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase border shrink-0 {{ $badgeClass }}">
                                {{ $crowd }}
                            </span>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-500 bg-slate-50 rounded-2xl border border-slate-100">
                            No active corridor units currently reported. Use the form on the left to log a stand departure.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('stand-dispatch-form')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('stand-submit-btn');
        const feedback = document.getElementById('stand-log-feedback');
        const routeNumber = document.getElementById('stand-route').value.trim();
        const operatorType = document.getElementById('stand-operator').value;
        const busPlate = document.getElementById('stand-plate').value.trim();
        const landmark = document.getElementById('stand-landmark').value.trim();
        const crowdLevel = document.getElementById('stand-crowd').value;

        btn.disabled = true;
        btn.textContent = 'Publishing Update...';

        try {
            const response = await fetch('/api/transit/report', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    route_number: routeNumber,
                    bus_plate: busPlate || null,
                    crowd_level: crowdLevel,
                    nearest_landmark: landmark,
                    modality: 'stand_officer',
                    raw_input: `[${operatorType} Stand Officer] Route ${routeNumber} ${busPlate ? '(' + busPlate + ')' : ''} at ${landmark} — Load: ${crowdLevel}`
                })
            });

            feedback.classList.remove('hidden', 'bg-rose-50', 'text-rose-700', 'border-rose-200', 'bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
            if (response.ok) {
                feedback.classList.add('bg-emerald-50', 'text-emerald-700', 'border', 'border-emerald-200');
                feedback.textContent = `Logged ${operatorType} Route ${routeNumber} update at ${landmark}.`;
                setTimeout(() => window.location.reload(), 900);
            } else {
                feedback.classList.add('bg-rose-50', 'text-rose-700', 'border', 'border-rose-200');
                feedback.textContent = 'Could not publish update. Please check route details and try again.';
            }
        } catch (err) {
            feedback.classList.remove('hidden');
            feedback.classList.add('bg-rose-50', 'text-rose-700', 'border', 'border-rose-200');
            feedback.textContent = 'Network error while submitting stand update.';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Publish Stand & Crew Update';
        }
    });
</script>
@endpush