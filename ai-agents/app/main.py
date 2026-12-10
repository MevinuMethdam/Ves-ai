"""FastAPI entrypoint for the Ves AI (වෙස් AI) Google ADK multi-agent service."""

from __future__ import annotations

import base64
import os
from pathlib import Path
from typing import Optional
from dotenv import load_dotenv
from fastapi import FastAPI, HTTPException, Request
from fastapi.middleware.cors import CORSMiddleware

# Ensure .env (GOOGLE_API_KEY / GEMINI_API_KEY) is loaded before orchestrator / google-adk init
load_dotenv(dotenv_path=Path(__file__).resolve().parents[1] / ".env", override=False)
if os.getenv("GEMINI_API_KEY") and not os.getenv("GOOGLE_API_KEY"):
    os.environ["GOOGLE_API_KEY"] = os.environ["GEMINI_API_KEY"]

from app.agents.orchestrator import VesAgentOrchestrator
from app.config import get_settings
from app.data.sri_lanka_routes import ROUTES_BY_NUMBER, normalize_route_number
from app.schemas import (
    CommuteAdviceRequest,
    CommuteAdviceResponse,
    DispatchSimulateRequest,
    LeftBehindReportRequest,
    LeftBehindReportResponse,
    QueueDebtRequest,
    ReportBusResponse,
)
from app.tools.flow_balance_db import list_left_behind_events
from app.tools.flow_balance_engine import (
    compute_capacity_exchange,
    compute_crowd_predictions,
    compute_queue_debt,
    compute_trust_metrics,
    detect_stranded_rescue_intent,
    extract_left_behind_report,
    generate_dispatch_recommendations,
    record_left_behind_report,
    simulate_dispatch_impact,
)
from app.tools.osrm_client import compute_walking_route_osrm, get_route_geometry, snap_walk_point_osrm
from app.tools.overpass_client import fetch_island_bus_network, fetch_nearby_transit
from app.tools.unified_db import list_unified_routes, query_nearby_unified_stops

settings = get_settings()

