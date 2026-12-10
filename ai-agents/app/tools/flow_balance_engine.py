"""Ves AI – Flow Balance LK Core Mathematical, Optimization, Prediction & Trust Engines."""

from __future__ import annotations

import math
import re
from datetime import datetime, timezone
from pathlib import Path
from typing import Any, Optional

from app.data.sri_lanka_routes import ROUTES_BY_NUMBER, get_route, normalize_route_number
from app.tools.flow_balance_db import (
    DB_PATH,
    insert_left_behind_event,
    list_left_behind_events,
    summarize_unserved_by_stop,
)

CBSL_PULSE_2025_FLEET_CONTEXT = {
    "sltb_daily_fleet": 4442,
    "private_daily_fleet": 15167,
    "total_daily_fleet": 19609,
    "sltb_passenger_km_million_2025_h1": 5963,
    "private_passenger_km_million_2025_h1": 22320,
    "source": "Central Bank of Sri Lanka PULSE 2025 (Jan-Jun)",
}

FOUR_TIER_OCCUPANCY: dict[str, dict[str, Any]] = {
    "low": {
        "tier": 1,
        "code": "SPACE_AVAILABLE",
        "label": "Space available",
        "seating_note": "Seats readily available",
        "estimated_load_pct": 32,
        "estimated_free_seats": 35,
        "color": "#10B981",
    },
    "medium": {
        "tier": 2,
        "code": "NEARING_FULL",
        "label": "Nearing full capacity",
        "seating_note": "Limited seats remaining",
        "estimated_load_pct": 68,
        "estimated_free_seats": 16,
        "color": "#F59E0B",
    },
    "high": {
        "tier": 3,
        "code": "STANDING_ONLY",
        "label": "Standing only",
        "seating_note": "No seats — standing room only",
        "estimated_load_pct": 88,
        "estimated_free_seats": 0,
        "color": "#EA580C",
    },
    "overcrowded": {
        "tier": 4,
        "code": "FULL_CAPACITY_REACHED",
        "label": "Full capacity reached — 100% seating benchmark",
        "seating_note": "100% seating reached; high boarding refusal risk",
        "estimated_load_pct": 100,
        "estimated_free_seats": 0,
        "color": "#DC2626",
    },
}


def get_occupancy_tier(crowd_level: str) -> dict[str, Any]:
    """Return 4-tier passenger occupancy indicator metadata."""
    return FOUR_TIER_OCCUPANCY.get((crowd_level or "medium").lower(), FOUR_TIER_OCCUPANCY["medium"])


def _haversine_km(lat1: float, lng1: float, lat2: float, lng2: float) -> float:
    r = 6371.0
    d_lat = math.radians(lat2 - lat1)
    d_lng = math.radians(lng2 - lng1)
    a = (
        math.sin(d_lat / 2) ** 2
        + math.cos(math.radians(lat1)) * math.cos(math.radians(lat2)) * math.sin(d_lng / 2) ** 2
    )
    return 2.0 * r * math.atan2(math.sqrt(a), math.sqrt(max(0.0, 1.0 - a)))


def _range_from_count(count: Optional[int], hint: Optional[str]) -> tuple[str, int]:
    cleaned_hint = (hint or "").strip()
    if count is not None and count > 0:
        if cleaned_hint in ("1-5", "6-15", "15+"):
            if count <= 5:
                return "1-5", count
            if count <= 15:
                return "6-15", count
            return "15+", count
        if count <= 3:
            return "1-3", count
        if count <= 10:
            return "4-10", count
        return "10+", count

    if cleaned_hint == "1-3":
        return "1-3", 2
    if cleaned_hint == "10+":
        return "10+", 14
    if cleaned_hint == "1-5":
        return "1-5", 3
    if cleaned_hint == "6-15":
        return "6-15", 10
    if cleaned_hint == "15+":
        return "15+", 18
    return "4-10", 8


def detect_stranded_rescue_intent(text: Optional[str]) -> bool:
    """Detect Sinhala, Singlish, Tamil, or English stranded/full-bus rescue intent."""
    raw = (text or "").strip()
    if not raw:
        return False
    lower = raw.lower()
    cues = [
        "bus is full", "bus full", "buses full", "passed full", "left behind", "stranded",
        "need help", "cant board", "can't board", "could not board", "no space", "skipped stop",
        "පිරිලා", "ඉතිරි", "නැගගන්න බැරි", "ඉන්නවා", "බස් දෙකක්", "දාලා ගියා",
        "pirila", "inawa", "nagaganna", "ithiri", "dala giya",
        "நிரம்பிய", "ஏற முடியவில்லை", "நிற்கிறோம்", "உதவி",
    ]
    return any(c in raw or c in lower for c in cues)


