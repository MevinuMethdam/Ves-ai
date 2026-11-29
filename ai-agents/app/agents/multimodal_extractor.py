"""Agent 1: Multimodal Extractor Agent (Sinhala/Singlish/Tamil text, voice audio, plate & bus camera)."""

from __future__ import annotations

import re
from typing import Optional
from google.adk.agents import LlmAgent

from app.config import get_settings
from app.data.sri_lanka_routes import (
    ROUTES_BY_NUMBER,
    find_any_matching_route_for_text,
    find_stop_in_route,
    get_route,
    normalize_route_number,
)
from app.schemas import BusExtractionResult, CrowdLevel

EXTRACTOR_INSTRUCTION = """You are `multimodal_extractor_agent` for Ves AI (වෙස් AI), an island-wide Sri Lankan public bus transit assistant.
Your task is to analyze commuter reports in Sinhala (සිංහල), Singlish (romanized Sinhala), Tamil (தமிழ்), English, voice audio recordings, optional direct bus registration plate / crowd override inputs, or privacy-shielded bus front-board camera images.

Extract and normalize these fields strictly into the JSON output schema:
1. `route_number`: Sri Lankan bus route number (e.g., "138", "122", "01", "02", "15", "87", "48", "99", or any visible route number on the bus destination board). Normalize "1"->"01" and "2"->"02".
2. `bus_plate`: Sri Lankan vehicle registration plate if mentioned or supplied (e.g., "WP-NB-1988", "SP-ND-7402"). Format cleanly with uppercase province/letters and hyphen before the 4 digits, or null if unknown.
3. `detected_destination`: Final destination on the bus board or mentioned by commuter (e.g., "Pettah", "Homagama", "Ratnapura", "Kandy", "Galle", "Matara", "Anuradhapura", "Jaffna", "Batticaloa", "Badulla"). Normalize "Pitakotuwa"/"Kotuwa"/"Fort" -> "Pettah" or "Colombo Fort" based on route.
4. `nearest_landmark`: Nearest Sri Lankan city, town, junction, or bus halt mentioned (can be ANY real place in Sri Lanka).
5. `crowd_level`: One of "low", "medium", "high", "overcrowded".
   - Singlish/Sinhala cues: "senaga na" / "හිස්" / "seat thiyenawa" -> "low"
   - "tikak senaga" / "සාමාන්‍ය" / "standing tikak" -> "medium"
   - "godak senaga" / "පිරිලා" / "full" -> "high"
   - "katenna senaga" / "පිරිලා ඉතිරිලා" / "packed" / "no space" / "footboard" -> "overcrowded"
6. `confidence`: Float 0.0 to 1.0 reflecting clarity of the report or bus board image.
7. `language_detected`: "sinhala", "singlish", "tamil", "english", or "multimodal".
8. `raw_summary`: Concise 1-sentence English summary of the sighting.
"""

PLATE_PATTERN = re.compile(
    r"\b(WP|SP|CP|NW|NC|NP|EP|SG|UP)[-\s]?([A-Z]{2,3})[-\s]?(\d{4})\b",
    re.IGNORECASE,
)


def normalize_bus_plate(raw_plate: Optional[str]) -> Optional[str]:
    """Normalize a Sri Lankan registration plate into 'WP-NB-1988' format."""
    cleaned = (raw_plate or "").strip().upper()
    if not cleaned:
        return None
    m = PLATE_PATTERN.search(cleaned)
    if m:
        return f"{m.group(1).upper()}-{m.group(2).upper()}-{m.group(3)}"
    compact = re.sub(r"\s+", "-", cleaned)
    return compact[:24]


def build_multimodal_extractor_agent() -> LlmAgent:
    """Create the Google ADK LlmAgent for multimodal Sri Lankan transit extraction."""
    settings = get_settings()
    return LlmAgent(
        name="multimodal_extractor_agent",
        description="Processes Sinhala/Singlish/Tamil voice/text, plates, and anonymized bus camera images into structured transit JSON.",
        model=settings.ves_gemini_model,
        instruction=EXTRACTOR_INSTRUCTION,
        output_schema=BusExtractionResult,
        output_key="bus_extraction",
        disallow_transfer_to_parent=True,
        disallow_transfer_to_peers=True,
    )


