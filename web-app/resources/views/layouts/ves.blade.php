<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ves AI — Privacy-First Sri Lankan Bus Intelligence')</title>

    <link rel="icon" type="image/png" href="{{ asset('images/Glossy Blue Paper Plane Orbit Logo.png') }}">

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
    <header class="bg-ves-ivory/95 backdrop-blur-sm text-slate-900 border-b border-slate-200/80 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ url('/commuter') }}" class="flex items-center gap-3 group">
                <img src="{{ asset('images/Glossy Blue Paper Plane Orbit Logo.png') }}" alt="Ves AI Logo" class="w-10 h-10 object-contain mix-blend-multiply">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-display font-bold text-lg tracking-tight text-slate-900">Ves AI</span>
                    </div>
                    <p class="text-[11px] text-slate-500 leading-none">Privacy-First Crowd Transit • Sri Lanka</p>
                </div>
            </a>

            <nav class="flex items-center gap-2">
                <a href="{{ route('commuter.index') }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition {{ request()->routeIs('commuter.*') ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-700 hover:bg-slate-200/70 hover:text-slate-950' }}">
                    Commuter &amp; Spotter
                </a>
                <a href="{{ route('control-room.index') }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition {{ request()->routeIs('control-room.*') ? 'bg-teal-500 text-slate-950 shadow' : 'text-slate-700 hover:bg-slate-200/70 hover:text-slate-950' }}">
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
                <span class="text-amber-400 font-semibold">Ves AI</span> — Built for DevFest Sri Lanka 2026 (AI Kasthiram • Government Digitalisation)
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