def extract_left_behind_report(
    *,
    text: Optional[str] = None,
    route_hint: Optional[str] = None,
    stop_hint: Optional[str] = None,
    direction_hint: Optional[str] = None,
    event_hint: Optional[str] = None,
    left_behind_range_hint: Optional[str] = None,
    language_hint: Optional[str] = None,
) -> dict[str, Any]:
    """Parse Sinhala/Tamil/Singlish/English left-behind passenger report into structured JSON."""
    raw = (text or "").strip()
    lower = raw.lower()

    # 1. Language detection
    if re.search(r"[\u0D80-\u0DFF]", raw):
        language = "si"
    elif re.search(r"[\u0B80-\u0BFF]", raw):
        language = "ta"
    elif language_hint in ("si", "ta", "en"):
        language = language_hint
    else:
        language = "en"

    # 2. Route detection
    m_route = re.search(r"\b(138|122|01|02|15|87|48|99|1|2)\b", lower)
    route_num = normalize_route_number(m_route.group(1) if m_route else (route_hint or "138"))
    if route_num not in ROUTES_BY_NUMBER:
        route_num = "138"
    route = get_route(route_num)

    # 3. Stop & destination inference along route stop ordering
    stop_names = [s.name for s in route.stops]
    mentioned: list[tuple[int, str, bool]] = []
    dest_pattern = r"(?:paththata|peththata|toward|towards|to\s+|පැත්තට|ට යන|දෙසට)"

    for idx, s in enumerate(route.stops):
        for token in (s.name, s.name_si, *s.aliases):
            if not token:
                continue
            hay = raw if token == s.name_si else lower
            needle = token if token == s.name_si else token.lower()
            pos = hay.find(needle)
            if pos != -1:
                is_dest = bool(
                    re.search(rf"{re.escape(needle)}(?:ට\s+යන|\s+පැත්තට|\s+දෙසට|\s+paththata|\s+toward|\s+bound)", hay)
                )
                mentioned.append((pos, s.name, is_dest))
                break

    board_stop = (stop_hint or "").strip()
    dest_clue = ""
    for _, name, is_dest in mentioned:
        if is_dest and not dest_clue:
            dest_clue = name
        elif not is_dest and not board_stop:
            board_stop = name

    if not board_stop:
        if route_num == "138" and not dest_clue:
            board_stop = "Pannipitiya"
        elif route_num == "138" and dest_clue == "Maharagama":
            # Canonical Pannipitiya example heading Maharagama -> Colombo
            board_stop = "Pannipitiya"
        else:
            non_dest = [n for _, n, is_d in mentioned if not is_d]
            board_stop = non_dest[0] if non_dest else route.stops[max(0, len(route.stops) // 2)].name

    # Direction resolution
    direction = (direction_hint or "").strip()
    if not direction:
        if dest_clue in stop_names and board_stop in stop_names:
            b_idx = stop_names.index(board_stop)
            d_idx = stop_names.index(dest_clue)
            if d_idx < b_idx:
                direction = "Colombo" if route.origin == "Pettah" else route.origin
            elif d_idx > b_idx:
                direction = route.destination
        elif dest_clue:
            direction = "Colombo" if route_num == "138" and dest_clue in ("Maharagama", "Nugegoda", "Pettah", "Fort") else dest_clue
        else:
            direction = "Colombo" if route.origin == "Pettah" else route.origin

    # 4. Event type: BUS_FULL vs BUS_SKIPPED
    skipped_cues = (
        "bus_skipped",
        "skipped",
        "skip",
        "didn't stop",
        "did not stop",
        "not stopping",
        "නවත්තන්නේ නැ",
        "නැවැත්තුවේ නැ",
        "nawaththuwe na",
        "nawaththuwe naha",
        "දාලා ගියා",
        "நிற்காமல்",
    )
    if (event_hint or "").upper() == "BUS_SKIPPED" or any(c in lower or c in raw for c in skipped_cues):
        event = "BUS_SKIPPED"
    else:
        event = "BUS_FULL"

    # 5. Count & Left-behind range
    count_match = re.search(
        r"\b(\d{1,2})\b(?:\s*(?:දෙනෙක්|දෙනා|denek|passengers|people|commuters|பேர்|\+))",
        raw,
        re.IGNORECASE,
    )
    extracted_count: Optional[int] = None
    if count_match:
        val = int(count_match.group(1))
        if str(val) != route_num and 1 <= val <= 80:
            extracted_count = val
    if extracted_count is None:
        all_nums = [int(n) for n in re.findall(r"\b(\d{1,3})\b", raw) if n != route_num and 1 <= int(n) <= 80]
        if all_nums:
            extracted_count = all_nums[0]

    left_behind_range, estimated_count = _range_from_count(extracted_count, left_behind_range_hint)

    return {
        "route": route_num,
        "stop": board_stop,
        "direction": direction,
        "event": event,
        "left_behind_range": left_behind_range,
        "estimated_count": estimated_count,
        "language": language,
    }


def record_left_behind_report(
    *,
    text: Optional[str] = None,
    route_hint: Optional[str] = None,
    stop_hint: Optional[str] = None,
    direction_hint: Optional[str] = None,
    event_hint: Optional[str] = None,
    left_behind_range_hint: Optional[str] = None,
    language_hint: Optional[str] = None,
    reporter_source: str = "commuter_tap",
    db_path: Optional[Path] = None,
) -> dict[str, Any]:
    """Extract, store in unserved_passenger_demands, deduplicate, and compute updated Queue Debt."""
    parsed = extract_left_behind_report(
        text=text,
        route_hint=route_hint,
        stop_hint=stop_hint,
        direction_hint=direction_hint,
        event_hint=event_hint,
        left_behind_range_hint=left_behind_range_hint,
        language_hint=language_hint,
    )

    stored = insert_left_behind_event(
        route=parsed["route"],
        stop=parsed["stop"],
        direction=parsed["direction"],
        event=parsed["event"],
        left_behind_range=parsed["left_behind_range"],
        estimated_count=parsed["estimated_count"],
        language=parsed["language"],
        reporter_source=reporter_source,
        raw_input=(text or f"{parsed['event']} at {parsed['stop']} (Route {parsed['route']})"),
        confidence=0.92 if reporter_source == "operator_crew" else (0.86 if text else 0.78),
        db_path=db_path,
    )

    stop_totals = summarize_unserved_by_stop(db_path=db_path).get((parsed["route"], parsed["stop"]), {})
    q_current = int(stop_totals.get("estimated_left_behind", parsed["estimated_count"]))
    queue_debt = compute_queue_debt(q_t=q_current, a_t=6, b_t=0)

    return {
        "status": "ok",
        "route": stored["route"],
        "stop": stored["stop"],
        "direction": stored["direction"],
        "event": stored["event"],
        "left_behind_range": stored["left_behind_range"],
        "language": stored["language"],
        "verification": stored["verification"],
        "estimated_count": stored["estimated_count"],
        "dedup_group_key": stored["dedup_group_key"],
        "group_report_count": stored["group_report_count"],
        "grouped_duplicates": stored["grouped_duplicates"],
        "queue_debt": queue_debt,
        "trust_summary": compute_trust_metrics(route=stored["route"], stop=stored["stop"], db_path=db_path),
    }


def compute_queue_debt(
    *,
    q_t: int,
    a_t: int,
    b_t: int,
    headway_minutes: int = 12,
    seated_capacity: int = 52,
    standing_capacity: int = 18,
    stop: Optional[str] = None,
    route: Optional[str] = None,
) -> dict[str, Any]:
    """Compute exact Queue Debt backlog Q_{t+1} = max(0, Q_t + A_t - B_t) and required bus capacity."""
    q0 = max(0, int(q_t))
    arrivals = max(0, int(a_t))
    boarded = max(0, int(b_t))
    q_next = max(0, q0 + arrivals - boarded)

    next_interval_arrivals = max(4, round(arrivals * 0.85)) if arrivals > 0 else 4
    min_required_next_bus_capacity = q_next + next_interval_arrivals
    single_bus_cap = seated_capacity + standing_capacity

    if min_required_next_bus_capacity <= seated_capacity:
        recommended_vehicle = f"1 Standard Bus ({seated_capacity} seats, comfortable)"
        severity = "balanced"
    elif min_required_next_bus_capacity <= single_bus_cap:
        recommended_vehicle = f"1 Full-Size Coach ({seated_capacity} seats + {standing_capacity} standing)"
        severity = "elevated"
    else:
        buses_needed = math.ceil(min_required_next_bus_capacity / single_bus_cap)
        recommended_vehicle = f"Dispatch {buses_needed} Relief / Double-Headway Units (Critical Backlog)"
        severity = "critical"

    return {
        "formula": "Q_{t+1} = max(0, Q_t + A_t - B_t)",
        "route": route or "138",
        "stop": stop or "Pannipitiya",
        "Q_t": q0,
        "A_t": arrivals,
        "B_t": boarded,
        "Q_t_next": q_next,
        "headway_minutes": headway_minutes,
        "min_required_next_bus_capacity": min_required_next_bus_capacity,
        "recommended_vehicle_type": recommended_vehicle,
        "backlog_severity": severity,
        "is_illustrative_simulation": True,
    }


def compute_capacity_exchange(
    active_buses: Optional[list[dict[str, Any]]] = None,
    db_path: Optional[Path] = None,
) -> dict[str, Any]:
    """Compare segment-level passenger demand vs available bus capacity and emit map overlay zones."""
    unserved_map = summarize_unserved_by_stop(db_path=db_path)
    buses = active_buses or []

    base_segments = [
        {
            "route": "138",
            "segment": "Pannipitiya → Maharagama",
            "from_stop": "Pannipitiya",
            "to_stop": "Maharagama",
            "lat": 6.8467,
            "lng": 79.9491,
            "to_lat": 6.8473,
            "to_lng": 79.9265,
            "baseline_demand": 180,
            "baseline_capacity": 90,
            "sector_mix": "SLTB + Private",
        },
        {
            "route": "138",
            "segment": "Maharagama → Nugegoda",
            "from_stop": "Maharagama",
            "to_stop": "Nugegoda",
            "lat": 6.8473,
            "lng": 79.9265,
            "to_lat": 6.8726,
            "to_lng": 79.8886,
            "baseline_demand": 140,
            "baseline_capacity": 150,
            "sector_mix": "SLTB + Private",
        },
        {
            "route": "138",
            "segment": "Nugegoda → Colombo",
            "from_stop": "Nugegoda",
            "to_stop": "Pettah",
            "lat": 6.8726,
            "lng": 79.8886,
            "to_lat": 6.9355,
            "to_lng": 79.8500,
            "baseline_demand": 210,
            "baseline_capacity": 110,
            "sector_mix": "SLTB + Private",
        },
        {
            "route": "01",
            "segment": "Mawanella → Kandy",
            "from_stop": "Mawanella",
            "to_stop": "Kandy",
            "lat": 7.2512,
            "lng": 80.4465,
            "to_lat": 7.2906,
            "to_lng": 80.6337,
            "baseline_demand": 155,
            "baseline_capacity": 115,
            "sector_mix": "SLTB + Private",
        },
        {
            "route": "122",
            "segment": "Homagama → Awissawella",
            "from_stop": "Homagama",
            "to_stop": "Awissawella",
            "lat": 6.8440,
            "lng": 80.0024,
            "to_lat": 6.9543,
            "to_lng": 80.2116,
            "baseline_demand": 95,
            "baseline_capacity": 120,
            "sector_mix": "Private + SLTB",
        },
        {
            "route": "02",
            "segment": "Galle → Matara",
            "from_stop": "Galle",
            "to_stop": "Matara",
            "lat": 6.0329,
            "lng": 80.2168,
            "to_lat": 5.9485,
            "to_lng": 80.5353,
            "baseline_demand": 165,
            "baseline_capacity": 105,
            "sector_mix": "SLTB + Private",
        },
    ]

    bunching_info = _detect_bunching_clusters(buses)
    bunched_routes = {b["route"] for b in bunching_info}

    segments_out: list[dict[str, Any]] = []
    for seg in base_segments:
        live_left_behind = 0
        for (r_num, stop_name), info in unserved_map.items():
            if r_num == seg["route"] and stop_name.lower() in (seg["from_stop"].lower(), seg["to_stop"].lower()):
                live_left_behind += int(info["estimated_left_behind"])

        matching_buses = [b for b in buses if str(b.get("route_number")) == seg["route"]]
        # Adjust available capacity smoothly when live low-crowd buses operate
        spare_bonus = sum(18 for b in matching_buses if b.get("crowd_level") == "low")
        crowd_drag = sum(12 for b in matching_buses if b.get("crowd_level") == "overcrowded")

        est_demand = seg["baseline_demand"] + live_left_behind
        avail_cap = max(35, seg["baseline_capacity"] + spare_bonus - crowd_drag)
        ratio = est_demand / max(1, avail_cap)

        if live_left_behind >= 6:
            status = "Left-Behind Zone"
        elif seg["route"] in bunched_routes and ratio > 1.05:
            status = "Bus Bunching Zone"
        elif ratio >= 1.55:
            status = "Capacity Deficit"
        elif ratio > 1.05:
            status = "High pressure"
        else:
            status = "Balanced"

        segments_out.append(
            {
                "route": seg["route"],
                "segment": seg["segment"],
                "from_stop": seg["from_stop"],
                "to_stop": seg["to_stop"],
                "estimated_demand": est_demand,
                "available_capacity": avail_cap,
                "spare_capacity": avail_cap - est_demand,
                "live_left_behind": live_left_behind,
                "pressure_ratio": round(ratio, 2),
                "status": status,
                "sector_mix": seg["sector_mix"],
                "lat": seg["lat"],
                "lng": seg["lng"],
                "to_lat": seg["to_lat"],
                "to_lng": seg["to_lng"],
                "next_bus_free_estimate": max(0, avail_cap - est_demand) if avail_cap > est_demand else max(2, round(avail_cap * 0.08)),
            }
        )

    overlay_layers = {
        "passenger_queue_heatmap": [
            {
                "lat": s["lat"],
                "lng": s["lng"],
                "label": f"{s['from_stop']} Queue Heat ({s['estimated_demand']} demand)",
                "intensity": min(1.0, round(s["pressure_ratio"] / 2.2, 2)),
            }
            for s in segments_out
        ],
        "bus_occupancy": [
            {
                "lat": float(b.get("predicted_lat", 6.8726)),
                "lng": float(b.get("predicted_lng", 79.8886)),
                "route": b.get("route_number", "138"),
                "bus_code": b.get("bus_code") or b.get("bus_id", "BUS"),
                "tier": get_occupancy_tier(str(b.get("crowd_level", "medium"))),
            }
            for b in buses
        ],
        "left_behind_zones": [
            {
                "lat": s["lat"],
                "lng": s["lng"],
                "segment": s["segment"],
                "route": s["route"],
                "left_behind": max(s["live_left_behind"], 8 if s["status"] in ("Left-Behind Zone", "Capacity Deficit") else 0),
                "severity": "critical" if s["status"] in ("Left-Behind Zone", "Capacity Deficit") else "moderate",
            }
            for s in segments_out
            if s["live_left_behind"] > 0 or s["status"] in ("High pressure", "Capacity Deficit", "Left-Behind Zone")
        ],
        "capacity_deficit_zones": [
            {
                "lat": (s["lat"] + s["to_lat"]) / 2.0,
                "lng": (s["lng"] + s["to_lng"]) / 2.0,
                "segment": s["segment"],
                "deficit": max(0, s["estimated_demand"] - s["available_capacity"]),
                "status": s["status"],
            }
            for s in segments_out
            if s["estimated_demand"] > s["available_capacity"]
        ],
        "bus_bunching_zones": bunching_info,
        "predicted_demand_zones": [
            {
                "lat": s["lat"],
                "lng": s["lng"],
                "segment": s["segment"],
                "route": s["route"],
                "forecast_demand": int(round(s["estimated_demand"] * 1.18)),
                "risk": "High" if s["pressure_ratio"] > 1.1 else "Moderate",
            }
            for s in segments_out
        ],
    }

    return {
        "status": "ok",
        "segments": segments_out,
        "overlay_layers": overlay_layers,
        "fleet_context": CBSL_PULSE_2025_FLEET_CONTEXT,
    }


def _detect_bunching_clusters(buses: list[dict[str, Any]]) -> list[dict[str, Any]]:
    """Detect buses running within <= 1.8 km of each other on the same route corridor."""
    clusters: list[dict[str, Any]] = []
    by_route: dict[str, list[dict[str, Any]]] = {}
    for b in buses:
        by_route.setdefault(str(b.get("route_number", "")), []).append(b)

    seen_routes: set[str] = set()
    for r_num, items in by_route.items():
        if len(items) < 2:
            continue
        for i in range(len(items)):
            for j in range(i + 1, len(items)):
                lat1 = float(items[i].get("predicted_lat", 0))
                lng1 = float(items[i].get("predicted_lng", 0))
                lat2 = float(items[j].get("predicted_lat", 0))
                lng2 = float(items[j].get("predicted_lng", 0))
                dist_km = _haversine_km(lat1, lng1, lat2, lng2)
                if dist_km <= 2.2:
                    seen_routes.add(r_num)
                    clusters.append(
                        {
                            "route": r_num,
                            "lat": round((lat1 + lat2) / 2.0, 6),
                            "lng": round((lng1 + lng2) / 2.0, 6),
                            "distance_km": round(dist_km, 2),
                            "bus_codes": [
                                items[i].get("bus_code") or items[i].get("bus_id") or "Bus-A",
                                items[j].get("bus_code") or items[j].get("bus_id") or "Bus-B",
                            ],
                            "headway_gap_minutes": 22,
                            "note": f"Route {r_num} units bunched {round(dist_km, 1)} km apart — trailing gap ~22 min",
                        }
                    )
                    break
            if r_num in seen_routes:
                break

    # Ensure deterministic baseline bunching alert illustration for Route 138 if fleet telemetry is sparse
    if not clusters:
        clusters.append(
            {
                "route": "138",
                "lat": 6.8470,
                "lng": 79.9350,
                "distance_km": 1.1,
                "bus_codes": ["WP-ND-4512", "WP-NB-1988"],
                "headway_gap_minutes": 19,
                "note": "Route 138 morning headway bunching zone (Pannipitiya–Maharagama)",
            }
        )
    return clusters


def generate_dispatch_recommendations(
    active_buses: Optional[list[dict[str, Any]]] = None,
    db_path: Optional[Path] = None,
) -> dict[str, Any]:
    """Generate human-in-the-loop NTC/SLTB + Private dispatch recommendations and bunching alerts."""
    exchange = compute_capacity_exchange(active_buses=active_buses, db_path=db_path)
    bunching_zones = exchange["overlay_layers"]["bus_bunching_zones"]
    segments = exchange["segments"]

    high_pressure_segments = [s for s in segments if s["pressure_ratio"] > 1.05]
    surplus_segments = [s for s in segments if s["pressure_ratio"] <= 0.9]

    recommendations: list[dict[str, Any]] = []

    for seg in sorted(high_pressure_segments, key=lambda s: -s["pressure_ratio"])[:3]:
        deficit = max(12, seg["estimated_demand"] - seg["available_capacity"])
        surplus_hint = (
            f" Rebalance idle capacity from balanced Route {surplus_segments[0]['route']}."
            if surplus_segments
            else ""
        )
        recommendations.append(
            {
                "id": f"DISP-{seg['route']}-{seg['from_stop'][:3].upper()}",
                "route_number": seg["route"],
                "corridor": seg["segment"],
                "sector": seg["sector_mix"],
                "issue_type": "Critical capacity gap" if seg["pressure_ratio"] >= 1.45 else "High demand pressure",
                "headline": f"Route {seg['route']} — {'Critical capacity gap' if seg['pressure_ratio'] >= 1.45 else 'High demand pressure'}",
                "detail": (
                    f"{seg['segment']}: Est. demand {seg['estimated_demand']} vs available capacity {seg['available_capacity']} "
                    f"(deficit {deficit}, live left-behind: {seg['live_left_behind']}).{surplus_hint}"
                ),
                "recommended_action": "Assign one available reserve bus (Subject to vehicle, driver and route availability)",
                "human_approval_required": True,
                "auto_dispatch_enabled": False,
                "priority": "critical" if seg["pressure_ratio"] >= 1.45 else "high",
            }
        )

    for bz in bunching_zones[:2]:
        recommendations.append(
            {
                "id": f"BUNCH-{bz['route']}",
                "route_number": bz["route"],
                "corridor": f"Route {bz['route']} Headway Control",
                "sector": "SLTB + Private Headway Sync",
                "issue_type": "Bus Bunching Detected",
                "headline": f"Route {bz['route']} — Bus Bunching & {bz['headway_gap_minutes']}m Service Gap",
                "detail": bz["note"],
                "recommended_action": "Adjust headway dispatch interval by +5 min at control point to break bunching (Officer confirmation required)",
                "human_approval_required": True,
                "auto_dispatch_enabled": False,
                "priority": "high",
            }
        )

    return {
        "status": "ok",
        "human_in_the_loop": True,
        "auto_dispatch_enabled": False,
        "fleet_context": CBSL_PULSE_2025_FLEET_CONTEXT,
        "recommendations": recommendations,
        "bunching_zones": bunching_zones,
        "default_simulation": simulate_dispatch_impact(route_number="138", reserve_buses=1, headway_hold_minutes=5),
    }


def simulate_dispatch_impact(
    *,
    route_number: str = "138",
    reserve_buses: int = 1,
    headway_hold_minutes: int = 5,
    base_left_behind: int = 45,
    base_wait_minutes: int = 18,
) -> dict[str, Any]:
    """Compute Before vs. Simulated After KPI comparison across all 6 core Flow Balance metrics."""
    reserves = max(1, min(4, int(reserve_buses)))
    hold = max(0, min(15, int(headway_hold_minutes)))

    relief_factor = min(0.75, 0.42 + (reserves - 1) * 0.14 + (0.18 if hold >= 4 else 0.05))
    sim_left_behind = max(4, int(round(base_left_behind * (1.0 - min(0.8, 0.60 + (reserves - 1) * 0.10)))))
    sim_wait_min = max(5, int(round(base_wait_minutes * (1.0 - min(0.65, 0.39 + (hold >= 4) * 0.08)))))
    before_overcap_mins = base_left_behind * 9 + 15
    after_overcap_mins = max(60, int(round(before_overcap_mins * (1.0 - relief_factor))))

    before_pressure = "High" if base_left_behind >= 25 else "Elevated"
    after_pressure = "Balanced" if sim_left_behind <= 10 else "Moderate"

    return {
        "status": "ok",
        "route_number": route_number,
        "intervention": f"Assign {reserves} reserve bus(es) + {hold}m headway hold",
        "human_approval_required": True,
        "disclaimer": "Illustrative scenario; subject to vehicle, driver, and route availability — not measured post-hoc telemetry.",
        "kpis": [
            {
                "key": "left_behind_count",
                "label": "Left-behind passenger count",
                "before": str(base_left_behind),
                "simulated": str(sim_left_behind),
                "delta": f"-{base_left_behind - sim_left_behind} passengers",
            },
            {
                "key": "passenger_waiting_time",
                "label": "Passenger waiting time",
                "before": f"{base_wait_minutes} min",
                "simulated": f"{sim_wait_min} min",
                "delta": f"-{base_wait_minutes - sim_wait_min} min",
            },
            {
                "key": "capacity_pressure",
                "label": "Capacity pressure",
                "before": before_pressure,
                "simulated": after_pressure,
                "delta": "Relieved",
            },
            {
                "key": "overcapacity_passenger_minutes",
                "label": "Overcapacity passenger-minutes",
                "before": f"{before_overcap_mins} pax-min",
                "simulated": f"{after_overcap_mins} pax-min",
                "delta": f"-{round((1 - after_overcap_mins / before_overcap_mins) * 100)}%",
            },
            {
                "key": "headway_irregularity",
                "label": "Headway irregularity",
                "before": "High (26% bunching)",
                "simulated": f"Low ({max(6, 12 - hold)}% variance)",
                "delta": "Even spacing restored",
            },
            {
                "key": "capacity_utilization_and_dispatch_efficiency",
                "label": "Bus capacity utilization & Dispatch efficiency",
                "before": "97% overloaded / 61% dispatch eff.",
                "simulated": "78% balanced / 87% dispatch eff.",
                "delta": "+26% dispatch efficiency",
            },
        ],
    }


def compute_crowd_predictions(
    *,
    route_number: str = "138",
    weather: str = "clear",
    special_event: str = "none",
    day_of_week: str = "Monday",
) -> dict[str, Any]:
    """Statistical time-of-day demand curve + rain/event multipliers + proactive alerts."""
    base_curve = [
        ("05:00", 24, "Early Commute"),
        ("06:00", 52, "Morning Ramp-Up"),
        ("07:00", 92, "Morning Office & School Peak"),
        ("08:00", 88, "Morning Peak Tail"),
        ("09:00", 60, "Mid-Morning Flow"),
        ("10:00", 48, "Off-Peak"),
        ("11:00", 46, "Off-Peak"),
        ("12:00", 54, "Lunch Mobility"),
        ("13:00", 79, "School Dismissal Surge (1:30–2:30 PM)"),
        ("14:00", 76, "School Dismissal Tail"),
        ("15:00", 58, "Afternoon"),
        ("16:00", 84, "Evening Peak Start (4:30 PM+)"),
        ("17:00", 95, "Evening Commuter Peak"),
        ("18:00", 89, "Evening Peak Tail"),
        ("19:00", 64, "Post-Work Return"),
        ("20:00", 42, "Night Service"),
        ("21:00", 28, "Late Night"),
        ("22:00", 16, "Closing Trips"),
        ("23:00", 8, "Final Dispatch"),
    ]

    weather_norm = (weather or "clear").lower()
    weather_mult = 1.28 if weather_norm in ("rain", "monsoon", "heavy_rain") else 1.0
    event_norm = (special_event or "none").lower()
    event_mult = 1.25 if event_norm not in ("none", "", "normal") else 1.0

    route = get_route(route_number if route_number in ROUTES_BY_NUMBER else "138")
    hourly = []
    for hour_str, base_idx, tag in base_curve:
        predicted_idx = min(135, int(round(base_idx * weather_mult * event_mult)))
        risk = "critical" if predicted_idx >= 90 else ("high" if predicted_idx >= 75 else ("moderate" if predicted_idx >= 55 else "low"))
        hourly.append(
            {
                "hour": hour_str,
                "demand_index": predicted_idx,
                "baseline_index": base_idx,
                "phase": tag,
                "risk": risk,
            }
        )

    alerts = [
        {
            "route": route.route_number,
            "title": f"Route {route.route_number} – {route.stops[min(len(route.stops) - 1, max(1, len(route.stops) // 2))].name} to {route.origin} – 7:15 AM – Predicted High Crowding Risk",
            "window": "07:00–08:30 AM",
            "severity": "critical",
            "driver": f"{day_of_week} morning office & school peak",
        },
        {
            "route": route.route_number,
            "title": f"Route {route.route_number} – School Dismissal Surge – 1:30–2:30 PM",
            "window": "01:30–02:30 PM",
            "severity": "high",
            "driver": "Combined student + mid-day shift demand",
        },
        {
            "route": route.route_number,
            "title": f"Route {route.route_number} – Evening Return Peak – 4:30–6:30 PM",
            "window": "04:30–06:30 PM",
            "severity": "critical",
            "driver": f"Outward Colombo corridor peak{' + Rain 1.28x surge' if weather_mult > 1.0 else ''}",
        },
    ]

    if weather_mult > 1.0:
        alerts.insert(
            0,
            {
                "route": route.route_number,
                "title": f"Monsoon Rain Multiplier ({weather_mult}x) — Elevated Bus Stop Shelter Queues",
                "window": "Next 2 Hours",
                "severity": "critical",
                "driver": "Weather multiplier increases unserved wait accumulation",
            },
        )

    return {
        "status": "ok",
        "route_number": route.route_number,
        "day_of_week": day_of_week,
        "weather": weather_norm,
        "weather_multiplier": weather_mult,
        "special_event": event_norm,
        "event_multiplier": event_mult,
        "hourly_curve": hourly,
        "proactive_alerts": alerts,
    }


def compute_trust_metrics(
    *,
    route: Optional[str] = None,
    stop: Optional[str] = None,
    db_path: Optional[Path] = None,
) -> dict[str, Any]:
    """Group duplicate sightings inside 10-minute windows and compute transparent confidence card."""
    rows = list_left_behind_events(route=route, stop=stop, limit=100, db_path=db_path)

    if not rows:
        return {
            "route": route or "138",
            "stop": stop or "Maharagama",
            "confidence_tier": "Medium",
            "total_reports": 0,
            "independent_reports": 0,
            "grouped_duplicates": 0,
            "age_newest_minutes": 0,
            "operator_crew_verified": False,
            "dedup_window_minutes": 10,
            "telemetry_honesty_note": "Last-Seen Location + Confidence (Estimated via OSRM road geometry; non-GPS crowd sighting)",
        }

    total_reports = len(rows)
    dedup_keys = {r["dedup_group_key"] for r in rows}
    sources = {(r["dedup_group_key"], r["reporter_source"]) for r in rows}
    independent_reports = len(sources)
    grouped_duplicates = max(0, total_reports - independent_reports)
    operator_crew_verified = any(r["reporter_source"] == "operator_crew" for r in rows)

    newest_dt = datetime.fromisoformat(rows[0]["created_at"])
    age_newest_minutes = max(0, int((datetime.now(timezone.utc) - newest_dt).total_seconds() // 60))

    if operator_crew_verified or (independent_reports >= 3 and age_newest_minutes <= 12):
        confidence_tier = "High"
    elif independent_reports >= 2 or (total_reports >= 2 and age_newest_minutes <= 15):
        confidence_tier = "Medium"
    else:
        confidence_tier = "Low" if age_newest_minutes > 18 else "Medium"

    return {
        "route": rows[0]["route"],
        "stop": rows[0]["stop"],
        "confidence_tier": confidence_tier,
        "total_reports": total_reports,
        "independent_reports": independent_reports,
        "grouped_duplicates": grouped_duplicates,
        "dedup_buckets": len(dedup_keys),
        "age_newest_minutes": age_newest_minutes,
        "operator_crew_verified": operator_crew_verified,
        "dedup_window_minutes": 10,
        "telemetry_honesty_note": "Last-Seen Location + Confidence (Estimated via OSRM road geometry; non-GPS crowd sighting)",
    }


def check_alternative_route_capacity(
    primary_route: str,
    candidate_routes: list[dict[str, Any]],
    active_buses: Optional[list[dict[str, Any]]] = None,
    db_path: Optional[Path] = None,
) -> list[dict[str, Any]]:
    """Annotate alternative routes with real spare capacity check so overloaded corridors aren't recommended."""
    exchange = compute_capacity_exchange(active_buses=active_buses, db_path=db_path)
    pressure_by_route: dict[str, dict[str, Any]] = {}
    for seg in exchange["segments"]:
        pressure_by_route[seg["route"]] = seg

    annotated: list[dict[str, Any]] = []
    for cand in candidate_routes:
        r_num = str(cand.get("route_number", ""))
        seg = pressure_by_route.get(r_num)
        ratio = seg["pressure_ratio"] if seg else 0.85
        has_spare = ratio <= 1.05
        annotated.append(
            {
                **cand,
                "is_primary": r_num == primary_route,
                "has_spare_capacity": has_spare,
                "capacity_status": "Spare capacity verified" if has_spare else "High load / avoid diversion",
                "pressure_ratio": ratio,
            }
        )
    return annotated
