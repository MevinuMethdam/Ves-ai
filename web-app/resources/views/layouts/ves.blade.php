<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ves ai — Privacy-First Sri Lankan Bus Intelligence')</title>

    <link rel="icon" type="image/png" href="{{ asset('images/Glossy Blue Paper Plane Orbit Logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Sinhala:wght@400;600;700&family=Noto+Sans+Tamil:wght@400;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'Noto Sans Sinhala', 'Noto Sans Tamil', 'sans-serif'],
                        display: ['Space Grotesk', 'Noto Sans Sinhala', 'Noto Sans Tamil', 'sans-serif'],
                        sinhala: ['Noto Sans Sinhala', 'sans-serif'],
                        tamil: ['Noto Sans Tamil', 'sans-serif'],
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
            font-family: 'Inter', 'Noto Sans Sinhala', 'Noto Sans Tamil', sans-serif;
        }

        /* Prevent Sinhala/Tamil translation from expanding search/corridor bars or covering + and - zoom controls */
        html[lang="si"] header,
        html[lang="ta"] header,
        html[lang="si"] main button,
        html[lang="ta"] main button,
        html[lang="si"] main select,
        html[lang="ta"] main select,
        html[lang="si"] main input,
        html[lang="ta"] main input,
        html[lang="si"] main span,
        html[lang="ta"] main span {
            line-height: 1.2 !important;
        }
        main input[type="text"],
        main input[type="search"] {
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
        .maplibregl-ctrl-top-right,
        .mapboxgl-ctrl-top-right,
        .leaflet-top.leaflet-right {
            z-index: 45 !important;
            top: 128px !important;
        }
        html[lang="si"] .maplibregl-ctrl-top-right,
        html[lang="ta"] .maplibregl-ctrl-top-right,
        html[lang="si"] .mapboxgl-ctrl-top-right,
        html[lang="ta"] .mapboxgl-ctrl-top-right,
        html[lang="si"] .leaflet-top.leaflet-right,
        html[lang="ta"] .leaflet-top.leaflet-right {
            top: 142px !important;
        }
        .maplibregl-ctrl-group,
        .mapboxgl-ctrl-group,
        .leaflet-control-zoom {
            z-index: 45 !important;
            position: relative !important;
        }
        .maplibregl-ctrl-group button,
        .mapboxgl-ctrl-group button,
        .leaflet-control-zoom a {
            line-height: normal !important;
        }

        /* Completely remove Google Translate top banner bar & page offset */
        html, body {
            top: 0px !important;
            margin-top: 0px !important;
            position: static !important;
        }
        iframe.goog-te-banner-frame,
        iframe.skiptranslate,
        .goog-te-banner-frame.skiptranslate,
        .VIpgJd-ZVi9od-ORHb-OEVmcd,
        .VIpgJd-ZVi9od-aZ2wEe-wOHMyf,
        .VIpgJd-ZVi9od-SmfZ-OEVmcd-suEOdc,
        .goog-te-balloon-frame,
        #goog-gt-tt,
        .goog-tooltip,
        .goog-tooltip:hover {
            display: none !important;
            visibility: hidden !important;
            height: 0 !important;
            width: 0 !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }
        .goog-text-highlight {
            background-color: transparent !important;
            box-shadow: none !important;
        }
        #google_translate_element {
            display: none !important;
        }
    </style>
    @stack('styles')
