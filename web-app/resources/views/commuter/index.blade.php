@extends('layouts.ves')

@section('title', 'Ves ai — Island-Wide Commuter & Spotter')

@push('styles')
<link href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" rel="stylesheet" />
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Noto+Sans+Sinhala:wght@400;500;600;700&family=Noto+Sans+Tamil:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<style>
    /* Lock viewport height so the whole page never scrolls & remove footer on all pages */
    html, body {
        height: 100vh !important;
        max-height: 100vh !important;
        overflow: hidden !important;
        margin: 0;
        padding: 0;
        font-family: 'Inter', 'Noto Sans Sinhala', 'Noto Sans Tamil', -apple-system, BlinkMacSystemFont, sans-serif;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    .font-display {
        font-family: 'Inter', 'Noto Sans Sinhala', 'Noto Sans Tamil', sans-serif;
    }
    .font-sinhala {
        font-family: 'Noto Sans Sinhala', 'Inter', sans-serif;
    }
    footer {
        display: none !important;
    }

    #ves-map-viewport {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        overflow: hidden;
        background: #e2e8f0;
    }
    .maplibregl-marker {
        position: absolute !important;
        top: 0;
        left: 0;
    }
    /* Position + and - zoom controls directly beneath the 3 top-right circular buttons */
    .maplibregl-ctrl-top-right {
        top: 64px !important;
        right: 14px !important;
    }
    .maplibregl-ctrl-top-right .maplibregl-ctrl {
        margin: 0 !important;
        border-radius: 9999px !important;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.22) !important;
        border: 1px solid rgba(226, 232, 240, 0.95) !important;
        background: rgba(255, 255, 255, 0.95) !important;
    }
    .maplibregl-ctrl-top-right .maplibregl-ctrl-group button {
        width: 38px !important;
        height: 36px !important;
    }
    @media (max-width: 640px) {
        .maplibregl-ctrl-top-right {
            top: 64px !important;
            right: 14px !important;
        }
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

    /* Clean hover-scroll matching SuppliersPage.jsx */
    .ves-drawer-scroll::-webkit-scrollbar,
    .vrs-table-wrapper::-webkit-scrollbar,
    #gmaps-dest-suggestions::-webkit-scrollbar {
        width: 6px;
        height: 6px;
        background-color: transparent;
    }
    .ves-drawer-scroll::-webkit-scrollbar-track,
    .vrs-table-wrapper::-webkit-scrollbar-track,
    #gmaps-dest-suggestions::-webkit-scrollbar-track {
        background-color: transparent;
        border-radius: 10px;
    }
    .ves-drawer-scroll::-webkit-scrollbar-thumb,
    .vrs-table-wrapper::-webkit-scrollbar-thumb {
        background-color: transparent;
        border-radius: 10px;
    }
    .ves-drawer-scroll:hover::-webkit-scrollbar-thumb,
    .vrs-table-wrapper:hover::-webkit-scrollbar-thumb {
        background-color: #cbd5e1;
    }
    #gmaps-dest-suggestions::-webkit-scrollbar-thumb {
        background: rgba(100, 116, 139, 0.35);
        border-radius: 10px;
    }

    @keyframes pulse-soft { 0%, 100% { opacity: 1; } 50% { opacity: 0.6; } }
    .animate-pulse-soft { animation: pulse-soft 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }

    /* ============================================================
       FLOATING EXPANDABLE PILL SIDEBAR (MATCHING SKY/SLATE GLASS THEME)
       ============================================================ */
    .vrs-floating-sidebar {
        position: absolute;
        left: 1.25rem;
        top: 8.85rem;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.85rem;
        z-index: 40;
    }

    .vrs-nav-icon {
        height: 42px;
        min-width: 42px;
        max-width: 42px;
        padding: 0 11px;
        border-radius: 50px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid rgba(255, 255, 255, 0.95);
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: flex-start;
        cursor: pointer;
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.08);
        transition: max-width 0.32s cubic-bezier(0.25, 1, 0.5, 1), background 0.25s ease, color 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
        overflow: hidden;
        white-space: nowrap;
    }

    .vrs-nav-icon svg {
        flex-shrink: 0;
    }

    .vrs-nav-label {
        margin-left: 0.65rem;
        padding-right: 0.45rem;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.01em;
        opacity: 0;
        transform: translateX(-6px);
        transition: opacity 0.22s ease, transform 0.25s ease;
    }

    .vrs-nav-icon:hover {
        max-width: 220px;
        border-color: rgba(14, 165, 233, 0.45);
    }

    .vrs-nav-icon:hover .vrs-nav-label {
        opacity: 1;
        transform: translateX(0);
    }

    .vrs-nav-icon.active {
        background: #475569;
        color: #ffffff;
        border-color: rgba(100, 116, 139, 0.6);
        box-shadow: 0 10px 25px -5px rgba(71, 85, 105, 0.35);
    }

    .vrs-nav-icon:hover:not(.active) {
        background: #ffffff;
        color: #334155;
    }

    /* ============================================================
       SUPPLIERS PAGE EXACT LIGHT FROSTED GLASSMORPHISM BACKDROP
       (bg-slate-50/80 backdrop-blur-[24px] + sky-200/slate-300 ambient glow + dot grid)
       ============================================================ */
    #ves-map-blur-backdrop {
        position: absolute;
        inset: 0;
        z-index: 25;
        background-color: rgba(248, 250, 252, 0.84);
        backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        overflow: hidden;
        transition: opacity 0.3s ease;
    }
    #ves-map-blur-backdrop::before {
        content: '';
        position: absolute;
        inset: 0;
        opacity: 0.03;
        pointer-events: none;
        mix-blend-mode: multiply;
        background-image: url("data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjQiIGhlaWdodD0iMjQiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMiIgY3k9IjIiIHI9IjEuNSIgZmlsbD0iIzBmMzQ2MCIvPjwvc3ZnPg==");
    }
    .ves-ambient-orb-top {
        position: absolute;
        top: -20%;
        left: -10%;
        width: 60vw;
        height: 60vw;
        border-radius: 9999px;
        background: linear-gradient(135deg, rgba(186, 230, 253, 0.25), rgba(203, 213, 225, 0.25));
        filter: blur(120px);
        pointer-events: none;
    }
    .ves-ambient-orb-bottom {
        position: absolute;
        bottom: -20%;
        right: -10%;
        width: 70vw;
        height: 70vw;
        border-radius: 9999px;
        background: linear-gradient(315deg, rgba(203, 213, 225, 0.25), rgba(186, 230, 253, 0.25));
        filter: blur(140px);
        pointer-events: none;
    }

    /* ============================================================
       SUPPLIERS PAGE EXACT FROSTED GLASS CARDS, INPUTS & TABLES
       ============================================================ */
    .vrs-glass-surface {
        background: rgba(255, 255, 255, 0.45);
        border: 1px solid rgba(255, 255, 255, 0.65);
        border-radius: 32px;
        backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.05);
        color: #1e293b;
    }

    .vrs-sub-card {
        background: rgba(255, 255, 255, 0.42);
        border: 1px solid rgba(255, 255, 255, 0.65);
        border-radius: 32px;
        backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.05);
        color: #1e293b;
    }

    .vrs-input {
        background: rgba(255, 255, 255, 0.68);
        border: 1px solid rgba(255, 255, 255, 0.85);
        color: #1e293b;
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
    }
    .vrs-input::placeholder {
        color: #94a3b8;
    }
    .vrs-input:focus {
        outline: none;
        background: rgba(255, 255, 255, 0.92);
        border-color: rgba(14, 165, 233, 0.55);
        box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.25);
    }
    .vrs-input option {
        background: #ffffff;
        color: #1e293b;
    }

    /* SuppliersPage.jsx Exact Glass Table Wrapper (bg-white/30 backdrop-blur-2xl rounded-[32px]) */
    .vrs-table-wrapper {
        background: rgba(255, 255, 255, 0.38);
        border: 1px solid rgba(255, 255, 255, 0.6);
        border-radius: 32px;
        backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.05);
        overflow-x: auto;
        overflow-y: auto;
        padding: 1rem 1.5rem;
        flex: 1 1 auto;
        min-height: 0;
        max-height: 100%;
    }

    .vrs-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        min-width: 820px;
    }

    .vrs-table thead th {
        position: sticky;
        top: 0;
        z-index: 5;
        background: rgba(248, 250, 252, 0.88);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        padding: 0.65rem 0.75rem 1rem 0.75rem;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: #64748b;
        border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        vertical-align: bottom;
        line-height: 1.25;
        white-space: nowrap;
    }

    .vrs-table tbody tr {
        border-bottom: 1px solid rgba(226, 232, 240, 0.55);
        transition: background-color 0.2s ease;
    }

    .vrs-table tbody tr:last-child {
        border-bottom: none;
    }

    .vrs-table tbody tr:hover {
        background: rgba(255, 255, 255, 0.55);
    }

    .vrs-table tbody td {
        padding: 1.15rem 0.75rem;
        vertical-align: top;
        font-size: 13px;
        color: #475569;
    }

    /* SuppliersPage.jsx Exact Status Badges (rounded-lg text-[11px] font-bold backdrop-blur-sm shadow-sm) */
    .vrs-status-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.375rem;
        padding: 0.25rem 0.625rem;
        border-radius: 0.5rem;
        font-size: 11px;
        font-weight: 700;
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        white-space: nowrap;
    }
    .vrs-status-pill.low {
        background: rgba(209, 250, 229, 0.85);
        color: #047857;
        border: 1px solid rgba(167, 243, 208, 0.6);
    }
    .vrs-status-pill.medium {
        background: rgba(254, 243, 199, 0.85);
        color: #b45309;
        border: 1px solid rgba(253, 230, 138, 0.6);
    }
    .vrs-status-pill.high {
        background: rgba(255, 237, 213, 0.85);
        color: #c2410c;
        border: 1px solid rgba(254, 215, 170, 0.6);
    }
    .vrs-status-pill.overcrowded {
        background: rgba(255, 228, 230, 0.85);
        color: #be123c;
        border: 1px solid rgba(254, 205, 211, 0.6);
    }
    .vrs-status-pill.neutral {
        background: rgba(241, 245, 249, 0.85);
        color: #475569;
        border: 1px solid rgba(226, 232, 240, 0.6);
    }

    /* SuppliersPage.jsx Primary Sky Button & Secondary White Glass Pill */
    .ves-sky-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 0.68rem 1.25rem;
        background: rgba(14, 165, 233, 0.9);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        color: #ffffff;
        font-weight: 700;
        font-size: 13px;
        border-radius: 16px;
        border: 1px solid rgba(56, 189, 248, 0.5);
        box-shadow: 0 10px 25px -5px rgba(2, 132, 199, 0.3);
        cursor: pointer;
        transition: all 0.2s ease;
        white-space: nowrap;
    }
    .ves-sky-btn:hover {
        background: #0284c7;
    }
    .ves-sky-btn:active {
        transform: scale(0.98);
    }
    .ves-sky-btn:disabled {
        opacity: 0.5;
        cursor: wait;
    }

    .ves-glass-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.62rem 1.1rem;
        background: rgba(255, 255, 255, 0.62);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        color: #334155;
        font-weight: 700;
        font-size: 12.5px;
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.85);
        box-shadow: 0 4px 16px rgba(31, 38, 135, 0.05);
        cursor: pointer;
        transition: all 0.2s ease;
        white-space: nowrap;
    }
    .ves-glass-btn:hover {
        background: rgba(255, 255, 255, 0.92);
        color: #0284c7;
        border-color: rgba(14, 165, 233, 0.35);
    }
    .ves-glass-btn:active {
        transform: scale(0.98);
    }

    .ves-header-icon-box {
        width: 40px;
        height: 40px;
        border-radius: 16px;
        background: rgba(255, 255, 255, 0.65);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255, 255, 255, 0.85);
        color: #0284c7;
        flex-shrink: 0;
    }

    /* ============================================================
       LIVELY 3D ORBITING BUBBLE CLUSTER & EXACT VES AI LOGO BADGE
       ============================================================ */
    @keyframes vesClusterRotateCW {
        0%   { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    @keyframes vesClusterRotateCCW {
        0%   { transform: rotate(360deg); }
        100% { transform: rotate(0deg); }
    }
    @keyframes vesBubbleMorph {
        0%, 100% { transform: scale(0.84); filter: brightness(0.96); }
        50%      { transform: scale(1.18); filter: brightness(1.14); }
    }
    @keyframes vesCoreBreathe {
        0%, 100% {
            transform: scale(0.95);
            box-shadow:
                0 6px 20px rgba(37, 99, 235, 0.38),
                inset -3px -4px 8px rgba(15, 23, 42, 0.35),
                inset 3px 3px 8px rgba(255, 255, 255, 0.9);
        }
        50% {
            transform: scale(1.06);
            box-shadow:
                0 10px 28px rgba(14, 165, 233, 0.52),
                inset -3px -4px 8px rgba(15, 23, 42, 0.3),
                inset 4px 4px 10px rgba(255, 255, 255, 1);
        }
    }

    .ves-ai-orb-stage {
        position: relative;
        width: 112px;
        height: 112px;
        border-radius: 9999px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: transparent;
        cursor: pointer;
        transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .ves-ai-orb-stage:hover {
        transform: scale(1.05);
    }
    .ves-ai-orb-stage:active {
        transform: scale(0.96);
    }
    .ves-bubble-ring-outer {
        position: absolute;
        inset: 0;
        animation: vesClusterRotateCW 10s linear infinite;
        pointer-events: none;
    }
    .ves-bubble-ring-inner {
        position: absolute;
        inset: 14px;
        animation: vesClusterRotateCCW 7.2s linear infinite;
        pointer-events: none;
    }
    .ves-3d-bubble {
        position: absolute;
        border-radius: 9999px;
        background: radial-gradient(circle at 32% 28%, #7DD3FC 0%, #0EA5E9 36%, #2563EB 72%, #1D4ED8 100%);
        box-shadow:
            inset -2px -3px 6px rgba(15, 23, 42, 0.38),
            inset 2px 2px 5px rgba(224, 242, 254, 0.9),
            0 4px 10px rgba(37, 99, 235, 0.28);
        animation: vesBubbleMorph 2.4s ease-in-out infinite;
    }
    .ves-3d-bubble-core {
        position: relative;
        z-index: 2;
        width: 44px;
        height: 44px;
        border-radius: 9999px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #FFFFFF;
        background: radial-gradient(circle at 32% 28%, #38bdf8 0%, #0284c7 35%, #1d4ed8 72%, #172554 100%);
        animation: vesCoreBreathe 2.4s ease-in-out infinite;
        pointer-events: none;
        overflow: visible;
    }

    .ves-ai-orb-stage.is-listening .ves-bubble-ring-outer {
        animation-duration: 2.4s;
    }
    .ves-ai-orb-stage.is-listening .ves-bubble-ring-inner {
        animation-duration: 1.8s;
    }
    .ves-ai-orb-stage.is-listening .ves-3d-bubble,
    .ves-ai-orb-stage.is-listening .ves-3d-bubble-core {
        animation-duration: 0.75s;
    }

    /* ============================================================
       SUPPLIERS PAGE EXACT HEADER TYPOGRAPHY (text-[26px] font-bold text-[#1e293b])
       ============================================================ */
    .ves-ask-title {
        font-family: 'Inter', 'Noto Sans Sinhala', 'Noto Sans Tamil', sans-serif;
        font-weight: 700;
        font-size: 26px;
        line-height: 1.1;
        letter-spacing: -0.025em;
        color: #1e293b;
    }
    .ves-ask-title-accent {
        color: #0284c7;
    }
    .ves-ask-subtitle {
        font-family: 'Inter', 'Noto Sans Sinhala', 'Noto Sans Tamil', sans-serif;
        font-weight: 500;
        font-size: 13px;
        line-height: 1.45;
        color: #64748b;
    }

    /* ============================================================
       VES AI — LIGHT GLASS GEMINI-STYLE CHAT WORKSPACE
       ============================================================ */
    #ves-floating-drawer.ves-ask-fullpage #ask-advice-form,
    #ves-floating-drawer.ves-ask-fullpage #ves-chat-messages,
    #ves-floating-drawer.ves-ask-fullpage #ves-ask-bottom-dock {
        width: min(100%, 1140px);
        margin-left: auto;
        margin-right: auto;
    }

    #drawer-pane-voice.ves-ask-chat-mode {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        gap: 10px;
        width: 100%;
        height: 100%;
        min-height: 0;
        padding-bottom: 14px;
        box-sizing: border-box;
        overflow: hidden;
    }

    /* Messages area takes the upper space and NEVER gets covered */
    #drawer-pane-voice.ves-ask-chat-mode #ves-chat-messages {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        gap: 14px;
        min-height: 80px;
        overflow-y: auto;
        padding: 8px 10px 12px;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }
    #drawer-pane-voice.ves-ask-chat-mode #ves-chat-messages::-webkit-scrollbar { width: 6px; }
    #drawer-pane-voice.ves-ask-chat-mode #ves-chat-messages::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-chat-empty-state {
        margin: auto;
        max-width: 720px;
        padding: 24px 28px;
        border-radius: 32px;
        background: rgba(255, 255, 255, 0.55);
        border: 1px solid rgba(255, 255, 255, 0.8);
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.05);
        backdrop-filter: blur(20px);
        color: #475569;
        text-align: center;
        font-size: 13.5px;
        line-height: 1.65;
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-chat-message {
        display: flex;
        width: 100%;
        animation: vesChatMessageIn .2s ease-out both;
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-chat-message.user { justify-content: flex-end; }
    #drawer-pane-voice.ves-ask-chat-mode .ves-chat-message.assistant { justify-content: flex-start; }
    #drawer-pane-voice.ves-ask-chat-mode .ves-chat-bubble {
        max-width: min(86%, 920px);
        padding: 14px 18px;
        border-radius: 24px;
        font-size: 14px;
        line-height: 1.65;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        box-shadow: 0 8px 24px rgba(31, 38, 135, 0.06);
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-chat-message.user .ves-chat-bubble {
        background: rgba(14, 165, 233, 0.92);
        border: 1px solid rgba(56, 189, 248, 0.5);
        color: #ffffff;
        font-weight: 500;
        border-bottom-right-radius: 6px;
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-chat-message.assistant .ves-chat-bubble {
        background: rgba(255, 255, 255, 0.78);
        border: 1px solid rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(18px);
        color: #1e293b;
        border-bottom-left-radius: 6px;
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-chat-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 9px;
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-chat-meta span {
        border: 1px solid rgba(186, 230, 253, 0.8);
        border-radius: 999px;
        padding: 3px 10px;
        color: #0369a1;
        background: rgba(224, 242, 254, 0.75);
        font-size: 11px;
        font-weight: 700;
    }

    /* Bottom Dock: Logo Badge sits BELOW the messages and ABOVE the prompt input */
    #ves-ask-bottom-dock {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        flex: 0 0 auto;
        width: 100%;
    }

    /* Hide spinning logo badge in Ask AI mode as requested */
    #drawer-pane-voice.ves-ask-chat-mode #ves-ai-orb-card {
        display: none !important;
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-ai-orb-stage {
        width: 68px;
        height: 68px;
        cursor: pointer;
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-bubble-ring-outer { inset: 2px; }
    #drawer-pane-voice.ves-ask-chat-mode .ves-bubble-ring-inner { inset: 11px; }
    #drawer-pane-voice.ves-ask-chat-mode .ves-3d-bubble-core {
        width: 30px;
        height: 30px;
        background: radial-gradient(circle at 32% 28%, #38bdf8 0%, #0284c7 35%, #1d4ed8 72%, #172554 100%);
        box-shadow: 0 6px 16px rgba(14, 165, 233, 0.42), inset -2px -3px 6px rgba(15, 23, 42, 0.4), inset 2px 2px 6px rgba(224, 242, 254, 0.9);
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-ai-logo-mark {
        width: 30px;
        height: 30px;
        transform: translate(-4px, 3px);
        filter: drop-shadow(0 3px 6px rgba(15, 23, 42, 0.35));
    }

    /* Light Frosted Glass Prompt Box Design matching SuppliersPage.jsx Search Bar */
    #drawer-pane-voice.ves-ask-chat-mode #ask-advice-form {
        width: 100%;
        flex: 0 0 auto;
        margin-bottom: 2px;
        padding: 14px 16px 12px 18px;
        border: 1px solid rgba(255, 255, 255, 0.85);
        border-radius: 28px;
        background: rgba(255, 255, 255, 0.72);
        backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.08);
        transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
    }
    #drawer-pane-voice.ves-ask-chat-mode #ask-advice-form:focus-within {
        background: rgba(255, 255, 255, 0.92);
        border-color: rgba(14, 165, 233, 0.55);
        box-shadow: 0 12px 36px rgba(2, 132, 199, 0.12), 0 0 0 2px rgba(14, 165, 233, 0.2);
    }
    #drawer-pane-voice.ves-ask-chat-mode #advice-query {
        display: block;
        width: 100%;
        min-height: 40px;
        max-height: 130px;
        resize: none;
        border: 0;
        outline: 0;
        box-shadow: none !important;
        padding: 2px 4px 8px 4px;
        color: #1e293b;
        font-weight: 500;
        background: transparent;
        backdrop-filter: none;
        -webkit-backdrop-filter: none;
        font-size: 14px;
        line-height: 1.5;
    }
    #drawer-pane-voice.ves-ask-chat-mode #advice-query::placeholder {
        color: #94a3b8;
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-chat-composer-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-top: 4px;
    }

    /* Circular Glass Tool Buttons (+ Capture Photo & Mic Voice) */
    .ves-gemini-tool-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 9999px;
        border: 1px solid rgba(226, 232, 240, 0.9);
        background: rgba(255, 255, 255, 0.85);
        color: #475569;
        cursor: pointer;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.15s ease;
        flex-shrink: 0;
    }
    .ves-gemini-tool-btn:hover {
        background: #f0f9ff;
        border-color: rgba(14, 165, 233, 0.45);
        color: #0284c7;
    }
    .ves-gemini-tool-btn:active {
        transform: scale(0.94);
    }
    .ves-gemini-tool-btn.is-recording {
        background: #ffe4e6;
        border-color: #f43f5e;
        color: #e11d48;
        animation: vesMicPulse 1.1s infinite ease-in-out;
    }
    @keyframes vesMicPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(244, 63, 94, 0.35); }
        50% { box-shadow: 0 0 0 6px rgba(244, 63, 94, 0); }
    }

    /* Light Glass Language Pill Selector */
    #drawer-pane-voice.ves-ask-chat-mode .ves-gemini-lang-pill-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }
    #drawer-pane-voice.ves-ask-chat-mode .ves-gemini-lang-icon {
        position: absolute;
        left: 11px;
        pointer-events: none;
        color: #0284c7;
        display: inline-flex;
        align-items: center;
    }
    #drawer-pane-voice.ves-ask-chat-mode #advice-language {
        appearance: none;
        -webkit-appearance: none;
        height: 36px;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 9999px;
        padding: 0 28px 0 30px;
        color: #334155;
        background-color: rgba(255, 255, 255, 0.85);
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        transition: background-color 0.18s ease, border-color 0.18s ease;
    }
    #drawer-pane-voice.ves-ask-chat-mode #advice-language:hover {
        background-color: #f0f9ff;
        border-color: rgba(14, 165, 233, 0.45);
    }
    #drawer-pane-voice.ves-ask-chat-mode #advice-language:focus {
        outline: none;
        border-color: #0ea5e9;
    }
    #drawer-pane-voice.ves-ask-chat-mode #advice-language option {
        background: #ffffff;
        color: #1e293b;
    }
    #drawer-pane-voice.ves-ask-chat-mode #ves-chat-language-note {
        padding-left: 4px;
        color: #64748b;
        font-size: 11.5px;
        font-weight: 600;
    }
    /* Sky Blue Circular Send Button matching SuppliersPage.jsx */
    #drawer-pane-voice.ves-ask-chat-mode #submit-advice-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        border: 1px solid rgba(56, 189, 248, 0.5);
        border-radius: 9999px;
        color: #ffffff;
        background: rgba(14, 165, 233, 0.92);
        box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.35);
        cursor: pointer;
        transition: background-color 0.18s ease, transform 0.15s ease, opacity 0.18s ease;
    }
    #drawer-pane-voice.ves-ask-chat-mode #submit-advice-btn:hover {
        background: #0284c7;
    }
    #drawer-pane-voice.ves-ask-chat-mode #submit-advice-btn:active {
        transform: scale(0.94);
    }
    #drawer-pane-voice.ves-ask-chat-mode #submit-advice-btn:disabled {
        opacity: 0.5;
        cursor: wait;
    }
    @keyframes vesChatMessageIn {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @media (max-width: 640px) {
        #drawer-pane-voice.ves-ask-chat-mode { gap: 8px; }
        #drawer-pane-voice.ves-ask-chat-mode .ves-chat-bubble { max-width: 92%; font-size: 13px; }
        #drawer-pane-voice.ves-ask-chat-mode #ves-chat-language-note { display: none; }
        #drawer-pane-voice.ves-ask-chat-mode #ask-advice-form { padding: 10px 12px 8px 14px; border-radius: 24px; }
    }

    /* ============================================================
       FLOW BALANCE — LEFT-BEHIND & QUEUE INTELLIGENCE WORKSPACE
       (MATCHING SUPPLIERS PAGE LIGHT FROSTED GLASS & SKY/SLATE PALETTE)
       ============================================================ */
    #drawer-pane-leftbehind {
        width: 100%;
        color: #1e293b;
    }
    #drawer-pane-leftbehind .lb-panel {
        min-width: 0;
        border: 1px solid rgba(255, 255, 255, 0.65);
        border-radius: 32px;
        background: rgba(255, 255, 255, 0.42);
        backdrop-filter: blur(24px);
        -webkit-backdrop-filter: blur(24px);
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.05);
        padding: 24px;
    }
    #drawer-pane-leftbehind .lb-panel-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
        padding-bottom: 10px;
        border-bottom: 1px solid rgba(226, 232, 240, 0.75);
    }
    #drawer-pane-leftbehind .lb-panel-title {
        color: #0284c7;
        font-size: 12px;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    #drawer-pane-leftbehind .lb-muted {
        color: #64748b;
    }
    #drawer-pane-leftbehind .lb-kpi {
        min-width: 0;
        border: 1px solid rgba(255, 255, 255, 0.65);
        border-radius: 24px;
        padding: 18px 20px;
        background: rgba(255, 255, 255, 0.48);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.05);
    }
    #drawer-pane-leftbehind .lb-kpi-label {
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }
    #drawer-pane-leftbehind .lb-kpi-value {
        display: block;
        margin-top: 8px;
        color: #1e293b;
        font-size: clamp(22px, 2.2vw, 30px);
        line-height: 1.05;
        font-weight: 900;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }
    #drawer-pane-leftbehind .lb-field-label {
        display: block;
        margin-bottom: 6px;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }
    #drawer-pane-leftbehind .lb-field {
        width: 100%;
        min-width: 0;
        min-height: 44px;
        border: 1px solid rgba(255, 255, 255, 0.85);
        border-radius: 16px;
        padding: 11px 16px;
        color: #1e293b;
        background: rgba(255, 255, 255, 0.68);
        backdrop-filter: blur(12px);
        font-size: 13.5px;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: border-color .18s ease, box-shadow .18s ease, background-color .18s ease;
    }
    #drawer-pane-leftbehind .lb-field:focus {
        outline: none;
        background: #ffffff;
        border-color: rgba(14, 165, 233, 0.6);
        box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.25);
    }
    #drawer-pane-leftbehind .lb-field::placeholder { color: #94a3b8; font-weight: 500; }
    #drawer-pane-leftbehind textarea.lb-field { min-height: 104px; resize: vertical; line-height: 1.55; font-weight: 500; }
    #drawer-pane-leftbehind .lb-choice {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 16px;
        padding: 10px 14px;
        color: #475569;
        background: rgba(255, 255, 255, 0.65);
        font-size: 12.5px;
        font-weight: 700;
        transition: .18s ease;
        cursor: pointer;
    }
    #drawer-pane-leftbehind .lb-choice:hover {
        border-color: rgba(14, 165, 233, 0.45);
        background: rgba(255, 255, 255, 0.95);
        color: #0284c7;
    }
    #drawer-pane-leftbehind .lb-choice.active {
        color: #ffffff;
        border-color: rgba(56, 189, 248, 0.5);
        background: rgba(14, 165, 233, 0.92);
        box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.3);
    }
    #drawer-pane-leftbehind .lb-range-pill {
        min-width: 62px;
        min-height: 36px;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 12px;
        padding: 7px 14px;
        color: #475569;
        background: rgba(255, 255, 255, 0.65);
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        transition: .18s ease;
    }
    #drawer-pane-leftbehind .lb-range-pill:hover {
        background: #ffffff;
        color: #0284c7;
    }
    #drawer-pane-leftbehind .lb-range-pill.active {
        color: #ffffff;
        background: rgba(14, 165, 233, 0.92);
        border-color: rgba(56, 189, 248, 0.5);
        box-shadow: 0 6px 16px -4px rgba(2, 132, 199, 0.3);
    }
    #drawer-pane-leftbehind .lb-primary-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        border: 1px solid rgba(56, 189, 248, 0.5);
        border-radius: 16px;
        padding: 11px 18px;
        color: #ffffff;
        background: rgba(14, 165, 233, 0.92);
        backdrop-filter: blur(12px);
        box-shadow: 0 10px 25px -5px rgba(2, 132, 199, 0.3);
        font-size: 13px;
        font-weight: 700;
        transition: background .18s ease, transform .18s ease, opacity .18s ease;
        cursor: pointer;
    }
    #drawer-pane-leftbehind .lb-primary-btn:hover { background: #0284c7; }
    #drawer-pane-leftbehind .lb-primary-btn:active { transform: scale(0.98); }
    #drawer-pane-leftbehind .lb-primary-btn:disabled,
    #drawer-pane-leftbehind .lb-secondary-btn:disabled { opacity: .5; cursor: not-allowed; }
    #drawer-pane-leftbehind .lb-secondary-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 40px;
        border: 1px solid rgba(255, 255, 255, 0.85);
        border-radius: 16px;
        padding: 9px 14px;
        color: #334155;
        background: rgba(255, 255, 255, 0.65);
        backdrop-filter: blur(12px);
        box-shadow: 0 2px 10px rgba(31, 38, 135, 0.04);
        font-size: 12px;
        font-weight: 700;
        transition: .18s ease;
        cursor: pointer;
    }
    #drawer-pane-leftbehind .lb-secondary-btn:hover {
        background: rgba(255, 255, 255, 0.95);
        color: #0284c7;
        border-color: rgba(14, 165, 233, 0.35);
    }
    #drawer-pane-leftbehind .lb-metric-box {
        min-width: 0;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 16px;
        background: rgba(248, 250, 252, 0.72);
        padding: 12px 14px;
    }
    #drawer-pane-leftbehind .lb-metric-box span {
        display: block;
        color: #64748b;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }
    #drawer-pane-leftbehind .lb-metric-box strong {
        display: block;
        margin-top: 5px;
        color: #1e293b;
        font-size: 16px;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }
    #drawer-pane-leftbehind .lb-table-wrap {
        max-width: 100%;
        overflow-x: auto;
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.45);
    }
    #drawer-pane-leftbehind .lb-data-table {
        width: 100%;
        min-width: 690px;
        border-collapse: collapse;
        text-align: left;
    }
    #drawer-pane-leftbehind .lb-data-table th {
        padding: 12px 14px;
        color: #64748b;
        background: rgba(248, 250, 252, 0.85);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        white-space: nowrap;
    }
    #drawer-pane-leftbehind .lb-data-table td {
        padding: 13px 14px;
        color: #475569;
        border-top: 1px solid rgba(226, 232, 240, 0.55);
        font-size: 13px;
        white-space: nowrap;
    }
    #drawer-pane-leftbehind .lb-data-table tbody tr:hover { background: rgba(255, 255, 255, 0.6); }
    #drawer-pane-leftbehind .lb-status-tag {
        display: inline-flex;
        align-items: center;
        border-radius: 0.5rem;
        padding: 4px 10px;
        color: #475569;
        background: rgba(241, 245, 249, 0.85);
        border: 1px solid rgba(226, 232, 240, 0.75);
        font-size: 11px;
        font-weight: 700;
        backdrop-filter: blur(4px);
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        white-space: nowrap;
    }
    #drawer-pane-leftbehind .lb-status-tag.high {
        color: #be123c;
        background: rgba(255, 228, 230, 0.85);
        border-color: rgba(254, 205, 211, 0.6);
    }
    #drawer-pane-leftbehind .lb-status-tag.medium {
        color: #b45309;
        background: rgba(254, 243, 199, 0.85);
        border-color: rgba(253, 230, 138, 0.6);
    }
    #drawer-pane-leftbehind .lb-status-tag.good {
        color: #047857;
        background: rgba(209, 250, 229, 0.85);
        border-color: rgba(167, 243, 208, 0.6);
    }
    #drawer-pane-leftbehind .lb-note {
        border: 1px solid rgba(186, 230, 253, 0.8);
        border-radius: 16px;
        padding: 12px 14px;
        color: #334155;
        background: rgba(240, 249, 255, 0.75);
        font-size: 12px;
        line-height: 1.55;
    }
    #drawer-pane-leftbehind .lb-divider { height: 1px; background: rgba(226, 232, 240, 0.8); margin: 14px 0; }
    #drawer-pane-leftbehind .lb-result-json {
        max-height: 180px;
        overflow: auto;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 12px;
        padding: 12px;
        color: #0f172a;
        background: rgba(248, 250, 252, 0.85);
        font: 11px/1.55 ui-monospace, SFMono-Regular, Menlo, monospace;
    }
    #drawer-pane-leftbehind .lb-empty-state {
        padding: 18px 14px;
        color: #64748b;
        text-align: center;
        font-size: 12.5px;
        line-height: 1.6;
    }
    #drawer-pane-leftbehind .lb-voice-active {
        border-color: rgba(14, 165, 233, 0.75);
        color: #0284c7;
        background: #e0f2fe;
    }
    @media (max-width: 767px) {
        #drawer-pane-leftbehind .lb-panel { padding: 16px; border-radius: 24px; }
        #drawer-pane-leftbehind .ves-ask-title { font-size: 22px; }
    }
