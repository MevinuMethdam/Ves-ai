# Ves AI (වෙස් AI) — Privacy-First Crowd Transit Intelligence for Sri Lanka

> Built for **DevFest Sri Lanka 2026 — AI Kasthiram** (Track: *Government Digitalisation*).

Ves AI pairs Sri Lanka's traditional *Ves* mask identity with Google Agent Development Kit (`google-adk`), Gemini 2.5 Flash, OpenStreetMap/OSRM routing, and client-side privacy masking to deliver hardware-free public bus tracking.

## Repository Structure

```text
Ves ai/
├── ai-agents/   # Python 3.11+ / FastAPI / Google ADK multi-agent service (Port 8001)
└── web-app/     # Laravel 13 / Blade / Tailwind CSS / Leaflet.js / SQLite|MySQL (Port 8000)
```

## Quick Start

### 1. Start `/ai-agents` (Google ADK + FastAPI)
```powershell
cd ai-agents
copy .env.example .env
# Optional: set GOOGLE_API_KEY / GEMINI_API_KEY in .env for live Gemini 2.5 Flash inference
.\.venv\Scripts\uvicorn app.main:app --host 127.0.0.1 --port 8001 --reload
```

Run tests:
```powershell
cd ai-agents
.\.venv\Scripts\python.exe -m pytest -v
```

### 2. Start `/web-app` (Laravel 13)
```powershell
cd web-app
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Open:
- Commuter & Spotter UI: `http://127.0.0.1:8000/commuter`
- NTC / SLTB Government Control Room: `http://127.0.0.1:8000/control-room`
