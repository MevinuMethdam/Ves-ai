"""Agent 3: Commute Advisor Agent — evaluates active buses and produces helpful Sinhala & English guidance."""

from __future__ import annotations

from pydantic import BaseModel, Field
from google.adk.agents import LlmAgent

from app.config import get_settings
from app.data.sri_lanka_routes import find_stop_in_route, get_route
from app.schemas import ActiveBusSnapshot, CrowdLevel, RecommendedBus
from app.tools.osrm_client import predict_bus_position_and_etas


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


ADVISOR_INSTRUCTION = """You are `commute_advisor_agent` for Ves AI (වෙස් AI), Sri Lanka's privacy-first commuter assistant.
Given a waiting commuter's route, boarding stop (`origin_stop`), destination (`destination_stop`), optional question, and the evaluated active buses with OSRM ETAs and crowd density levels:
1. Recommend the best bus balancing earliest ETA and boarding comfort (avoiding `overcrowded` buses if a less crowded bus arrives shortly after).
2. Write `advice_en`: Friendly, concise English guidance (2-3 sentences max) mentioning the nearest bus, its ETA in minutes, crowd level, and whether to wait if a quieter bus is right behind.
3. Write `advice_si`: Natural, warm Sinhala (සිංහල) guidance suitable for reading aloud to a Sri Lankan commuter (e.g., "ආයුබෝවන්! ..."). Include route number, stop, minutes, and crowd status.
4. Set `recommended_bus_id` to the selected bus ID.
"""


def build_commute_advisor_agent() -> LlmAgent:
    """Create the Google ADK LlmAgent for bilingual Sinhala & English commuter advice."""
    settings = get_settings()
    return LlmAgent(
        name="commute_advisor_agent",
        description="Evaluates active crowd-reported buses and generates Sinhala and English spoken/text commuter advice.",
        model=settings.ves_gemini_model,
        instruction=ADVISOR_INSTRUCTION,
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

        # If bus already passed origin in that direction or stop wasn't downstream, estimate fallback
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
) -> CommuteAdviceDraft:
    """Generate natural bilingual Sinhala & English advice deterministically when Gemini key is absent."""
    route = get_route(route_number)
    origin = find_stop_in_route(route, origin_stop)
    origin_si = origin.name_si if origin else origin_stop
    dest = find_stop_in_route(route, destination_stop)
    dest_si = dest.name_si if dest else destination_stop

    if not evaluated_buses:
        return CommuteAdviceDraft(
            advice_en=(
                f"No live crowd-reported Route {route.route_number} buses are currently approaching {origin_stop} toward {destination_stop}. "
                "Please check back in a few minutes or report a passing bus to help fellow commuters."
            ),
            advice_si=(
                f"ආයුබෝවන්! දැනට {origin_si} සිට {dest_si} දෙසට යන {route.route_number} බස් රථ පිළිබඳ සජීවී වාර්තා නොමැත. "
                "මිනිත්තු කිහිපයකින් නැවත පරීක්ෂා කරන්න."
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

    advice_en = (
        f"Route {best.route_number} bus near {best.nearest_landmark} reaches {origin_stop} in ~{best.eta_minutes} min "
        f"(crowd: {best.crowd_level}).{second_note_en}"
    )
    advice_si = (
        f"ආයුබෝවන්! {best_landmark_si} අසල ඇති {best.route_number} බස් රථය මිනිත්තු {best.eta_minutes}කින් පමණ {origin_si} වෙත ළඟා වේ. "
        f"දැනට එහි {crowd_si}.{second_note_si}"
    )

    return CommuteAdviceDraft(
        advice_en=advice_en,
        advice_si=advice_si,
        recommended_bus_id=best.bus_id,
    )