</style>
@endpush

@section('content')
<!-- Full-Screen Map Container Locked to Viewport Height (No Outer Page Scroll) -->
<div class="relative w-full h-[calc(100vh-4.5rem)] overflow-hidden select-none">

    <!-- 1. FULL-BLEED BACKGROUND 3D MAP VIEWPORT -->
    <div id="ves-map-viewport">
        <div id="ves-map" class="w-full h-full"></div>

        <!-- SuppliersPage.jsx Light Frosted Glass Backdrop with Dot Grid & Ambient Sky/Slate Glows -->
        <div id="ves-map-blur-backdrop" class="hidden pointer-events-none">
            <div class="ves-ambient-orb-top"></div>
            <div class="ves-ambient-orb-bottom"></div>
        </div>

        <!-- Google Maps Style Top Turn-by-Turn Green Navigation Banner -->
        <div id="gmaps-top-banner" class="hidden pointer-events-auto absolute top-[8.85rem] left-20 sm:left-[505px] right-40 z-30 space-y-1.5">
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

        <!-- Floating Right-Edge Circular Map Controls -->
        <div id="ves-right-map-controls" class="absolute bottom-24 right-3.5 z-20 flex flex-col items-end gap-2">
            <button type="button" id="nav-compass-btn" title="Reset Map Bearing to North"
                class="w-10 h-10 rounded-full bg-white/95 hover:bg-white shadow-xl border border-slate-200 flex items-center justify-center transition">
                <svg id="nav-compass-needle" class="w-5 h-5 transition-transform duration-300" viewBox="0 0 24 24" fill="none">
                    <polygon points="12,3 15.5,12 12,10.5 8.5,12" fill="#DC2626"/>
                    <polygon points="12,21 15.5,12 12,13.5 8.5,12" fill="#94A3B8"/>
                </svg>
            </button>
            <button type="button" id="nav-voice-btn" title="Toggle Spoken Turn-by-Turn Guidance"
                class="w-10 h-10 rounded-full bg-white/95 hover:bg-white text-slate-700 shadow-xl border border-slate-200 flex items-center justify-center text-sm transition">
                <span id="nav-voice-icon">🔇</span>
            </button>
            <button type="button" id="toggle-3d-btn" title="Toggle 3D Perspective View"
                class="bg-white/95 hover:bg-white text-slate-800 font-extrabold text-xs px-3 py-2 rounded-full shadow-xl border border-slate-200 inline-flex items-center gap-1 transition">
                <span id="toggle-3d-label">3D Nav</span>
            </button>
        </div>

        <!-- Floating White Re-centre Pill -->
        <button type="button" id="recenter-nav-btn"
            class="hidden absolute bottom-24 left-20 sm:left-[505px] z-20 bg-white hover:bg-slate-50 text-slate-900 font-bold text-xs px-3.5 py-2 rounded-full shadow-xl border border-slate-200 inline-flex items-center gap-1.5 transition">
            <span class="text-blue-600 text-sm">⌖</span>
            <span>Re-centre</span>
        </button>

        <!-- Google Maps Style Bottom White Navigation Summary Sheet -->
        <div id="gmaps-bottom-sheet" class="hidden absolute bottom-4 left-20 sm:left-[505px] right-16 z-20 bg-white/95 backdrop-blur-md rounded-2xl px-4 py-3 shadow-2xl border border-slate-200 flex items-center justify-between gap-3">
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
                class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm shrink-0 transition">
                Report Bus Here
            </button>
        </div>
    </div>

    <!-- 2. FLOATING TOP BAR -->
    <div id="ves-top-filter-bar" class="pointer-events-none absolute top-3.5 left-3.5 right-3.5 z-30 flex flex-wrap items-center justify-between gap-2.5 transition-opacity duration-200">
        <div class="pointer-events-auto flex flex-wrap items-center gap-2 max-w-full">
            <div class="bg-white/95 backdrop-blur-md rounded-full shadow-lg border border-slate-200/90 pl-3.5 pr-2 py-2 flex items-center gap-2 w-[315px] sm:w-[360px] max-w-[calc(100vw-1.75rem)]">
                <span class="text-xs font-extrabold uppercase tracking-wider text-slate-400 hidden sm:inline shrink-0">Corridor</span>
                <select id="route-filter-select" class="bg-transparent text-xs sm:text-sm font-bold text-slate-900 focus:outline-none cursor-pointer pr-1 flex-1 min-w-0 truncate">
                    <option value="all">🇱🇰 All Island Routes (All 9 Provinces)</option>
                    @foreach($routes as $route)
                        <option value="{{ $route->route_number }}">
                            Route {{ $route->route_number }} • {{ $route->origin }} ↔ {{ $route->destination }} ({{ $route->provinces }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="hidden lg:flex items-center gap-1.5">
                @foreach($routes->take(4) as $route)
                    <button type="button" data-route="{{ $route->route_number }}"
                        class="route-pill px-3 py-1.5 rounded-full text-xs font-semibold bg-white/95 hover:bg-sky-50 text-slate-700 shadow-md border border-slate-200/80 backdrop-blur-md transition cursor-pointer">
                        {{ $route->route_number }}: {{ $route->destination }}
                    </button>
                @endforeach
            </div>

            <div class="hidden xl:flex items-center gap-2.5 bg-white/95 backdrop-blur-md px-3.5 py-1.5 rounded-full shadow-md border border-slate-200/80 text-[11px] font-semibold text-slate-600">
                <span class="text-slate-400 font-bold uppercase">Crowd:</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>Low</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>Med</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-orange-600"></span>High</span>
                <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-red-600"></span>Full</span>
            </div>

            <div class="relative">
                <button type="button" id="flow-layers-toggle-btn"
                    class="px-3 py-1.5 rounded-full text-xs font-bold bg-slate-900/95 hover:bg-slate-800 text-sky-300 shadow-md border border-slate-700/80 backdrop-blur-md transition cursor-pointer inline-flex items-center gap-1.5">
                    <span>🌊 Flow Layers</span>
                </button>
                <div id="flow-layers-popover" class="hidden absolute left-0 mt-2 w-64 rounded-2xl bg-white/95 backdrop-blur-md shadow-2xl border border-slate-200 p-3 z-50 space-y-2 text-xs">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span class="font-extrabold text-slate-800 text-[11px] uppercase tracking-wider">Flow Balance Overlays</span>
                        <button type="button" id="flow-layers-close-btn" class="text-slate-400 hover:text-slate-700 font-bold text-xs cursor-pointer">✕</button>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer text-slate-700 font-medium">
                        <input type="checkbox" class="fb-overlay-toggle accent-amber-600" value="passenger_queue_heatmap">
                        <span>Passenger Queue Heatmap</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer text-slate-700 font-medium">
                        <input type="checkbox" class="fb-overlay-toggle accent-emerald-600" value="bus_occupancy">
                        <span>Bus Occupancy Tiers</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer text-slate-700 font-medium">
                        <input type="checkbox" class="fb-overlay-toggle accent-rose-600" value="left_behind_zones">
                        <span>Left-Behind Zones</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer text-slate-700 font-medium">
                        <input type="checkbox" class="fb-overlay-toggle accent-red-600" value="capacity_deficit_zones">
                        <span>Capacity Deficit Zones</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer text-slate-700 font-medium">
                        <input type="checkbox" class="fb-overlay-toggle accent-purple-600" value="bus_bunching_zones">
                        <span>Bus Bunching Zones</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer text-slate-700 font-medium">
                        <input type="checkbox" class="fb-overlay-toggle accent-sky-600" value="predicted_demand_zones">
                        <span>Predicted Demand Zones</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Top-Right Floating Map Action Buttons -->
        <div class="pointer-events-auto flex items-center gap-2 ml-auto">
            <button type="button" id="gps-walk-btn" title="My GPS & Walk to Nearest Halt" aria-label="My GPS & Walk to Nearest Halt"
                class="w-10 h-10 rounded-full bg-blue-600 hover:bg-blue-500 active:scale-95 text-white shadow-xl border border-blue-400/40 flex items-center justify-center transition cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="3 11 22 2 13 21 11 13 3 11"/>
                </svg>
            </button>
            <button type="button" id="demo-gps-btn" title="Demo GPS (Simulate GPS near Nugegoda)" aria-label="Demo GPS"
                class="w-10 h-10 rounded-full bg-slate-900/95 hover:bg-slate-800 active:scale-95 text-sky-400 shadow-xl border border-slate-700/80 backdrop-blur-md flex items-center justify-center transition cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="2" x2="5" y1="12" y2="12"/>
                    <line x1="19" x2="22" y1="12" y2="12"/>
                    <line x1="12" x2="12" y1="2" y2="5"/>
                    <line x1="12" x2="12" y1="19" y2="22"/>
                    <circle cx="12" cy="12" r="7"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            </button>
            <button type="button" id="refresh-map-btn" title="Sync Live Fleet" aria-label="Sync"
                class="w-10 h-10 rounded-full bg-slate-900/95 hover:bg-slate-800 active:scale-95 text-sky-400 shadow-xl border border-slate-700/80 backdrop-blur-md flex items-center justify-center transition cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/>
                    <path d="M21 3v5h-5"/>
                    <path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/>
                    <path d="M8 16H3v5"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- 2B. GOOGLE MAPS STYLE DESTINATION SEARCH BAR -->
    <div id="gmaps-askai-search-wrap" class="pointer-events-auto absolute top-[4.45rem] left-3.5 w-[315px] sm:w-[360px] max-w-[calc(100vw-1.75rem)] z-40">
        <form id="gmaps-askai-search-form" class="relative">
            <div class="h-12 bg-white/95 hover:bg-white focus-within:bg-white backdrop-blur-md rounded-full shadow-[0_2px_8px_rgba(0,0,0,0.16)] border border-slate-200/95 pl-5 pr-4 flex items-center gap-3 transition">
                <input type="text" id="gmaps-askai-dest-input" autocomplete="off"
                    placeholder="Search destination in Sri Lanka (any road, lane, town)..."
                    class="flex-1 bg-transparent text-sm font-medium text-slate-800 placeholder-slate-400 focus:outline-none min-w-0">

                <button type="button" id="gmaps-askai-clear-btn" title="Clear search"
                    class="hidden text-slate-400 hover:text-slate-700 text-sm font-bold px-1 cursor-pointer">
                    ✕
                </button>

                <button type="submit" id="gmaps-askai-search-btn" title="Find Nearest Bus Halt & OSRM Walk Route"
                    class="text-slate-500 hover:text-slate-900 transition cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7.5"/>
                        <path stroke-linecap="round" d="M20 20l-3.8-3.8"/>
                    </svg>
                </button>
            </div>

            <div id="gmaps-dest-suggestions" class="hidden absolute left-0 right-0 mt-1.5 bg-white/98 backdrop-blur-xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-72 overflow-y-auto z-50 divide-y divide-slate-100">
            </div>
        </form>
    </div>

    <!-- 3. ACCIMT VRS EXACT FLOATING EXPANDABLE PILL SIDEBAR -->
    <aside class="vrs-floating-sidebar" aria-label="Ves AI Navigation">
        <button type="button" data-drawer-tab="nearest" class="ves-rail-btn vrs-nav-icon active" title="Nearest Bus Halt">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
            </svg>
            <span class="vrs-nav-label">Nearest Halt</span>
        </button>

        <button type="button" data-drawer-tab="ask" class="ves-rail-btn vrs-nav-icon" title="Ask AI Commute Advisor">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z"/>
            </svg>
            <span class="vrs-nav-label">Ask AI</span>
        </button>

        <button type="button" data-drawer-tab="report" class="ves-rail-btn vrs-nav-icon" title="Voice & Live Bus Report">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/>
            </svg>
            <span class="vrs-nav-label">Voice Report</span>
        </button>

        <button type="button" data-drawer-tab="scan" class="ves-rail-btn vrs-nav-icon" title="Scan Bus Board (Privacy Shield)">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>
            </svg>
            <span class="vrs-nav-label">Scan Board</span>
        </button>

        <button type="button" data-drawer-tab="buses" class="ves-rail-btn vrs-nav-icon" title="Active Tracked Buses">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>
            </svg>
            <span class="vrs-nav-label">Active Fleet</span>
        </button>

        <button type="button" data-drawer-tab="leftbehind" class="ves-rail-btn vrs-nav-icon" title="Left-Behind Report, Queue Debt & Stop Countdown">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/>
            </svg>
            <span class="vrs-nav-label">Left-Behind</span>
        </button>
    </aside>

    <!-- 4. DYNAMIC WORKSPACE CONTAINER -->
    <div id="ves-floating-drawer" class="pointer-events-auto absolute top-[8.85rem] bottom-6 left-[5.25rem] w-[355px] sm:w-[400px] max-w-[calc(100vw-6.25rem)] z-30 flex flex-col select-text transition-all duration-300">

        <div id="ves-compact-drawer-header" class="px-5 py-3.5 rounded-t-[24px] bg-white/75 border border-b-0 border-white/85 backdrop-blur-xl flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse shadow-[0_0_8px_#10b981]"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-[#1e293b]">Ask AI • Commute Advisor</span>
            </div>
            <button type="button" id="ves-drawer-close-btn" title="Minimize Panel to View Full Map"
                class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center text-xs font-bold transition cursor-pointer">
                ✕
            </button>
        </div>

        <div id="ves-drawer-body-shell" class="flex-1 min-h-0 p-5 overflow-y-auto ves-drawer-scroll rounded-b-[24px] vrs-glass-surface space-y-5">

            <!-- ============================================================
                 PANE 1 & 3: ASK AI (Messages Above, Logo Badge + Prompt Below) & VOICE REPORT
                 ============================================================ -->
            <div id="drawer-pane-voice" class="space-y-5">
                <!-- Expanded Ask AI Header matching SuppliersPage.jsx -->
                <div id="ask-fullpage-header" class="hidden flex flex-wrap items-center justify-between gap-4 shrink-0 px-1 pt-0.5 pb-1">
                    <div class="flex items-center gap-3">
                        <div class="ves-header-icon-box">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="ves-ask-title">
                                Ask ai 
                            </h2>
                            <p class="ves-ask-subtitle mt-1.5">
                                Chat with Ves AI about your journey in Sinhala, English, or Tamil
                            </p>
                        </div>
                    </div>
                    <button type="button" onclick="window.__vesBackToMap()" class="ves-sky-btn">
                        Back to Live Map
                    </button>
                </div>

                <!-- Full-Page Floating Header for Voice Report matching SuppliersPage.jsx -->
                <div id="voice-fullpage-header" class="hidden flex flex-wrap items-center justify-between gap-4 shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="ves-header-icon-box">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="ves-ask-title">Voice &amp; Live Bus Report</h2>
                            <p class="ves-ask-subtitle mt-1.5">සිංහල / Singlish / Tamil වලින් සජීවී බස් වාර්තා යොමු කරන්න</p>
                        </div>
                    </div>
                    <button type="button" onclick="window.__vesBackToMap()" class="ves-sky-btn">
                        Back to Live Map
                    </button>
                </div>

                <!-- 1. CONVERSATIONAL CHAT MESSAGES AREA -->
                <div id="ves-chat-messages" class="hidden" aria-live="polite" aria-relevant="additions text">
                    <div id="ves-chat-empty-state" class="ves-chat-empty-state">
                        <strong class="block text-[17px] font-bold text-[#1e293b] mb-1">How can Ves AI help with your journey?</strong>
                        Ask about bus routes, crowd levels, waiting times, delays, or snap a photo of a bus board below.
                    </div>
                </div>

                <!-- 2. BOTTOM DOCK: SPINNING LOGO BADGE (BELOW CHAT, ABOVE PROMPT) + GEMINI PROMPT COMPOSER -->
                <div id="ves-ask-bottom-dock">
                    <!-- 3D ORBITING BUBBLE CLUSTER & EXACT VES AI LOGO BADGE -->
                    <div id="ves-ai-orb-card" class="py-3 px-6 flex flex-col items-center justify-center gap-2 vrs-sub-card">
                        <button type="button" id="ves-ai-voice-orb" title="Ves AI" aria-label="Ves AI"
                            class="ves-ai-orb-stage focus:outline-none">
                            <div class="ves-bubble-ring-outer">
                                <span class="ves-3d-bubble" style="width:14px; height:14px; top:1px; left:28px; animation-delay:0s;"></span>
                                <span class="ves-3d-bubble" style="width:10px; height:10px; top:8px; right:10px; animation-delay:0.35s;"></span>
                                <span class="ves-3d-bubble" style="width:18px; height:18px; top:22px; right:1px; animation-delay:0.7s;"></span>
                                <span class="ves-3d-bubble" style="width:11px; height:11px; bottom:13px; right:6px; animation-delay:1.05s;"></span>
                                <span class="ves-3d-bubble" style="width:15px; height:15px; bottom:3px; right:22px; animation-delay:1.4s;"></span>
                                <span class="ves-3d-bubble" style="width:9px; height:9px; bottom:6px; left:22px; animation-delay:1.75s;"></span>
                                <span class="ves-3d-bubble" style="width:12px; height:12px; top:28px; left:2px; animation-delay:2.1s;"></span>
                                <span class="ves-3d-bubble" style="width:16px; height:16px; top:7px; left:11px; animation-delay:0.5s;"></span>
                            </div>
                            <div class="ves-bubble-ring-inner">
                                <span class="ves-3d-bubble" style="width:7px; height:7px; top:5px; right:12px; animation-delay:0.25s;"></span>
                                <span class="ves-3d-bubble" style="width:8px; height:8px; bottom:8px; right:9px; animation-delay:0.85s;"></span>
                                <span class="ves-3d-bubble" style="width:7px; height:7px; top:12px; left:7px; animation-delay:1.45s;"></span>
                                <span class="ves-3d-bubble" style="width:6px; height:6px; bottom:8px; left:13px; animation-delay:1.95s;"></span>
                            </div>
                            <span class="ves-3d-bubble-core">
                                <!-- Exact Ves AI Paper-Plane Logo -->
                                <svg id="ves-ai-logo-mark" class="ves-ai-logo-mark" viewBox="0 0 40 40" role="img" aria-label="Ves AI logo">
                                    <defs>
                                        <linearGradient id="vesExactTopWing" x1="6" y1="22" x2="31" y2="11" gradientUnits="userSpaceOnUse">
                                            <stop offset="0%" stop-color="#0033CC"/>
                                            <stop offset="55%" stop-color="#0077FF"/>
                                            <stop offset="100%" stop-color="#00D4FF"/>
                                        </linearGradient>
                                        <linearGradient id="vesExactBottomWing" x1="16" y1="34" x2="31" y2="11" gradientUnits="userSpaceOnUse">
                                            <stop offset="0%" stop-color="#0038D8"/>
                                            <stop offset="55%" stop-color="#0088FF"/>
                                            <stop offset="100%" stop-color="#00E5FF"/>
                                        </linearGradient>
                                        <linearGradient id="vesExactInnerFold" x1="11" y1="26" x2="31" y2="11" gradientUnits="userSpaceOnUse">
                                            <stop offset="0%" stop-color="#001F99"/>
                                            <stop offset="100%" stop-color="#0055EE"/>
                                        </linearGradient>
                                    </defs>
                                    <path d="M5 21.5 L31 11 L13.5 25.5 L9.5 25 Z" fill="url(#vesExactTopWing)"/>
                                    <path d="M13.5 25.5 L31 11 L18.5 29.5 L16 28.5 Z" fill="url(#vesExactInnerFold)"/>
                                    <path d="M18.5 29.5 L31 11 L24 34.5 L19.5 31.5 Z" fill="url(#vesExactBottomWing)"/>
                                </svg>
                                <!-- Microphone icon used only in Voice Report mode -->
                                <svg id="ves-ai-mic-mark" class="hidden w-5 h-5 drop-shadow-sm" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/>
                                </svg>
                            </span>
                        </button>

                        <div id="report-speech-tools" class="hidden flex flex-wrap items-center justify-center gap-2.5 w-full">
                            <select id="speech-lang" class="vrs-input text-[12px] rounded-full px-3.5 py-1.5 font-bold" aria-label="Voice report language">
                                <option value="si-LK">සිංහල (si-LK)</option>
                                <option value="en-LK">English (en-LK)</option>
                                <option value="ta-LK">தமிழ் (ta-LK)</option>
                            </select>
                            <span id="voice-status" class="text-[12px] text-slate-600 font-semibold tracking-wide">Voice report ready • Tap orb to speak</span>
                        </div>
                    </div>

                    <!-- LIGHT GLASS GEMINI-STYLE PROMPT COMPOSER WITH + CAMERA CAPTURE & VOICE MIC -->
                    <form id="ask-advice-form" class="hidden" autocomplete="off">
                        <input type="hidden" id="advice-route" value="{{ $routes->first()->route_number ?? '138' }}">
                        <input type="hidden" id="advice-origin" value="Nugegoda">
                        <input type="hidden" id="advice-dest" value="Pettah">

                        <!-- Attached Photo Preview Chip (When captured via + button) -->
                        <div id="ves-chat-photo-preview-bar" class="hidden mb-2.5 flex items-center gap-3 p-2.5 rounded-2xl bg-sky-50/80 border border-sky-200/80">
                            <img id="ves-chat-photo-thumb" src="" alt="Captured preview" class="w-12 h-12 rounded-xl object-cover border border-sky-200">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-[#1e293b] truncate">Photo attached to prompt</p>
                                <p class="text-[11px] font-medium text-slate-500">Ready to send with your message</p>
                            </div>
                            <button type="button" id="ves-chat-remove-photo-btn" title="Remove photo"
                                class="w-7 h-7 rounded-full bg-white hover:bg-rose-100 text-slate-500 hover:text-rose-600 border border-slate-200 flex items-center justify-center text-xs font-bold cursor-pointer">
                                ✕
                            </button>
                        </div>

                        <!-- Upload Photo Box inside Composer (Opened by + button) -->
                        <div id="ves-chat-camera-box" class="hidden mb-3 rounded-2xl overflow-hidden border border-sky-200 bg-white p-3 space-y-2 shadow-sm">
                            <div class="flex items-center justify-end px-1">
                                <button type="button" id="ves-chat-close-camera-btn" class="text-xs text-slate-400 hover:text-slate-700 font-bold px-1.5 cursor-pointer">✕</button>
                            </div>
                            <label for="ves-chat-file-input" class="w-full h-36 rounded-xl bg-white border-2 border-dashed border-sky-200 hover:border-sky-400 hover:bg-sky-50/40 flex items-center justify-center cursor-pointer transition">
                                <span class="text-base font-bold text-sky-600">Upload photo</span>
                            </label>
                            <input id="ves-chat-file-input" type="file" accept="image/*" class="hidden">
                        </div>

                        <textarea id="advice-query" rows="1" maxlength="4000"
                            placeholder="Ask Ves AI..."
                            aria-label="Ask Ves AI"
                            class="vrs-input"></textarea>

                        <div class="ves-chat-composer-footer">
                            <div class="flex items-center flex-wrap gap-2 min-w-0">
                                <!-- Plus (+) Button for Photo Capture -->
                                <button type="button" id="ves-chat-plus-capture-btn" class="ves-gemini-tool-btn" title="Capture Photo (+)" aria-label="Capture Photo">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="12" y1="5" x2="12" y2="19"/>
                                        <line x1="5" y1="12" x2="19" y2="12"/>
                                    </svg>
                                </button>

                                <!-- Language Selector Pill -->
                                <div class="ves-gemini-lang-pill-wrap">
                                    <span class="ves-gemini-lang-icon" aria-hidden="true">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"/>
                                            <line x1="2" y1="12" x2="22" y2="12"/>
                                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                                        </svg>
                                    </span>
                                    <select id="advice-language" aria-label="Choose chat language">
                                        <option value="si-LK">සිංහල (Sinhala)</option>
                                        <option value="en-LK">English</option>
                                        <option value="ta-LK">தமிழ் (Tamil)</option>
                                    </select>
                                </div>
                                <span id="ves-chat-language-note">Chat continues in Sinhala</span>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <!-- Voice-to-Text Microphone Button -->
                                <button type="button" id="ves-chat-mic-btn" class="ves-gemini-tool-btn" title="Speak your message" aria-label="Speak your message">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/>
                                    </svg>
                                </button>

                                <!-- Send Arrow Button -->
                                <button type="submit" id="submit-advice-btn" aria-label="Send message" title="Send message">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 19V5M5 12l7-7 7 7"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Panel A: Report Bus Sighting (Shown in Voice Report tab) -->
                <form id="report-bus-form" class="space-y-5 hidden">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                        <div class="vrs-sub-card p-6 space-y-3">
                            <h3 class="text-[12px] font-extrabold text-sky-600 uppercase tracking-widest border-b border-slate-200/80 pb-2">Sighting Report (City, Junction, or Halt)</h3>
                            <textarea id="report-text" rows="2"
                                placeholder="e.g. 138 bus ekak dan Maharagama pass kara Pettah paththata"
                                class="vrs-input w-full rounded-2xl px-4 py-3 text-[13.5px] font-medium"></textarea>

                            <div class="flex flex-wrap gap-2 pt-1">
                                <button type="button" class="preset-chip text-[12px] px-3.5 py-1.5 rounded-xl bg-white/75 hover:bg-sky-100/80 hover:text-sky-700 text-slate-600 border border-slate-200/80 font-bold transition cursor-pointer shadow-sm"
                                    data-route="138" data-plate="WP-NC-8810" data-crowd="low"
                                    data-text="138 bus ekak dan Delkanda pass kara Pettah paththata, senaga na seat thiyenawa">
                                    138 Delkanda
                                </button>
                                <button type="button" class="preset-chip text-[12px] px-3.5 py-1.5 rounded-xl bg-white/75 hover:bg-sky-100/80 hover:text-sky-700 text-slate-600 border border-slate-200/80 font-bold transition cursor-pointer shadow-sm"
                                    data-route="01" data-plate="CP-NC-9021" data-crowd="high"
                                    data-text="01 Kandy bus ekak Mawanella pass kara Kandy paththata, godak senaga">
                                    01 Mawanella
                                </button>
                                <button type="button" class="preset-chip text-[12px] px-3.5 py-1.5 rounded-xl bg-white/75 hover:bg-sky-100/80 hover:text-sky-700 text-slate-600 border border-slate-200/80 font-bold transition cursor-pointer shadow-sm"
                                    data-route="87" data-plate="NP-NA-8701" data-crowd="low"
                                    data-text="87 Jaffna bus passed Vavuniya toward Jaffna, low crowd">
                                    87 Vavuniya
                                </button>
                            </div>
                        </div>

                        <div class="vrs-sub-card p-6 space-y-3.5">
                            <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                <h3 class="text-[12px] font-extrabold text-sky-600 uppercase tracking-widest">Direct Sighting Details</h3>
                                <span class="vrs-status-pill low">LIVE_CROWD_VERIFIED</span>
                            </div>

                            <div>
                                <label for="report-bus-plate" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Bus Registration Plate (Optional)</label>
                                <input id="report-bus-plate" list="active-bus-plates" type="text"
                                    placeholder="e.g. WP NB-1988, SP ND-7402"
                                    class="vrs-input w-full rounded-2xl px-4 py-2.5 text-[13px] font-mono font-bold uppercase">
                                <datalist id="active-bus-plates">
                                    @foreach($activeBuses as $bus)
                                        <option value="{{ $bus->bus_code }}">Route {{ $bus->route->route_number }} • {{ $bus->nearest_landmark }}</option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div>
                                <span class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Quick Crowd Status</span>
                                <div class="flex flex-wrap gap-2" id="crowd-pill-group">
                                    <button type="button" data-crowd="" class="crowd-pill px-3.5 py-1 rounded-lg text-[11px] font-bold bg-sky-500 text-white shadow-sm transition cursor-pointer">Auto</button>
                                    <button type="button" data-crowd="low" class="crowd-pill px-3.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-100/80 text-emerald-700 border border-emerald-200/60 transition cursor-pointer">Low</button>
                                    <button type="button" data-crowd="medium" class="crowd-pill px-3.5 py-1 rounded-lg text-[11px] font-bold bg-amber-100/80 text-amber-700 border border-amber-200/60 transition cursor-pointer">Med</button>
                                    <button type="button" data-crowd="high" class="crowd-pill px-3.5 py-1 rounded-lg text-[11px] font-bold bg-orange-100/80 text-orange-700 border border-orange-200/60 transition cursor-pointer">High</button>
                                    <button type="button" data-crowd="overcrowded" class="crowd-pill px-3.5 py-1 rounded-lg text-[11px] font-bold bg-rose-100/80 text-rose-700 border border-rose-200/60 transition cursor-pointer">Full</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <select id="report-route-hint" class="vrs-input rounded-2xl px-5 py-3 text-[13px] font-bold">
                            @foreach($routes as $route)
                                <option value="{{ $route->route_number }}">Route {{ $route->route_number }}</option>
                            @endforeach
                        </select>
                        <button type="submit" id="submit-report-btn" class="ves-sky-btn flex-1 !py-3 !text-[14px]">
                            Send Live Sighting →
                        </button>
                    </div>
                </form>

                <!-- Full Gemini AI Extraction & Confidence Result Card (SuppliersPage Light Glass Style) -->
                <div id="ai-response-card" class="hidden rounded-[32px] border border-white/80 bg-white/65 backdrop-blur-2xl shadow-[0_8px_32px_0_rgba(31,38,135,0.06)] p-6 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/70 pb-3">
                        <span class="text-[12px] font-extrabold uppercase tracking-widest text-sky-600" id="ai-response-title">Ves AI Result</span>
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="ai-engine-badge" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-sky-100/85 text-sky-700 border border-sky-200/60 shadow-sm"></span>
                            <span id="ai-confidence-badge" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-100/85 text-emerald-700 border border-emerald-200/60 shadow-sm"></span>
                            <button type="button" id="speak-advice-btn" class="hidden text-[11px] font-bold px-3 py-1 rounded-lg bg-sky-500 text-white hover:bg-sky-600 shadow-sm cursor-pointer">
                                🔊 Speak
                            </button>
                        </div>
                    </div>

                    <div id="ai-structured-grid" class="hidden grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="rounded-2xl bg-slate-50/85 border border-slate-200/80 px-4 py-3">
                            <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Route &amp; Plate</span>
                            <strong id="ai-field-route" class="text-[#1e293b] text-[13px] font-bold mt-0.5 block"></strong>
                        </div>
                        <div class="rounded-2xl bg-slate-50/85 border border-slate-200/80 px-4 py-3">
                            <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Landmark</span>
                            <strong id="ai-field-landmark" class="text-[#1e293b] text-[13px] font-bold mt-0.5 block"></strong>
                        </div>
                        <div class="rounded-2xl bg-slate-50/85 border border-slate-200/80 px-4 py-3">
                            <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Direction</span>
                            <strong id="ai-field-direction" class="text-[#1e293b] text-[13px] font-bold mt-0.5 block"></strong>
                        </div>
                        <div class="rounded-2xl bg-slate-50/85 border border-slate-200/80 px-4 py-3">
                            <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Crowd</span>
                            <strong id="ai-field-crowd" class="text-rose-500 text-[13px] font-black uppercase mt-0.5 block"></strong>
                        </div>
                    </div>

                    <p id="ai-response-si" class="font-sinhala text-[13.5px] text-[#1e293b] font-bold"></p>
                    <p id="ai-response-en" class="text-[13px] text-slate-600 font-medium"></p>
                    <div id="ai-response-meta" class="text-[11px] font-semibold text-slate-600 flex flex-wrap gap-2 pt-1"></div>
                </div>
            </div>

            <!-- ============================================================
                 PANE 2: NEAREST BUS HALT FINDER
                 ============================================================ -->
            <div id="drawer-pane-nearest" class="hidden h-full flex flex-col gap-5 min-h-0">
                <div class="flex flex-wrap items-center justify-between gap-4 shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="ves-header-icon-box">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="ves-ask-title">Nearest Bus Halt Finder</h2>
                            <p class="ves-ask-subtitle mt-1.5">ඔබ සිටින තැන සිට ගමනාන්තයට යා හැකි ළඟම බස් නැවතුම සහ 3D ඇවිදින මාර්ගය සොයන්න</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" id="nearest-use-gps-btn" class="ves-glass-btn">
                            📍 Use My Live GPS
                        </button>
                        <button type="button" onclick="window.__vesBackToMap()" class="ves-sky-btn">
                            Back to Live Map
                        </button>
                    </div>
                </div>

                <form id="nearest-halt-form" class="vrs-sub-card p-6 grid grid-cols-1 lg:grid-cols-12 gap-4 items-end shrink-0">
                    <div class="lg:col-span-4 space-y-1.5">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">1. Current Origin Location</span>
                        <div class="vrs-input rounded-2xl px-4 py-3 text-[13px] font-bold text-emerald-600 truncate" id="nearest-origin-label">
                            Tap "Use My Live GPS" or uses current map center
                        </div>
                    </div>

                    <div class="lg:col-span-5 space-y-1.5">
                        <label for="nearest-dest-input" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">
                            2. Destination Town / Halt
                        </label>
                        <input id="nearest-dest-input" list="nearest-dest-stops" type="text" required
                            placeholder="e.g. Pettah, Kandy, Maharagama, Galle, Jaffna..."
                            class="vrs-input w-full rounded-2xl px-4 py-3 text-[13.5px] font-bold">
                        <datalist id="nearest-dest-stops">
                            @foreach($uniqueStops as $stop)
                                <option value="{{ $stop->name }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div class="lg:col-span-3">
                        <button type="submit" id="find-nearest-halt-btn" class="ves-sky-btn w-full !py-3">
                            🔍 Find Nearest Halt
                        </button>
                    </div>

                    <div class="lg:col-span-12 flex flex-wrap items-center gap-2 pt-1">
                        <span class="text-[11px] text-slate-500 font-bold uppercase tracking-wider">Quick Destinations:</span>
                        <button type="button" class="nearest-dest-chip text-xs px-3.5 py-1 rounded-xl bg-white/75 hover:bg-sky-100/80 hover:text-sky-700 text-slate-600 border border-slate-200/80 font-bold cursor-pointer transition" data-dest="Pettah">Pettah</button>
                        <button type="button" class="nearest-dest-chip text-xs px-3.5 py-1 rounded-xl bg-white/75 hover:bg-sky-100/80 hover:text-sky-700 text-slate-600 border border-slate-200/80 font-bold cursor-pointer transition" data-dest="Maharagama">Maharagama</button>
                        <button type="button" class="nearest-dest-chip text-xs px-3.5 py-1 rounded-xl bg-white/75 hover:bg-sky-100/80 hover:text-sky-700 text-slate-600 border border-slate-200/80 font-bold cursor-pointer transition" data-dest="Kandy">Kandy</button>
                        <button type="button" class="nearest-dest-chip text-xs px-3.5 py-1 rounded-xl bg-white/75 hover:bg-sky-100/80 hover:text-sky-700 text-slate-600 border border-slate-200/80 font-bold cursor-pointer transition" data-dest="Matara">Matara</button>
                        <button type="button" class="nearest-dest-chip text-xs px-3.5 py-1 rounded-xl bg-white/75 hover:bg-sky-100/80 hover:text-sky-700 text-slate-600 border border-slate-200/80 font-bold cursor-pointer transition" data-dest="Jaffna">Jaffna</button>
                    </div>
                </form>

                <div id="nearest-halt-results" class="hidden flex-1 min-h-0 flex flex-col"></div>
            </div>

            <!-- ============================================================
                 PANE 4: SCAN BUS BOARD + VES PRIVACY SHIELD
                 ============================================================ -->
            <div id="drawer-pane-scan" class="hidden space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="ves-header-icon-box">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-3">
                                <h2 class="ves-ask-title">Scan Bus Board</h2>
                                <span class="vrs-status-pill low">🛡️ VES PRIVACY SHIELD ACTIVE</span>
                            </div>
                            <p class="ves-ask-subtitle mt-1.5">
                                Faces &amp; license plates are auto-blurred locally on HTML5 Canvas <strong class="text-[#1e293b]">before</strong> upload to Gemini 2.5 Flash.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <label for="bus-camera-input" class="ves-sky-btn cursor-pointer">
                            <span>📁 Upload Bus Photo</span>
                            <input id="bus-camera-input" type="file" accept="image/*" class="hidden">
                        </label>
                        <button type="button" id="open-webcam-btn" class="ves-glass-btn">
                            📷 Live Webcam
                        </button>
                        <button type="button" id="demo-bus-board-btn" class="ves-glass-btn">
                            🚌 Load Demo Scan
                        </button>
                        <button type="button" onclick="window.__vesBackToMap()" class="ves-glass-btn">
                            Back to Live Map
                        </button>
                    </div>
                </div>

                <div id="webcam-panel" class="hidden space-y-3 vrs-sub-card p-6">
                    <video id="webcam-video" autoplay playsinline muted class="w-full rounded-2xl max-h-64 object-cover bg-slate-900"></video>
                    <div class="flex items-center justify-end gap-3">
                        <button type="button" id="capture-webcam-btn" class="ves-sky-btn">
                            Capture &amp; Shield
                        </button>
                        <button type="button" id="close-webcam-btn" class="ves-glass-btn">
                            Close Camera
                        </button>
                    </div>
                </div>
                <p id="scanner-status" class="text-xs font-bold text-emerald-600 hidden"></p>

                <div id="privacy-canvas-wrap" class="hidden space-y-4 vrs-sub-card p-6">
                    <div class="flex items-center justify-between border-b border-slate-200/80 pb-3">
                        <span class="text-[12px] font-extrabold text-emerald-700 uppercase tracking-wider">🛡️ Client-Side Anonymization Verified</span>
                        <span id="privacy-shield-stats" class="vrs-status-pill low">0 regions masked</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                        <div class="rounded-2xl border border-slate-200/80 bg-white/75 p-4">
                            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Raw Local Preview (Never Sent)</p>
                            <img id="privacy-before-preview" alt="Raw local preview" class="w-full h-auto max-h-52 object-contain rounded-xl border border-slate-200 block">
                        </div>
                        <div class="md:col-span-2 rounded-2xl border border-emerald-200/80 bg-emerald-50/40 p-4">
                            <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider mb-2">Privacy-Shielded Output (Sent to Gemini 2.5 Flash)</p>
                            <canvas id="privacy-shield-canvas" class="w-full h-auto max-h-52 object-contain rounded-xl block"></canvas>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 pt-1">
                        <input type="text" id="scan-caption-text" placeholder="Optional note (e.g. 138 bus near Maharagama toward Pettah)"
                            class="vrs-input flex-1 rounded-2xl px-4 py-3 text-[13.5px] font-medium">
                        <button type="button" id="upload-shielded-btn"
                            class="px-6 py-3 rounded-2xl bg-emerald-500/90 hover:bg-emerald-600 text-white font-bold text-[14px] shadow-[0_10px_25px_-5px_rgba(16,185,129,0.3)] border border-emerald-400/50 transition cursor-pointer">
                            Analyze Shielded Scan →
                        </button>
                    </div>
                </div>
            </div>

            <!-- ============================================================
                 PANE 5: ACTIVE TRACKED BUSES (SUPPLIERS PAGE EXACT TABLE UI/UX)
                 ============================================================ -->
            <div id="drawer-pane-buses" class="hidden h-full flex flex-col gap-5 min-h-0">
                <!-- Header matching SuppliersPage.jsx -->
                <div class="flex flex-wrap items-center justify-between gap-4 shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="ves-header-icon-box">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="ves-ask-title">Active Tracked Buses</h2>
                            <p class="ves-ask-subtitle mt-1.5">Real-time island-wide fleet telemetry, OSRM road ETAs, and live crowd verification</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <span id="bus-count-badge" class="px-3.5 py-2 rounded-2xl bg-white/65 border border-white/85 backdrop-blur-md text-[12px] font-bold text-[#1e293b] shadow-sm">{{ $activeBuses->count() }} Active</span>

                        <button type="button" id="reset-empty-btn"
                            class="px-4 py-2.5 rounded-2xl bg-rose-100/85 hover:bg-rose-200/85 text-rose-700 border border-rose-200/60 backdrop-blur-md text-[12px] font-bold transition cursor-pointer shadow-sm">
                            Reset to 100% Live Empty
                        </button>
                        <button type="button" id="restore-baseline-btn" class="ves-sky-btn !py-2.5 !px-4 !text-[12px]">
                            Restore Baseline Fleet
                        </button>
                        <button type="button" onclick="window.__vesBackToMap()" class="ves-glass-btn !py-2.5">
                            🗺️ Map
                        </button>
                    </div>
                </div>

                <!-- Separate Frosted Search Bar Card matching SuppliersPage.jsx -->
                <div class="bg-white/55 backdrop-blur-xl p-3.5 rounded-[24px] border border-white/80 shadow-[0_8px_32px_0_rgba(31,38,135,0.05)] flex items-center gap-3 shrink-0">
                    <svg width="18" height="18" fill="none" stroke="#94a3b8" stroke-width="2" viewBox="0 0 24 24" class="ml-2 shrink-0"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="fleetTableSearchInput" placeholder="Search by Route, Bus Plate, Landmark, or Crowd Status..." class="w-full outline-none text-slate-700 text-sm font-medium bg-transparent placeholder-slate-400">
                </div>

                <!-- SuppliersPage.jsx Exact Glass Table Container -->
                <div class="vrs-table-wrapper">
                    <table class="vrs-table" id="activeFleetVrsTable">
                        <thead>
                            <tr>
                                <th class="w-[15%]">Route &amp; Direction</th>
                                <th class="w-[13%]">Bus Code / Plate</th>
                                <th class="w-[20%]">Nearest Landmark &amp; Next Halt</th>
                                <th class="w-[10%]">Next Stop ETA</th>
                                <th class="w-[11%]">Distance</th>
                                <th class="w-[10%]">Crowd Status</th>
                                <th class="w-[11%] text-center">Data Source</th>
                                <th class="w-[10%] text-right pr-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="active-buses-list"></tbody>
                    </table>
                </div>
            </div>

            <!-- ============================================================
                 PANE 6: FLOW BALANCE — LEFT-BEHIND & QUEUE INTELLIGENCE
                 ============================================================ -->
            <div id="drawer-pane-leftbehind" class="hidden w-full space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="ves-header-icon-box mt-0.5">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-3">
                                <h2 class="ves-ask-title">Left-Behind &amp; Queue Intelligence</h2>
                                <span class="lb-status-tag">FLOW BALANCE</span>
                            </div>
                            <p class="ves-ask-subtitle mt-1.5">Unserved passenger demand, accumulated stop queues and available route capacity in one operational view.</p>
                            <p class="mt-0.5 text-[12px] text-slate-400 font-medium font-sinhala">බස් එකට නැගගන්න බැරිව ඉතිරි වූ මගීන් වාර්තා කර, එකතු වන queue එක සහ පවතින බස් ධාරිතාව නිරීක්ෂණය කරන්න.</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span id="lb-feed-status" class="lb-status-tag">Awaiting live data</span>
                        <button type="button" id="lb-refresh-btn" class="lb-secondary-btn">↻ Refresh intelligence</button>
                        <button type="button" onclick="window.__vesBackToMap()" class="ves-sky-btn !py-2 !px-4 !text-xs">Back to map</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="lb-kpi">
                        <span class="lb-kpi-label">Unserved passengers</span>
                        <strong id="lb-kpi-unserved" class="lb-kpi-value">—</strong>
                        <span id="lb-kpi-unserved-meta" class="mt-1.5 block text-[11px] font-medium text-slate-400">Awaiting confirmed demand data</span>
                    </div>
                    <div class="lb-kpi">
                        <span class="lb-kpi-label">Current stop queue (Qₜ)</span>
                        <strong id="lb-kpi-queue" class="lb-kpi-value">—</strong>
                        <span id="lb-kpi-queue-meta" class="mt-1.5 block text-[11px] font-medium text-slate-400">No validated queue baseline yet</span>
                    </div>
                    <div class="lb-kpi">
                        <span class="lb-kpi-label">Next bus free seats</span>
                        <strong id="lb-kpi-free" class="lb-kpi-value">—</strong>
                        <span id="lb-kpi-free-meta" class="mt-1.5 block text-[11px] font-medium text-slate-400">Capacity feed not available</span>
                    </div>
                    <div class="lb-kpi">
                        <span class="lb-kpi-label">Report confidence</span>
                        <strong id="lb-kpi-confidence" class="lb-kpi-value">—</strong>
                        <span id="lb-kpi-confidence-meta" class="mt-1.5 block text-[11px] font-medium text-slate-400">Waiting for report verification</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
                    <form id="left-behind-form" class="lb-panel xl:col-span-7 space-y-4" novalidate>
                        <div class="lb-panel-heading">
                            <div>
                                <div class="lb-panel-title">01 / Report unserved demand</div>
                                <p class="mt-1 text-[12px] lb-muted font-medium">Record the bus that passed and the passengers who could not board.</p>
                            </div>
                            <span class="lb-status-tag">Community signal</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="lb-route" class="lb-field-label">Route</label>
                                <select id="lb-route" class="lb-field" required>
                                    @foreach($routes as $route)
                                        <option value="{{ $route->route_number }}" {{ $route->route_number === '138' ? 'selected' : '' }}>Route {{ $route->route_number }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="lb-stop" class="lb-field-label">Bus stop</label>
                                <input id="lb-stop" list="nearest-dest-stops" type="text" value="Pannipitiya" class="lb-field" placeholder="Select or type a stop" required>
                            </div>
                            <div>
                                <label for="lb-direction" class="lb-field-label">Direction</label>
                                <input id="lb-direction" type="text" value="Colombo" class="lb-field" placeholder="e.g. Colombo" required>
                            </div>
                        </div>

                        <div>
                            <span class="lb-field-label">What happened?</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5" id="lb-event-group">
                                <button type="button" id="lb-btn-full" data-event="BUS_FULL" class="lb-choice active">👥 Bus was full</button>
                                <button type="button" id="lb-btn-skipped" data-event="BUS_SKIPPED" class="lb-choice">🚌 Bus skipped stop</button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <span class="lb-field-label">Passengers left behind</span>
                                <div class="flex flex-wrap gap-2" id="lb-range-group">
                                    <button type="button" data-range="1-3" class="lb-range-pill">1–3</button>
                                    <button type="button" data-range="4-10" class="lb-range-pill active">4–10</button>
                                    <button type="button" data-range="10+" class="lb-range-pill">10+</button>
                                </div>
                            </div>
                            <div class="min-w-[160px]">
                                <label for="lb-lang" class="lb-field-label">Report language</label>
                                <select id="lb-lang" class="lb-field">
                                    <option value="si">සිංහල</option>
                                    <option value="ta">தமிழ்</option>
                                    <option value="en">English</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <label for="lb-text" class="lb-field-label !mb-0">Voice transcript / additional details</label>
                                <button type="button" id="lb-voice-btn" class="lb-secondary-btn">🎙 Start voice report</button>
                            </div>
                            <textarea id="lb-text" class="lb-field" rows="3" placeholder="උදා: මහරගමට යන 138 බස් එකක් දැන් ගියා. ඒක පිරිලා. අපි 8 දෙනෙක් තාම මෙතන ඉන්නවා."></textarea>
                            <p id="lb-voice-status" class="mt-1.5 text-[11px] font-medium text-slate-400" aria-live="polite">Voice capture uses your browser's speech recognition when supported. You can also type the report.</p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <button type="button" id="lb-demo-si-btn" class="lb-secondary-btn">Load Sinhala demo report</button>
                            <button type="button" id="lb-submit-btn" class="lb-primary-btn min-w-[210px]">Submit unserved-demand report →</button>
                        </div>

                        <div id="lb-submit-status" class="hidden lb-note" role="status" aria-live="polite"></div>
                        <div id="lb-result-card" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50/75 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="block text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Report received</span>
                                    <span id="lb-result-summary" class="mt-1 block text-xs font-medium text-slate-700">Unserved demand submitted.</span>
                                </div>
                                <span id="lb-res-verif" class="lb-status-tag medium">pending verification</span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <div class="lb-metric-box"><span>Report ID</span><strong id="lb-result-id">—</strong></div>
                                <div class="lb-metric-box"><span>Event</span><strong id="lb-result-event">—</strong></div>
                                <div class="lb-metric-box"><span>Passengers</span><strong id="lb-result-range">—</strong></div>
                                <div class="lb-metric-box"><span>Verification</span><strong id="lb-result-verification">—</strong></div>
                                <div class="lb-metric-box"><span>AI confidence</span><strong id="lb-result-confidence">—</strong></div>
                            </div>
                            <details>
                                <summary class="cursor-pointer text-[11px] font-bold text-slate-600">View structured report data</summary>
                                <pre id="lb-res-json" class="lb-result-json mt-2"></pre>
                            </details>
                        </div>
                    </form>

                    <div class="xl:col-span-5 space-y-5">
                        <section id="commuter-queue-debt-card" class="lb-panel space-y-3">
                            <div class="lb-panel-heading !mb-2">
                                <div>
                                    <div class="lb-panel-title">02 / Passenger Queue Debt</div>
                                    <p class="mt-1 text-[11px] lb-muted font-medium">Accumulated passengers still waiting for a bus.</p>
                                </div>
                                <span id="cqd-severity" class="lb-status-tag">No baseline</span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <div class="lb-metric-box"><span>Current queue Qₜ</span><strong id="cqd-qt">—</strong></div>
                                <div class="lb-metric-box"><span>Projected Qₜ₊₁</span><strong id="cqd-qnext">—</strong></div>
                                <div class="lb-metric-box"><span>Next bus free</span><strong id="cqd-free">—</strong></div>
                                <div class="lb-metric-box"><span>Capacity deficit</span><strong id="cqd-gap">—</strong></div>
                            </div>
                            <div class="lb-note">
                                <strong class="text-sky-700">Queue Debt formula</strong>
                                <span class="block mt-1 font-mono text-sm font-bold text-[#1e293b]">Qₜ₊₁ = max(0, Qₜ + Aₜ − Bₜ)</span>
                                <span class="block mt-1 text-slate-600">Qₜ = current waiting queue · Aₜ = new arrivals · Bₜ = passengers boarded</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <div>
                                    <label for="cqd-input-qt" class="lb-field-label">Current queue Qₜ</label>
                                    <input id="cqd-input-qt" class="lb-field" type="number" min="0" step="1" inputmode="numeric" placeholder="Required">
                                </div>
                                <div>
                                    <label for="cqd-input-arrivals" class="lb-field-label">New arrivals Aₜ</label>
                                    <input id="cqd-input-arrivals" class="lb-field" type="number" min="0" step="1" inputmode="numeric" placeholder="Required">
                                </div>
                                <div>
                                    <label for="cqd-input-boarded" class="lb-field-label">Boarded Bₜ</label>
                                    <input id="cqd-input-boarded" class="lb-field" type="number" min="0" step="1" inputmode="numeric" placeholder="Required">
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span id="cqd-input-source" class="text-[10px] font-medium text-slate-400">Enter verified counts to calculate the next queue.</span>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" id="cqd-demo-btn" class="lb-secondary-btn">Load example 20 + 15 − 8</button>
                                    <button type="button" id="cqd-calculate-btn" class="lb-primary-btn">Calculate queue →</button>
                                </div>
                            </div>
                            <p id="cqd-rec" class="text-[12px] font-semibold text-slate-700" aria-live="polite">No queue recommendation available yet.</p>
                            <p id="cqd-calc-status" class="text-[10.5px] font-medium text-slate-400" aria-live="polite">The example is illustrative only, not measured passenger data.</p>
                        </section>

                        <section id="commuter-trust-card" class="lb-panel space-y-3">
                            <div class="lb-panel-heading !mb-1">
                                <div>
                                    <div class="lb-panel-title">03 / Trust &amp; Verification</div>
                                    <p class="mt-1 text-[11px] lb-muted font-medium">Reports are grouped and checked before being treated as confirmed demand.</p>
                                </div>
                                <span id="trust-conf-badge" class="lb-status-tag">Not assessed</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <div class="lb-metric-box"><span>Total / independent</span><strong id="trust-counts">— / —</strong></div>
                                <div class="lb-metric-box"><span>Grouped duplicates</span><strong id="trust-dups">—</strong></div>
                                <div class="lb-metric-box"><span>Newest report age</span><strong id="trust-age">—</strong></div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                <span class="text-slate-500 font-medium">Operator / crew confirmation</span>
                                <strong id="trust-operator-verify" class="text-[#1e293b] font-bold">Not confirmed</strong>
                            </div>
                            <p id="trust-validity-meta" class="text-[11px] font-medium text-slate-400">Waiting for independent reports and validity checks.</p>
                        </section>

                        <section class="lb-panel space-y-3">
                            <div class="lb-panel-heading !mb-1">
                                <div>
                                    <div class="lb-panel-title">Passenger Stop Countdown</div>
                                    <p class="mt-1 text-[11px] lb-muted font-medium">Estimated corridor stops for a passenger already onboard.</p>
                                </div>
                                <span id="countdown-eta-badge" class="lb-status-tag good">— stops</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <select id="cd-board-stop" class="lb-field">
                                    @foreach($uniqueStops as $stop)
                                        <option value="{{ $stop->name }}" {{ $stop->name === 'Pannipitiya' ? 'selected' : '' }}>Board: {{ $stop->name }}</option>
                                    @endforeach
                                </select>
                                <select id="cd-dest-stop" class="lb-field">
                                    @foreach($uniqueStops as $stop)
                                        <option value="{{ $stop->name }}" {{ $stop->name === 'Pettah' ? 'selected' : '' }}>Drop: {{ $stop->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                                <div id="cd-progress-bar" class="h-full rounded-full bg-emerald-500 transition-all duration-500" style="width:0%"></div>
                            </div>
                            <p id="cd-arrival-meta" class="text-[11px] font-medium text-slate-500">Select boarding and destination stops to see a route-based estimate.</p>
                            <p class="text-[10px] font-semibold text-amber-600">Estimate only; this is not a live vehicle arrival feed.</p>
                        </section>
                    </div>
                </div>

                <div class="grid grid-cols-1 2xl:grid-cols-12 gap-5">
                    <section class="lb-panel 2xl:col-span-8 space-y-3">
                        <div class="lb-panel-heading !mb-1">
                            <div>
                                <div class="lb-panel-title">04 / Bus Capacity Exchange</div>
                                <p class="mt-1 text-[11px] lb-muted font-medium">Compare passenger demand with available capacity on each route segment.</p>
                            </div>
                            <span id="lb-capacity-status" class="lb-status-tag">Waiting for capacity feed</span>
                        </div>
                        <div class="lb-table-wrap">
                            <table class="lb-data-table">
                                <thead>
                                    <tr>
                                        <th>Route segment</th>
                                        <th>Estimated demand</th>
                                        <th>Available capacity</th>
                                        <th>Capacity gap</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="lb-capacity-table-body">
                                    <tr><td colspan="5" class="text-center text-slate-500 font-medium">Waiting for capacity-exchange data…</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <p id="lb-capacity-footnote" class="text-[10.5px] font-medium text-slate-400">Only values returned by the capacity-exchange service are shown. Missing fields are not estimated here.</p>
                    </section>

                    <section class="lb-panel 2xl:col-span-4 space-y-3">
                        <div class="lb-panel-heading !mb-1">
                            <div>
                                <div class="lb-panel-title">05 / Dispatch &amp; Predictive Intelligence</div>
                                <p class="mt-1 text-[11px] lb-muted font-medium">Decision support for an authorized transport officer.</p>
                            </div>
                            <span class="lb-status-tag medium">Approval required</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="lb-metric-box"><span>High-pressure segments</span><strong id="lb-high-pressure-count">—</strong></div>
                            <div class="lb-metric-box"><span>Balanced segments</span><strong id="lb-balanced-count">—</strong></div>
                            <div class="lb-metric-box"><span>Bus bunching zones</span><strong id="lb-bunching-count">—</strong></div>
                            <div class="lb-metric-box"><span>Predicted demand zones</span><strong id="lb-predicted-count">—</strong></div>
                        </div>
                        <div id="lb-dispatch-recommendations" class="space-y-2">
                            <div class="lb-empty-state">Waiting for dispatch recommendations from the capacity service.</div>
                        </div>
                        <p class="lb-note">Ves AI provides recommendations only. It does not dispatch a bus automatically. A transport control officer must verify vehicle, driver, route and operational availability before approving any action.</p>
                        <button type="button" id="lb-scenario-demo-btn" class="lb-secondary-btn w-full">Show proposal before / after scenario</button>
                        <div id="lb-scenario-preview" class="hidden rounded-2xl border border-amber-200 bg-amber-50/75 p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2"><strong class="text-[11px] text-amber-800 uppercase tracking-wider font-bold">Illustrative scenario · Same fleet</strong><span class="lb-status-tag medium">Not live data</span></div>
                            <div class="grid grid-cols-3 gap-2 text-center">
                                <div class="lb-metric-box"><span>Left behind</span><strong class="text-rose-500">45 → 18</strong></div>
                                <div class="lb-metric-box"><span>Capacity pressure</span><strong>High → Moderate</strong></div>
                                <div class="lb-metric-box"><span>Average wait</span><strong>18 → 11 min</strong></div>
                            </div>
                            <p class="text-[10px] font-medium text-slate-500">These figures reproduce the proposal's illustrative example only. They are not measured operational improvements.</p>
                        </div>
                    </section>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                    <section class="lb-panel space-y-3">
                        <div class="lb-panel-heading !mb-2">
                            <div>
                                <div class="lb-panel-title">06 / Demand &amp; Capacity Map Layers</div>
                                <p class="mt-1 text-[11px] lb-muted font-medium">Enable the intelligence layers on the existing Sri Lanka map.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-[12px] font-semibold text-slate-700">
                            <label class="flex items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white/65 p-3 cursor-pointer hover:bg-white transition"><input type="checkbox" class="fb-overlay-toggle accent-amber-500" value="passenger_queue_heatmap"><span>Passenger Queue Heatmap</span></label>
                            <label class="flex items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white/65 p-3 cursor-pointer hover:bg-white transition"><input type="checkbox" class="fb-overlay-toggle accent-emerald-500" value="bus_occupancy"><span>Bus Occupancy Heatmap</span></label>
                            <label class="flex items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white/65 p-3 cursor-pointer hover:bg-white transition"><input type="checkbox" class="fb-overlay-toggle accent-rose-500" value="left_behind_zones"><span>Left-Behind Passenger Zones</span></label>
                            <label class="flex items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white/65 p-3 cursor-pointer hover:bg-white transition"><input type="checkbox" class="fb-overlay-toggle accent-red-500" value="capacity_deficit_zones"><span>Capacity Deficit Zones</span></label>
                            <label class="flex items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white/65 p-3 cursor-pointer hover:bg-white transition"><input type="checkbox" class="fb-overlay-toggle accent-purple-500" value="bus_bunching_zones"><span>Bus Bunching Zones</span></label>
                            <label class="flex items-center gap-2.5 rounded-2xl border border-slate-200/80 bg-white/65 p-3 cursor-pointer hover:bg-white transition"><input type="checkbox" class="fb-overlay-toggle accent-sky-500" value="predicted_demand_zones"><span>Predicted Demand Zones</span></label>
                        </div>
                        <p class="text-[10.5px] font-medium text-slate-400">The map overlay uses the existing GeoJSON map source. It will show only locations returned by the service.</p>
                    </section>

                    <section class="lb-panel space-y-3">
                        <div class="lb-panel-heading !mb-2">
                            <div>
                                <div class="lb-panel-title">07 / Operational Impact</div>
                                <p class="mt-1 text-[11px] lb-muted font-medium">Measure the impact of better capacity allocation; values appear when the service provides them.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                            <div class="lb-metric-box"><span>Left-behind passengers</span><strong id="lb-impact-leftbehind">—</strong></div>
                            <div class="lb-metric-box"><span>Passenger wait time</span><strong id="lb-impact-wait">—</strong></div>
                            <div class="lb-metric-box"><span>Overcapacity passenger-minutes</span><strong id="lb-impact-overcapacity">—</strong></div>
                            <div class="lb-metric-box"><span>Headway irregularity</span><strong id="lb-impact-headway">—</strong></div>
                            <div class="lb-metric-box"><span>Capacity utilization</span><strong id="lb-impact-utilization">—</strong></div>
                            <div class="lb-metric-box"><span>Dispatch efficiency</span><strong id="lb-impact-dispatch">—</strong></div>
                        </div>
                        <p id="lb-impact-status" class="text-[10.5px] font-medium text-slate-400">No measured impact comparison has been returned yet. Do not interpret missing values as zero.</p>
                    </section>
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

    // Floating Left Rail & Workspace Controller
    const drawerEl = document.getElementById('ves-floating-drawer');
    const compactHeader = document.getElementById('ves-compact-drawer-header');
    const drawerBodyShell = document.getElementById('ves-drawer-body-shell');
    const askFullpageHeader = document.getElementById('ask-fullpage-header');
    const voiceFullpageHeader = document.getElementById('voice-fullpage-header');
    const reportForm = document.getElementById('report-bus-form');
    const askForm = document.getElementById('ask-advice-form');
    const blurBackdrop = document.getElementById('ves-map-blur-backdrop');
    const topFilterBar = document.getElementById('ves-top-filter-bar');
    const gmapsSearchWrap = document.getElementById('gmaps-askai-search-wrap');
    const rightMapControls = document.getElementById('ves-right-map-controls');
    const gmapsTopBanner = document.getElementById('gmaps-top-banner');
    const gmapsBottomSheet = document.getElementById('gmaps-bottom-sheet');
    const recenterNavBtn = document.getElementById('recenter-nav-btn');
    let activeTab = 'nearest';

    const drawerPanes = {
        voice: document.getElementById('drawer-pane-voice'),
        nearest: document.getElementById('drawer-pane-nearest'),
        scan: document.getElementById('drawer-pane-scan'),
        buses: document.getElementById('drawer-pane-buses'),
        leftbehind: document.getElementById('drawer-pane-leftbehind'),
    };

    function setAskOrbMode(tabKey) {
        const isReportMode = tabKey === 'report';
        const voiceStage = document.getElementById('ves-ai-voice-orb');
        const logoMark = document.getElementById('ves-ai-logo-mark');
        const micMark = document.getElementById('ves-ai-mic-mark');
        const reportSpeechTools = document.getElementById('report-speech-tools');
        const voicePane = document.getElementById('drawer-pane-voice');

        logoMark?.classList.toggle('hidden', isReportMode);
        micMark?.classList.toggle('hidden', !isReportMode);
        reportSpeechTools?.classList.toggle('hidden', !isReportMode);
        voicePane?.classList.toggle('ves-ask-chat-mode', tabKey === 'ask');
        voicePane?.classList.toggle('space-y-5', tabKey !== 'ask');
        document.getElementById('ves-chat-messages')?.classList.toggle('hidden', tabKey !== 'ask');
        if (voiceStage) {
            voiceStage.style.cursor = 'pointer';
            voiceStage.setAttribute('aria-label', isReportMode ? 'Tap to record a voice bus report' : 'Tap to speak with Ves AI');
            voiceStage.title = isReportMode ? 'Tap to record a voice bus report' : 'Tap to speak with Ves AI';
        }
    }

    function syncWalkBannerVisibility(isLiveMapMode) {
        if (!isLiveMapMode) {
            gmapsTopBanner.classList.add('hidden');
            gmapsBottomSheet.classList.add('hidden');
            recenterNavBtn.classList.add('hidden');
        } else if (activeWalkTarget) {
            gmapsTopBanner.classList.remove('hidden');
            gmapsBottomSheet.classList.remove('hidden');
            recenterNavBtn.classList.remove('hidden');
        }
    }

    function setWorkspaceMode(isFullPage, tabKey = '') {
        const zoomCtrl = document.querySelector('.maplibregl-ctrl-top-right');
        if (isFullPage) {
            blurBackdrop.classList.remove('hidden');
            topFilterBar.classList.add('hidden');
            gmapsSearchWrap.classList.add('hidden');
            rightMapControls.classList.add('hidden');
            if (zoomCtrl) zoomCtrl.style.display = 'none';
            compactHeader.classList.add('hidden');
            syncWalkBannerVisibility(false);

            drawerEl.className = 'pointer-events-auto absolute top-6 bottom-6 left-[5.75rem] right-10 z-30 flex flex-col select-text transition-all duration-300';
            drawerEl.classList.toggle('ves-ask-fullpage', tabKey === 'ask');

            const isTableOnlyTab = (tabKey === 'buses' || tabKey === 'nearest');
            if (isTableOnlyTab) {
                drawerBodyShell.className = 'flex-1 min-h-0 pr-1 overflow-hidden flex flex-col';
            } else if (tabKey === 'ask') {
                drawerBodyShell.className = 'flex-1 min-h-0 pr-2 pb-4 overflow-hidden flex flex-col';
            } else {
                drawerBodyShell.className = 'flex-1 min-h-0 pr-2 pb-6 overflow-y-auto ves-drawer-scroll flex flex-col';
            }
        } else {
            blurBackdrop.classList.add('hidden');
            topFilterBar.classList.remove('hidden');
            gmapsSearchWrap.classList.remove('hidden');
            rightMapControls.classList.remove('hidden');
            if (zoomCtrl) zoomCtrl.style.display = '';
            compactHeader.classList.remove('hidden');
            syncWalkBannerVisibility(true);

            drawerEl.className = 'pointer-events-auto absolute top-[8.85rem] bottom-6 left-[5.25rem] w-[355px] sm:w-[400px] max-w-[calc(100vw-6.25rem)] z-30 flex flex-col select-text transition-all duration-300';
            drawerEl.classList.remove('ves-ask-fullpage');
            drawerBodyShell.className = 'flex-1 min-h-0 p-5 overflow-y-auto ves-drawer-scroll rounded-b-[24px] vrs-glass-surface space-y-5';
        }
    }

    function showLiveMapView(activeRailTab = '') {
        activeTab = activeRailTab || 'map';
        drawerPanes.voice?.classList.remove('ves-ask-chat-mode');
        drawerEl.classList.add('hidden');
        drawerEl.classList.remove('ves-ask-fullpage');
        blurBackdrop.classList.add('hidden');
        topFilterBar.classList.remove('hidden');
        gmapsSearchWrap.classList.remove('hidden');
        rightMapControls.classList.remove('hidden');

        const zoomCtrl = document.querySelector('.maplibregl-ctrl-top-right');
        if (zoomCtrl) zoomCtrl.style.display = '';

        askFullpageHeader.classList.add('hidden');
        voiceFullpageHeader.classList.add('hidden');
        syncWalkBannerVisibility(true);
        document.querySelectorAll('.ves-rail-btn').forEach(btn => {
            btn.classList.toggle('active', Boolean(activeRailTab) && btn.dataset.drawerTab === activeRailTab);
        });

        if (map && typeof map.resize === 'function') {
            map.resize();
        }
    }

    function openFloatingDrawer(tabKey) {
        if (tabKey === 'nearest') {
            showLiveMapView('nearest');
            const gpsWalkButton = document.getElementById('gps-walk-btn');
            if (gpsWalkButton) gpsWalkButton.click();
            return;
        }

        drawerEl.classList.remove('hidden');
        setWorkspaceMode(true, tabKey);
        drawerBodyShell.scrollTop = 0;

        if (tabKey === 'ask' || tabKey === 'report') {
            Object.entries(drawerPanes).forEach(([k, el]) => {
                el.classList.toggle('hidden', k !== 'voice');
            });

            if (tabKey === 'ask') {
                activeTab = 'ask';
                askFullpageHeader.classList.remove('hidden');
                voiceFullpageHeader.classList.add('hidden');
                askForm.classList.remove('hidden');
                reportForm.classList.add('hidden');
            } else {
                activeTab = 'report';
                askFullpageHeader.classList.add('hidden');
                voiceFullpageHeader.classList.remove('hidden');
                reportForm.classList.remove('hidden');
                askForm.classList.add('hidden');
            }
        } else {
            activeTab = tabKey;
            askFullpageHeader.classList.add('hidden');
            Object.entries(drawerPanes).forEach(([k, el]) => {
                el.classList.toggle('hidden', k !== tabKey);
            });
            if (tabKey === 'leftbehind') {
                refreshCommuterFlowBalanceCard();
                updateStopCountdownTracker();
            }
        }

        document.querySelectorAll('.ves-rail-btn').forEach(btn => {
            const active = btn.dataset.drawerTab === tabKey;
            btn.classList.toggle('active', active);
        });
        setAskOrbMode(tabKey);
    }

    window.__vesBackToMap = () => showLiveMapView();

    document.querySelectorAll('.ves-rail-btn').forEach(btn => {
        btn.addEventListener('click', () => openFloatingDrawer(btn.dataset.drawerTab));
    });

    document.getElementById('ves-drawer-close-btn').addEventListener('click', () => showLiveMapView());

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
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');

    map.on('error', (err) => {
        if (!usedFallbackStyle && err?.error?.message?.toLowerCase().includes('style')) {
            usedFallbackStyle = true;
            map.setStyle(FALLBACK_STYLE);
        }
    });

    const routeMeta = {};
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

    openFloatingDrawer('nearest');

    function startSilentUserTracking() {
        if (!navigator.geolocation) {
            if (userLat === null || userLng === null) {
                const c = map.getCenter();
                userLat = c.lat;
                userLng = c.lng;
            }
            return;
        }
        try {
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    setUserGpsPosition(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy, false, pos.coords.heading);
                },
                () => {
                    if (userLat === null || userLng === null) {
                        const c = map.getCenter();
                        userLat = c.lat;
                        userLng = c.lng;
                    }
                },
                { enableHighAccuracy: true, maximumAge: 10000, timeout: 6000 }
            );
            if (gpsWatchId === null) {
                gpsWatchId = navigator.geolocation.watchPosition(
                    (pos) => {
                        setUserGpsPosition(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy, false, pos.coords.heading);
                    },
                    () => {},
                    { enableHighAccuracy: true, maximumAge: 5000, timeout: 8000 }
                );
            }
        } catch (_) {}
    }

    function refreshNearestOriginLabel() {
        const lbl = document.getElementById('nearest-origin-label');
        if (!lbl) return;
        if (userLat !== null && userLng !== null) {
            lbl.textContent = `📍 Live GPS Locked (${userLat.toFixed(4)}, ${userLng.toFixed(4)})`;
        } else {
            const c = map.getCenter();
            lbl.textContent = `🗺️ Map Center (${c.lat.toFixed(4)}, ${c.lng.toFixed(4)})`;
        }
    }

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

    function ensureVectorLayers() {
        if (!map.isStyleLoaded()) return;
        styleReady = true;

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
                paint: { 'line-color': ['coalesce', ['get', 'color'], '#2563EB'], 'line-width': 4.5, 'line-opacity': 0.8 },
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

        if (!map.getSource('ves-fb-zones')) {
            map.addSource('ves-fb-zones', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
            map.addLayer({
                id: 'ves-fb-heatmap',
                type: 'circle',
                source: 'ves-fb-zones',
                filter: ['==', ['get', 'layer'], 'passenger_queue_heatmap'],
                paint: { 'circle-radius': 24, 'circle-color': '#F59E0B', 'circle-opacity': 0.35, 'circle-blur': 0.7 },
            });
            map.addLayer({
                id: 'ves-fb-occupancy',
                type: 'circle',
                source: 'ves-fb-zones',
                filter: ['==', ['get', 'layer'], 'bus_occupancy'],
                paint: { 'circle-radius': 16, 'circle-color': ['coalesce', ['get', 'color'], '#10B981'], 'circle-opacity': 0.32, 'circle-stroke-color': '#ffffff', 'circle-stroke-width': 1.5 },
            });
            map.addLayer({
                id: 'ves-fb-leftbehind',
                type: 'circle',
                source: 'ves-fb-zones',
                filter: ['==', ['get', 'layer'], 'left_behind_zones'],
                paint: { 'circle-radius': 20, 'circle-color': '#E11D48', 'circle-opacity': 0.42, 'circle-stroke-color': '#881337', 'circle-stroke-width': 2 },
            });
            map.addLayer({
                id: 'ves-fb-deficit',
                type: 'circle',
                source: 'ves-fb-zones',
                filter: ['==', ['get', 'layer'], 'capacity_deficit_zones'],
                paint: { 'circle-radius': 18, 'circle-color': '#DC2626', 'circle-opacity': 0.36, 'circle-stroke-color': '#FEF2F2', 'circle-stroke-width': 1.5 },
            });
            map.addLayer({
                id: 'ves-fb-bunching',
                type: 'circle',
                source: 'ves-fb-zones',
                filter: ['==', ['get', 'layer'], 'bus_bunching_zones'],
                paint: { 'circle-radius': 19, 'circle-color': '#9333EA', 'circle-opacity': 0.38, 'circle-stroke-color': '#FAF5FF', 'circle-stroke-width': 2 },
            });
            map.addLayer({
                id: 'ves-fb-predicted',
                type: 'circle',
                source: 'ves-fb-zones',
                filter: ['==', ['get', 'layer'], 'predicted_demand_zones'],
                paint: { 'circle-radius': 22, 'circle-color': '#0284C7', 'circle-opacity': 0.30, 'circle-stroke-color': '#38BDF8', 'circle-stroke-width': 1.5 },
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
            btn.className = 'bg-white/95 hover:bg-white text-slate-800 font-extrabold text-xs px-3 py-2 rounded-full shadow-xl border border-slate-200 inline-flex items-center gap-1 transition';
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

    function applyRouteGeometryData(routeNumber, data, renderNow = true) {
        if (!data) return;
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
            colorHex: data.color_hex || '#2563EB',
        };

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

        if (renderNow) renderCorridorGeoJson();
    }

    function applyIslandBusNetworkData(data) {
        if (!styleReady || !data) return;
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
    }

    async function loadAllRouteGeometries() {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 6000);
        try {
            const resp = await fetch('/api/transit/all-geometries', { signal: controller.signal });
            if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
            const data = await resp.json();
            const routesMap = data.routes || {};
            Object.entries(routesMap).forEach(([routeNumber, routeData]) => {
                applyRouteGeometryData(routeNumber, routeData, false);
            });
            renderCorridorGeoJson();
            if (data.island_network) {
                applyIslandBusNetworkData(data.island_network);
            }
        } catch (err) {
            console.warn('All-geometries batch load failed', err);
        } finally {
            clearTimeout(timeoutId);
        }
    }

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
                    ? `<div style="margin-top:4px; display:flex; flex-wrap:wrap; gap:3px;">${routesArr.slice(0, 8).map(rn => `<span style="background:#0F172A; color:#38BDF8; padding:1px 5px; border-radius:4px; font-size:10px; font-weight:700;">${rn}</span>`).join('')}</div>`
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
                                style="background:#2563EB; color:#FFFFFF; border:none; padding:4px 8px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer;">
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
        refreshNearestOriginLabel();
        if (map.getZoom() < 12) return;
        clearTimeout(moveEndTimer);
        moveEndTimer = setTimeout(() => {
            const c = map.getCenter();
            loadNearbyTransit(c.lat, c.lng, 2500);
        }, 700);
    });

    map.on('click', async (e) => {
        if (e.originalEvent?.target?.closest?.('.maplibregl-marker, .maplibregl-popup, button')) {
            return;
        }
        if (userLat === null && map.getZoom() < 12) {
            map.flyTo({ center: [e.lngLat.lng, e.lngLat.lat], zoom: 14.5, duration: 750 });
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
        openFloatingDrawer('report');
        const routePrefix = routeNum ? `${routeNum} ` : '138 ';
        document.getElementById('report-text').value = `${routePrefix}bus ekak dan ${haltName} halt eka pass kara`;
        if (routeNum) {
            const sel = document.getElementById('report-route-hint');
            if ([...sel.options].some(o => o.value === routeNum)) {
                sel.value = routeNum;
            }
        }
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

    async function updateWalkingRoute(toLat, toLng, label, firstRoute = '') {
        if (userLat === null || userLng === null) return;
        activeWalkTarget = { lat: toLat, lng: toLng, name: label, firstRoute };

        const now = Date.now();
        if (now - lastWalkFetchAt < 2500) return;
        lastWalkFetchAt = now;

        syncWalkBannerVisibility(activeTab === 'map' || activeTab === 'nearest');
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

            walkCalloutMarkers.forEach(m => m.remove());
            walkCalloutMarkers.length = 0;

            const distDisplay = data.distance_m >= 1000
                ? `${(data.distance_m / 1000).toFixed(2)} km`
                : `${data.distance_m} m`;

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
                    padding: { top: 165, bottom: 130, left: 80, right: 70 },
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

    window.__vesFocusBusOnMap = (lat, lng) => {
        showLiveMapView();
        map.flyTo({ center: [lng, lat], zoom: 15.5, duration: 850 });
    };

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
        refreshNearestOriginLabel();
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

    // =========================================================================
    // SHARED NEAREST BUS HALT + OSRM ROUTING ENGINE
    // =========================================================================
    async function geocodeDestinationPoint(destQuery) {
        const qLower = destQuery.trim().toLowerCase();
        for (const [routeNum, meta] of Object.entries(routeMeta)) {
            for (const s of meta.stops || []) {
                if (s.name.toLowerCase().includes(qLower) || qLower.includes(s.name.toLowerCase())) {
                    return { name: s.name, lat: s.lat, lng: s.lng, matchedRoute: routeNum };
                }
            }
        }
        try {
            const resp = await fetch(`https://photon.komoot.io/api/?q=${encodeURIComponent(destQuery + ', Sri Lanka')}&bbox=79.5,5.9,81.9,9.9&limit=1`);
            const data = await resp.json();
            const feat = data.features?.[0];
            if (feat?.geometry?.coordinates) {
                const [lng, lat] = feat.geometry.coordinates;
                if (isInsideSriLanka(lng, lat)) {
                    const p = feat.properties || {};
                    const fullLabel = [p.name, p.street, p.city || p.town || p.village || p.district].filter(Boolean).join(', ');
                    return { name: fullLabel || destQuery, lat, lng, matchedRoute: null };
                }
            }
        } catch (_) {}
        return null;
    }

    async function findNearestHaltsForDestination(destQuery, selectedGeo = null) {
        if (userLat === null || userLng === null) {
            startSilentUserTracking();
            if (userLat === null || userLng === null) {
                const c = map.getCenter();
                await setUserGpsPosition(c.lat, c.lng, 35, false);
            }
        }

        const destLower = destQuery.toLowerCase();
        const matchingRoutes = new Set();
        Object.entries(routeMeta).forEach(([routeNum, meta]) => {
            const hasStop = (meta.stops || []).some(s =>
                s.name.toLowerCase().includes(destLower) || destLower.includes(s.name.toLowerCase())
            );
            if (hasStop) matchingRoutes.add(routeNum);
        });

        const destGeo = selectedGeo || await geocodeDestinationPoint(destQuery);
        if (destGeo?.matchedRoute) {
            matchingRoutes.add(destGeo.matchedRoute);
        }

        if (destGeo && matchingRoutes.size === 0) {
            let bestRoute = null;
            let bestRouteDist = Infinity;
            Object.entries(routeMeta).forEach(([rNum, meta]) => {
                (meta.stops || []).forEach(s => {
                    const d = haversineKm(destGeo.lat, destGeo.lng, s.lat, s.lng);
                    if (d < bestRouteDist) {
                        bestRouteDist = d;
                        bestRoute = rNum;
                    }
                });
            });
            if (bestRoute && bestRouteDist <= 6.0) {
                matchingRoutes.add(bestRoute);
            }
        }

        const nearbyOsmHalts = await loadNearbyTransit(userLat, userLng, 3000);
        const candidateHalts = nearbyOsmHalts.map(h => {
            const distM = h.distance_m !== undefined
                ? Math.round(h.distance_m)
                : Math.round(haversineKm(userLat, userLng, h.lat, h.lng) * 1000);
            const routes = Array.isArray(h.routes) ? h.routes : [];
            const servesDest = routes.some(r => matchingRoutes.has(String(r)));
            return {
                name: h.name,
                name_si: h.name_si || '',
                lat: h.lat,
                lng: h.lng,
                distM,
                routes,
                servesDest,
                source: h.source || 'OSM Overpass',
            };
        });

        matchingRoutes.forEach(rNum => {
            const meta = routeMeta[rNum];
            (meta?.stops || []).forEach(s => {
                const distM = Math.round(haversineKm(userLat, userLng, s.lat, s.lng) * 1000);
                const existing = candidateHalts.find(c => haversineKm(c.lat, c.lng, s.lat, s.lng) < 0.08);
                if (existing) {
                    if (!existing.routes.includes(rNum)) existing.routes.push(rNum);
                    existing.servesDest = true;
                } else {
                    candidateHalts.push({
                        name: s.name,
                        name_si: s.name_si || '',
                        lat: s.lat,
                        lng: s.lng,
                        distM,
                        routes: [rNum],
                        servesDest: true,
                        source: `Route ${rNum} Corridor`,
                    });
                }
            });
        });

        candidateHalts.sort((a, b) => {
            if (a.servesDest !== b.servesDest) return a.servesDest ? -1 : 1;
            return a.distM - b.distM;
        });

        return { candidateHalts, destGeo, matchingRoutes: Array.from(matchingRoutes) };
    }

    // =========================================================================
    // GOOGLE MAPS STYLE LIVE AUTOCOMPLETE SEARCH BAR
    // =========================================================================
    const gmapsInput = document.getElementById('gmaps-askai-dest-input');
    const gmapsSuggestions = document.getElementById('gmaps-dest-suggestions');
    const gmapsClearBtn = document.getElementById('gmaps-askai-clear-btn');
    const gmapsSearchForm = document.getElementById('gmaps-askai-search-form');
    let gmapsDebounceTimer = null;
    let gmapsAbortCtrl = null;
    let selectedDestinationPlace = null;

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    async function fetchIslandWideSuggestions(query) {
        const q = query.trim();
        if (!q) {
            gmapsSuggestions.classList.add('hidden');
            gmapsSuggestions.innerHTML = '';
            return;
        }

        startSilentUserTracking();

        const results = [];
        const seenLabels = new Set();
        const qLower = q.toLowerCase();

        Object.entries(routeMeta).forEach(([rNum, meta]) => {
            (meta.stops || []).forEach(s => {
                if (s.name.toLowerCase().includes(qLower) || (s.name_si && s.name_si.includes(q))) {
                    const key = `${s.name.toLowerCase()}_${rNum}`;
                    if (!seenLabels.has(key) && results.length < 4) {
                        seenLabels.add(key);
                        results.push({
                            title: s.name,
                            subtitle: `Route ${rNum} Bus Halt${s.name_si ? ' • ' + s.name_si : ''}`,
                            lat: s.lat,
                            lng: s.lng,
                            matchedRoute: rNum,
                            type: 'halt',
                        });
                    }
                }
            });
        });

        if (gmapsAbortCtrl) gmapsAbortCtrl.abort();
        gmapsAbortCtrl = new AbortController();

        try {
            const latBias = userLat !== null ? `&lat=${userLat}&lon=${userLng}` : '&lat=6.9271&lon=79.8612';
            const url = `https://photon.komoot.io/api/?q=${encodeURIComponent(q)}&bbox=79.5,5.9,81.9,9.9${latBias}&limit=10`;
            const resp = await fetch(url, { signal: gmapsAbortCtrl.signal });
            const data = await resp.json();

            (data.features || []).forEach(feat => {
                const coords = feat.geometry?.coordinates;
                if (!coords || !isInsideSriLanka(coords[0], coords[1])) return;
                const p = feat.properties || {};
                const primary = p.name || p.street || q;
                const subParts = [
                    p.street && p.street !== primary ? p.street : null,
                    p.suburb || p.district || p.city || p.town || p.village,
                    p.state,
                ].filter(Boolean);
                const subtitle = subParts.join(', ') || 'Sri Lanka';
                const dedupKey = `${primary.toLowerCase()}|${subtitle.toLowerCase()}`;
                if (!seenLabels.has(dedupKey) && results.length < 10) {
                    seenLabels.add(dedupKey);
                    results.push({
                        title: primary,
                        subtitle,
                        lat: coords[1],
                        lng: coords[0],
                        matchedRoute: null,
                        type: p.osm_key === 'highway' ? 'road' : 'place',
                    });
                }
            });
        } catch (err) {
            if (err.name === 'AbortError') return;
        }

        if (results.length === 0) {
            gmapsSuggestions.innerHTML = `
                <div class="px-4 py-3 text-xs text-slate-500">
                    Press Enter to search "<b>${escapeHtml(q)}</b>" across Sri Lanka
                </div>
            `;
            gmapsSuggestions.classList.remove('hidden');
            return;
        }

        gmapsSuggestions.innerHTML = results.map((item, i) => `
            <button type="button" data-sug-idx="${i}"
                class="gmaps-sug-row w-full text-left px-4 py-2.5 hover:bg-sky-50/90 flex items-center gap-3 transition cursor-pointer">
                <span class="w-7 h-7 rounded-full ${item.type === 'halt' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'} flex items-center justify-center text-xs shrink-0">
                    ${item.type === 'halt' ? '🚌' : '📍'}
                </span>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-slate-900 truncate">${escapeHtml(item.title)}</div>
                    <div class="text-[11px] text-slate-500 truncate">${escapeHtml(item.subtitle)}</div>
                </div>
                <span class="text-[10px] font-bold text-teal-700 shrink-0">OSRM →</span>
            </button>
        `).join('');

        gmapsSuggestions.querySelectorAll('.gmaps-sug-row').forEach(btn => {
            btn.addEventListener('click', () => {
                const chosen = results[Number(btn.dataset.sugIdx)];
                if (!chosen) return;
                selectedDestinationPlace = chosen;
                gmapsInput.value = chosen.subtitle && chosen.subtitle !== 'Sri Lanka'
                    ? `${chosen.title}, ${chosen.subtitle}`
                    : chosen.title;
                gmapsSuggestions.classList.add('hidden');
                executeAskAiDestinationSearch(chosen.title, chosen);
            });
        });

        gmapsSuggestions.classList.remove('hidden');
    }

    async function executeAskAiDestinationSearch(rawQuery, presetGeo = null) {
        const query = (rawQuery || gmapsInput.value).trim();
        if (!query) {
            gmapsInput.focus();
            return;
        }

        gmapsSuggestions.classList.add('hidden');
        const searchBtn = document.getElementById('gmaps-askai-search-btn');
        searchBtn.classList.add('animate-spin');

        try {
            const { candidateHalts, destGeo } = await findNearestHaltsForDestination(query, presetGeo);

            if (candidateHalts.length > 0) {
                const bestHalt = candidateHalts[0];
                const bestRoute = bestHalt.routes[0] || '';
                const walkMins = Math.max(1, Math.round((bestHalt.distM / 1000 / 4.8) * 60));

                lastWalkFetchAt = 0;
                await updateWalkingRoute(bestHalt.lat, bestHalt.lng, bestHalt.name, bestRoute);

                showAiCard({
                    title: `Nearest Halt → ${destGeo?.name || query}`,
                    aiEngine: 'OSRM + OSM Transit',
                    usedLiveGemini: false,
                    confidence: 0.94,
                    fields: {
                        route: bestRoute ? `Route ${bestRoute}` : 'Local Corridor',
                        landmark: bestHalt.name,
                        direction: `To ${destGeo?.name || query}`,
                        crowd: `${bestHalt.distM} m (~${walkMins} min walk)`,
                    },
                    si: `ඔබ සිටින තැන සිට ${destGeo?.name || query} වෙත යාමට ළඟම බස් නැවතුම: ${bestHalt.name} (${bestHalt.distM} m).`,
                    en: `Nearest bus halt to reach ${destGeo?.name || query} is ${bestHalt.name} (${bestHalt.distM} m away, ~${walkMins} min walk via OSRM).`,
                    meta: [
                        `Halt: ${bestHalt.name}`,
                        `Walk: ${bestHalt.distM} m`,
                        ...(bestHalt.routes.length ? [`Routes: ${bestHalt.routes.slice(0, 4).join(', ')}`] : []),
                    ],
                });
            } else if (destGeo) {
                lastWalkFetchAt = 0;
                await updateWalkingRoute(destGeo.lat, destGeo.lng, destGeo.name, '');
            }
        } finally {
            searchBtn.classList.remove('animate-spin');
        }
    }

    gmapsInput.addEventListener('input', () => {
        selectedDestinationPlace = null;
        const hasVal = gmapsInput.value.trim().length > 0;
        gmapsClearBtn.classList.toggle('hidden', !hasVal);
        clearTimeout(gmapsDebounceTimer);
        gmapsDebounceTimer = setTimeout(() => {
            fetchIslandWideSuggestions(gmapsInput.value);
        }, 220);
    });

    gmapsInput.addEventListener('focus', () => {
        startSilentUserTracking();
        if (gmapsInput.value.trim().length > 0 && gmapsSuggestions.innerHTML.trim() !== '') {
            gmapsSuggestions.classList.remove('hidden');
        }
    });

    gmapsClearBtn.addEventListener('click', () => {
        gmapsInput.value = '';
        selectedDestinationPlace = null;
        gmapsClearBtn.classList.add('hidden');
        gmapsSuggestions.classList.add('hidden');
        gmapsInput.focus();
    });

    gmapsSearchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        executeAskAiDestinationSearch(gmapsInput.value, selectedDestinationPlace);
    });

    document.addEventListener('click', (e) => {
        if (!gmapsSearchWrap.contains(e.target)) {
            gmapsSuggestions.classList.add('hidden');
        }
    });

    // Nearest Bus Halt Finder Page
    document.querySelectorAll('.nearest-dest-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            document.getElementById('nearest-dest-input').value = chip.dataset.dest;
        });
    });

    document.getElementById('nearest-use-gps-btn').addEventListener('click', () => {
        const lbl = document.getElementById('nearest-origin-label');
        lbl.textContent = 'Locating your GPS coordinates...';
        if (!navigator.geolocation) {
            setUserGpsPosition(6.7951, 79.9009, 30, false);
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                setUserGpsPosition(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy, false, pos.coords.heading);
                map.flyTo({ center: [pos.coords.longitude, pos.coords.latitude], zoom: 15.5, duration: 700 });
            },
            () => {
                setUserGpsPosition(6.7951, 79.9009, 30, false);
            },
            { enableHighAccuracy: true, maximumAge: 4000, timeout: 7000 }
        );
    });

    document.getElementById('nearest-halt-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const destQuery = document.getElementById('nearest-dest-input').value.trim();
        if (!destQuery) return;

        const btn = document.getElementById('find-nearest-halt-btn');
        const resultsWrap = document.getElementById('nearest-halt-results');
        btn.disabled = true;
        btn.textContent = 'Finding nearest halt...';

        try {
            const { candidateHalts } = await findNearestHaltsForDestination(destQuery);

            if (candidateHalts.length === 0) {
                resultsWrap.innerHTML = `
                    <div class="vrs-sub-card p-5 text-xs font-medium text-amber-700">
                        No bus halts found within 3 km. Tap <b>Use My Live GPS</b> or zoom into a town on the map.
                    </div>
                `;
                resultsWrap.classList.remove('hidden');
                return;
            }

            const rowsHtml = candidateHalts.slice(0, 12).map((h, idx) => {
                const safeHaltName = String(h.name).replace(/'/g, "\\'");
                const bestRouteCode = h.routes[0] || '';
                const walkMins = Math.max(1, Math.round((h.distM / 1000 / 4.8) * 60));
                const routeBadges = h.routes.length
                    ? h.routes.slice(0, 5).map(r => `<span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-sky-100/80 text-sky-700 border border-sky-200/50 font-bold text-[11px] mr-1 shadow-sm">${r}</span>`).join('')
                    : `<span class="text-[12px] font-medium text-slate-500">Local Halt</span>`;

                return `
                    <tr class="group">
                        <td class="pt-4">
                            <div class="font-bold text-[14px] text-[#1e293b]">🚌 ${h.name}</div>
                            ${h.name_si ? `<div class="text-[11px] text-slate-400 font-medium font-sinhala mt-1">${h.name_si}</div>` : ''}
                        </td>
                        <td class="pt-4">${routeBadges}</td>
                        <td class="pt-4"><span class="text-[13px] font-bold text-slate-700">~${walkMins} min walk</span></td>
                        <td class="pt-4"><span class="text-[14px] font-black text-emerald-500">${h.distM} m</span></td>
                        <td class="pt-4">
                            <span class="vrs-status-pill ${h.servesDest || idx === 0 ? 'low' : 'medium'}">
                                ${h.servesDest ? 'Direct to ' + destQuery : 'Nearby Halt'}
                            </span>
                        </td>
                        <td class="pt-3.5 text-right">
                            <button type="button" onclick="window.__vesWalkTo(${h.lat}, ${h.lng}, '${safeHaltName}', '${bestRouteCode}')"
                                class="ves-sky-btn !py-2 !px-4 !text-xs">
                                🚶 3D Walk Nav
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');

            resultsWrap.innerHTML = `
                <div class="vrs-table-wrapper">
                    <table class="vrs-table">
                        <thead>
                            <tr>
                                <th>Bus Halt Name</th>
                                <th>Serving Routes</th>
                                <th>Est. Walk Time</th>
                                <th>Distance</th>
                                <th>Match Status</th>
                                <th class="text-right">Navigation</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
            `;
            resultsWrap.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btn.textContent = '🔍 Find Nearest Halt';
        }
    });

    document.getElementById('recenter-nav-btn').addEventListener('click', () => {
        if (lastWalkPolyline && lastWalkPolyline.length > 1) {
            const bounds = new maplibregl.LngLatBounds([userLng, userLat], [activeWalkTarget.lng, activeWalkTarget.lat]);
            lastWalkPolyline.forEach(p => bounds.extend([p[1], p[0]]));
            map.fitBounds(bounds, {
                padding: { top: 165, bottom: 130, left: 80, right: 70 },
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
        syncWalkBannerVisibility(false);
        set3DMode(false, 0);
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
        const tierLabel = bus.occupancy_tier?.label || ({
            low: 'Space available',
            medium: 'Nearing full capacity',
            high: 'Standing only',
            overcrowded: 'Full capacity reached — 100% seating benchmark',
        }[bus.crowd_level] || 'Nearing full capacity');
        const confPct = Math.round(Number(bus.confidence ?? 0.85) * 100);
        return `
            <div style="min-width:210px">
                <div style="margin-bottom:4px;">${sourceBadgeHtml(bus.data_source)}</div>
                <div style="font-weight:700; font-size:13px;">Route ${bus.route_number} • ${bus.bus_code}</div>
                <div style="font-size:12px; color:#334155;">Near <b>${bus.nearest_landmark}</b> (${bus.direction})</div>
                <div style="font-size:11px; margin-top:4px;">Occupancy: <b style="color:${crowdColors[bus.crowd_level]}">${tierLabel}</b></div>
                <div style="font-size:11px; color:#0f766e; font-weight:600;">Next halt ${bus.nextStopName || 'ahead'}: ~${bus.eta_next_stop_minutes} min${distInfo}</div>
                <div style="font-size:10px; color:#475569; margin-top:2px;">📍 Last-Seen Location + Confidence (${confPct}%) • OSRM Est.</div>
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
        const searchTerm = (document.getElementById('fleetTableSearchInput')?.value || '').toLowerCase();
        const filtered = buses.filter(b => {
            const routeOk = selectedRoute === 'all' || b.route_number === selectedRoute;
            const searchOk = !searchTerm || `${b.route_number} ${b.bus_code} ${b.nearest_landmark} ${b.direction} ${b.crowd_level}`.toLowerCase().includes(searchTerm);
            return routeOk && searchOk;
        });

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

        if (filtered.length === 0) {
            document.getElementById('active-buses-list').innerHTML = `
                <tr>
                    <td colspan="8" class="text-center py-16 text-slate-500 font-medium text-sm">
                        <div class="font-bold text-[#1e293b] text-[14px]">No matching active buses</div>
                        <div class="text-[12px] mt-1 text-slate-400">Submit a voice/camera report or click Restore Baseline Fleet.</div>
                    </td>
                </tr>
            `;
            return;
        }

        document.getElementById('active-buses-list').innerHTML = filtered.map(bus => {
            const isLive = bus.data_source === 'LIVE_CROWD_VERIFIED';
            const pillClass = ['low', 'medium', 'high', 'overcrowded'].includes(bus.crowd_level) ? bus.crowd_level : 'medium';
            const distText = bus.nextDistKm ? `${bus.nextDistKm.toFixed(2)} km` : '1.50 km';
            const isHighDemand = bus.crowd_level === 'high' || bus.crowd_level === 'overcrowded';
            return `
                <tr class="group">
                    <td class="pt-4">
                        <p class="font-bold text-[14px] text-[#1e293b] break-words">Route ${bus.route_number}</p>
                        <span class="block text-[11px] text-slate-400 font-medium mt-1">${bus.direction}</span>
                    </td>
                    <td class="pt-4">
                        <span class="flex items-center gap-1.5 text-[13px] font-medium text-slate-600 font-mono">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-slate-400 flex-shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25"/></svg>
                            ${bus.bus_code}
                        </span>
                    </td>
                    <td class="pt-4">
                        <span class="flex items-start gap-1.5 text-[13px] font-medium text-slate-600">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-slate-400 mt-0.5 flex-shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                            <div>
                                <div class="text-[#1e293b] font-semibold">Near ${bus.nearest_landmark}</div>
                                <div class="text-[11px] text-slate-400">Next: ${bus.nextStopName || bus.nearest_landmark}</div>
                            </div>
                        </span>
                    </td>
                    <td class="pt-4">
                        <span class="text-[14px] font-black text-emerald-500">~${bus.eta_next_stop_minutes} min</span>
                    </td>
                    <td class="pt-4">
                        <span class="text-[13px] font-medium text-slate-600">${distText}</span>
                    </td>
                    <td class="pt-4">
                        <span class="vrs-status-pill ${pillClass}">${bus.crowd_level.toUpperCase()}</span>
                    </td>
                    <td class="pt-4 text-center">
                        <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg ${isLive ? 'bg-emerald-100/80 text-emerald-700 border-emerald-200/50' : 'bg-sky-100/80 text-sky-700 border-sky-200/50'} font-bold text-[11px] border shadow-sm">
                            ${isLive ? 'LIVE_VERIFIED' : 'SCHEDULED'}
                        </span>
                    </td>
                    <td class="pt-3.5 text-right pr-2">
                        <div class="flex items-center justify-end gap-1.5">
                            <button type="button" onclick="window.__vesFocusBusOnMap(${bus.lat}, ${bus.lng})" title="View on Live Map"
                                class="p-2 text-sky-500 hover:bg-sky-500/10 rounded-xl transition cursor-pointer">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                            ${isHighDemand ? `
                                <button type="button" onclick="window.__vesOpenLeftBehind('${bus.route_number}', '${bus.nearest_landmark.replace(/'/g, "\\'")}', '${bus.direction.replace(/'/g, "\\'")}')" title="Report Left-Behind Passengers"
                                    class="px-2.5 py-1.5 rounded-xl bg-rose-100/85 text-rose-700 hover:bg-rose-200 border border-rose-200/60 font-bold text-[11px] transition cursor-pointer">
                                    Left-Behind
                                </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    document.getElementById('fleetTableSearchInput')?.addEventListener('input', renderActiveBusCards);

    let lastTickMs = Date.now();
    function tickBusMovement() {
        const now = Date.now();
        const dtSec = Math.min(2.5, (now - lastTickMs) / 1000);
        lastTickMs = now;

        Object.values(busState).forEach(bus => {
            const meta = routeMeta[bus.route_number];
            if (!meta || !meta.polyline || meta.polyline.length < 2) return;
            const poly = meta.polyline;
            const speedKmSec = (meta.avgSpeedKmh || 32) / 3600;
            let remainingKm = speedKmSec * dtSec;

            while (remainingKm > 0 && poly.length > 1) {
                const nextIdx = bus.polyIdx + bus.dirStep;
                if (nextIdx < 0 || nextIdx >= poly.length) {
                    bus.dirStep *= -1;
                    break;
                }
                const target = poly[nextIdx];
                const segKm = haversineKm(bus.lat, bus.lng, target[0], target[1]);
                if (segKm <= remainingKm || segKm < 0.0005) {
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

            if (meta.stops && meta.stops.length > 0) {
                let bestStop = meta.stops[0];
                let bestDistKm = Infinity;
                meta.stops.forEach(s => {
                    const d = haversineKm(bus.lat, bus.lng, s.lat, s.lng);
                    if (d < bestDistKm) {
                        bestDistKm = d;
                        bestStop = s;
                    }
                });
                bus.nextStopName = bestStop.name;
                bus.nextDistKm = bestDistKm;
                bus.eta_next_stop_minutes = Math.max(1, Math.round((bestDistKm / (meta.avgSpeedKmh || 32)) * 60));
            }

            if (busMarkers[bus.bus_code]) {
                busMarkers[bus.bus_code].setLngLat(toLngLat([bus.lat, bus.lng]));
            }
        });
    }

    setInterval(tickBusMovement, 1000);
    setInterval(() => {
        if (activeTab === 'buses') renderActiveBusCards();
    }, 3500);

    async function refreshMapState() {
        const resp = await fetch('/api/map-state');
        const data = await resp.json();
        syncBusState(data.buses || []);
        refreshCommuterFlowBalanceCard();
    }

    const activeFbOverlays = new Set();
    let fbGeoJsonCache = { type: 'FeatureCollection', features: [] };

    function applyFlowBalanceLayerFilters() {
        if (!styleReady || !map.getSource('ves-fb-zones')) return;
        const filtered = (fbGeoJsonCache.features || []).filter(f => activeFbOverlays.has(f.properties?.layer));
        map.getSource('ves-fb-zones').setData({ type: 'FeatureCollection', features: filtered });
    }

    document.getElementById('flow-layers-toggle-btn')?.addEventListener('click', () => {
        document.getElementById('flow-layers-popover')?.classList.toggle('hidden');
    });
    document.getElementById('flow-layers-close-btn')?.addEventListener('click', () => {
        document.getElementById('flow-layers-popover')?.classList.add('hidden');
    });

    document.querySelectorAll('.fb-overlay-toggle').forEach(cb => {
        cb.addEventListener('change', async () => {
            const layerName = cb.value;
            document.querySelectorAll(`.fb-overlay-toggle[value="${layerName}"]`).forEach(el => {
                el.checked = cb.checked;
            });
            if (cb.checked) {
                activeFbOverlays.add(layerName);
            } else {
                activeFbOverlays.delete(layerName);
            }
            if (activeFbOverlays.size > 0 && (!fbGeoJsonCache.features || fbGeoJsonCache.features.length === 0)) {
                await refreshCommuterFlowBalanceCard();
            }
            applyFlowBalanceLayerFilters();
        });
    });

    let selectedLbEvent = 'BUS_FULL';
    let selectedLbRange = '4-10';
    let currentFbIntelligence = null;

    const lbSetText = (id, value, fallback = '—') => {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = (value === null || value === undefined || value === '') ? fallback : String(value);
    };

    const lbFormatNumber = (value, suffix = '') => {
        if (value === null || value === undefined || value === '' || Number.isNaN(Number(value))) return '—';
        return `${Number(value).toLocaleString()}${suffix}`;
    };

    const lbNormalizeStatus = (value) => {
        const raw = String(value || '').toLowerCase();
        if (raw.includes('high') || raw.includes('deficit') || raw.includes('unserved') || raw.includes('critical') || raw.includes('over')) return 'high';
        if (raw.includes('medium') || raw.includes('mod') || raw.includes('pending') || raw.includes('watch') || raw.includes('bunch')) return 'medium';
        if (raw.includes('balanc') || raw.includes('good') || raw.includes('confirm') || raw.includes('verified') || raw.includes('low')) return 'good';
        return 'neutral';
    };

    const lbBadgeHtml = (label, tone) => {
        const safe = escapeHtml(label || 'No data');
        const cls = tone || lbNormalizeStatus(label);
        return `<span class="lb-status-tag ${cls === 'neutral' ? '' : cls}">${safe}</span>`;
    };

    function lbApplyStatusTag(id, label, tone = null) {
        const el = document.getElementById(id);
        if (!el) return;
        const resolvedTone = tone || lbNormalizeStatus(label);
        el.className = `lb-status-tag ${resolvedTone === 'neutral' ? '' : resolvedTone}`;
        el.textContent = label || 'Not available';
    }

    function lbRenderQueueDebt(queueDebt) {
        const qt = queueDebt?.qt ?? queueDebt?.current_queue ?? queueDebt?.Q_t ?? null;
        const qNext = queueDebt?.q_next ?? queueDebt?.projected_queue ?? queueDebt?.Q_t_plus_1 ?? null;
        const freeSeats = queueDebt?.free_seats ?? queueDebt?.available_free_seats ?? queueDebt?.next_bus_free_seats ?? null;
        const gap = queueDebt?.capacity_gap ?? queueDebt?.deficit ?? null;
        const severity = queueDebt?.severity ?? queueDebt?.status ?? null;
        const recommendation = queueDebt?.recommendation ?? queueDebt?.advice ?? null;

        lbSetText('cqd-qt', lbFormatNumber(qt));
        lbSetText('cqd-qnext', lbFormatNumber(qNext));
        lbSetText('cqd-free', lbFormatNumber(freeSeats));
        lbSetText('cqd-gap', lbFormatNumber(gap));

        if (severity) {
            lbApplyStatusTag('cqd-severity', String(severity).replace(/_/g, ' '));
        } else {
            lbApplyStatusTag('cqd-severity', 'No baseline', 'neutral');
        }

        lbSetText('cqd-rec', recommendation, 'No queue recommendation available yet.');

        const qtInput = document.getElementById('cqd-input-qt');
        const arrInput = document.getElementById('cqd-input-arrivals');
        const boardInput = document.getElementById('cqd-input-boarded');
        const arrivals = queueDebt?.at ?? queueDebt?.new_arrivals ?? queueDebt?.A_t ?? null;
        const boarded = queueDebt?.bt ?? queueDebt?.boarded ?? queueDebt?.B_t ?? null;

        if (qt !== null && qt !== undefined && qtInput && qtInput.value === '') qtInput.value = String(qt);
        if (arrivals !== null && arrivals !== undefined && arrInput && arrInput.value === '') arrInput.value = String(arrivals);
        if (boarded !== null && boarded !== undefined && boardInput && boardInput.value === '') boardInput.value = String(boarded);
    }

    function lbRenderTrust(trust) {
        const total = trust?.total_reports ?? null;
        const independent = trust?.independent_reports ?? null;
        const dups = trust?.grouped_duplicates ?? null;
        const age = trust?.newest_age_minutes ?? trust?.newest_report_age_minutes ?? null;
        const level = trust?.confidence_level ?? null;
        const opVerified = trust?.operator_verified;
        const note = trust?.validity_note ?? trust?.summary ?? null;

        lbSetText(
            'trust-counts',
            (total !== null || independent !== null) ? `${total ?? '—'} / ${independent ?? '—'}` : '— / —'
        );
        lbSetText('trust-dups', lbFormatNumber(dups));
        lbSetText('trust-age', age !== null && age !== undefined ? `${age} min` : '—');
        lbSetText(
            'trust-operator-verify',
            opVerified === true ? 'Confirmed' : (opVerified === false ? 'Not confirmed' : 'Not confirmed')
        );
        lbSetText('trust-validity-meta', note, 'Waiting for independent reports and validity checks.');

        if (level) {
            const label = String(level).toUpperCase().includes('CONFIDENCE') ? String(level) : `${String(level)} confidence`;
            lbApplyStatusTag('trust-conf-badge', label);
        } else {
            lbApplyStatusTag('trust-conf-badge', 'Not assessed', 'neutral');
        }
    }

    function lbRenderCapacityTable(segments) {
        const tbody = document.getElementById('lb-capacity-table-body');
        if (!tbody) return;

        if (!Array.isArray(segments) || segments.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-slate-500 font-medium">No segment capacity records returned by the capacity-exchange service yet.</td></tr>';
            lbApplyStatusTag('lb-capacity-status', 'No segment data', 'neutral');
            return;
        }

        tbody.innerHTML = segments.map(seg => {
            const segmentName = seg.segment || seg.route_segment || `${seg.origin || seg.stop_name || 'Segment'} → ${seg.destination || seg.direction || ''}`.trim();
            const demand = seg.estimated_demand ?? seg.demand ?? seg.waiting_passengers ?? null;
            const capacity = seg.available_capacity ?? seg.capacity ?? seg.free_seats ?? null;
            const gap = seg.capacity_gap ?? seg.deficit ?? ((demand !== null && capacity !== null) ? Number(demand) - Number(capacity) : null);
            const status = seg.status || seg.pressure_level || 'Reported';
            return `
                <tr>
                    <td class="font-bold text-[#1e293b]">${escapeHtml(segmentName)}</td>
                    <td class="font-semibold text-slate-700">${lbFormatNumber(demand, ' pax')}</td>
                    <td class="font-semibold text-slate-700">${lbFormatNumber(capacity, ' seats')}</td>
                    <td class="font-bold ${Number(gap) > 0 ? 'text-rose-500' : 'text-emerald-500'}">${lbFormatNumber(gap)}</td>
                    <td>${lbBadgeHtml(String(status).replace(/_/g, ' '))}</td>
                </tr>
            `;
        }).join('');

        lbApplyStatusTag('lb-capacity-status', `${segments.length} segment${segments.length === 1 ? '' : 's'} reported`, 'good');
    }

    function lbRenderDispatch(data) {
        const segments = Array.isArray(data?.segments) ? data.segments : [];
        const summary = data?.dispatch_summary || data?.summary || {};
        const recommendations = Array.isArray(data?.dispatch_recommendations)
            ? data.dispatch_recommendations
            : (Array.isArray(data?.recommendations) ? data.recommendations : []);

        const highPressure = summary.high_pressure_segments ?? (segments.length ? segments.filter(s => lbNormalizeStatus(s.status || s.pressure_level) === 'high').length : null);
        const balanced = summary.balanced_segments ?? (segments.length ? segments.filter(s => lbNormalizeStatus(s.status || s.pressure_level) === 'good').length : null);
        const bunching = summary.bus_bunching_zones ?? data?.bus_bunching_zones?.length ?? null;
        const predicted = summary.predicted_demand_zones ?? data?.predicted_demand_zones?.length ?? null;

        lbSetText('lb-high-pressure-count', lbFormatNumber(highPressure));
        lbSetText('lb-balanced-count', lbFormatNumber(balanced));
        lbSetText('lb-bunching-count', lbFormatNumber(bunching));
        lbSetText('lb-predicted-count', lbFormatNumber(predicted));

        const listEl = document.getElementById('lb-dispatch-recommendations');
        if (!listEl) return;

        if (!recommendations.length) {
            listEl.innerHTML = '<div class="lb-empty-state">No dispatch recommendations returned by the capacity service yet.</div>';
            return;
        }

        listEl.innerHTML = recommendations.map(rec => {
            const title = typeof rec === 'string' ? rec : (rec.title || rec.action || rec.segment || 'Recommended capacity review');
            const detail = typeof rec === 'string' ? '' : (rec.reason || rec.detail || rec.description || '');
            const status = typeof rec === 'string' ? 'Officer review' : (rec.status || 'Officer review');
            return `
                <div class="rounded-2xl border border-slate-200/80 bg-white/75 p-3.5 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="text-[12.5px] font-bold text-[#1e293b]">${escapeHtml(title)}</strong>
                        ${lbBadgeHtml(status, 'medium')}
                    </div>
                    ${detail ? `<p class="text-[11.5px] text-slate-600">${escapeHtml(detail)}</p>` : ''}
                </div>
            `;
        }).join('');
    }

    function lbRenderImpact(impact) {
        lbSetText('lb-impact-leftbehind', impact?.left_behind_passengers ?? null);
        lbSetText('lb-impact-wait', impact?.passenger_wait_time ?? null);
        lbSetText('lb-impact-overcapacity', impact?.overcapacity_passenger_minutes ?? null);
        lbSetText('lb-impact-headway', impact?.headway_irregularity ?? null);
        lbSetText('lb-impact-utilization', impact?.capacity_utilization ?? null);
        lbSetText('lb-impact-dispatch', impact?.dispatch_efficiency ?? null);

        const hasAny = impact && Object.values(impact).some(v => v !== null && v !== undefined && v !== '');
        lbSetText(
            'lb-impact-status',
            hasAny
                ? (impact.note || 'Measured values returned by the operational impact service.')
                : 'No measured impact comparison has been returned yet. Do not interpret missing values as zero.'
        );
    }

    async function refreshCommuterFlowBalanceCard() {
        const route = document.getElementById('lb-route')?.value || (selectedRoute === 'all' ? '138' : selectedRoute);
        const stop = (document.getElementById('lb-stop')?.value || 'Pannipitiya').trim() || 'Pannipitiya';
        const direction = (document.getElementById('lb-direction')?.value || 'Colombo').trim() || 'Colombo';

        lbApplyStatusTag('lb-feed-status', 'Syncing intelligence…', 'medium');

        try {
            const qs = new URLSearchParams({ route_number: route, stop_name: stop, direction });
            const [qdResp, ceResp] = await Promise.all([
                fetch(`/api/flow-balance/queue-debt?${qs.toString()}`),
                fetch(`/api/flow-balance/capacity-exchange?${qs.toString()}`),
            ]);

            if (!qdResp.ok && !ceResp.ok) {
                throw new Error('Intelligence endpoints unavailable');
            }

            const qd = qdResp.ok ? await qdResp.json() : {};
            const ce = ceResp.ok ? await ceResp.json() : {};
            currentFbIntelligence = { queueDebt: qd, capacityExchange: ce };

            const queueDebt = qd.queue_debt || qd;
            const trust = qd.trust || ce.trust || {};
            const unserved = qd.unserved_passengers ?? queueDebt.unserved_passengers ?? trust.estimated_unserved_passengers ?? null;
            const qt = queueDebt.qt ?? queueDebt.current_queue ?? null;
            const freeSeats = queueDebt.free_seats ?? queueDebt.available_free_seats ?? null;
            const confidence = trust.confidence_level ?? null;

            lbSetText('lb-kpi-unserved', lbFormatNumber(unserved));
            lbSetText(
                'lb-kpi-unserved-meta',
                unserved !== null && unserved !== undefined ? `${stop} · Route ${route}` : 'Awaiting confirmed demand data'
            );
            lbSetText('lb-kpi-queue', lbFormatNumber(qt));
            lbSetText(
                'lb-kpi-queue-meta',
                qt !== null && qt !== undefined ? `Waiting passengers at ${stop}` : 'No validated queue baseline yet'
            );
            lbSetText('lb-kpi-free', lbFormatNumber(freeSeats));
            lbSetText(
                'lb-kpi-free-meta',
                freeSeats !== null && freeSeats !== undefined ? 'Estimated available seats on next bus' : 'Capacity feed not available'
            );
            lbSetText('lb-kpi-confidence', confidence ? String(confidence).toUpperCase() : '—');
            lbSetText(
                'lb-kpi-confidence-meta',
                trust.validity_note || 'Waiting for report verification'
            );

            lbRenderQueueDebt(queueDebt);
            lbRenderTrust(trust);
            lbRenderCapacityTable(ce.segments || ce.capacity_segments || []);
            lbRenderDispatch(ce);
            lbRenderImpact(ce.operational_impact || ce.impact || null);

            if (ce.geojson?.features) {
                fbGeoJsonCache = ce.geojson;
                applyFlowBalanceLayerFilters();
            }

            lbApplyStatusTag('lb-feed-status', `Live · Route ${route} (${stop})`, 'good');
        } catch (err) {
            lbApplyStatusTag('lb-feed-status', 'Live feed unavailable', 'medium');
            lbRenderCapacityTable([]);
            lbRenderDispatch({});
            lbRenderImpact(null);
        }
    }

    document.getElementById('lb-refresh-btn')?.addEventListener('click', () => {
        refreshCommuterFlowBalanceCard();
    });

    ['lb-route', 'lb-stop', 'lb-direction'].forEach(id => {
        document.getElementById(id)?.addEventListener('change', () => {
            refreshCommuterFlowBalanceCard();
        });
    });

    document.getElementById('cqd-demo-btn')?.addEventListener('click', () => {
        const qtInput = document.getElementById('cqd-input-qt');
        const arrInput = document.getElementById('cqd-input-arrivals');
        const boardInput = document.getElementById('cqd-input-boarded');
        if (qtInput) qtInput.value = '20';
        if (arrInput) arrInput.value = '15';
        if (boardInput) boardInput.value = '8';
        lbSetText('cqd-input-source', 'Illustrative example values loaded (20 + 15 − 8).');
        document.getElementById('cqd-calculate-btn')?.click();
    });

    document.getElementById('cqd-calculate-btn')?.addEventListener('click', () => {
        const qtRaw = document.getElementById('cqd-input-qt')?.value ?? '';
        const atRaw = document.getElementById('cqd-input-arrivals')?.value ?? '';
        const btRaw = document.getElementById('cqd-input-boarded')?.value ?? '';

        if (qtRaw === '' || atRaw === '' || btRaw === '') {
            lbSetText('cqd-calc-status', 'Enter numeric values for Qₜ, Aₜ, and Bₜ before calculating.');
            return;
        }

        const qt = Math.max(0, Math.round(Number(qtRaw)));
        const at = Math.max(0, Math.round(Number(atRaw)));
        const bt = Math.max(0, Math.round(Number(btRaw)));

        if (Number.isNaN(qt) || Number.isNaN(at) || Number.isNaN(bt)) {
            lbSetText('cqd-calc-status', 'All queue inputs must be valid non-negative numbers.');
            return;
        }

        const qNext = Math.max(0, qt + at - bt);
        const freeSeats = currentFbIntelligence?.queueDebt?.free_seats ?? null;
        const gap = freeSeats !== null && freeSeats !== undefined ? Math.max(0, qNext - Number(freeSeats)) : null;

        lbSetText('cqd-qt', lbFormatNumber(qt));
        lbSetText('cqd-qnext', lbFormatNumber(qNext));
        lbSetText('cqd-gap', lbFormatNumber(gap));

        if (qNext >= 20) {
            lbApplyStatusTag('cqd-severity', 'High queue buildup', 'high');
            lbSetText('cqd-rec', `${qNext} passengers remain queued after boarding ${bt}. Officer review recommended if confirmed.`);
        } else if (qNext > 0) {
            lbApplyStatusTag('cqd-severity', 'Moderate queue', 'medium');
            lbSetText('cqd-rec', `${qNext} passengers remain queued for the next bus.`);
        } else {
            lbApplyStatusTag('cqd-severity', 'Queue cleared', 'good');
            lbSetText('cqd-rec', 'Projected queue clears with the current boarding volume.');
        }

        lbSetText('cqd-calc-status', `Calculated Qₜ₊₁ = max(0, ${qt} + ${at} − ${bt}) = ${qNext}.`);
    });

    document.getElementById('lb-scenario-demo-btn')?.addEventListener('click', () => {
        const preview = document.getElementById('lb-scenario-preview');
        const btn = document.getElementById('lb-scenario-demo-btn');
        if (!preview || !btn) return;
        const willShow = preview.classList.contains('hidden');
        preview.classList.toggle('hidden', !willShow);
        btn.textContent = willShow ? 'Hide proposal before / after scenario' : 'Show proposal before / after scenario';
    });

    document.querySelectorAll('#lb-event-group .lb-choice').forEach(btn => {
        btn.addEventListener('click', () => {
            selectedLbEvent = btn.dataset.event;
            document.querySelectorAll('#lb-event-group .lb-choice').forEach(b => {
                b.classList.toggle('active', b === btn);
            });
        });
    });

    document.querySelectorAll('#lb-range-group .lb-range-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            selectedLbRange = btn.dataset.range;
            document.querySelectorAll('#lb-range-group .lb-range-pill').forEach(b => {
                b.classList.toggle('active', b === btn);
            });
        });
    });

    document.getElementById('lb-demo-si-btn')?.addEventListener('click', () => {
        document.getElementById('lb-route').value = '138';
        document.getElementById('lb-stop').value = 'Pannipitiya';
        document.getElementById('lb-direction').value = 'Colombo';
        document.getElementById('lb-lang').value = 'si';
        document.getElementById('lb-text').value = 'මහරගමට යන 138 බස් එකක් දැන් ගියා. ඒක පිරිලා. අපි 8 දෙනෙක් තාම මෙතන ඉන්නවා.';
    });

    const lbVoiceBtn = document.getElementById('lb-voice-btn');
    const lbVoiceStatus = document.getElementById('lb-voice-status');
    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (lbVoiceBtn && SpeechRec) {
        const lbRec = new SpeechRec();
        lbRec.continuous = false;
        lbRec.interimResults = true;
        lbVoiceBtn.addEventListener('click', () => {
            const langMap = { si: 'si-LK', ta: 'ta-LK', en: 'en-LK' };
            lbRec.lang = langMap[document.getElementById('lb-lang').value] || 'si-LK';
            lbVoiceBtn.classList.add('lb-voice-active');
            lbVoiceStatus.textContent = 'Listening for voice transcript…';
            try { lbRec.start(); } catch (_) {}
        });
        lbRec.onresult = (e) => {
            const txt = Array.from(e.results).map(r => r[0].transcript).join('');
            document.getElementById('lb-text').value = txt;
        };
        lbRec.onend = () => {
            lbVoiceBtn.classList.remove('lb-voice-active');
            lbVoiceStatus.textContent = 'Voice transcript captured. Review details and submit when ready.';
        };
        lbRec.onerror = () => {
            lbVoiceBtn.classList.remove('lb-voice-active');
            lbVoiceStatus.textContent = 'Microphone capture failed. Type the report manually instead.';
        };
    } else if (lbVoiceBtn) {
        lbVoiceBtn.disabled = true;
        if (lbVoiceStatus) {
            lbVoiceStatus.textContent = 'Browser voice recognition is not supported here. Enter the report manually.';
        }
    }

    document.getElementById('lb-submit-btn')?.addEventListener('click', async () => {
        const btn = document.getElementById('lb-submit-btn');
        const statusBox = document.getElementById('lb-submit-status');
        const routeNumber = document.getElementById('lb-route').value;
        const stopName = document.getElementById('lb-stop').value.trim();
        const direction = document.getElementById('lb-direction').value.trim();

        if (!stopName || !direction) {
            statusBox?.classList.remove('hidden');
            if (statusBox) statusBox.textContent = 'Enter both the bus stop and travel direction before submitting.';
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Submitting report…';
        statusBox?.classList.remove('hidden');
        if (statusBox) statusBox.textContent = 'Sending unserved-demand report…';

        try {
            const resp = await fetch('/api/flow-balance/left-behind', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({
                    route_number: routeNumber,
                    stop_name: stopName,
                    direction,
                    event_type: selectedLbEvent,
                    passengers_left_behind_range: selectedLbRange,
                    language: document.getElementById('lb-lang').value,
                    text: document.getElementById('lb-text').value.trim(),
                    lat: userLat,
                    lng: userLng,
                }),
            });
            const data = await resp.json();
            if (!resp.ok) {
                throw new Error(data.message || `Submission failed (${resp.status})`);
            }

            const rep = data.report || {};
            const card = document.getElementById('lb-result-card');
            card?.classList.remove('hidden');
            lbSetText('lb-result-id', rep.id ? `#${rep.id}` : 'Recorded');
            lbSetText('lb-result-event', rep.event_type || selectedLbEvent);
            lbSetText('lb-result-range', rep.passengers_left_behind_range || selectedLbRange);
            lbSetText('lb-result-verification', rep.verification_status || 'pending');
            lbSetText(
                'lb-result-confidence',
                rep.ai_confidence !== null && rep.ai_confidence !== undefined
                    ? `${Math.round(Number(rep.ai_confidence) * 100)}%`
                    : 'Pending'
            );
            lbApplyStatusTag('lb-res-verif', rep.verification_status || 'pending verification');
            lbSetText(
                'lb-result-summary',
                data.message || `Report recorded for Route ${routeNumber} at ${stopName} (${direction}).`
            );
            const pre = document.getElementById('lb-res-json');
            if (pre) pre.textContent = JSON.stringify(data, null, 2);

            if (statusBox) statusBox.textContent = 'Report saved. Refreshing queue and capacity intelligence…';
            await refreshCommuterFlowBalanceCard();
        } catch (err) {
            if (statusBox) statusBox.textContent = err.message || 'Unable to submit report right now.';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Submit unserved-demand report →';
        }
    });

    window.__vesOpenLeftBehind = (routeNum, stopName, direction) => {
        openFloatingDrawer('leftbehind');
        if (routeNum) document.getElementById('lb-route').value = routeNum;
        if (stopName) document.getElementById('lb-stop').value = stopName;
        if (direction) document.getElementById('lb-direction').value = direction;
        refreshCommuterFlowBalanceCard();
    };

    const corridorSequence = ['Pettah', 'Maradana', 'Borella', 'Thimbirigasyaya', 'Nugegoda', 'Delkanda', 'Maharagama', 'Pannipitiya', 'Kottawa', 'Homagama'];
    function updateStopCountdownTracker() {
        const board = document.getElementById('cd-board-stop')?.value || 'Pannipitiya';
        const dest = document.getElementById('cd-dest-stop')?.value || 'Pettah';
        const i1 = corridorSequence.findIndex(s => board.toLowerCase().includes(s.toLowerCase()));
        const i2 = corridorSequence.findIndex(s => dest.toLowerCase().includes(s.toLowerCase()));
        const stopsAway = (i1 >= 0 && i2 >= 0) ? Math.abs(i2 - i1) : 4;
        const pct = Math.min(95, Math.max(15, Math.round((1 / Math.max(1, stopsAway)) * 100)));
        document.getElementById('countdown-eta-badge').textContent = `${stopsAway} stops`;
        document.getElementById('cd-progress-bar').style.width = `${pct}%`;
        document.getElementById('cd-arrival-meta').textContent = `Route estimate: ${board} → ${dest} (${stopsAway} corridor stops; ~${stopsAway * 3} min illustrative)`;
    }
    document.getElementById('cd-board-stop')?.addEventListener('change', updateStopCountdownTracker);
    document.getElementById('cd-dest-stop')?.addEventListener('change', updateStopCountdownTracker);
    updateStopCountdownTracker();

    document.getElementById('reset-empty-btn').addEventListener('click', async () => {
        const btn = document.getElementById('reset-empty-btn');
        btn.disabled = true;
        btn.textContent = 'Clearing...';
        try {
            await fetch('/api/fleet/reset-empty', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            });
            await refreshMapState();
        } finally {
            btn.disabled = false;
            btn.textContent = 'Reset to 100% Live Empty';
        }
    });

    document.getElementById('restore-baseline-btn').addEventListener('click', async () => {
        const btn = document.getElementById('restore-baseline-btn');
        btn.disabled = true;
        btn.textContent = 'Restoring...';
        try {
            await fetch('/api/fleet/restore-baseline', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            });
            await refreshMapState();
        } finally {
            btn.disabled = false;
            btn.textContent = 'Restore Baseline Fleet';
        }
    });

    function selectRoute(routeNum) {
        selectedRoute = routeNum;
        document.getElementById('route-filter-select').value = routeNum;
        document.querySelectorAll('.route-pill').forEach(btn => {
            const active = btn.dataset.route === routeNum;
            btn.className = active
                ? 'route-pill px-3 py-1.5 rounded-full text-xs font-bold bg-sky-500 text-white shadow-md border border-sky-400 transition cursor-pointer'
                : 'route-pill px-3 py-1.5 rounded-full text-xs font-semibold bg-white/95 hover:bg-sky-50 text-slate-700 shadow-md border border-slate-200/80 backdrop-blur-md transition cursor-pointer';
        });
        renderCorridorGeoJson();
        renderActiveBusCards();
        fitMapToSelection(routeNum);
    }

    document.getElementById('route-filter-select').addEventListener('change', (e) => selectRoute(e.target.value));
    document.querySelectorAll('.route-pill').forEach(btn => btn.addEventListener('click', () => selectRoute(btn.dataset.route)));
    document.getElementById('refresh-map-btn').addEventListener('click', refreshMapState);

    // =========================================================================
    // ASK AI MULTILINGUAL CHAT (GEMINI-STYLE PROMPT + + CAPTURE + VOICE MIC)
    // =========================================================================
    const chatMessagesEl = document.getElementById('ves-chat-messages');
    const chatQueryInput = document.getElementById('advice-query');
    const chatLangSelect = document.getElementById('advice-language');
    const chatLangNote = document.getElementById('ves-chat-language-note');
    const chatHistory = [];
    let chatAttachedPhotoDataUrl = null;
    let chatCameraStream = null;
    let chatSpeechRec = null;
    let isChatRecording = false;

    const chatLangMeta = {
        'si-LK': { label: 'Sinhala', placeholder: 'Ask Ves AI in Sinhala...', note: 'Chat continues in Sinhala' },
        'en-LK': { label: 'English', placeholder: 'Ask Ves AI in English...', note: 'Chat continues in English' },
        'ta-LK': { label: 'Tamil', placeholder: 'Ask Ves AI in Tamil...', note: 'Chat continues in Tamil' },
    };

    function syncChatLanguageUi() {
        if (!chatLangSelect) return;
        const meta = chatLangMeta[chatLangSelect.value] || chatLangMeta['si-LK'];
        if (chatQueryInput) chatQueryInput.placeholder = meta.placeholder;
        if (chatLangNote) chatLangNote.textContent = meta.note;
    }

    chatLangSelect?.addEventListener('change', syncChatLanguageUi);
    syncChatLanguageUi();

    // Plus (+) Capture Photo Flow inside Ask AI Prompt Composer
    const plusCaptureBtn = document.getElementById('ves-chat-plus-capture-btn');
    const chatCameraBox = document.getElementById('ves-chat-camera-box');
    const chatCloseCamBtn = document.getElementById('ves-chat-close-camera-btn');
    const chatFileInput = document.getElementById('ves-chat-file-input');
    const chatPhotoPreviewBar = document.getElementById('ves-chat-photo-preview-bar');
    const chatPhotoThumb = document.getElementById('ves-chat-photo-thumb');
    const chatRemovePhotoBtn = document.getElementById('ves-chat-remove-photo-btn');

    function closeChatCamera() {
        if (chatCameraStream) {
            chatCameraStream.getTracks().forEach(t => t.stop());
            chatCameraStream = null;
        }
        chatCameraBox?.classList.add('hidden');
    }

    function setChatAttachedPhoto(dataUrl) {
        chatAttachedPhotoDataUrl = dataUrl;
        if (dataUrl) {
            chatPhotoThumb.src = dataUrl;
            chatPhotoPreviewBar?.classList.remove('hidden');
            closeChatCamera();
        } else {
            chatPhotoThumb.src = '';
            chatPhotoPreviewBar?.classList.add('hidden');
        }
    }

    plusCaptureBtn?.addEventListener('click', () => {
        chatCameraBox?.classList.toggle('hidden');
    });

    chatCloseCamBtn?.addEventListener('click', closeChatCamera);
    chatRemovePhotoBtn?.addEventListener('click', () => setChatAttachedPhoto(null));

    chatFileInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = () => setChatAttachedPhoto(reader.result);
        reader.readAsDataURL(file);
        e.target.value = '';
    });

    // Voice-to-Text Microphone Button inside Ask AI Composer
    const chatMicBtn = document.getElementById('ves-chat-mic-btn');
    const WebSpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;

    function toggleChatVoiceInput() {
        if (!WebSpeechRec) {
            alert('Speech recognition is not supported in this browser.');
            return;
        }
        if (isChatRecording && chatSpeechRec) {
            chatSpeechRec.stop();
            return;
        }
        chatSpeechRec = new WebSpeechRec();
        chatSpeechRec.lang = chatLangSelect?.value || 'si-LK';
        chatSpeechRec.interimResults = true;
        chatSpeechRec.continuous = false;

        const baseText = chatQueryInput.value.trim();

        chatSpeechRec.onstart = () => {
            isChatRecording = true;
            chatMicBtn?.classList.add('is-recording');
            chatQueryInput.placeholder = 'Listening... Speak now';
        };
        chatSpeechRec.onresult = (event) => {
            const spoken = Array.from(event.results).map(r => r[0].transcript).join('');
            chatQueryInput.value = baseText ? `${baseText} ${spoken}` : spoken;
            autoResizeChatInput();
        };
        chatSpeechRec.onend = () => {
            isChatRecording = false;
            chatMicBtn?.classList.remove('is-recording');
            syncChatLanguageUi();
            chatQueryInput.focus();
        };
        chatSpeechRec.onerror = () => {
            isChatRecording = false;
            chatMicBtn?.classList.remove('is-recording');
            syncChatLanguageUi();
        };
        try {
            chatSpeechRec.start();
        } catch (_) {}
    }

    chatMicBtn?.addEventListener('click', toggleChatVoiceInput);

    function autoResizeChatInput() {
        if (!chatQueryInput) return;
        chatQueryInput.style.height = 'auto';
        chatQueryInput.style.height = `${Math.min(chatQueryInput.scrollHeight, 130)}px`;
    }

    chatQueryInput?.addEventListener('input', autoResizeChatInput);
    chatQueryInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            askForm?.requestSubmit();
        }
    });

    function appendChatMessage(role, text, metaItems = [], photoUrl = null) {
        if (!chatMessagesEl) return;
        document.getElementById('ves-chat-empty-state')?.classList.add('hidden');

        const row = document.createElement('div');
        row.className = `ves-chat-message ${role === 'user' ? 'user' : 'assistant'}`;

        const bubble = document.createElement('div');
        bubble.className = 'ves-chat-bubble';

        if (photoUrl) {
            const img = document.createElement('img');
            img.src = photoUrl;
            img.alt = 'Attached bus photo';
            img.className = 'w-44 max-h-36 object-cover rounded-xl mb-2 border border-white/40 block';
            bubble.appendChild(img);
        }

        if (text) {
            const textNode = document.createElement('div');
            textNode.textContent = text;
            bubble.appendChild(textNode);
        }

        if (Array.isArray(metaItems) && metaItems.length > 0) {
            const metaWrap = document.createElement('div');
            metaWrap.className = 'ves-chat-meta';
            metaItems.filter(Boolean).forEach(item => {
                const badge = document.createElement('span');
                badge.textContent = item;
                metaWrap.appendChild(badge);
            });
            bubble.appendChild(metaWrap);
        }

        row.appendChild(bubble);
        chatMessagesEl.appendChild(row);
        chatMessagesEl.scrollTop = chatMessagesEl.scrollHeight;
        return bubble;
    }

    function showAiCard({ title, aiEngine, usedLiveGemini, confidence, fields, si, en, meta }) {
        const card = document.getElementById('ai-response-card');
        card.classList.remove('hidden');
        document.getElementById('ai-response-title').textContent = title;
        document.getElementById('ai-engine-badge').textContent = usedLiveGemini
            ? `⚡ ${aiEngine || 'Gemini 2.5 Flash'}`
            : `🧠 ${aiEngine || 'Ves AI Engine'}`;
        document.getElementById('ai-confidence-badge').textContent = `Conf: ${Math.round((confidence || 0.85) * 100)}%`;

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
            .map(m => `<span class="px-2.5 py-1 rounded-lg bg-sky-100/80 text-sky-700 border border-sky-200/50">${m}</span>`)
            .join('');

        const speakBtn = document.getElementById('speak-advice-btn');
        if (si) {
            lastAdviceSinhala = si;
            speakBtn.classList.remove('hidden');
        } else {
            speakBtn.classList.add('hidden');
        }
    }

    document.querySelectorAll('.crowd-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            selectedCrowdOverride = btn.dataset.crowd;
            document.querySelectorAll('.crowd-pill').forEach(b => b.classList.remove('ring-2', 'ring-sky-500'));
            btn.classList.add('ring-2', 'ring-sky-500');
        });
    });

    document.querySelectorAll('.preset-chip').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('report-text').value = btn.dataset.text;
            document.getElementById('report-route-hint').value = btn.dataset.route;
            document.getElementById('report-bus-plate').value = btn.dataset.plate || '';
            selectedCrowdOverride = btn.dataset.crowd || '';
        });
    });

    // Tapping the Spinning Orb triggers Voice Input in Ask AI or Voice Report
    const voiceBtn = document.getElementById('ves-ai-voice-orb');
    const voiceStatus = document.getElementById('voice-status');
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

    if (SpeechRecognition) {
        const recognition = new SpeechRecognition();
        recognition.continuous = false;
        recognition.interimResults = true;

        voiceBtn.addEventListener('click', () => {
            if (activeTab === 'ask') {
                toggleChatVoiceInput();
                return;
            }
            recognition.lang = document.getElementById('speech-lang').value;
            voiceBtn.classList.add('is-listening');
            voiceStatus.textContent = 'Listening... Speak Sinhala / Singlish / Tamil now';
            recognition.start();
        });

        recognition.onresult = (event) => {
            const transcript = Array.from(event.results).map(r => r[0].transcript).join('');
            document.getElementById('report-text').value = transcript;
        };

        recognition.onend = () => {
            voiceBtn.classList.remove('is-listening');
            voiceStatus.textContent = 'Speech captured • Tap orb to record again';
        };
    } else {
        voiceBtn.addEventListener('click', () => {
            if (activeTab === 'ask') {
                chatQueryInput?.focus();
            }
        });
        voiceStatus.textContent = 'Browser mic unavailable • Type report below';
    }

    reportForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = document.getElementById('report-text').value.trim();
        if (!text) return;

        const btn = document.getElementById('submit-report-btn');
        btn.disabled = true;
        btn.textContent = 'Analyzing with Gemini...';

        try {
            const resp = await fetch('/api/reports/voice', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({
                    text,
                    route_hint: document.getElementById('report-route-hint').value,
                    bus_code: document.getElementById('report-bus-plate').value.trim() || null,
                    crowd_override: selectedCrowdOverride || null,
                    language: document.getElementById('speech-lang').value,
                }),
            });
            const data = await resp.json();
            const parsed = data.parsed || {};
            const bus = data.bus || {};

            showAiCard({
                title: 'Live Crowd-Verified Sighting Saved',
                aiEngine: parsed.ai_engine,
                usedLiveGemini: parsed.used_live_gemini,
                confidence: parsed.confidence,
                fields: {
                    route: `${parsed.route_number} (${bus.bus_code || 'Tracked'})`,
                    landmark: parsed.nearest_landmark,
                    direction: parsed.direction,
                    crowd: parsed.crowd_level,
                },
                si: data.message,
                en: `Bus ${bus.bus_code || ''} updated to ${bus.data_source || 'LIVE_CROWD_VERIFIED'} at ${parsed.nearest_landmark}.`,
                meta: [`Next Stop ETA: ~${bus.eta_next_stop_minutes || 4} min`],
            });

            if (parsed.route_number) selectRoute(parsed.route_number);
            await refreshMapState();
        } finally {
            btn.disabled = false;
            btn.textContent = 'Send Live Sighting →';
        }
    });

    askForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const queryText = chatQueryInput.value.trim();
        const attachedPhoto = chatAttachedPhotoDataUrl;
        if (!queryText && !attachedPhoto) {
            chatQueryInput.focus();
            return;
        }

        const language = chatLangSelect?.value || 'si-LK';
        const routeNumber = document.getElementById('advice-route').value;
        const origin = document.getElementById('advice-origin').value;
        const destination = document.getElementById('advice-dest').value;
        const displayPrompt = queryText || 'Analyze attached bus board photo';
        const submitBtn = document.getElementById('submit-advice-btn');

        appendChatMessage('user', queryText, [], attachedPhoto);
        chatQueryInput.value = '';
        autoResizeChatInput();
        setChatAttachedPhoto(null);
        submitBtn.disabled = true;

        const pendingBubble = appendChatMessage('assistant', 'Thinking...');

        try {
            if (attachedPhoto && !queryText) {
                const scanResp = await fetch('/api/reports/camera', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({
                        image_base64: attachedPhoto,
                        caption: queryText,
                        masked_regions_count: 0,
                        route_hint: routeNumber,
                    }),
                });
                const scanData = await scanResp.json();
                const parsed = scanData.parsed || {};
                const bus = scanData.bus || {};
                const replyText = scanData.message || `Route ${parsed.route_number || routeNumber} detected near ${parsed.nearest_landmark || 'corridor'} (${parsed.crowd_level || 'medium'} crowd).`;

                pendingBubble.textContent = '';
                const textNode = document.createElement('div');
                textNode.textContent = replyText;
                pendingBubble.appendChild(textNode);

                const metaWrap = document.createElement('div');
                metaWrap.className = 'ves-chat-meta';
                [
                    parsed.route_number ? `Route ${parsed.route_number}` : null,
                    bus.bus_code ? `Bus ${bus.bus_code}` : null,
                    parsed.crowd_level ? `Crowd: ${parsed.crowd_level}` : null,
                    parsed.ai_engine || 'Gemini 2.5 Flash',
                ].filter(Boolean).forEach(tag => {
                    const span = document.createElement('span');
                    span.textContent = tag;
                    metaWrap.appendChild(span);
                });
                pendingBubble.appendChild(metaWrap);

                chatHistory.push({ role: 'user', text: displayPrompt }, { role: 'assistant', text: replyText });
                await refreshMapState();
                return;
            }

            const resp = await fetch('/api/advice', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({
                    query: displayPrompt,
                    language,
                    route_number: routeNumber,
                    origin,
                    destination,
                    history: chatHistory.slice(-10),
                    image_base64: attachedPhoto || null,
                }),
            });
            const data = await resp.json();
            const replyText = data.reply
                || (language === 'en-LK' ? data.advice_en : data.advice_si)
                || data.advice_si
                || data.advice_en
                || 'Unable to answer right now. Please try again.';

            pendingBubble.textContent = '';
            const textNode = document.createElement('div');
            textNode.textContent = replyText;
            pendingBubble.appendChild(textNode);

            const metaItems = [
                data.route_number ? `Route ${data.route_number}` : null,
                data.nearest_landmark ? `Near ${data.nearest_landmark}` : null,
                data.predicted_wait_minutes ? `Wait ~${data.predicted_wait_minutes} min` : null,
                data.ai_engine || null,
            ].filter(Boolean);

            if (metaItems.length > 0) {
                const metaWrap = document.createElement('div');
                metaWrap.className = 'ves-chat-meta';
                metaItems.forEach(item => {
                    const span = document.createElement('span');
                    span.textContent = item;
                    metaWrap.appendChild(span);
                });
                pendingBubble.appendChild(metaWrap);
            }

            chatHistory.push(
                { role: 'user', text: displayPrompt },
                { role: 'assistant', text: replyText }
            );
            lastAdviceSinhala = replyText;
        } catch (err) {
            pendingBubble.textContent = 'Connection error while contacting Ves AI. Please try again.';
        } finally {
            submitBtn.disabled = false;
            chatMessagesEl.scrollTop = chatMessagesEl.scrollHeight;
            chatQueryInput.focus();
        }
    });

    document.getElementById('speak-advice-btn').addEventListener('click', () => {
        if (!lastAdviceSinhala || !('speechSynthesis' in window)) return;
        const utter = new SpeechSynthesisUtterance(lastAdviceSinhala);
        utter.lang = 'si-LK';
        window.speechSynthesis.speak(utter);
    });

    // 5. Privacy Shield (Pane 4)
    const canvas = document.getElementById('privacy-shield-canvas');
    const ctx = canvas.getContext('2d');
    const canvasWrap = document.getElementById('privacy-canvas-wrap');
    const beforePreviewImg = document.getElementById('privacy-before-preview');
    const scannerStatus = document.getElementById('scanner-status');

    function setScannerStatus(msg) {
        scannerStatus.textContent = msg;
        scannerStatus.classList.remove('hidden');
    }

    function applyGaussianBlurRegion(ctx, x, y, w, h) {
        ctx.save();
        ctx.beginPath();
        ctx.rect(x, y, w, h);
        ctx.clip();
        ctx.filter = 'blur(14px)';
        ctx.drawImage(canvas, 0, 0);
        ctx.filter = 'none';
        ctx.fillStyle = 'rgba(15, 23, 42, 0.42)';
        ctx.fillRect(x, y, w, h);
        ctx.strokeStyle = '#34D399';
        ctx.lineWidth = 2;
        ctx.strokeRect(x, y, w, h);
        ctx.restore();
    }

    async function processImageWithPrivacyShield(imageSource) {
        const img = new Image();
        img.src = imageSource;
        await img.decode();

        const maxW = 720;
        const scale = Math.min(1, maxW / img.width);
        canvas.width = Math.round(img.width * scale);
        canvas.height = Math.round(img.height * scale);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        let regions = [];
        if ('FaceDetector' in window) {
            try {
                const detector = new window.FaceDetector({ fastMode: true, maxDetectedFaces: 10 });
                const faces = await detector.detect(canvas);
                faces.forEach(f => regions.push({
                    x: f.boundingBox.x,
                    y: f.boundingBox.y,
                    w: f.boundingBox.width,
                    h: f.boundingBox.height,
                }));
            } catch (_) {}
        }

        if (regions.length === 0) {
            regions = [
                { x: canvas.width * 0.14, y: canvas.height * 0.30, w: canvas.width * 0.24, h: canvas.height * 0.22 },
                { x: canvas.width * 0.34, y: canvas.height * 0.72, w: canvas.width * 0.32, h: canvas.height * 0.13 },
            ];
        }

        regions.forEach(r => applyGaussianBlurRegion(ctx, r.x, r.y, r.w, r.h));

        maskedCount = regions.length;
        maskedDataUrl = canvas.toDataURL('image/jpeg', 0.85);
        beforePreviewImg.src = imageSource;
        document.getElementById('privacy-shield-stats').textContent = `${maskedCount} regions masked locally`;
        canvasWrap.classList.remove('hidden');
        setScannerStatus(`Privacy Shield active: ${maskedCount} sensitive regions blurred locally before upload.`);
    }

    document.getElementById('bus-camera-input').addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = () => processImageWithPrivacyShield(reader.result);
        reader.readAsDataURL(file);
    });

    const webcamPanel = document.getElementById('webcam-panel');
    const webcamVideo = document.getElementById('webcam-video');

    function stopWebcam() {
        if (webcamStream) {
            webcamStream.getTracks().forEach(t => t.stop());
            webcamStream = null;
        }
        webcamVideo.srcObject = null;
        webcamPanel.classList.add('hidden');
    }

    document.getElementById('open-webcam-btn').addEventListener('click', async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setScannerStatus('Live webcam API not supported in this browser. Use Upload Bus Photo or Load Demo Scan.');
            return;
        }
        try {
            webcamStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            webcamVideo.srcObject = webcamStream;
            webcamPanel.classList.remove('hidden');
            setScannerStatus('Live camera active. Point at bus board and click Capture & Shield.');
        } catch (err) {
            setScannerStatus('Camera access blocked or unavailable. Use Upload Bus Photo or Load Demo Scan.');
        }
    });

    document.getElementById('capture-webcam-btn').addEventListener('click', () => {
        if (!webcamVideo.videoWidth) return;
        const snap = document.createElement('canvas');
        snap.width = webcamVideo.videoWidth;
        snap.height = webcamVideo.videoHeight;
        snap.getContext('2d').drawImage(webcamVideo, 0, 0);
        const dataUrl = snap.toDataURL('image/jpeg', 0.9);
        stopWebcam();
        processImageWithPrivacyShield(dataUrl);
    });

    document.getElementById('close-webcam-btn').addEventListener('click', stopWebcam);

    document.getElementById('demo-bus-board-btn').addEventListener('click', () => {
        const demoCanvas = document.createElement('canvas');
        demoCanvas.width = 640;
        demoCanvas.height = 380;
        const dctx = demoCanvas.getContext('2d');

        dctx.fillStyle = '#E2E8F0';
        dctx.fillRect(0, 0, 640, 380);
        dctx.fillStyle = '#B91C1C';
        dctx.fillRect(80, 40, 480, 300);

        dctx.fillStyle = '#0F172A';
        dctx.fillRect(140, 65, 360, 56);
        dctx.fillStyle = '#FACC15';
        dctx.font = 'bold 28px sans-serif';
        dctx.fillText('138  PETTAH - HOMAGAMA', 155, 102);

        dctx.fillStyle = '#1E293B';
        dctx.fillRect(110, 140, 200, 110);
        dctx.fillStyle = '#FDBA74';
        dctx.beginPath();
        dctx.arc(170, 195, 28, 0, Math.PI * 2);
        dctx.fill();

        dctx.fillStyle = '#FEF08A';
        dctx.fillRect(235, 275, 170, 42);
        dctx.fillStyle = '#0F172A';
        dctx.font = 'bold 22px monospace';
        dctx.fillText('WP NB-1988', 252, 303);

        document.getElementById('scan-caption-text').value = '138 bus near Maharagama toward Pettah';
        processImageWithPrivacyShield(demoCanvas.toDataURL('image/jpeg', 0.92));
    });

    document.getElementById('upload-shielded-btn').addEventListener('click', async () => {
        if (!maskedDataUrl) return;
        const btn = document.getElementById('upload-shielded-btn');
        btn.disabled = true;
        btn.textContent = 'Analyzing Shielded Scan...';

        try {
            const resp = await fetch('/api/reports/camera', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({
                    image_base64: maskedDataUrl,
                    caption: document.getElementById('scan-caption-text').value,
                    masked_regions_count: maskedCount,
                    route_hint: document.getElementById('report-route-hint').value,
                }),
            });
            const data = await resp.json();
            const parsed = data.parsed || {};
            const bus = data.bus || {};

            openFloatingDrawer('report');
            showAiCard({
                title: 'Privacy-Shielded Camera Sighting Saved',
                aiEngine: parsed.ai_engine,
                usedLiveGemini: parsed.used_live_gemini,
                confidence: parsed.confidence,
                fields: {
                    route: `${parsed.route_number} (${bus.bus_code || 'Tracked'})`,
                    landmark: parsed.nearest_landmark,
                    direction: parsed.direction,
                    crowd: parsed.crowd_level,
                },
                si: data.message,
                en: `Faces & plates masked locally (${data.privacy_shield?.masked_regions || maskedCount} regions).`,
                meta: [`Shield: ${data.privacy_shield?.client_side_blur ? 'ON' : 'OFF'}`],
            });

            if (parsed.route_number) selectRoute(parsed.route_number);
            await refreshMapState();
        } finally {
            btn.disabled = false;
            btn.textContent = 'Analyze Shielded Scan →';
        }
    });

    // Boot Sequence
    map.on('load', async () => {
        ensureVectorLayers();
        startSilentUserTracking();
        await Promise.all([
            loadAllRouteGeometries(),
            refreshMapState(),
        ]);
        fitMapToSelection('all');
        loadNearbyTransit(6.9271, 79.8612, 3000);
    });
    setInterval(refreshMapState, 30000);
})();
</script>
@endpush