app = FastAPI(
    title=settings.app_name,
    version=settings.app_version,
    description="Google ADK multi-agent service for island-wide Ves AI crowd-sourced Sri Lankan bus tracking.",
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=settings.cors_origin_list,
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

orchestrator = VesAgentOrchestrator()


def _decode_base64_image(raw_b64: str) -> tuple[Optional[bytes], str]:
    """Decode raw base64 or data:image/...;base64,... string into bytes and MIME type."""
    mime = "image/jpeg"
    payload = raw_b64.strip()
    if payload.startswith("data:") and "," in payload:
        header, payload = payload.split(",", 1)
        if ";" in header:
            mime = header[5:].split(";")[0] or "image/jpeg"
    try:
        return base64.b64decode(payload, validate=False), mime
    except Exception:
        return None, mime


@app.get("/health")
async def health() -> dict:
    """Service readiness & Google ADK agent status."""
    return {
        "status": "healthy",
        "service": settings.app_name,
        "version": settings.app_version,
        "gemini_configured": bool(settings.effective_api_key and not settings.effective_api_key.startswith("your_")),
        "agents": [
            "multimodal_extractor_agent",
            "osrm_predictor_agent",
            "commute_advisor_agent",
        ],
        "seeded_routes": list(ROUTES_BY_NUMBER.keys()),
    }


@app.get("/api/v1/routes")
async def list_routes() -> dict:
    """List unified Sri Lankan bus routes (NTC 433+ routes with fares & seeded geometry metadata)."""
    unified = list_unified_routes(limit=500)
    enriched = []
    for ur in unified:
        seed = ROUTES_BY_NUMBER.get(ur["route_number"])
        enriched.append({
            **ur,
            "provinces": seed.provinces if seed else "Sri Lanka",
            "color_hex": seed.color_hex if seed else "#0284C7",
            "avg_speed_kmh": seed.avg_speed_kmh if seed else 32.0,
            "stops": (
                [{"name": s.name, "name_si": s.name_si, "lat": s.lat, "lng": s.lng} for s in seed.stops]
                if seed else []
            ),
        })
    return {
        "count": len(enriched),
        "routes": enriched,
    }


@app.get("/api/v1/routes/{route_number}/geometry")
async def route_geometry(route_number: str) -> dict:
    """Fetch OSRM road-snapped polyline & stop metadata for Leaflet."""
    normalized = normalize_route_number(route_number)
    if normalized not in ROUTES_BY_NUMBER:
        raise HTTPException(status_code=404, detail=f"Route '{route_number}' is not seeded yet.")
    return await get_route_geometry(normalized)


@app.get("/api/v1/nearby-halts")
async def nearby_halts(lat: float = 6.8726, lng: float = 79.8886, radius: int = 2500) -> dict:
    """Query unified Sri Lanka stop DB (<15ms) first, merging/falling back to multi-mirror Overpass if needed."""
    unified_halts = query_nearby_unified_stops(lat=lat, lng=lng, radius_m=radius, limit=50)
    if unified_halts:
        return {
            "source": "unified_sri_lanka_db",
            "halts": unified_halts,
            "routes": [],
        }
    return await fetch_nearby_transit(lat=lat, lng=lng, radius=radius)


@app.get("/api/v1/snap-walk-point")
async def snap_walk_point(lat: float, lng: float) -> dict:
    """Snap a clicked map coordinate onto the nearest walkable road/footpath via OSRM."""
    return await snap_walk_point_osrm(lat=lat, lng=lng)


@app.get("/api/v1/nearby-transit")
async def nearby_transit(lat: float = 6.8726, lng: float = 79.8886, radius: int = 3000) -> dict:
    """Fetch unified Sri Lankan bus halts (<15ms) and Overpass route relations around coordinates."""
    unified_halts = query_nearby_unified_stops(lat=lat, lng=lng, radius_m=radius, limit=50)
    if unified_halts:
        return {
            "source": "unified_sri_lanka_db",
            "halts": unified_halts,
            "routes": [],
        }
    return await fetch_nearby_transit(lat=lat, lng=lng, radius=radius)


@app.get("/api/v1/island-bus-network")
async def island_bus_network() -> dict:
    """Fetch and cache island-wide OSM bus route corridors across Sri Lanka."""
    return await fetch_island_bus_network()


@app.get("/api/v1/bus-halts")
async def bus_halts(lat: float = 6.8726, lng: float = 79.8886, radius: int = 2500) -> dict:
    """Fetch unified Sri Lankan bus halts near coordinates (<15ms)."""
    unified_halts = query_nearby_unified_stops(lat=lat, lng=lng, radius_m=radius, limit=50)
    if unified_halts:
        return {
            "source": "unified_sri_lanka_db",
            "halts": unified_halts,
            "routes": [],
        }
    return await fetch_nearby_transit(lat=lat, lng=lng, radius=radius)


@app.get("/api/v1/walk-route")
async def walk_route(from_lat: float, from_lng: float, to_lat: float, to_lng: float) -> dict:
    """Compute pedestrian walking polyline and turn-by-turn steps via OSRM foot profile."""
    return await compute_walking_route_osrm(
        from_lat=from_lat,
        from_lng=from_lng,
        to_lat=to_lat,
        to_lng=to_lng,
    )


@app.post("/api/v1/report-bus", response_model=ReportBusResponse)
async def report_bus(request: Request) -> ReportBusResponse:
    """Accept JSON (including base64 image) or multipart/form-data and run ADK extraction + Photon/OSRM prediction."""
    content_type = (request.headers.get("content-type") or "").lower()
    text: Optional[str] = None
    route_hint: Optional[str] = None
    bus_plate: Optional[str] = None
    crowd_override: Optional[str] = None
    audio_bytes: Optional[bytes] = None
    audio_mime = "audio/webm"
    image_bytes: Optional[bytes] = None
    image_mime = "image/jpeg"

    if "multipart/form-data" in content_type or "application/x-www-form-urlencoded" in content_type:
        form = await request.form()
        raw_text = form.get("text")
        raw_hint = form.get("route_hint")
        raw_plate = form.get("bus_plate")
        raw_crowd = form.get("crowd_override")
        text = str(raw_text) if raw_text is not None else None
        route_hint = str(raw_hint) if raw_hint is not None else None
        bus_plate = str(raw_plate) if raw_plate is not None else None
        crowd_override = str(raw_crowd) if raw_crowd is not None else None

        audio_file = form.get("audio")
        if audio_file is not None and hasattr(audio_file, "read"):
            data = await audio_file.read()
            if data:
                audio_bytes = data
                audio_mime = getattr(audio_file, "content_type", None) or "audio/webm"

        image_file = form.get("image")
        if image_file is not None and hasattr(image_file, "read"):
            data = await image_file.read()
            if data:
                image_bytes = data
                image_mime = getattr(image_file, "content_type", None) or "image/jpeg"

        raw_b64 = form.get("image_base64")
        if not image_bytes and raw_b64:
            image_bytes, image_mime = _decode_base64_image(str(raw_b64))
    else:
        try:
            body = await request.json()
        except Exception:
            body = {}
        if isinstance(body, dict):
            text = body.get("text")
            route_hint = body.get("route_hint")
            bus_plate = body.get("bus_plate")
            crowd_override = body.get("crowd_override")
            if body.get("image_base64"):
                image_bytes, image_mime = _decode_base64_image(str(body["image_base64"]))

    if not text and not bus_plate and not audio_bytes and not image_bytes:
        raise HTTPException(
            status_code=422,
            detail="Provide at least one of 'text', 'bus_plate', 'audio', 'image', or 'image_base64' to report a bus.",
        )

    return await orchestrator.process_bus_report(
        text=text,
        route_hint=route_hint,
        bus_plate=bus_plate,
        crowd_override=crowd_override,
        audio_bytes=audio_bytes,
        audio_mime=audio_mime,
        image_bytes=image_bytes,
        image_mime=image_mime,
    )


@app.post("/api/v1/commute-advice", response_model=CommuteAdviceResponse)
async def commute_advice(payload: CommuteAdviceRequest) -> CommuteAdviceResponse:
    """Evaluate active crowd-reported buses and return Sinhala & English commute advice."""
    return await orchestrator.generate_commute_advice(payload)


@app.post("/api/v1/voice-rescue")
async def voice_rescue(payload: CommuteAdviceRequest) -> dict:
    """Voice Co-Pilot commuter rescue endpoint: extracts stranded bus-full alert + returns actionable options."""
    query_text = (payload.query_text or "").strip()
    is_rescue = detect_stranded_rescue_intent(query_text)
    extracted_rescue = None
    if is_rescue and query_text:
        extracted_rescue = extract_left_behind_report(
            text=query_text,
            route_hint=payload.route_number,
            stop_hint=payload.origin_stop,
            direction_hint=payload.destination_stop,
            left_behind_range_hint="6-15",
        )
        effective_route = extracted_rescue["route"]
        effective_origin = extracted_rescue["stop"]
        effective_dest = payload.destination_stop or extracted_rescue["direction"]
    else:
        effective_route = payload.route_number
        effective_origin = payload.origin_stop
        effective_dest = payload.destination_stop

    advice_req = CommuteAdviceRequest(
        route_number=effective_route,
        origin_stop=effective_origin,
        destination_stop=effective_dest,
        query_text=payload.query_text,
        active_buses=payload.active_buses,
    )
    advice = await orchestrator.generate_commute_advice(advice_req)
    return {
        "status": "ok",
        "is_stranded_help": is_rescue,
        "rescue_extraction": extracted_rescue,
        "advice": advice.model_dump(),
    }


@app.post("/api/v1/left-behind-report", response_model=LeftBehindReportResponse)
async def left_behind_report(payload: LeftBehindReportRequest) -> LeftBehindReportResponse:
    """Record a left-behind commuter event (one-tap or Sinhala/Tamil/English voice) with 10m dedup."""
    if not payload.text and not payload.event_hint and not payload.stop_hint:
        raise HTTPException(
            status_code=422,
            detail="Provide report text/transcript or stop/event selection.",
        )
    res = record_left_behind_report(
        text=payload.text,
        route_hint=payload.route_hint,
        stop_hint=payload.stop_hint,
        direction_hint=payload.direction_hint,
        event_hint=payload.event_hint,
        left_behind_range_hint=payload.left_behind_range_hint,
        language_hint=payload.language_hint,
        reporter_source=payload.reporter_source,
    )
    return LeftBehindReportResponse(**res)


@app.get("/api/v1/left-behind-reports")
async def get_left_behind_reports(route: Optional[str] = None, stop: Optional[str] = None, limit: int = 40) -> dict:
    """Fetch recent unserved passenger demand events."""
    return {
        "status": "ok",
        "reports": list_left_behind_events(route=route, stop=stop, limit=limit),
    }


@app.post("/api/v1/queue-debt")
async def queue_debt(payload: QueueDebtRequest) -> dict:
    """Compute exact Queue Debt backlog Q_{t+1} = max(0, Q_t + A_t - B_t) and next-bus capacity."""
    return compute_queue_debt(
        q_t=payload.Q_t,
        a_t=payload.A_t,
        b_t=payload.B_t,
        headway_minutes=payload.headway_minutes,
        seated_capacity=payload.seated_capacity,
        standing_capacity=payload.standing_capacity,
        stop=payload.stop,
        route=payload.route,
    )


@app.post("/api/v1/capacity-exchange")
@app.get("/api/v1/capacity-exchange")
async def capacity_exchange(request: Request) -> dict:
    """Compare segment-level passenger demand vs available bus capacity across Sri Lankan corridors."""
    active_buses = None
    if request.method == "POST":
        try:
            body = await request.json()
            if isinstance(body, dict):
                active_buses = body.get("active_buses")
        except Exception:
            active_buses = None
    return compute_capacity_exchange(active_buses=active_buses)


@app.post("/api/v1/dispatch-recommendations")
@app.get("/api/v1/dispatch-recommendations")
async def dispatch_recommendations(request: Request) -> dict:
    """Detect Bus Bunching and Critical Capacity Gaps across SLTB & Private fleets (human approval required)."""
    active_buses = None
    if request.method == "POST":
        try:
            body = await request.json()
            if isinstance(body, dict):
                active_buses = body.get("active_buses")
        except Exception:
            active_buses = None
    return generate_dispatch_recommendations(active_buses=active_buses)


@app.post("/api/v1/dispatch-simulate")
async def dispatch_simulate(payload: DispatchSimulateRequest) -> dict:
    """Run Before vs. Simulated After KPI comparison across all 6 core Flow Balance metrics."""
    return simulate_dispatch_impact(
        route_number=payload.route_number,
        reserve_buses=payload.reserve_buses,
        headway_hold_minutes=payload.headway_hold_minutes,
        base_left_behind=payload.base_left_behind,
        base_wait_minutes=payload.base_wait_minutes,
    )


@app.get("/api/v1/crowd-predictions")
async def crowd_predictions(
    route_number: str = "138",
    weather: str = "clear",
    special_event: str = "none",
    day_of_week: str = "Monday",
) -> dict:
    """Statistical hourly ridership curves, rain/event multipliers & proactive crowding risk alerts."""
    return compute_crowd_predictions(
        route_number=route_number,
        weather=weather,
        special_event=special_event,
        day_of_week=day_of_week,
    )


@app.get("/api/v1/trust-summary")
async def trust_summary(route: Optional[str] = None, stop: Optional[str] = None) -> dict:
    """Compute 10-minute duplicate grouping and Live Crowd Intelligence confidence card."""
    return compute_trust_metrics(route=route, stop=stop)
