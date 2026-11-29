"""Agent 2: OSRM Predictor Agent — island-wide Photon geocoding + OSRM road snapping & ETA prediction."""

from __future__ import annotations

from google.adk.agents import LlmAgent
from google.adk.tools import FunctionTool

from app.config import get_settings
from app.data.sri_lanka_routes import ROUTES_BY_NUMBER, get_route
from app.schemas import OsrmPredictionResult
from app.tools.osrm_client import geocode_place_photon, predict_bus_position_and_etas


async def geocode_sri_lanka_place(place_name: str) -> dict:
    """Dynamically geocode any Sri Lankan city, junction, or bus halt using OpenStreetMap Photon API.

    Args:
        place_name: Any Sri Lankan city, town, junction, or bus halt (e.g., 'Delkanda', 'Peradeniya', 'Medawachchiya').
    """
    result = await geocode_place_photon(place_name)
    if result is None:
        return {"found": False, "query": place_name}
    return {"found": True, **result}


async def osrm_predict_route_eta(
    route_number: str,
    nearest_landmark: str,
    detected_destination: str = "",
) -> dict:
    """Snap a reported Sri Lankan bus landmark onto the road via Photon + OSRM and calculate downstream stop ETAs.

    Args:
        route_number: Bus route number such as '138', '122', '01', '02', '15', '87', '48', or '99'.
        nearest_landmark: Landmark, town, junction, or bus halt name anywhere in Sri Lanka.
        detected_destination: Destination terminus such as 'Pettah', 'Kandy', 'Galle', 'Jaffna', or 'Badulla'.
    """
    prediction = await predict_bus_position_and_etas(
        route_number=route_number,
        nearest_landmark=nearest_landmark,
        detected_destination=detected_destination,
    )
    return prediction.model_dump()


def list_seeded_route_stops(route_number: str) -> dict:
    """Return the ordered list of seeded stops and coordinates for any island-wide Sri Lankan bus route."""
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
ALWAYS call `osrm_predict_route_eta` with `route_number`, `nearest_landmark`, and `detected_destination` to dynamically geocode (via OpenStreetMap Photon if needed), snap the bus to the Sri Lankan OSRM road network, and compute real-time ETAs.
Return the exact tool results formatted strictly according to the `OsrmPredictionResult` JSON schema.
"""


def build_osrm_predictor_agent() -> LlmAgent:
    """Create the Google ADK LlmAgent equipped with Photon geocoding and OSRM road-snapping tools."""
    settings = get_settings()
    return LlmAgent(
        name="osrm_predictor_agent",
        description="Geocodes any Sri Lankan halt via Photon, snaps to the OSRM road network, and computes downstream ETAs.",
        model=settings.ves_gemini_model,
        instruction=OSRM_PREDICTOR_INSTRUCTION,
        tools=[
            FunctionTool(func=osrm_predict_route_eta),
            FunctionTool(func=geocode_sri_lanka_place),
            FunctionTool(func=list_seeded_route_stops),
        ],
        output_schema=OsrmPredictionResult,
        output_key="osrm_prediction",
        disallow_transfer_to_parent=True,
        disallow_transfer_to_peers=True,
    )