def fallback_extract_bus_report(
    text: str | None = None,
    route_hint: str | None = None,
    bus_plate: str | None = None,
    crowd_override: str | None = None,
    has_audio: bool = False,
    has_image: bool = False,
) -> BusExtractionResult:
    """Deterministic island-wide Sinhala/Singlish/Tamil/English parser used when Gemini API key is absent."""
    raw = (text or "").strip()
    lower = raw.lower()

    # 1. Bus registration plate detection
    normalized_plate = normalize_bus_plate(bus_plate)
    if not normalized_plate and raw:
        m = PLATE_PATTERN.search(raw)
        if m:
            normalized_plate = f"{m.group(1).upper()}-{m.group(2).upper()}-{m.group(3)}"

    # 2. Route number detection across all island-wide corridors
    route_match = re.search(r"\b(138|122|01|02|15|87|48|99|1|2)\b", lower)
    if route_match:
        route_number = normalize_route_number(route_match.group(1))
    else:
        inferred = find_any_matching_route_for_text(raw)
        if inferred:
            route_number = inferred.route_number
        else:
            route_number = normalize_route_number(route_hint or "138")

    if route_number not in ROUTES_BY_NUMBER:
        route_number = "138"
    route = get_route(route_number)

    # 3. Destination & nearest landmark detection
    mentioned_stops: list[tuple[int, str]] = []
    for stop in route.stops:
        pos = -1
        for token in (stop.name.lower(), stop.name_si, *stop.aliases):
            idx = lower.find(token.lower()) if token != stop.name_si else raw.find(token)
            if idx != -1 and (pos == -1 or idx < pos):
                pos = idx
        if pos != -1:
            mentioned_stops.append((pos, stop.name))
    mentioned_stops.sort(key=lambda item: item[0])

    detected_destination = ""
    destination_stop_name = ""
    dest_cue_pattern = r"(?:paththata|peththata|toward|towards|bound|පැත්තට|දෙසට)"
    for stop in route.stops:
        for token in (stop.name.lower(), stop.name_si, *stop.aliases):
            haystack = raw if token == stop.name_si else lower
            needle = token if token == stop.name_si else token.lower()
            if re.search(rf"{re.escape(needle)}\s+{dest_cue_pattern}", haystack):
                detected_destination = stop.name
                destination_stop_name = stop.name
                break
        if destination_stop_name:
            break

    if not detected_destination:
        for stop in reversed(route.stops):
            if stop.name.lower() in lower or stop.name_si in raw or any(a in lower for a in stop.aliases):
                if stop.name in (route.origin, route.destination):
                    detected_destination = stop.name
                    break
        if not detected_destination:
            detected_destination = route.origin

    non_dest_stops = [name for _, name in mentioned_stops if name != destination_stop_name]
    if non_dest_stops:
        nearest_landmark = non_dest_stops[0]
    elif mentioned_stops:
        nearest_landmark = mentioned_stops[0][1]
    else:
        place_match = re.search(r"(?:near|at|pass kara|passed|in)\s+([A-Z][a-zA-Z]{2,24})", raw)
        if place_match:
            nearest_landmark = place_match.group(1)
        else:
            matched = find_stop_in_route(route, lower)
            nearest_landmark = matched.name if matched else route.stops[len(route.stops) // 2].name

    if detected_destination == nearest_landmark:
        detected_destination = route.destination if nearest_landmark == route.origin else route.origin

    # 4. Crowd density detection (explicit override wins, else Sinhala/Singlish/Tamil/English cues)
    crowd_level: CrowdLevel = "medium"
    if crowd_override in ("low", "medium", "high", "overcrowded"):
        crowd_level = crowd_override  # type: ignore[assignment]
    elif any(k in lower for k in ("overcrowded", "packed", "footboard", "katenna", "ithirila", "pirila ithirila", "පිරිලා ඉතිරිලා", "කටටම")):
        crowd_level = "overcrowded"
    elif any(k in lower for k in ("godak senaga", "godak", "full", "pirila", "crowded", "high", "පිරිලා", "ගොඩක් සෙනඟ", "கூட்டம்")):
        crowd_level = "high"
    elif any(k in lower for k in ("senaga na", "senaga naha", "empty", "seat", "free", "low", "හිස්", "සෙනඟ නෑ", "இடம் இருக்கு")):
        crowd_level = "low"
    elif any(k in lower for k in ("tikak", "normal", "medium", "moderate", "සාමාන්‍ය")):
        crowd_level = "medium"

    # 5. Language detection
    if has_image or has_audio:
        language_detected = "multimodal"
    elif re.search(r"[\u0D80-\u0DFF]", raw):
        language_detected = "sinhala"
    elif re.search(r"[\u0B80-\u0BFF]", raw):
        language_detected = "tamil"
    elif any(w in lower for w in ("ekak", "dan", "pass", "senaga", "thiyenawa", "yana", "godak")):
        language_detected = "singlish"
    else:
        language_detected = "english"

    confidence = 0.90 if (raw and normalized_plate) else (0.86 if raw else (0.78 if has_image or has_audio else 0.72))
    plate_str = f" [{normalized_plate}]" if normalized_plate else ""
    summary_source = raw if raw else ("Anonymized bus front-board camera scan" if has_image else "Voice audio sighting")

    return BusExtractionResult(
        route_number=route_number,
        bus_plate=normalized_plate,
        detected_destination=detected_destination,
        nearest_landmark=nearest_landmark,
        crowd_level=crowd_level,
        confidence=confidence,
        language_detected=language_detected,
        raw_summary=f"Route {route_number}{plate_str} toward {detected_destination} spotted near {nearest_landmark} ({crowd_level} crowd). Source: {summary_source[:90]}",
    )
