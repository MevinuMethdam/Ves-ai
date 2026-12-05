"""Agent 2: OSRM Predictor Agent — unified Sri Lanka stop DB + Photon geocoding + OSRM road snapping."""

from __future__ import annotations

from google.adk.agents import LlmAgent
from google.adk.tools import FunctionTool

from app.config import get_settings
from app.data.sri_lanka_routes import ROUTES_BY_NUMBER, get_route
from app.schemas import OsrmPredictionResult
from app.tools.osrm_client import geocode_place_photon, predict_bus_position_and_etas
from app.tools.unified_db import (
    find_unified_stop_by_name,
    get_unified_route,
    query_nearby_unified_stops,
)


def lookup_unified_bus_stop(stop_name: str, route_number: str = "") -> dict:
    """Look up an exact Sri Lankan bus stop (stop_id, English/Sinhala/Tamil names, serving routes, source) in sri_lanka_unified_stops.db.

    Args:
        stop_name: Spoken or typed stop name in English, Sinhala, or Tamil.
        route_number: Optional bus route number to prioritize matching stops.
    """
    stop = find_unified_stop_by_name(stop_name, route_number=route_number or None)
    if stop is None:
        return {"found": False, "query": stop_name}
    return {"found": True, **stop}


def lookup_unified_route_fares(route_number: str) -> dict:
    """Look up official NTC corridor stops and LKR fares (Normal, Semi-Luxury, Luxury) for a route number."""
    route = get_unified_route(route_number)
    if route is None:
        return {"found": False, "route_number": route_number}
    return {"found": True, **route}


def find_nearest_unified_halts(lat: float, lng: float, radius_m: int = 2500) -> dict:
    """Find the closest unified Sri Lankan bus stops within radius_m of GPS coordinates (<15ms)."""
    halts = query_nearby_unified_stops(lat=lat, lng=lng, radius_m=radius_m, limit=15)
    return {"count": len(halts), "halts": halts}


async def geocode_sri_lanka_place(place_name: str) -> dict:
    """Dynamically geocode any unlisted Sri Lankan city, junction, or bus halt using OpenStreetMap Photon API."""
    result = await geocode_place_photon(place_name)
    if result is None:
        return {"found": False, "query": place_name}
    return {"found": True, **result}


async def osrm_predict_route_eta(
    route_number: str,
    nearest_landmark: str,
    detected_destination: str = "",
) -> dict:
    """Snap a reported Sri Lankan bus landmark onto the road via unified DB / Photon + OSRM and calculate downstream ETAs."""
    prediction = await predict_bus_position_and_etas(
        route_number=route_number,
        nearest_landmark=nearest_landmark,
        detected_destination=detected_destination,
    )
    return prediction.model_dump()


def list_seeded_route_stops(route_number: str) -> dict:
    """Return the ordered list of seeded stops and coordinates for a Sri Lankan bus route."""
    route = get_route(route_number)
    return {
        "route_number": route.route_number,
        "name": route.name,
        "provinces": route.provinces,
        "available_routes": list(ROUTES_BY_NUMBER.keys()),
        "stops": [
            {"name": s.name, "name_si": s.name_si, "lat": s.lat, "lng": s.lng}
            for s in route.stops
        ],
    }


OSRM_PREDICTOR_INSTRUCTION = """You are `osrm_predictor_agent` for Ves AI (වෙස් AI), covering all 9 provinces of Sri Lanka.
Read the extracted bus report from conversation state (`bus_extraction`) or the user's message.
Use `lookup_unified_bus_stop` to resolve spoken Sinhala/Tamil/English stop names against `sri_lanka_unified_stops.db` first, and ALWAYS call `osrm_predict_route_eta` with `route_number`, `nearest_landmark`, and `detected_destination` to snap the bus to the Sri Lankan OSRM road network and compute real-time ETAs + NTC fares.
Return the exact tool results formatted strictly according to the `OsrmPredictionResult` JSON schema.
"""


def build_osrm_predictor_agent() -> LlmAgent:
    """Create the Google ADK LlmAgent equipped with Unified DB, Photon geocoding, and OSRM road-snapping tools."""
    settings = get_settings()
    return LlmAgent(
        name="osrm_predictor_agent",
        description="Queries sri_lanka_unified_stops.db, geocodes via Photon, snaps to OSRM roads, and computes ETAs & fares.",
        model=settings.ves_gemini_model,
        instruction=OSRM_PREDICTOR_INSTRUCTION,
        tools=[
            FunctionTool(func=lookup_unified_bus_stop),
            FunctionTool(func=lookup_unified_route_fares),
            FunctionTool(func=find_nearest_unified_halts),
            FunctionTool(func=osrm_predict_route_eta),
            FunctionTool(func=geocode_sri_lanka_place),
            FunctionTool(func=list_seeded_route_stops),
        ],
        output_schema=OsrmPredictionResult,
        output_key="osrm_prediction",
        disallow_transfer_to_parent=True,
        disallow_transfer_to_peers=True,
    )
