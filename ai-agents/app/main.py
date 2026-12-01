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
from app.schemas import CommuteAdviceRequest, CommuteAdviceResponse, ReportBusResponse
from app.tools.osrm_client import compute_walking_route_osrm, get_route_geometry, snap_walk_point_osrm
from app.tools.overpass_client import fetch_island_bus_network, fetch_nearby_transit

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
    """List island-wide Sri Lankan bus routes and stops."""
    return {
        "routes": [
            {
                "route_number": r.route_number,
                "name": r.name,
                "origin": r.origin,
                "destination": r.destination,
                "provinces": r.provinces,
                "color_hex": r.color_hex,
                "avg_speed_kmh": r.avg_speed_kmh,
                "stops": [
                    {"name": s.name, "name_si": s.name_si, "lat": s.lat, "lng": s.lng}
                    for s in r.stops
                ],
            }
            for r in ROUTES_BY_NUMBER.values()
        ]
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
    """Fetch ALL real Sri Lankan bus halts (node & way) and local routes around coordinates."""
    return await fetch_nearby_transit(lat=lat, lng=lng, radius=radius)


@app.get("/api/v1/snap-walk-point")
async def snap_walk_point(lat: float, lng: float) -> dict:
    """Snap a clicked map coordinate onto the nearest walkable road/footpath via OSRM."""
    return await snap_walk_point_osrm(lat=lat, lng=lng)


@app.get("/api/v1/nearby-transit")
async def nearby_transit(lat: float = 6.8726, lng: float = 79.8886, radius: int = 3000) -> dict:
    """Fetch ALL real Sri Lankan bus halts and OSM bus route relations around coordinates using multi-mirror Overpass failover."""
    return await fetch_nearby_transit(lat=lat, lng=lng, radius=radius)


@app.get("/api/v1/island-bus-network")
async def island_bus_network() -> dict:
    """Fetch and cache island-wide OSM bus route corridors across Sri Lanka."""
    return await fetch_island_bus_network()


@app.get("/api/v1/bus-halts")
async def bus_halts(lat: float = 6.8726, lng: float = 79.8886, radius: int = 2500) -> dict:
    """Fetch real Sri Lankan bus halts near coordinates via multi-mirror Overpass API."""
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
