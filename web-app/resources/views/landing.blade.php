<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ves AI — Hardware-Free Sri Lankan Bus Intelligence</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Glossy Blue Paper Plane Orbit Logo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/Glossy Blue Paper Plane Orbit Logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/Glossy Blue Paper Plane Orbit Logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Sinhala:wght@500;600;700&family=Noto+Sans+Tamil:wght@500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Inter', 'Noto Sans Sinhala', 'Noto Sans Tamil', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #F8FAFC;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }

        /* Ambient Background Grid & Glow Animations */
        .ambient-grid {
            background-image:
                linear-gradient(to right, #80808012 1px, transparent 1px),
                linear-gradient(to bottom, #80808012 1px, transparent 1px);
            background-size: 24px 24px;
        }

        @keyframes pulseBlobOne {
            0%, 100% { transform: scale(1); opacity: 0.3; }
            50% { transform: scale(1.1); opacity: 0.5; }
        }

        @keyframes pulseBlobTwo {
            0%, 100% { transform: scale(1); opacity: 0.2; }
            50% { transform: scale(1.2); opacity: 0.4; }
        }

        @keyframes floatAnim {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-12px); }
        }

        @keyframes floatAnimReverse {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(12px); }
        }

        @keyframes navSlideDown {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @keyframes heroScaleIn {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }

        .animate-blob-1 { animation: pulseBlobOne 8s ease-in-out infinite; }
        .animate-blob-2 { animation: pulseBlobTwo 10s ease-in-out infinite 1s; }
        .animate-float { animation: floatAnim 6s ease-in-out infinite; }
        .animate-float-reverse { animation: floatAnimReverse 7s ease-in-out infinite; }
        .animate-nav { animation: navSlideDown 0.8s ease-out forwards; }
        .animate-hero-visual { animation: heroScaleIn 1s ease-out forwards; }

        /* Scroll Reveal (fadeUp equivalent) */
        .reveal-up {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.8s cubic-bezier(0.22, 1, 0.36, 1), transform 0.8s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .reveal-up.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Primary Button Shine Sweep */
        .btn-primary-ves {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background-image: linear-gradient(to right, #2563eb, #06b6d4);
            color: #ffffff;
            font-weight: 600;
            padding: 0.75rem 1.75rem;
            border-radius: 9999px;
            box-shadow: 0 8px 25px -5px rgba(14, 165, 233, 0.5);
            transition: all 300ms ease;
            font-size: 13.5px;
            overflow: hidden;
        }
        .btn-primary-ves:hover {
            box-shadow: 0 12px 35px -5px rgba(14, 165, 233, 0.6);
            transform: scale(1.02);
        }
        .btn-primary-ves .btn-shine {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            background-image: linear-gradient(to right, transparent, rgba(255, 255, 255, 0.2), transparent);
            transform: translateX(-150%);
            transition: transform 700ms ease-out;
        }
        .btn-primary-ves:hover .btn-shine {
            transform: translateX(150%);
        }
    </style>
</head>
<body class="min-h-screen bg-[#F8FAFC] font-sans text-slate-900 antialiased selection:bg-blue-500/30 selection:text-blue-900 overflow-x-hidden">

    <!-- Navbar (Single Primary Action Button Only) -->
    <header class="fixed top-4 left-0 right-0 z-50 px-4 lg:px-8">
        <div class="animate-nav mx-auto max-w-6xl rounded-full border border-white/40 bg-white/60 backdrop-blur-xl shadow-[0_8px_32px_0_rgba(31,38,135,0.07)]">
            <div class="flex h-16 items-center justify-between px-6">
                <!-- BrandLockup -->
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5 group cursor-pointer">
                    <img src="{{ asset('images/Glossy Blue Paper Plane Orbit Logo.png') }}"
                         alt="Ves AI Logo"
                         class="h-10 w-auto object-contain drop-shadow-md"
                         onerror="this.style.display='none'; document.getElementById('navFallbackMark').classList.remove('hidden');">
                    <div id="navFallbackMark" class="hidden w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-cyan-400 flex items-center justify-center shadow-lg shadow-blue-500/30">
                        <i data-lucide="navigation" class="w-[18px] h-[18px] text-white"></i>
                    </div>
                    <div class="flex flex-col">
                        <div class="flex items-baseline gap-1">
                            <span class="text-[18px] font-bold tracking-tight transition-colors text-slate-900 group-hover:text-blue-600">
                                Ves
                            </span>
                            <span class="text-[18px] font-bold tracking-tight bg-gradient-to-r from-blue-600 to-cyan-500 bg-clip-text text-transparent">
                                ai
                            </span>
                        </div>
                    </div>
                </a>

                <!-- Desktop Nav Links -->
                <nav class="hidden items-center gap-8 lg:flex">
                    <a href="#problem-reality" class="nav-scroll-link text-[14px] font-bold text-slate-600 hover:text-blue-600 transition-colors">
                        The Reality
                    </a>
                    <a href="#features" class="nav-scroll-link text-[14px] font-bold text-slate-600 hover:text-blue-600 transition-colors">
                        Features
                    </a>
                    <a href="#portals" class="nav-scroll-link text-[14px] font-bold text-slate-600 hover:text-blue-600 transition-colors">
                        Portals
                    </a>
                    <a href="#ai-intelligence" class="nav-scroll-link text-[14px] font-bold text-slate-600 hover:text-blue-600 transition-colors">
                        Intelligence
                    </a>
                    <a href="#security" class="nav-scroll-link text-[14px] font-bold text-slate-600 hover:text-blue-600 transition-colors">
                        Security
                    </a>
                </nav>

                <!-- Single Action Button -->
                <div class="hidden items-center lg:flex">
                    <a href="{{ route('commuter.index') }}" class="btn-primary-ves !py-2.5 !px-6">
                        <span class="btn-shine"></span>
                        <span class="relative flex items-center gap-2">Launch Now</span>
                    </a>
                </div>

                <!-- Mobile Menu Toggle -->
                <button id="mobileMenuBtn" type="button" aria-label="Toggle Menu" class="flex h-10 w-10 items-center justify-center rounded-full text-slate-600 bg-white shadow-sm border border-slate-100 lg:hidden hover:bg-blue-50 hover:text-blue-600 transition-colors">
                    <i id="menuIconOpen" data-lucide="menu" class="w-5 h-5"></i>
                    <i id="menuIconClose" data-lucide="x" class="w-5 h-5 hidden"></i>
                </button>
            </div>

            <!-- Mobile Dropdown -->
            <div id="mobileMenuPanel" class="hidden overflow-hidden lg:hidden">
                <div class="border-t border-slate-200/50 px-6 py-5 bg-white/50 backdrop-blur-md rounded-b-[2rem]">
                    <div class="flex flex-col gap-4">
                        <a href="#problem-reality" class="nav-scroll-link mobile-nav-item text-[15px] font-bold text-slate-700">The Reality</a>
                        <a href="#features" class="nav-scroll-link mobile-nav-item text-[15px] font-bold text-slate-700">Features</a>
                        <a href="#portals" class="nav-scroll-link mobile-nav-item text-[15px] font-bold text-slate-700">Portals</a>
                        <a href="#ai-intelligence" class="nav-scroll-link mobile-nav-item text-[15px] font-bold text-slate-700">Intelligence</a>
                        <a href="#security" class="nav-scroll-link mobile-nav-item text-[15px] font-bold text-slate-700">Security</a>
                        <div class="mt-4 border-t border-slate-200/50 pt-5">
                            <a href="{{ route('commuter.index') }}" class="btn-primary-ves w-full">
                                <span class="btn-shine"></span>
                                <span class="relative flex items-center gap-2">Launch Now</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section (Single Primary Action Button Only) -->
    <section id="home" class="relative px-4 lg:px-8 pt-32 pb-24 overflow-hidden min-h-[95vh] flex items-center">
        <!-- AmbientBackground -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none -z-10 bg-[#F8FAFC]">
            <div class="absolute inset-0 bg-[url('https://grainy-gradients.vercel.app/noise.svg')] opacity-[0.03]"></div>
            <div class="absolute inset-0 ambient-grid"></div>
            <div class="animate-blob-1 absolute top-[-10%] left-[-10%] w-[50vw] h-[50vw] rounded-full bg-blue-400/20 blur-[100px]"></div>
            <div class="animate-blob-2 absolute top-[20%] right-[-10%] w-[40vw] h-[40vw] rounded-full bg-cyan-400/20 blur-[100px]"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-7xl w-full">
            <div class="grid lg:grid-cols-2 gap-12 lg:gap-8 items-center">

                <!-- Left Copy Column -->
                <div class="max-w-2xl text-center lg:text-left mx-auto lg:mx-0">
                    <div class="reveal-up is-visible inline-flex items-center gap-2 rounded-full border border-blue-200/60 bg-blue-50/80 backdrop-blur-sm px-4 py-1.5 mb-6 shadow-sm">
                        <i data-lucide="cpu" class="w-3.5 h-3.5 text-blue-600"></i>
                        <span class="text-[11px] font-semibold tracking-wider uppercase text-blue-700">
                            Zero Sensors • Zero IoT Hardware • 100% AI-Driven
                        </span>
                    </div>

                    <h1 class="reveal-up is-visible text-[40px] sm:text-[48px] lg:text-[54px] font-bold tracking-tight leading-[1.15] text-slate-900">
                        End Sri Lanka's bus overcrowding <br class="hidden sm:block"/>
                        <span class="bg-gradient-to-r from-blue-600 via-cyan-500 to-blue-500 bg-clip-text text-transparent">without a single sensor.</span>
                    </h1>

                    <p class="reveal-up is-visible mt-5 text-[16px] sm:text-[17px] leading-relaxed text-slate-500 font-normal max-w-lg mx-auto lg:mx-0">
                        Hardware-free transit intelligence for every SLTB and Private bus route. Detect left-behind passengers, balance stop queue debt, and solve everyday bus travel challenges in Sinhala, Tamil, and English.
                    </p>

                    <!-- Single Button Only -->
                    <div class="reveal-up is-visible mt-8 flex items-center justify-center lg:justify-start">
                        <a href="{{ route('commuter.index') }}" class="btn-primary-ves !py-3.5 !px-8 !text-[14.5px]">
                            <span class="btn-shine"></span>
                            <span class="relative flex items-center gap-2">
                                Launch Now
                            </span>
                        </a>
                    </div>

                    <!-- Trust Row -->
                    <div class="reveal-up is-visible mt-10 flex items-center justify-center lg:justify-start gap-5 border-t border-slate-200/60 pt-5">
                        <div class="flex -space-x-3">
                            <div class="w-9 h-9 rounded-full border-2 border-[#F8FAFC] bg-gradient-to-tr from-blue-600 to-cyan-500 text-white text-[11px] font-bold flex items-center justify-center shadow-sm">WP</div>
                            <div class="w-9 h-9 rounded-full border-2 border-[#F8FAFC] bg-gradient-to-tr from-cyan-600 to-blue-500 text-white text-[11px] font-bold flex items-center justify-center shadow-sm">CP</div>
                            <div class="w-9 h-9 rounded-full border-2 border-[#F8FAFC] bg-gradient-to-tr from-blue-500 to-sky-400 text-white text-[11px] font-bold flex items-center justify-center shadow-sm">SP</div>
                            <div class="w-9 h-9 rounded-full border-2 border-[#F8FAFC] bg-slate-800 text-white text-[11px] font-bold flex items-center justify-center shadow-sm">+6</div>
                        </div>
                        <div class="text-left">
                            <div class="flex items-center gap-1 text-amber-400">
                                <i data-lucide="sparkles" class="w-3 h-3 fill-current"></i>
                                <i data-lucide="sparkles" class="w-3 h-3 fill-current"></i>
                                <i data-lucide="sparkles" class="w-3 h-3 fill-current"></i>
                                <i data-lucide="sparkles" class="w-3 h-3 fill-current"></i>
                                <i data-lucide="sparkles" class="w-3 h-3 fill-current"></i>
                            </div>
                            <p class="text-[12px] font-medium text-slate-500 mt-1">All 9 Provinces • SLTB &amp; Private Bus Unified Network</p>
                        </div>
                    </div>
                </div>

                <!-- Right Visual Column with Two Floating Stat Badges -->
                <div class="relative hidden lg:flex justify-center items-center h-[550px]">
                    <div class="absolute inset-0 bg-blue-400/10 rounded-full blur-[80px] transform scale-75"></div>

                    <!-- Center Clean Transit Card Illustration -->
                    <div class="animate-hero-visual relative z-10 w-full max-w-[460px] rounded-[32px] bg-white/90 backdrop-blur-xl border border-slate-100 p-7 shadow-2xl">
                        <div class="flex items-center justify-between pb-5 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-blue-600 to-cyan-500 text-white font-bold text-sm flex items-center justify-center shadow-md shadow-blue-500/20">
                                    138
                                </div>
                                <div>
                                    <p class="text-[15px] font-bold text-slate-900">Pettah ↔ Homagama</p>
                                    <p class="text-[12px] text-slate-500">Zero-Hardware AI Capacity Engine</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-100 text-emerald-600 text-[11px] font-semibold">
                                LIVE
                            </span>
                        </div>

                        <div class="mt-5 space-y-3">
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pannipitiya Halt • Queue Debt</p>
                                    <p class="text-[14px] font-bold text-slate-800 mt-0.5">20 Left Behind → Reserve Bus Alert</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-600 text-[11px] font-bold">High Demand</span>
                            </div>

                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">WP-NC-8810 • Nugegoda</p>
                                    <p class="text-[14px] font-bold text-slate-800 mt-0.5">Seats Available • Arriving in 3 min</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-600 text-[11px] font-bold">Low Crowd</span>
                            </div>
                        </div>

                        <div class="mt-5 p-4 rounded-2xl bg-gradient-to-r from-blue-50/80 to-cyan-50/80 border border-blue-100/80">
                            <div class="flex items-center gap-1.5 text-[11px] font-bold text-blue-600 uppercase tracking-wider">
                                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                                <span>Ask Ves AI • සිංහල / தமிழ் / EN</span>
                            </div>
                            <p class="mt-1.5 text-[13px] text-slate-700 leading-relaxed font-medium">
                                "පන්නිපිටියේ මගීන් 20ක් ඉතුරු වී ඇත. Control Room වෙත අමතර 138 බස් රථයක් යෙදවීමට නිර්දේශ යොමු කරන ලදී."
                            </p>
                        </div>
                    </div>

                    <!-- Floating Card Top-Right -->
                    <div class="animate-float absolute -right-4 top-16 z-20 bg-white/90 backdrop-blur-xl p-3.5 rounded-2xl shadow-[0_20px_40px_-10px_rgba(0,0,0,0.1)] border border-slate-100 flex items-center gap-3 w-52">
                        <div class="w-10 h-10 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="wifi-off" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Infrastructure</p>
                            <p class="text-[14px] font-bold text-slate-800">0 IoT Sensors Needed</p>
                        </div>
                    </div>

                    <!-- Floating Card Bottom-Left -->
                    <div class="animate-float-reverse absolute -left-8 bottom-24 z-20 bg-white/90 backdrop-blur-xl p-3.5 rounded-2xl shadow-[0_20px_40px_-10px_rgba(0,0,0,0.1)] border border-slate-100 flex items-center gap-3 w-52">
                        <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center flex-shrink-0">
                            <i data-lucide="users" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Queue Debt Engine</p>
                            <p class="text-[14px] font-bold text-slate-800">Stop Backlog Relief</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- The Daily Reality Section (Real Sri Lankan Overcrowding Photo Evidence) -->
    <section id="problem-reality" style="scroll-margin-top: 100px;" class="relative px-4 lg:px-8 pt-28 pb-12 bg-white">
        <div class="mx-auto max-w-6xl">
            <div class="reveal-up max-w-2xl text-center mx-auto mb-14">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 border border-rose-100 text-[11px] font-semibold uppercase tracking-widest text-rose-600 mb-4">
                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> Why Ves AI Exists
                </span>
                <h2 class="text-[32px] sm:text-[40px] font-bold tracking-tight leading-[1.2] text-slate-900">
                    The daily struggle every Sri Lankan commuter faces.
                </h2>
                <p class="mt-4 text-[16px] leading-relaxed text-slate-500 font-normal max-w-xl mx-auto">
                    Over 19,600 SLTB and Private buses carry millions daily yet blind dispatching leaves passengers hanging on footboards, stranded at terminals, and risking their lives every rush hour.
                </p>
            </div>

            <!-- 4 Real-World Evidence Cards in Matching Rounded-[28px] Aesthetic -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Photo Card 1 -->
                <div class="reveal-up group relative overflow-hidden rounded-[28px] bg-slate-900 border border-slate-100 shadow-sm hover:shadow-xl transition-all duration-500 h-[340px]">
                    <img src="{{ asset('images/crowd-1.jpg') }}"
                         alt="SLTB Bus Severe Overcrowding"
                         class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-700 opacity-90">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/35 to-transparent"></div>
                    <div class="absolute top-4 left-4">
                        <span class="px-3 py-1 rounded-full bg-rose-500/90 backdrop-blur-md text-white text-[10.5px] font-bold uppercase tracking-wider">
                            Extreme Capacity Deficit
                        </span>
                    </div>
                    <div class="absolute bottom-5 left-5 right-5 text-white">
                        <h3 class="text-[17px] font-bold leading-snug">Unsafe Boarding Conditions</h3>
                        <p class="mt-1.5 text-[12.5px] text-slate-200 leading-relaxed">
                            When demand spikes without reserve dispatch, commuters risk dangerous overcrowding on long-distance and express corridors.
                        </p>
                    </div>
                </div>

                <!-- Photo Card 2 -->
                <div class="reveal-up group relative overflow-hidden rounded-[28px] bg-slate-900 border border-slate-100 shadow-sm hover:shadow-xl transition-all duration-500 h-[340px]">
                    <img src="{{ asset('images/crowd-2.jpg') }}"
                         alt="Passengers Hanging on Bus Footboard"
                         class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-700 opacity-90">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/35 to-transparent"></div>
                    <div class="absolute top-4 left-4">
                        <span class="px-3 py-1 rounded-full bg-amber-500/90 backdrop-blur-md text-white text-[10.5px] font-bold uppercase tracking-wider">
                            Footboard Hazard
                        </span>
                    </div>
                    <div class="absolute bottom-5 left-5 right-5 text-white">
                        <h3 class="text-[17px] font-bold leading-snug">Zero Visibility Before Boarding</h3>
                        <p class="mt-1.5 text-[12.5px] text-slate-200 leading-relaxed">
                            Passengers don't know if a less crowded bus is 3 minutes behind, forcing them onto packed footboards.
                        </p>
                    </div>
                </div>

                <!-- Photo Card 3 -->
                <div class="reveal-up group relative overflow-hidden rounded-[28px] bg-slate-900 border border-slate-100 shadow-sm hover:shadow-xl transition-all duration-500 h-[340px]">
                    <img src="{{ asset('images/crowd-3.avif') }}"
                         alt="Crowded Bus Stand Terminal Queue"
                         class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-700 opacity-90">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/35 to-transparent"></div>
                    <div class="absolute top-4 left-4">
                        <span class="px-3 py-1 rounded-full bg-blue-600/90 backdrop-blur-md text-white text-[10.5px] font-bold uppercase tracking-wider">
                            Invisible Queue Debt
                        </span>
                    </div>
                    <div class="absolute bottom-5 left-5 right-5 text-white">
                        <h3 class="text-[17px] font-bold leading-snug">Stranded Terminal Queues</h3>
                        <p class="mt-1.5 text-[12.5px] text-slate-200 leading-relaxed">
                            Traditional GPS only sees moving buses—never the 50+ commuters left behind waiting at the halt.
                        </p>
                    </div>
                </div>

                <!-- Photo Card 4 -->
                <div class="reveal-up group relative overflow-hidden rounded-[28px] bg-slate-900 border border-slate-100 shadow-sm hover:shadow-xl transition-all duration-500 h-[340px]">
                    <img src="{{ asset('images/crowd-4.webp') }}"
                         alt="Overloaded Regional Bus Route"
                         class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-700 opacity-90">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/35 to-transparent"></div>
                    <div class="absolute top-4 left-4">
                        <span class="px-3 py-1 rounded-full bg-cyan-600/90 backdrop-blur-md text-white text-[10.5px] font-bold uppercase tracking-wider">
                            Unbalanced Headways
                        </span>
                    </div>
                    <div class="absolute bottom-5 left-5 right-5 text-white">
                        <h3 class="text-[17px] font-bold leading-snug">SLTB &amp; Private Disconnect</h3>
                        <p class="mt-1.5 text-[12.5px] text-slate-200 leading-relaxed">
                            Uncoordinated schedules cause bus bunching on some routes while regional commuters are left without capacity.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section (Solving Overcrowding & All Sri Lankan Bus Problems Without Sensors) -->
    <section id="features" style="scroll-margin-top: 100px;" class="relative px-4 lg:px-8 pt-20 pb-8 bg-white">
        <div class="mx-auto max-w-6xl">
            <div class="reveal-up max-w-2xl text-center mx-auto mb-14">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-[11px] font-semibold uppercase tracking-widest text-blue-600 mb-4">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i> The Hardware-Free Solution
                </span>
                <h2 class="text-[32px] sm:text-[40px] font-bold tracking-tight leading-[1.2] text-slate-900">
                    Solving overcrowding &amp; daily bus chaos with zero hardware.
                </h2>
                <p class="mt-4 text-[16px] leading-relaxed text-slate-500 font-normal max-w-xl mx-auto">
                    Ves AI replaces expensive hardware sensors with citizen voice intelligence, mathematical Queue Debt modeling, and AI-guided fleet redistribution.
                </p>
            </div>

            <!-- 4-Card Bento Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Card 1 (md:col-span-2) -->
                <div class="reveal-up md:col-span-2 group relative overflow-hidden p-8 sm:p-10 rounded-[28px] bg-slate-50 border border-slate-100 hover:shadow-xl hover:shadow-blue-500/5 transition-all duration-500">
                    <div class="absolute top-0 right-0 w-64 h-64 bg-gradient-to-bl from-blue-100 to-transparent rounded-full opacity-40 blur-3xl group-hover:scale-150 transition-transform duration-700"></div>
                    <div class="relative z-10 flex flex-col sm:flex-row md:flex-col lg:flex-row items-start lg:items-center gap-6">
                        <div class="min-w-0 flex-1">
                            <span class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-sm border border-slate-200 text-blue-600 group-hover:scale-110 transition-transform duration-500 relative z-10">
                                <i data-lucide="users" class="w-[22px] h-[22px]"></i>
                            </span>
                            <h3 class="text-[20px] font-bold text-slate-900 relative z-10">Left-Behind &amp; Queue Debt Engine</h3>
                            <p class="mt-3 text-[15px] leading-relaxed text-slate-500 font-normal relative z-10 max-w-md">
                                When a full bus passes a halt, commuters report it in one tap or Sinhala voice. Our Queue Debt engine tracks unserved passenger backlog at every stop so reserve buses are dispatched immediately.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Card 2 (Gradient Blue-to-Cyan) -->
                <div class="reveal-up group relative overflow-hidden p-8 rounded-[28px] bg-gradient-to-br from-blue-600 to-cyan-500 text-white hover:shadow-xl hover:shadow-blue-500/20 transition-all duration-500">
                    <span class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white/20 backdrop-blur-md text-white group-hover:scale-110 group-hover:rotate-6 transition-transform duration-500">
                        <i data-lucide="cpu" class="w-[22px] h-[22px]"></i>
                    </span>
                    <h3 class="text-[20px] font-bold">100% Hardware-Free</h3>
                    <p class="mt-3 text-[14.5px] leading-relaxed text-blue-50 font-normal">
                        No expensive GPS boxes, door counters, or IoT maintenance across 19,600+ SLTB and Private buses. Scales island-wide from Day 1.
                    </p>
                </div>

                <!-- Card 3 -->
                <div class="reveal-up group relative overflow-hidden p-8 rounded-[28px] bg-slate-50 border border-slate-100 hover:shadow-xl hover:shadow-blue-500/5 transition-all duration-500">
                    <span class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-sm border border-slate-200 text-cyan-600 group-hover:scale-110 transition-transform duration-500">
                        <i data-lucide="scale" class="w-[22px] h-[22px]"></i>
                    </span>
                    <h3 class="text-[18px] font-bold text-slate-900">Anti-Bus Bunching</h3>
                    <p class="mt-3 text-[14.5px] leading-relaxed text-slate-500 font-normal">
                        Detects when buses convoy together and optimizes departure intervals to eliminate long waits and sudden overcrowding.
                    </p>
                </div>

                <!-- Card 4 (md:col-span-2) -->
                <div class="reveal-up md:col-span-2 group relative overflow-hidden p-8 sm:p-10 rounded-[28px] bg-slate-50 border border-slate-100 hover:shadow-xl hover:shadow-cyan-500/5 transition-all duration-500">
                    <div class="absolute bottom-0 left-0 w-64 h-64 bg-gradient-to-tr from-cyan-100 to-transparent rounded-full opacity-40 blur-3xl group-hover:scale-150 transition-transform duration-700"></div>
                    <span class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-sm border border-slate-200 text-blue-600 group-hover:scale-110 transition-transform duration-500 relative z-10">
                        <i data-lucide="map-pin" class="w-[22px] h-[22px]"></i>
                    </span>
                    <h3 class="text-[20px] font-bold text-slate-900 relative z-10">Complete Commuter Problem Solver</h3>
                    <p class="mt-3 text-[15px] leading-relaxed text-slate-500 font-normal relative z-10 max-w-md">
                        Solves unknown bus routes, fare confusion, skipped halts, and last-mile walking with automatic Nearest Halt Finder, OSRM 3D navigation, and live crowd alerts.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Ecosystem Portals Section (General Public View + SLTB/NTC Portal + Timekeeper / Bus Crew Portal) -->
    <section id="portals" style="scroll-margin-top: 100px;" class="px-4 lg:px-8 py-16 bg-white">
        <div class="mx-auto max-w-6xl">
            <div class="reveal-up max-w-2xl text-center mx-auto mb-14">
                <span class="font-sans text-[20px] sm:text-[22px] font-bold tracking-tight bg-gradient-to-r from-blue-600 to-cyan-500 bg-clip-text text-transparent">
                    Unified Transit Ecosystem
                </span>
                <h2 class="mt-3 text-[32px] sm:text-[40px] font-bold tracking-tight leading-[1.2] text-slate-900">
                    One General Public View &amp; Two Dedicated Operational Portals.
                </h2>
                <p class="mt-4 text-[16px] leading-relaxed text-slate-500 font-normal">
                    Connecting everyday passengers directly with transport authorities and bus stand dispatchers to close the demand-supply gap in real time.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- 1. General Public Commuter View (Matched to Anti-Bus Bunching Card UI/UX) -->
                <div class="reveal-up group relative overflow-hidden p-8 rounded-[28px] bg-slate-50 border border-slate-100 hover:shadow-xl hover:shadow-blue-500/5 transition-all duration-500 flex flex-col justify-between">
                    <div>
                        <span class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-sm border border-slate-200 text-blue-600 group-hover:scale-110 transition-transform duration-500">
                            <i data-lucide="smartphone" class="w-[22px] h-[22px]"></i>
                        </span>
                        <h3 class="text-[18px] font-bold text-slate-900">Citizen Commuter &amp; Voice Spotter</h3>
                        <p class="mt-3 text-[14.5px] leading-relaxed text-slate-500 font-normal">
                            Open to every citizen without login barriers. Report overcrowding, full buses, or route issues in Sinhala, Tamil, or English via voice or camera, find your nearest halt, and check live bus seat availability.
                        </p>
                    </div>
                    <div class="mt-5">
                        <a href="{{ route('commuter.index') }}" class="inline-flex items-center gap-1.5 text-[13.5px] font-bold text-blue-600 hover:text-blue-700 transition-colors">
                            Open Public Map &amp; Report Issue <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                    </div>
                </div>

                <!-- 2. SLTB / NTC Portal (Matched to Anti-Bus Bunching Card UI/UX) -->
                <div class="reveal-up group relative overflow-hidden p-8 rounded-[28px] bg-slate-50 border border-slate-100 hover:shadow-xl hover:shadow-blue-500/5 transition-all duration-500 flex flex-col justify-between">
                    <div>
                        <span class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-sm border border-slate-200 text-blue-600 group-hover:scale-110 transition-transform duration-500">
                            <i data-lucide="layout-dashboard" class="w-[22px] h-[22px]"></i>
                        </span>
                        <h3 class="text-[18px] font-bold text-slate-900">SLTB / NTC Control Room Portal</h3>
                        <p class="mt-3 text-[14.5px] leading-relaxed text-slate-500 font-normal">
                            National command dashboard visualizing real-time route capacity gaps, passenger queue heatmaps, and AI dispatch simulations to deploy reserve buses before bottlenecks escalate.
                        </p>
                    </div>
                    <div class="mt-5">
                        <a href="{{ route('control-room.login') }}" class="inline-flex items-center gap-1.5 text-[13.5px] font-bold text-slate-800 hover:text-blue-600 transition-colors">
                            Access SLTB / NTC Portal <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                    </div>
                </div>

                <!-- 3. Timekeeper / Bus Crew Portal (Matched to Anti-Bus Bunching Card UI/UX) -->
                <div class="reveal-up group relative overflow-hidden p-8 rounded-[28px] bg-slate-50 border border-slate-100 hover:shadow-xl hover:shadow-blue-500/5 transition-all duration-500 flex flex-col justify-between">
                    <div>
                        <span class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-white shadow-sm border border-slate-200 text-cyan-600 group-hover:scale-110 transition-transform duration-500">
                            <i data-lucide="clipboard-check" class="w-[22px] h-[22px]"></i>
                        </span>
                        <h3 class="text-[18px] font-bold text-slate-900">Timekeeper / Bus Crew Portal</h3>
                        <p class="mt-3 text-[14.5px] leading-relaxed text-slate-500 font-normal">
                            Terminal &amp; stand departure portal enabling timekeepers and bus crews to coordinate headways, verify live departures, prevent bus bunching, and respond to downstream stop demand.
                        </p>
                    </div>
                    <div class="mt-5">
                        <a href="{{ route('stand-portal.index') }}" class="inline-flex items-center gap-1.5 text-[13.5px] font-bold text-slate-800 hover:text-blue-600 transition-colors">
                            Access Timekeeper / Crew Portal <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Intelligence Section -->
    <section id="ai-intelligence" style="scroll-margin-top: 100px;" class="px-4 lg:px-8 py-12 bg-white">
        <div class="mx-auto max-w-6xl grid lg:grid-cols-2 gap-12 lg:gap-20 items-center">
            <div class="reveal-up">
                <span class="font-sans text-[20px] sm:text-[22px] font-bold tracking-tight bg-gradient-to-r from-blue-600 to-cyan-500 bg-clip-text text-transparent">Intelligence</span>
                <h2 class="mt-4 text-[32px] sm:text-[40px] font-bold tracking-tight leading-[1.2] text-slate-900">
                    Multimodal Gemini AI &amp; Predictive Crowd Forecasting.
                </h2>
                <p class="mt-6 text-[16px] leading-relaxed text-slate-500">
                    Powered by Google ADK multi-agent orchestration, Ves AI understands natural Sinhala, Singlish, Tamil, and English voice reports, reads bus route boards via camera, and filters duplicate reports through our Trust &amp; Verification Engine.
                </p>
                <p class="mt-4 text-[16px] leading-relaxed text-slate-500">
                    Predictive demand models anticipate rush-hour surges, school dismissal peaks, and rainy-day backlogs—giving transport officers actionable before-vs-after dispatch simulations.
                </p>
            </div>

            <div class="reveal-up flex items-center justify-center">
                <div class="w-full max-w-[400px] rounded-[28px] bg-slate-50 border border-slate-100 p-7 shadow-sm space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-blue-600 to-cyan-500 text-white flex items-center justify-center">
                            <i data-lucide="sparkles" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-[14px] font-bold text-slate-900">Ask AI Commute Advisor</p>
                            <p class="text-[12px] text-slate-500">Google ADK • Voice, Vision &amp; Queue Reasoning</p>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-white border border-slate-200/70 text-[13px] text-slate-600">
                        "මහරගමට යන 138 බස් එකක් දැන් ගියා. ඒක පිරිලා. අපි 8 දෙනෙක් තාම මෙතන ඉන්නවා."
                    </div>

                    <div class="p-3.5 rounded-2xl bg-gradient-to-r from-blue-600 to-cyan-500 text-white text-[13px] leading-relaxed">
                        වාර්තාව තහවුරු විය (Route 138 • High Confidence). මීටර් 350ක් පිටුපසින් එන ඊළඟ බස් රථයේ ඉඩ ඇත, නැතහොත් විකල්ප 122 මාර්ගය භාවිත කළ හැක.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Security Section -->
    <section id="security" style="scroll-margin-top: 100px;" class="px-4 lg:px-8 pt-8 pb-12 bg-white">
        <div class="reveal-up mx-auto max-w-6xl">
            <span class="font-sans text-[20px] sm:text-[22px] font-bold tracking-tight bg-gradient-to-r from-blue-600 to-cyan-500 bg-clip-text text-transparent">Responsible AI &amp; Privacy</span>
            <h2 class="mt-4 max-w-2xl text-[32px] sm:text-[40px] font-bold tracking-tight leading-[1.2] text-slate-900">
                Privacy by design, verified confidence on every signal.
            </h2>
            <p class="mt-6 max-w-3xl text-[16px] leading-relaxed text-slate-500">
                Ves AI protects citizen privacy directly in the browser before any image is transmitted, while isolating public commuter tools from authenticated SLTB/NTC and Timekeeper portals.
            </p>
            <div class="mt-10 grid sm:grid-cols-2 gap-8 sm:gap-12">
                <div>
                    <i data-lucide="shield-check" class="w-[26px] h-[26px] text-blue-600"></i>
                    <h3 class="mt-4 text-[18px] font-bold text-slate-900">Client-Side Ves Privacy Shield</h3>
                    <p class="mt-3 text-[15px] leading-relaxed text-slate-500">
                        Passenger faces and vehicle license plates are automatically blurred on-device prior to upload, ensuring zero raw PII ever reaches cloud servers.
                    </p>
                </div>
                <div>
                    <i data-lucide="check-circle-2" class="w-[26px] h-[26px] text-cyan-600"></i>
                    <h3 class="mt-4 text-[18px] font-bold text-slate-900">Multi-Source Trust &amp; Verification</h3>
                    <p class="mt-3 text-[15px] leading-relaxed text-slate-500">
                        Duplicate reports within the same stop window are grouped and scored (Low / Medium / High confidence) alongside timekeeper confirmations to prevent false alerts.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- FinalCTA Section (Single Primary Button) -->
    <section class="px-4 lg:px-8 py-32 bg-[#F8FAFC]">
        <div class="reveal-up mx-auto max-w-5xl">
            <div class="rounded-[40px] bg-slate-900 px-6 py-20 sm:px-16 text-center shadow-2xl relative overflow-hidden">
                <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-blue-500 rounded-full blur-[150px] -translate-y-1/2 translate-x-1/2 opacity-30"></div>
                <div class="absolute bottom-0 left-0 w-[500px] h-[500px] bg-cyan-400 rounded-full blur-[150px] translate-y-1/2 -translate-x-1/2 opacity-20"></div>

                <div class="relative z-10 mx-auto inline-flex items-center gap-2 rounded-full bg-white/10 backdrop-blur-md border border-white/20 px-4 py-1.5 mb-8">
                    <i data-lucide="navigation" class="w-3.5 h-3.5 text-cyan-300"></i>
                    <span class="text-[11px] font-semibold tracking-widest uppercase text-white">Hardware-Free National Transit</span>
                </div>

                <h2 class="relative z-10 text-[32px] sm:text-[44px] font-bold tracking-tight text-white leading-[1.15]">
                    Ready to transform <br class="hidden sm:block"/> Sri Lankan bus travel?
                </h2>
                <p class="relative z-10 mx-auto mt-6 max-w-md text-[16px] leading-relaxed text-slate-300 font-normal">
                    Experience zero-sensor crowd intelligence, voice reporting, and real-time capacity balancing across Sri Lanka.
                </p>
                <div class="relative z-10 mt-10 flex justify-center">
                    <a href="{{ route('commuter.index') }}" class="inline-flex items-center gap-2 bg-white text-slate-900 hover:bg-cyan-50 font-semibold py-3.5 px-9 rounded-full shadow-lg hover:scale-105 transition-all duration-300 text-[14.5px]">
                        Launch Now
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Exact Matching Footer -->
    <footer
        class="px-6 sm:px-10 lg:px-14 pt-12 lg:pt-16 pb-10 lg:pb-14"
        style="font-family: Arial, Helvetica, sans-serif; background: linear-gradient(110deg, #f3f8ff 0%, #f0fbff 30%, #ffffff 57%, #faf3ff 100%);"
    >
        <div class="mx-auto max-w-7xl">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-14 items-start">
                <!-- Col 1: Brand & Description -->
                <div>
                    <div class="flex items-center gap-2.5">
                        <img src="{{ asset('images/Glossy Blue Paper Plane Orbit Logo.png') }}"
                             alt="Ves AI Logo"
                             class="h-10 w-auto max-w-[44px] object-contain flex-shrink-0"
                             onerror="this.style.display='none'; document.getElementById('footerFallbackMark').classList.remove('hidden');">
                        <div id="footerFallbackMark" class="hidden w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-cyan-400 flex items-center justify-center shadow-lg shadow-blue-500/30">
                            <i data-lucide="navigation" class="w-[18px] h-[18px] text-white"></i>
                        </div>
                        <div class="whitespace-nowrap text-[24px] font-bold tracking-tight leading-none">
                            <span class="text-slate-900">Ves </span>
                            <span class="bg-gradient-to-r from-blue-600 to-cyan-500 bg-clip-text text-transparent">ai</span>
                        </div>
                    </div>
                    <p class="mt-4 max-w-[235px] text-[14px] leading-[22px] text-slate-600 font-normal">
                        Hardware-free Sri Lankan bus intelligence solving overcrowding, queue debt, and commuter uncertainty.
                    </p>
                </div>

                <!-- Col 2: Platform -->
                <div class="lg:pt-1">
                    <p class="text-[16px] font-bold text-slate-800 mb-2">Platform</p>
                    <ul class="space-y-2">
                        <li><a href="#problem-reality" class="nav-scroll-link text-[14px] leading-5 font-normal text-slate-600 hover:text-blue-600 transition-colors">The Reality</a></li>
                        <li><a href="#features" class="nav-scroll-link text-[14px] leading-5 font-normal text-slate-600 hover:text-blue-600 transition-colors">Features</a></li>
                        <li><a href="#portals" class="nav-scroll-link text-[14px] leading-5 font-normal text-slate-600 hover:text-blue-600 transition-colors">Portals</a></li>
                        <li><a href="#ai-intelligence" class="nav-scroll-link text-[14px] leading-5 font-normal text-slate-600 hover:text-blue-600 transition-colors">Intelligence</a></li>
                    </ul>
                </div>

                <!-- Col 3: Ecosystem -->
                <div class="lg:pt-1">
                    <p class="text-[16px] font-bold text-slate-800 mb-2">Portals</p>
                    <ul class="space-y-2">
                        <li><a href="{{ route('commuter.index') }}" class="text-[14px] leading-5 font-normal text-slate-600 hover:text-blue-600 transition-colors">General Public View</a></li>
                        <li><a href="{{ route('control-room.login') }}" class="text-[14px] leading-5 font-normal text-slate-600 hover:text-blue-600 transition-colors">SLTB / NTC Portal</a></li>
                        <li><a href="{{ route('stand-portal.index') }}" class="text-[14px] leading-5 font-normal text-slate-600 hover:text-blue-600 transition-colors">Timekeeper / Bus Crew</a></li>
                    </ul>
                </div>

                <!-- Col 4: Security -->
                <div class="lg:pt-1">
                    <p class="text-[16px] font-bold text-slate-800 mb-2">Security</p>
                    <div class="flex items-center gap-2 text-[14px] leading-5 font-normal text-slate-600">
                        <i data-lucide="shield-check" class="w-[18px] h-[18px] flex-shrink-0 text-blue-600"></i>
                        <span>On-Device Privacy Shield</span>
                    </div>
                </div>
            </div>

            <!-- Copyright -->
            <div class="mt-12 lg:mt-14 text-center">
                <span class="text-[14px] leading-5 text-slate-400 font-semibold">© 2026 Ves AI. All rights reserved.</span>
            </div>
        </div>
    </footer>

    <script>
        // Render Lucide icons cleanly
        if (window.lucide) {
            lucide.createIcons();
        }

        // Smooth scroll matching scrollToSection behavior
        document.querySelectorAll('.nav-scroll-link').forEach((anchor) => {
            anchor.addEventListener('click', (event) => {
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                const href = anchor.getAttribute('href');
                if (!href || !href.startsWith('#')) return;
                const section = document.getElementById(href.slice(1));
                if (!section) return;
                event.preventDefault();
                section.scrollIntoView({
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                    block: 'start'
                });
            });
        });

        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenuPanel = document.getElementById('mobileMenuPanel');
        const menuIconOpen = document.getElementById('menuIconOpen');
        const menuIconClose = document.getElementById('menuIconClose');

        if (mobileMenuBtn && mobileMenuPanel) {
            mobileMenuBtn.addEventListener('click', () => {
                const isHidden = mobileMenuPanel.classList.contains('hidden');
                mobileMenuPanel.classList.toggle('hidden', !isHidden);
                menuIconOpen.classList.toggle('hidden', isHidden);
                menuIconClose.classList.toggle('hidden', !isHidden);
            });

            document.querySelectorAll('.mobile-nav-item').forEach((item) => {
                item.addEventListener('click', () => {
                    mobileMenuPanel.classList.add('hidden');
                    menuIconOpen.classList.remove('hidden');
                    menuIconClose.classList.add('hidden');
                });
            });
        }

        // IntersectionObserver for Framer Motion fadeUp parity
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

        document.querySelectorAll('.reveal-up').forEach((el) => revealObserver.observe(el));
    </script>
</body>
</html>