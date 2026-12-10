@extends('layouts.ves')

@section('title', 'Ves ai — Timekeeper, Bus Crew & Stand Officer Portal')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-5">
    <!-- Frosted Glass Main Canvas Wrapper -->
    <div class="relative font-sans z-0 min-h-[calc(100vh-7rem)] bg-slate-50/80 backdrop-blur-[24px] rounded-[32px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] overflow-hidden p-6 sm:p-7">
        <!-- Subtle Dot Pattern & Ambient Radial Glows -->
        <div class="absolute inset-0 z-[-3] opacity-[0.03] pointer-events-none mix-blend-multiply"
             style="background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjQiIGhlaWdodD0iMjQiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMiIgY3k9IjIiIHI9IjEuNSIgZmlsbD0iIzBmMzQ2MCIvPjwvc3ZnPg==');">
        </div>
        <div class="absolute top-[-20%] left-[-10%] w-[60vw] h-[60vw] rounded-full bg-gradient-to-br from-sky-200/25 to-slate-300/20 blur-[120px] pointer-events-none z-[-2]"></div>
        <div class="absolute bottom-[-20%] right-[-10%] w-[70vw] h-[70vw] rounded-full bg-gradient-to-tl from-indigo-200/20 to-sky-200/25 blur-[140px] pointer-events-none z-[-2]"></div>

        <div class="relative z-10 w-full flex flex-col gap-6">
            <!-- Top Glass Command Banner -->
            <div class="relative overflow-hidden bg-white/30 backdrop-blur-2xl px-7 py-6 rounded-[32px] shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] border border-white/50 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                <div class="absolute top-[-50%] right-[-5%] w-[300px] h-[300px] bg-gradient-to-br from-sky-200/30 to-indigo-200/20 rounded-full blur-[60px] pointer-events-none"></div>
                <div class="absolute bottom-[-50%] right-[18%] w-[200px] h-[200px] bg-gradient-to-br from-slate-200/35 to-sky-200/25 rounded-full blur-[50px] pointer-events-none"></div>

                <div class="relative z-10 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2.5 mb-1">
                        <span class="px-3 py-1 rounded-full bg-sky-500/15 text-sky-700 text-[11px] font-bold tracking-wide uppercase border border-sky-400/30 backdrop-blur-sm">
                            Stand Operations • SLTB &amp; Private
                        </span>
                        <span class="text-[12px] font-semibold text-slate-500">
                            Signed in as <strong class="text-[#1e293b]">{{ session('control_room_user', 'stand_officer') }}</strong>
                        </span>
                    </div>
                    <h1 class="font-display font-bold text-[22px] sm:text-[26px] tracking-tight text-[#1e293b] leading-tight">
                        Timekeeper, Bus Crew &amp; Stand Officer Portal
                    </h1>
                    <p class="text-[13px] sm:text-[14px] text-slate-600 font-medium max-w-2xl leading-relaxed">
                        Official <strong class="text-sky-600">SLTB &amp; Private Bus Stand</strong> digital logbook — every entry syncs in real time to Commuters and the SLTB Control Room Portal with zero dummy data.
                    </p>
                </div>

                <div class="relative z-10 flex flex-wrap items-center gap-2.5 shrink-0">
                    <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-2xl bg-white/50 backdrop-blur-md border border-white/70 text-[12px] font-semibold text-emerald-700 shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shadow-[0_0_8px_rgba(16,185,129,0.6)]"></span>
                        Stand Telemetry Live
                    </span>
                    <button type="button" id="stand-refresh-board-btn" class="px-4 py-2 rounded-2xl bg-sky-500/90 hover:bg-sky-600 text-white font-bold text-[12px] shadow-[0_10px_25px_-5px_rgba(2,132,199,0.35)] border border-sky-400/50 transition cursor-pointer">
                        Sync Logbook
                    </button>
                </div>
            </div>

            <!-- Real-Time KPI Summary Row (Strictly Real Timekeeper Submissions — 0 When Empty) -->
            @php $tkKpis = $summary['timekeeper_kpis'] ?? []; @endphp
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                    <p class="text-[12px] font-medium text-slate-500 leading-tight">Real-Time Stand Logs Today</p>
                    <p id="stand-kpi-total" class="text-[24px] font-display font-bold text-[#1e293b] tracking-tight mt-2">{{ $tkKpis['total_logs_today'] ?? 0 }}</p>
                    <p class="text-[11px] font-medium text-slate-400 mt-1">Verified stand entries</p>
                </div>
                <div class="relative overflow-hidden bg-gradient-to-br from-indigo-500 via-blue-500 to-sky-400 p-5 rounded-[24px] text-white shadow-[0_16px_32px_-12px_rgba(99,102,241,0.4)] hover:-translate-y-1 transition-transform duration-300 cursor-default border border-white/25">
                    <div class="absolute top-[-35%] right-[-25%] w-[110px] h-[110px] rounded-full border-[16px] border-white/10 pointer-events-none"></div>
                    <p class="relative z-10 text-[12px] font-semibold text-white/90 leading-tight">SLTB Departures</p>
                    <p id="stand-kpi-sltb" class="relative z-10 text-[24px] font-display font-extrabold text-white tracking-tight mt-2 drop-shadow-sm">{{ $tkKpis['sltb_departures'] ?? 0 }}</p>
                    <p class="relative z-10 text-[11px] font-medium text-white/80 mt-1">State transport units logged</p>
                </div>
                <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                    <p class="text-[12px] font-medium text-slate-500 leading-tight">Private Departures</p>
                    <p id="stand-kpi-private" class="text-[24px] font-display font-bold text-sky-600 tracking-tight mt-2">{{ $tkKpis['private_departures'] ?? 0 }}</p>
                    <p class="text-[11px] font-medium text-slate-400 mt-1">Private permit units logged</p>
                </div>
                <div class="bg-white/40 backdrop-blur-xl p-5 rounded-[24px] border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] hover:-translate-y-1 transition-transform duration-300 cursor-default">
                    <p class="text-[12px] font-medium text-slate-500 leading-tight">Delayed / Headway Alerts</p>
                    <p id="stand-kpi-delayed" class="text-[24px] font-display font-bold text-rose-600 tracking-tight mt-2">{{ $tkKpis['delayed_headway_alerts'] ?? 0 }}</p>
                    <p class="text-[11px] font-medium text-slate-400 mt-1">Variance or overcrowded load</p>
                </div>
            </div>

            <!-- Main Two-Column Operations Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Left Column: Official Real-World Timekeeper Logbook Form -->
                <div class="lg:col-span-6 bg-white/40 backdrop-blur-xl rounded-[28px] p-6 sm:p-7 border border-white/60 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] space-y-4">
                    <div class="border-b border-white/40 pb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-sky-600">Stand &amp; Crew Official Logbook</span>
                            <h2 class="font-display font-bold text-[18px] text-[#1e293b] tracking-tight">Log Bus Departure / Crowd Load</h2>
                            <p class="text-[12px] font-medium text-slate-500 mt-0.5">Syncs immediately to Commuter Active Fleet (TIMEKEEPER VERIFIED) &amp; SLTB Control Room.</p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-emerald-100/70 backdrop-blur-sm text-emerald-700 text-[10px] font-bold border border-emerald-200/70">
                            REAL-TIME SYNC
                        </span>
                    </div>

                    <div id="stand-log-feedback" class="hidden p-3.5 rounded-2xl text-xs font-semibold"></div>

                    <form id="stand-dispatch-form" class="space-y-3.5">
                        <!-- 1. Bus Stand Name & Officer ID -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="stand-name" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                                    Bus Stand / Terminal Name <span class="text-rose-600">*</span>
                                </label>
                                <input type="text" id="stand-name" list="sri-lanka-stands" required
                                       value="Pettah Central Bus Stand"
                                       placeholder="Select or enter Bus Stand"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-semibold text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 transition">
                                <datalist id="sri-lanka-stands">
                                    <option value="Pettah Central Bus Stand">
                                    <option value="Maharagama Stand">
                                    <option value="Kottawa Multimodal Center">
                                    <option value="Moratuwa Stand">
                                    <option value="Nugegoda Stand">
                                    <option value="Kandy Goods Shed">
                                    <option value="Galle Central Stand">
                                </datalist>
                            </div>
                            <div>
                                <label for="stand-officer-id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                                    Timekeeper Officer Name / Stand ID <span class="text-rose-600">*</span>
                                </label>
                                <input type="text" id="stand-officer-id" required
                                       value="{{ session('control_room_user', 'stand_officer') }}"
                                       placeholder="e.g. TK-PET-04 • K. Perera"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-semibold text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 transition">
                            </div>
                        </div>

                        <!-- 2. Log Event Type & Operator Sector -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="stand-event-type" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Log Event Type</label>
                                <select id="stand-event-type" class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-semibold text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 cursor-pointer transition">
                                    <option value="Stand Departure">Stand Departure</option>
                                    <option value="Stand Arrival">Stand Arrival</option>
                                    <option value="Mid-Route Checkpoint">Mid-Route Checkpoint</option>
                                    <option value="Turn Cancelled / Breakdown">Turn Cancelled / Breakdown</option>
                                </select>
                            </div>
                            <div>
                                <label for="stand-operator" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Operator Sector</label>
                                <select id="stand-operator" class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-semibold text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 cursor-pointer transition">
                                    <option value="SLTB Bus">SLTB Bus</option>
                                    <option value="Private Bus">Private Bus</option>
                                </select>
                            </div>
                        </div>

                        <!-- 3. Route Number & Corridor Direction -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="stand-route" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Route Number <span class="text-rose-600">*</span></label>
                                <select id="stand-route" class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-semibold text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 cursor-pointer transition" required>
                                    @foreach(($routes ?? []) as $r)
                                        <option value="{{ $r->route_number }}"
                                                data-origin="{{ $r->origin }}"
                                                data-dest="{{ $r->destination }}"
                                                {{ $r->route_number === '138' ? 'selected' : '' }}>
                                            Route {{ $r->route_number }} — {{ $r->origin }} ↔ {{ $r->destination }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="stand-direction" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Corridor Direction <span class="text-rose-600">*</span></label>
                                <input type="text" id="stand-direction" list="stand-direction-options" required
                                       value="138 — Pettah → Homagama"
                                       placeholder="e.g. 138 — Pettah → Homagama"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-semibold text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 transition">
                                <datalist id="stand-direction-options">
                                    <option value="138 — Pettah → Homagama">
                                    <option value="138 — Homagama → Pettah">
                                </datalist>
                            </div>
                        </div>

                        <!-- 4. Mandatory Bus Registration Plate, Turn # & Waybill Serial -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="stand-plate" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                                    Bus Registration Plate <span class="text-rose-600">*</span>
                                </label>
                                <input type="text" id="stand-plate" required
                                       placeholder="e.g. WP NB-7741"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-bold uppercase text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 transition">
                            </div>
                            <div>
                                <label for="stand-turn" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Turn / Trip Number</label>
                                <input type="text" id="stand-turn"
                                       placeholder="e.g. Turn #04"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-medium text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 transition">
                            </div>
                            <div>
                                <label for="stand-waybill" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Waybill / Ticket Machine No.</label>
                                <input type="text" id="stand-waybill"
                                       placeholder="e.g. WB-2026-884"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-medium text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 transition">
                            </div>
                        </div>

                        <!-- 5. Crew Log Fields (Driver & Conductor) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="stand-driver" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Driver Name / License Badge (Optional)</label>
                                <input type="text" id="stand-driver"
                                       placeholder="e.g. N. Silva (DL-4418)"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-medium text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 transition">
                            </div>
                            <div>
                                <label for="stand-conductor" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Conductor Name / Badge (Optional)</label>
                                <input type="text" id="stand-conductor"
                                       placeholder="e.g. R. Bandara (CN-219)"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-medium text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 transition">
                            </div>
                        </div>

                        <!-- 6. Scheduled Time & Auto-Captured Real-Time Clock + Variance -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="stand-scheduled-time" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Scheduled Time (Optional)</label>
                                <input type="time" id="stand-scheduled-time"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-semibold text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 transition">
                            </div>
                            <div class="rounded-2xl border border-sky-200/70 bg-sky-50/50 backdrop-blur-sm px-3.5 py-2.5 flex flex-col justify-center shadow-sm">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-sky-700">Actual Auto-Captured Timestamp</span>
                                <span id="stand-actual-clock" class="text-[12px] font-bold text-[#1e293b] mt-0.5">Syncing clock...</span>
                                <span id="stand-variance-preview" class="text-[11px] font-bold text-emerald-700 mt-0.5">On-Time (Auto Variance)</span>
                            </div>
                        </div>

                        <!-- 7. Departure Crowd Load Level & Headway Remarks -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="stand-crowd" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Departure Crowd Load Level</label>
                                <select id="stand-crowd" class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-semibold text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 cursor-pointer transition">
                                    <option value="low">Low (Seats Available)</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High (Standing)</option>
                                    <option value="overcrowded">Overcrowded</option>
                                </select>
                            </div>
                            <div>
                                <label for="stand-remarks" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Headway Gap / Stand Remarks</label>
                                <input type="text" id="stand-remarks"
                                       placeholder="e.g. 12 min gap from previous 138"
                                       class="w-full px-3.5 py-2.5 rounded-xl bg-white/55 backdrop-blur-sm border border-white/70 text-[13px] font-medium text-[#1e293b] shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/80 transition">
                            </div>
                        </div>

                        <button type="submit" id="stand-submit-btn"
                                class="w-full py-3 rounded-2xl bg-gradient-to-r from-indigo-500 via-blue-500 to-sky-400 hover:from-indigo-600 hover:via-blue-600 hover:to-sky-500 text-white font-bold text-[13px] shadow-[0_12px_24px_-8px_rgba(99,102,241,0.45)] border border-white/25 transition cursor-pointer">
                            Submit Official Stand Log &amp; Sync Live Fleet
                        </button>
                    </form>
                </div>

                <!-- Right Column: Real-Time Timekeeper Stand Logbook (Zero Dummy Data) -->
                <div class="lg:col-span-6 bg-white/30 backdrop-blur-2xl rounded-[32px] p-6 sm:p-7 border border-white/50 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] flex flex-col space-y-4">
                    <div class="flex items-center justify-between border-b border-white/30 pb-4">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-teal-600">Official Live Corridor Logbook</span>
                            <h2 class="font-display font-bold text-[18px] text-[#1e293b] tracking-tight">Real-Time Submitted Stand Logs</h2>
                            <p class="text-[12px] font-medium text-slate-500 mt-0.5">Strictly real Timekeeper submissions — auto-syncs every 5 seconds.</p>
                        </div>
                        <span id="stand-logs-count-badge" class="px-3 py-1 rounded-full bg-white/55 backdrop-blur-sm border border-white/70 text-[#1e293b] text-[12px] font-bold shadow-sm">
                            {{ count($summary['timekeeper_logs'] ?? []) }} Logs
                        </span>
                    </div>

                    <div id="stand-live-logs-list" class="space-y-3 max-h-[620px] overflow-y-auto pr-1">
                        @forelse (($summary['timekeeper_logs'] ?? []) as $log)
                            <div class="p-4 rounded-[22px] border border-white/60 bg-white/45 backdrop-blur-md shadow-sm space-y-1.5 transition hover:bg-white/65">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2.5 py-0.5 rounded-full bg-sky-500/90 text-white font-bold text-[11px] shadow-sm">{{ $log['bus_plate'] }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-100/70 text-indigo-700 font-bold text-[11px]">Route {{ $log['route_number'] }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full {{ $log['operator_sector'] === 'SLTB Bus' ? 'bg-amber-100/70 text-amber-700' : 'bg-sky-100/70 text-sky-700' }} font-bold text-[10px]">{{ $log['operator_sector'] }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100/70 text-emerald-700 text-[10px] font-bold">TIMEKEEPER VERIFIED</span>
                                    </div>
                                    <span class="text-[11px] font-bold text-slate-500">{{ $log['date'] }} • {{ $log['actual_time'] }}</span>
                                </div>
                                <p class="text-[13px] font-bold text-[#1e293b]">{{ $log['bus_stand_name'] }} — {{ $log['log_event_type'] }}</p>
                                <p class="text-[12px] font-medium text-slate-600">
                                    Direction: <strong class="text-[#1e293b]">{{ $log['corridor_direction'] }}</strong>
                                    • Variance: <strong class="{{ $log['variance_minutes'] > 2 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $log['variance_status'] }}</strong>
                                    @if($log['turn_number'] || $log['waybill_serial'])
                                        • {{ $log['turn_number'] ?? '' }} {{ $log['waybill_serial'] ? '• ' . $log['waybill_serial'] : '' }}
                                    @endif
                                </p>
                                @if($log['headway_remarks'])
                                    <p class="text-[11px] font-medium text-slate-600 bg-white/55 backdrop-blur-sm rounded-xl px-3 py-1.5 border border-white/70">{{ $log['headway_remarks'] }}</p>
                                @endif
                            </div>
                        @empty
                            <div class="p-10 text-center text-[12px] font-medium text-slate-500 bg-white/40 backdrop-blur-sm rounded-[24px] border border-dashed border-white/70">
                                No real-time Timekeeper logs submitted yet. Fill out the official Stand &amp; Crew Entry form to publish live bus departures with zero dummy data.
                            </div>
                        @endforelse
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
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function computeVarianceText(scheduledVal) {
        const now = new Date();
        if (!scheduledVal) return { label: 'On-Time (Real-Time Stamp)', isDelayed: false };
        const parts = scheduledVal.split(':');
        if (parts.length < 2) return { label: 'On-Time (Real-Time Stamp)', isDelayed: false };
        const sched = new Date(now.getFullYear(), now.getMonth(), now.getDate(), Number(parts[0]), Number(parts[1]), 0);
        const diffMin = Math.round((now.getTime() - sched.getTime()) / 60000);
        if (diffMin > 2) return { label: `Delayed by ${diffMin} min`, isDelayed: true };
        if (diffMin < -2) return { label: `Early by ${Math.abs(diffMin)} min`, isDelayed: false };
        return { label: 'On-Time', isDelayed: false };
    }

    function updateStandClock() {
        const now = new Date();
        const pad = n => String(n).padStart(2, '0');
        const d = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
        const t = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
        const clockEl = document.getElementById('stand-actual-clock');
        if (clockEl) clockEl.textContent = `${d} • ${t}`;

        const schedEl = document.getElementById('stand-scheduled-time');
        const varEl = document.getElementById('stand-variance-preview');
        if (varEl) {
            const v = computeVarianceText(schedEl?.value || '');
            varEl.textContent = v.label;
            varEl.className = `text-[11px] font-bold mt-0.5 ${v.isDelayed ? 'text-rose-600' : 'text-emerald-700'}`;
        }
    }
    updateStandClock();
    setInterval(updateStandClock, 1000);
    document.getElementById('stand-scheduled-time')?.addEventListener('input', updateStandClock);

    const routeSel = document.getElementById('stand-route');
    const dirInput = document.getElementById('stand-direction');
    const dirList = document.getElementById('stand-direction-options');
    routeSel?.addEventListener('change', () => {
        const opt = routeSel.options[routeSel.selectedIndex];
        const rNum = routeSel.value;
        const origin = opt?.dataset?.origin || 'Origin';
        const dest = opt?.dataset?.dest || 'Destination';
        const fwd = `${rNum} — ${origin} → ${dest}`;
        const rev = `${rNum} — ${dest} → ${origin}`;
        if (dirInput) dirInput.value = fwd;
        if (dirList) dirList.innerHTML = `<option value="${fwd}"><option value="${rev}">`;
    });

    function escHtml(v) {
        return String(v ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    function renderStandLogs(data) {
        const k = data.timekeeper_kpis || {};
        document.getElementById('stand-kpi-total').textContent = k.total_logs_today ?? 0;
        document.getElementById('stand-kpi-sltb').textContent = k.sltb_departures ?? 0;
        document.getElementById('stand-kpi-private').textContent = k.private_departures ?? 0;
        document.getElementById('stand-kpi-delayed').textContent = k.delayed_headway_alerts ?? 0;

        const logs = data.timekeeper_logs || [];
        document.getElementById('stand-logs-count-badge').textContent = `${logs.length} Logs`;
        const wrap = document.getElementById('stand-live-logs-list');
        if (!wrap) return;

        if (logs.length === 0) {
            wrap.innerHTML = `<div class="p-10 text-center text-[12px] font-medium text-slate-500 bg-white/40 backdrop-blur-sm rounded-[24px] border border-dashed border-white/70">No real-time Timekeeper logs submitted yet. Fill out the official Stand &amp; Crew Entry form to publish live bus departures with zero dummy data.</div>`;
            return;
        }

        wrap.innerHTML = logs.map(log => `
            <div class="p-4 rounded-[22px] border border-white/60 bg-white/45 backdrop-blur-md shadow-sm space-y-1.5 transition hover:bg-white/65">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="px-2.5 py-0.5 rounded-full bg-sky-500/90 text-white font-bold text-[11px] shadow-sm">${escHtml(log.bus_plate)}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-100/70 text-indigo-700 font-bold text-[11px]">Route ${escHtml(log.route_number)}</span>
                        <span class="px-2.5 py-0.5 rounded-full ${log.operator_sector === 'SLTB Bus' ? 'bg-amber-100/70 text-amber-700' : 'bg-sky-100/70 text-sky-700'} font-bold text-[10px]">${escHtml(log.operator_sector)}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100/70 text-emerald-700 text-[10px] font-bold">TIMEKEEPER VERIFIED</span>
                    </div>
                    <span class="text-[11px] font-bold text-slate-500">${escHtml(log.date)} • ${escHtml(log.actual_time)}</span>
                </div>
                <p class="text-[13px] font-bold text-[#1e293b]">${escHtml(log.bus_stand_name)} — ${escHtml(log.log_event_type)} (${escHtml(log.crowd_level).toUpperCase()})</p>
                <p class="text-[12px] font-medium text-slate-600">
                    Direction: <strong class="text-[#1e293b]">${escHtml(log.corridor_direction)}</strong>
                    • Variance: <strong class="${Number(log.variance_minutes) > 2 ? 'text-rose-600' : 'text-emerald-700'}">${escHtml(log.variance_status)}</strong>
                    ${log.turn_number || log.waybill_serial ? `• ${escHtml(log.turn_number || '')} ${log.waybill_serial ? '• ' + escHtml(log.waybill_serial) : ''}` : ''}
                    • Officer: <strong class="text-[#1e293b]">${escHtml(log.officer_badge_id)}</strong>
                </p>
                ${log.headway_remarks ? `<p class="text-[11px] font-medium text-slate-600 bg-white/55 backdrop-blur-sm rounded-xl px-3 py-1.5 border border-white/70">${escHtml(log.headway_remarks)}</p>` : ''}
            </div>
        `).join('');
    }

    async function refreshStandBoard() {
        try {
            const resp = await fetch('/api/stand-portal/logs', { headers: { Accept: 'application/json' } });
            if (resp.ok) {
                renderStandLogs(await resp.json());
            }
        } catch (_) {}
    }

    document.getElementById('stand-refresh-board-btn')?.addEventListener('click', refreshStandBoard);
    setInterval(refreshStandBoard, 5000);

    document.getElementById('stand-dispatch-form')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('stand-submit-btn');
        const feedback = document.getElementById('stand-log-feedback');

        const busPlate = document.getElementById('stand-plate').value.trim().toUpperCase();
        if (!busPlate) {
            feedback.className = 'p-3.5 rounded-2xl text-xs font-semibold bg-rose-50/80 backdrop-blur-sm text-rose-700 border border-rose-200/70';
            feedback.textContent = 'Bus Registration Plate is mandatory (e.g., WP NB-7741).';
            document.getElementById('stand-plate').focus();
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Syncing Official Log & Live Fleet...';

        try {
            const response = await fetch('/api/stand-portal/logs', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({
                    bus_stand_name: document.getElementById('stand-name').value.trim(),
                    officer_badge_id: document.getElementById('stand-officer-id').value.trim(),
                    log_event_type: document.getElementById('stand-event-type').value,
                    route_number: document.getElementById('stand-route').value,
                    corridor_direction: document.getElementById('stand-direction').value.trim(),
                    bus_plate: busPlate,
                    operator_sector: document.getElementById('stand-operator').value,
                    turn_number: document.getElementById('stand-turn').value.trim() || null,
                    waybill_serial: document.getElementById('stand-waybill').value.trim() || null,
                    driver_info: document.getElementById('stand-driver').value.trim() || null,
                    conductor_info: document.getElementById('stand-conductor').value.trim() || null,
                    scheduled_time: document.getElementById('stand-scheduled-time').value || null,
                    crowd_level: document.getElementById('stand-crowd').value,
                    headway_remarks: document.getElementById('stand-remarks').value.trim() || null,
                })
            });

            const data = await response.json();
            if (response.ok) {
                feedback.className = 'p-3.5 rounded-2xl text-xs font-semibold bg-emerald-50/80 backdrop-blur-sm text-emerald-700 border border-emerald-200/70';
                feedback.textContent = data.message || 'Official Stand Log synced live to Commuter Fleet & Control Room.';
                document.getElementById('stand-plate').value = '';
                document.getElementById('stand-remarks').value = '';
                await refreshStandBoard();
            } else {
                const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                feedback.className = 'p-3.5 rounded-2xl text-xs font-semibold bg-rose-50/80 backdrop-blur-sm text-rose-700 border border-rose-200/70';
                feedback.textContent = firstErr || data?.message || 'Could not publish log. Please check required fields.';
            }
        } catch (err) {
            feedback.className = 'p-3.5 rounded-2xl text-xs font-semibold bg-rose-50/80 backdrop-blur-sm text-rose-700 border border-rose-200/70';
            feedback.textContent = 'Network error while submitting stand log.';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Submit Official Stand Log & Sync Live Fleet';
        }
    });
})();
</script>
@endpush