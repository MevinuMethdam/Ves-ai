"""Agent 3: Commute Advisor Agent — queries unified Sri Lanka stops/fares + active crowd buses for Sinhala & English advice."""

from __future__ import annotations

from pydantic import BaseModel, Field
from google.adk.agents import LlmAgent
from google.adk.tools import FunctionTool

from app.config import get_settings
from app.data.sri_lanka_routes import find_stop_in_route, get_route
from app.schemas import ActiveBusSnapshot, CrowdLevel, RecommendedBus
from app.tools.flow_balance_engine import check_alternative_route_capacity
from app.tools.osrm_client import predict_bus_position_and_etas
from app.tools.unified_db import (
    find_routes_between_stops,
    find_unified_stop_by_name,
    get_unified_route,
)


CROWD_PENALTY_MINUTES: dict[CrowdLevel, int] = {
    "low": 0,
    "medium": 2,
    "high": 6,
    "overcrowded": 12,
}

CROWD_LABELS_SI: dict[CrowdLevel, str] = {
    "low": "සෙනඟ අඩුයි (ආසන ඇත)",
    "medium": "සාමාන්‍ය සෙනඟ",
    "high": "සෙනඟ වැඩියි",
    "overcrowded": "අධික තදබදයකි",
}


class CommuteAdviceDraft(BaseModel):
    """Structured bilingual advice returned by commute_advisor_agent."""

    advice_en: str = Field(..., description="Clear, actionable English advice for the waiting commuter.")
    advice_si: str = Field(..., description="Natural, polite spoken-style Sinhala (සිංහල) advice for the waiting commuter.")
    recommended_bus_id: str = Field(default="", description="ID of the best recommended bus, if any.")


def find_best_stops_and_fares(origin_stop: str, destination_stop: str, route_number: str = "") -> dict:
    """Query sri_lanka_unified_stops.db for the nearest boarding stop, serving routes, LKR fares, and spare-capacity alternatives."""
    stop = find_unified_stop_by_name(origin_stop, route_number=route_number or None)
    matching_routes = find_routes_between_stops(origin_stop, destination_stop)
    selected_route = get_unified_route(route_number) if route_number else (matching_routes[0] if matching_routes else None)
    capacity_verified_alternatives = check_alternative_route_capacity(route_number or "138", matching_routes)
    return {
        "nearest_stop": stop,
        "matching_routes": matching_routes,
        "selected_route_fare": selected_route,
        "capacity_verified_alternatives": capacity_verified_alternatives,
    }


def verify_alternative_route_has_capacity(primary_route: str, origin_stop: str, destination_stop: str) -> list[dict]:
    """Capacity-aware advisor check verifying an alternative route has spare seats before redirecting passengers."""
    matching_routes = find_routes_between_stops(origin_stop, destination_stop)
    return check_alternative_route_capacity(primary_route, matching_routes)


ADVISOR_INSTRUCTION = """You are `commute_advisor_agent` for Ves AI (වෙස් AI), Sri Lanka's privacy-first commuter assistant.
ALWAYS call `find_best_stops_and_fares` and `verify_alternative_route_has_capacity` to get the exact boarding stop (`stop_id`, `route_numbers`), matching NTC routes, official LKR fares, AND spare capacity availability on any alternative routes.
Given the waiting commuter's boarding stop (`origin_stop`), destination (`destination_stop`), optional question, and evaluated active crowd buses:
1. Recommend the best bus balancing earliest ETA and boarding comfort (avoiding `overcrowded` buses if a less crowded bus arrives shortly after).
2. If suggesting an alternative route, ONLY recommend one marked `has_spare_capacity=true` so commuters are never shifted onto another overcrowded bus.
3. Write `advice_en`: Friendly, concise English guidance (2-3 sentences max) mentioning the boarding stop, serving route(s), LKR fare, and nearest active bus ETA/crowd level (or route guidance if no active bus is reported).
4. Write `advice_si`: Natural, warm Sinhala (සිංහල) guidance suitable for reading aloud (e.g., "ආයුබෝවන්! ..."), including stop name, route number, minutes, crowd status, and approximate fare in Rs.
5. Set `recommended_bus_id` to the selected bus ID (if any).
"""


def build_commute_advisor_agent() -> LlmAgent:
    """Create the Google ADK LlmAgent for bilingual Sinhala & English commuter advice with unified DB & capacity tools."""
    settings = get_settings()
    return LlmAgent(
        name="commute_advisor_agent",
        description="Evaluates active crowd-reported buses plus unified stop/route/fare records and spare capacity to advise commuters in Sinhala and English.",
        model=settings.ves_gemini_model,
        instruction=ADVISOR_INSTRUCTION,
        tools=[
            FunctionTool(func=find_best_stops_and_fares),
            FunctionTool(func=verify_alternative_route_has_capacity),
        ],
        output_schema=CommuteAdviceDraft,
        output_key="commute_advice",
        disallow_transfer_to_parent=True,
        disallow_transfer_to_peers=True,
    )