</head>
<body class="bg-ves-ivory text-slate-900 min-h-screen flex flex-col">
    <header class="bg-ves-ivory/95 backdrop-blur-sm text-slate-900 {{ request()->routeIs('control-room.login') ? 'border-b-0' : 'border-b border-slate-200/80' }} sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between md:grid md:grid-cols-[1fr_auto_1fr] gap-3">
            <a href="{{ url('/commuter') }}" class="flex items-center gap-2.5 group cursor-pointer justify-self-start min-w-0">
                <img src="{{ asset('images/Glossy Blue Paper Plane Orbit Logo.png') }}" alt="Ves AI Logo" class="h-10 w-auto shrink-0 object-contain drop-shadow-md">
                <div class="min-w-0 flex flex-col">
                    <div class="notranslate flex items-baseline gap-1">
                        <span class="text-[18px] font-bold tracking-tight transition-colors text-slate-900 group-hover:text-blue-600">
                            Ves
                        </span>
                        <span class="text-[18px] font-bold tracking-tight bg-gradient-to-r from-blue-600 to-cyan-500 bg-clip-text text-transparent">
                            ai
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 leading-tight truncate">Privacy-First Crowd Transit • Sri Lanka</p>
                </div>
            </a>

            <!-- Center Language Switcher Circles (Sinhala, Tamil, English) -->
            <div class="notranslate flex items-center justify-center gap-2.5 justify-self-center shrink-0 px-2" role="group" aria-label="Language Switcher">
                <button type="button"
                        onclick="setSystemLanguage('si')"
                        data-lang-btn="si"
                        title="සිංහල"
                        class="ves-lang-circle w-8 h-8 shrink-0 rounded-full flex items-center justify-center text-xs font-sinhala font-bold border border-slate-300 bg-white text-slate-700 shadow-sm hover:border-blue-600 hover:text-blue-600 transition-all duration-200 focus:outline-none">
                    අ
                </button>
                <button type="button"
                        onclick="setSystemLanguage('ta')"
                        data-lang-btn="ta"
                        title="தமிழ்"
                        class="ves-lang-circle w-8 h-8 shrink-0 rounded-full flex items-center justify-center text-xs font-tamil font-bold border border-slate-300 bg-white text-slate-700 shadow-sm hover:border-blue-600 hover:text-blue-600 transition-all duration-200 focus:outline-none">
                    அ
                </button>
                <button type="button"
                        onclick="setSystemLanguage('en')"
                        data-lang-btn="en"
                        title="English"
                        class="ves-lang-circle w-8 h-8 shrink-0 rounded-full flex items-center justify-center text-xs font-sans font-bold border border-blue-600 bg-blue-600 text-white ring-2 ring-blue-600/25 scale-105 shadow-sm hover:border-blue-600 transition-all duration-200 focus:outline-none">
                    A
                </button>
            </div>

            <nav class="flex items-center justify-end gap-4 sm:gap-5 justify-self-end flex-wrap sm:flex-nowrap">
                <a href="{{ route('commuter.index') }}"
                   class="px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('commuter.*') ? 'bg-blue-600 text-white shadow' : 'text-slate-700 hover:bg-slate-200/70 hover:text-slate-950' }}">
                    Commuter &amp; Spotter
                </a>
                <span id="header-agent-pill" class="hidden lg:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-medium whitespace-nowrap bg-slate-800 text-slate-300 border border-slate-700">
                    <span class="w-2 h-2 rounded-full bg-sky-400 animate-pulse"></span>
                    <span>ADK Agents</span>
                </span>
                <a href="{{ session('control_room_authenticated') ? route(session('control_room_home_route', 'control-room.index')) : url('/control-room/login') }}"
                   title="{{ session('control_room_role', 'Staff Portal Login') }}"
                   aria-label="{{ session('control_room_role', 'Staff Portal Login') }}"
                   class="w-10 h-10 shrink-0 rounded-full flex items-center justify-center border transition-all duration-200 shadow-sm bg-white border-slate-300 text-slate-700 hover:border-teal-500 hover:bg-teal-50 hover:text-teal-700">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 1 1 9 0 4.5 4.5 0 0 1-9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z" clip-rule="evenodd" />
                    </svg>
                </a>

                @if (session('control_room_authenticated'))
                    <form method="POST" action="{{ route('control-room.logout') }}" class="inline-flex shrink-0 m-0">
                        @csrf
                        <button type="submit"
                                title="Log Out ({{ session('control_room_role', 'Staff') }})"
                                aria-label="Log Out"
                                class="w-10 h-10 shrink-0 rounded-full flex items-center justify-center border border-slate-300 bg-white text-slate-700 hover:border-rose-500 hover:bg-rose-50 hover:text-rose-600 transition-all duration-200 shadow-sm cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5" aria-hidden="true">
                                <path d="M12 2v10"/>
                                <path d="M18.4 6.6a9 9 0 1 1-12.77.04"/>
                            </svg>
                        </button>
                    </form>
                @endif
            </nav>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Hidden Google Translate Engine for Full-System Language Switching -->
    <div id="google_translate_element" aria-hidden="true"></div>

    <script>
        // Force English ('en') as the default language whenever the system loads
        (function enforceDefaultEnglishOnLoad() {
            localStorage.setItem('ves_system_lang', 'en');
            document.cookie = 'googtrans=/en/en; path=/';
            if (window.location.hostname && window.location.hostname !== 'localhost') {
                document.cookie = 'googtrans=/en/en; path=/; domain=.' + window.location.hostname;
            }
        })();

        function suppressGoogleTranslateBanner() {
            if (document.body && document.body.style.top && document.body.style.top !== '0px') {
                document.body.style.top = '0px';
            }
            if (document.documentElement && document.documentElement.style.top && document.documentElement.style.top !== '0px') {
                document.documentElement.style.top = '0px';
            }
            document.querySelectorAll('iframe.goog-te-banner-frame, iframe.skiptranslate, .VIpgJd-ZVi9od-ORHb-OEVmcd').forEach(function (el) {
                el.style.display = 'none';
                el.style.visibility = 'hidden';
                el.style.height = '0px';
            });
        }

        const gtBannerObserver = new MutationObserver(suppressGoogleTranslateBanner);
        gtBannerObserver.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['style', 'class'],
            childList: true,
            subtree: true
        });

        function googleTranslateElementInit() {
            new google.translate.TranslateElement({
                pageLanguage: 'en',
                includedLanguages: 'en,si,ta',
                autoDisplay: false
            }, 'google_translate_element');
            suppressGoogleTranslateBanner();
        }

        function updateLanguageButtonUI(lang) {
            document.querySelectorAll('.ves-lang-circle').forEach(function (btn) {
                const isSelected = btn.getAttribute('data-lang-btn') === lang;
                if (isSelected) {
                    btn.classList.remove('bg-white', 'text-slate-700', 'border-slate-300');
                    btn.classList.add('bg-blue-600', 'text-white', 'border-blue-600', 'ring-2', 'ring-blue-600/25', 'scale-105');
                } else {
                    btn.classList.remove('bg-blue-600', 'text-white', 'border-blue-600', 'ring-2', 'ring-blue-600/25', 'scale-105');
                    btn.classList.add('bg-white', 'text-slate-700', 'border-slate-300');
                }
            });
        }

        function setGoogTransCookie(lang) {
            const cookieVal = lang === 'en' ? '/en/en' : '/en/' + lang;
            document.cookie = 'googtrans=' + cookieVal + '; path=/';
            if (window.location.hostname && window.location.hostname !== 'localhost') {
                document.cookie = 'googtrans=' + cookieVal + '; path=/; domain=.' + window.location.hostname;
            }
        }

        function triggerGoogleTranslate(lang, retries = 0) {
            const select = document.querySelector('.goog-te-combo');
            if (select) {
                if (lang === 'en') {
                    // Restore original English cleanly
                    setGoogTransCookie('en');
                    if (select.value !== 'en' && select.value !== '') {
                        select.value = 'en';
                        select.dispatchEvent(new Event('change'));
                    }
                    // Fallback reload only if Google Translate iframe modified DOM nodes that resist reset
                    if (document.documentElement.classList.contains('translated-ltr') || document.documentElement.classList.contains('translated-rtl')) {
                        window.location.reload();
                    }
                } else {
                    setGoogTransCookie(lang);
                    select.value = lang;
                    select.dispatchEvent(new Event('change'));
                }
                suppressGoogleTranslateBanner();
            } else if (retries < 25) {
                setTimeout(function () {
                    triggerGoogleTranslate(lang, retries + 1);
                }, 200);
            }
        }

        function setSystemLanguage(lang) {
            localStorage.setItem('ves_system_lang', lang);
            document.documentElement.setAttribute('lang', lang);
            updateLanguageButtonUI(lang);
            setGoogTransCookie(lang);
            triggerGoogleTranslate(lang);
            suppressGoogleTranslateBanner();
            window.dispatchEvent(new CustomEvent('ves:languageChanged', { detail: { lang: lang } }));
        }

        document.addEventListener('DOMContentLoaded', function () {
            suppressGoogleTranslateBanner();
            document.documentElement.setAttribute('lang', 'en');
            updateLanguageButtonUI('en');
            setGoogTransCookie('en');
        });
    </script>
    <script src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

    @stack('scripts')
</body>
</html>