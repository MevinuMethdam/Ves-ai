<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ves AI (වෙස් AI) — Privacy-First Sri Lankan Bus Intelligence')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Sinhala:wght@400;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'Noto Sans Sinhala', 'sans-serif'],
                        display: ['Space Grotesk', 'Noto Sans Sinhala', 'sans-serif'],
                        sinhala: ['Noto Sans Sinhala', 'sans-serif'],
                    },
                    colors: {
                        ves: {
                            night: '#0B1320',
                            slate: '#131F33',
                            gold: '#F59E0B',
                            amber: '#D97706',
                            teal: '#0D9488',
                            crimson: '#DC2626',
                            ivory: '#FAF7F2',
                        }
                    }
                }
            }
        }
    </script>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

    <style>
        .ves-bus-marker {
            transition: transform 0.8s ease-out;
        }
        @keyframes vesPulse {
            0% { transform: scale(0.95); opacity: 0.85; }
            70% { transform: scale(1.45); opacity: 0; }
            100% { transform: scale(1.45); opacity: 0; }
        }
        .ves-pulse-ring {
            animation: vesPulse 2s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        }
        .leaflet-container {
            font-family: 'Inter', 'Noto Sans Sinhala', sans-serif;
        }
    </style>
    @stack('styles')
</head>
<body class="bg-ves-ivory text-slate-900 min-h-screen flex flex-col">
    <header class="bg-ves-night text-white border-b border-amber-500/20 sticky top-0 z-40 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ url('/commuter') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-500 via-orange-600 to-rose-700 p-1.5 shadow-md shadow-amber-500/20 flex items-center justify-center">
                    <!-- Stylized Sri Lankan Ves Mask + Privacy Shield SVG -->
                    <svg viewBox="0 0 40 40" class="w-full h-full" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 3L33 8.5V19.5C33 27.8 27.4 34.4 20 37C12.6 34.4 7 27.8 7 19.5V8.5L20 3Z" fill="#0B1320" stroke="#FCD34D" stroke-width="2"/>
                        <path d="M12 14C14 11.5 17 11.5 18.5 14C17 15.5 14 15.5 12 14Z" fill="#F59E0B"/>
                        <path d="M28 14C26 11.5 23 11.5 21.5 14C23 15.5 26 15.5 28 14Z" fill="#F59E0B"/>
                        <path d="M20 10L22 17L20 19L18 17L20 10Z" fill="#14B8A6"/>
                        <path d="M13 23C16 26.5 24 26.5 27 23" stroke="#FCD34D" stroke-width="2.2" stroke-linecap="round"/>
                        <circle cx="20" cy="29.5" r="2" fill="#F43F5E"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-display font-bold text-lg tracking-tight text-white">Ves AI</span>
                        <span class="font-sinhala text-sm font-semibold text-amber-400">වෙස් AI</span>
                    </div>
                    <p class="text-[11px] text-slate-400 leading-none">Privacy-First Crowd Transit • Sri Lanka</p>
                </div>
            </a>

            <nav class="flex items-center gap-2">
                <a href="{{ route('commuter.index') }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition {{ request()->routeIs('commuter.*') ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    Commuter &amp; Spotter
                </a>
                <a href="{{ route('control-room.index') }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition {{ request()->routeIs('control-room.*') ? 'bg-teal-500 text-slate-950 shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    NTC / SLTB Control Room
                </a>
                <span id="header-agent-pill" class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-slate-800 text-slate-300 border border-slate-700">
                    <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                    <span>ADK Agents</span>
                </span>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-ves-night text-slate-400 text-xs py-4 border-t border-slate-800 mt-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div>
                <span class="text-amber-400 font-semibold">Ves AI (වෙස් AI)</span> — Built for DevFest Sri Lanka 2026 (AI Kasthiram • Government Digitalisation)
            </div>
            <div class="flex items-center gap-3">
                <span>Google ADK + Gemini 2.5 Flash</span>
                <span>•</span>
                <span>OSRM Open Routing</span>
                <span>•</span>
                <span>Client-Side Ves Privacy Shield</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