async def evaluate_active_buses(
    route_number: str,
    origin_stop: str,
    destination_stop: str,
    active_buses: list[ActiveBusSnapshot],
) -> list[RecommendedBus]:
    """Compute OSRM ETAs from each active bus toward the commuter's origin_stop and rank them."""
    route = get_route(route_number)
    origin = find_stop_in_route(route, origin_stop) or route.stops[len(route.stops) // 2]

    evaluated: list[RecommendedBus] = []
    for idx, bus in enumerate(active_buses):
        if bus.route_number != route.route_number:
            continue
        prediction = await predict_bus_position_and_etas(
            route_number=bus.route_number,
            nearest_landmark=bus.nearest_landmark,
            detected_destination=destination_stop or bus.direction,
        )
        eta_to_origin = None
        for stop_eta in prediction.downstream_etas:
            if stop_eta.stop_name.lower() == origin.name.lower():
                eta_to_origin = stop_eta.eta_minutes
                break

        if eta_to_origin is None:
            continue

        bus_id = bus.bus_id or f"BUS-{bus.route_number}-{idx + 1}"
        evaluated.append(
            RecommendedBus(
                bus_id=bus_id,
                route_number=bus.route_number,
                nearest_landmark=bus.nearest_landmark,
                crowd_level=bus.crowd_level,
                eta_minutes=max(1, eta_to_origin),
                predicted_lat=prediction.predicted_lat,
                predicted_lng=prediction.predicted_lng,
            )
        )

    evaluated.sort(key=lambda b: (b.eta_minutes + CROWD_PENALTY_MINUTES[b.crowd_level], b.eta_minutes))
    return evaluated


def fallback_generate_advice(
    route_number: str,
    origin_stop: str,
    destination_stop: str,
    evaluated_buses: list[RecommendedBus],
    unified_context: dict | None = None,
) -> CommuteAdviceDraft:
    """Generate natural bilingual Sinhala & English advice enriched with unified stop/fare records."""
    route = get_route(route_number)
    origin = find_stop_in_route(route, origin_stop)
    nearest_unified = (unified_context or {}).get("nearest_stop")
    matching_routes = (unified_context or {}).get("matching_routes") or []
    selected_fare = (unified_context or {}).get("selected_route_fare")

    origin_si = (nearest_unified or {}).get("name_si") or (origin.name_si if origin else origin_stop)
    dest = find_stop_in_route(route, destination_stop)
    dest_si = dest.name_si if dest else destination_stop

    fare_note_en = ""
    fare_note_si = ""
    if selected_fare and selected_fare.get("normal_fare_lkr"):
        nf = int(round(selected_fare["normal_fare_lkr"]))
        fare_note_en = f" Normal fare ~Rs. {nf}."
        fare_note_si = f" සාමාන්‍ය ගාස්තුව රු. {nf} කි."

    serving_nums = [r["route_number"] for r in matching_routes[:4]] if matching_routes else (
        (nearest_unified or {}).get("routes", [])[:4] or [route.route_number]
    )
    routes_str = ", ".join(serving_nums)

    spare_alt = next(
        (
            a for a in (unified_context or {}).get("capacity_verified_alternatives", [])
            if not a.get("is_primary") and a.get("has_spare_capacity")
        ),
        None,
    )
    alt_note_en = f" Spare-capacity alternative verified: Route {spare_alt['route_number']}." if spare_alt else ""
    alt_note_si = f" ඉඩකඩ තහවුරු කළ විකල්ප මාර්ගය: {spare_alt['route_number']}." if spare_alt else ""

    if not evaluated_buses:
        stop_label = (nearest_unified or {}).get("name_en") or origin_stop
        return CommuteAdviceDraft(
            advice_en=(
                f"Board at {stop_label} (routes: {routes_str}) toward {destination_stop}.{fare_note_en}{alt_note_en} "
                "No live crowd-reported buses are approaching right now — check again shortly or report a passing bus."
            ),
            advice_si=(
                f"ආයුබෝවන්! {origin_si} නැවතුමෙන් {dest_si} දෙසට යන {routes_str} බස් රථ ලබා ගත හැක.{fare_note_si}{alt_note_si} "
                "දැනට සජීවී වාර්තා නොමැති බැවින් මිනිත්තු කිහිපයකින් නැවත පරීක්ෂා කරන්න."
            ),
            recommended_bus_id="",
        )

    best = evaluated_buses[0]
    best_stop = find_stop_in_route(route, best.nearest_landmark)
    best_landmark_si = best_stop.name_si if best_stop else best.nearest_landmark
    crowd_si = CROWD_LABELS_SI[best.crowd_level]

    second_note_en = ""
    second_note_si = ""
    if len(evaluated_buses) > 1:
        nxt = evaluated_buses[1]
        if best.crowd_level in ("high", "overcrowded") and nxt.crowd_level in ("low", "medium"):
            second_note_en = f" Tip: A quieter ({nxt.crowd_level}) bus is ~{nxt.eta_minutes} min away near {nxt.nearest_landmark}."
            nxt_stop = find_stop_in_route(route, nxt.nearest_landmark)
            nxt_si = nxt_stop.name_si if nxt_stop else nxt.nearest_landmark
            second_note_si = f" ඉඟිය: {CROWD_LABELS_SI[nxt.crowd_level]} තවත් බස් රථයක් {nxt_si} අසලින් මිනිත්තු {nxt.eta_minutes}කින් පැමිණේ."
    if best.crowd_level in ("high", "overcrowded") and alt_note_en and not second_note_en:
        second_note_en = alt_note_en
        second_note_si = alt_note_si

    advice_en = (
        f"Route {best.route_number} bus near {best.nearest_landmark} reaches {origin_stop} in ~{best.eta_minutes} min "
        f"(crowd: {best.crowd_level}). Serving routes: {routes_str}.{fare_note_en}{second_note_en}"
    )
    advice_si = (
        f"ආයුබෝවන්! {best_landmark_si} අසල ඇති {best.route_number} බස් රථය මිනිත්තු {best.eta_minutes}කින් පමණ {origin_si} වෙත ළඟා වේ. "
        f"දැනට එහි {crowd_si}.{fare_note_si}{second_note_si}"
    )

    return CommuteAdviceDraft(
        advice_en=advice_en,
        advice_si=advice_si,
        recommended_bus_id=best.bus_id,
    )
