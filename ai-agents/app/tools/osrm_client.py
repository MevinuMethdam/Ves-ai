"""OSRM driving API + OpenStreetMap Photon geocoder with strict 5s timeout & Haversine fallback."""

from __future__ import annotations

import asyncio
import math
from typing import Any, Optional
import httpx

from app.config import get_settings
from app.data.sri_lanka_routes import (
    BusRouteSeed,
    BusStopSeed,
    find_stop_in_route,
    get_route,
    resolve_stop_by_coords,
)
from app.schemas import OsrmPredictionResult, StopEta
from app.tools.unified_db import find_unified_stop_by_name, get_unified_route

# Colombo/Island bus speed calibration relative to OSRM free-flow car time
BUS_CONGESTION_FACTOR = 1.35
STOP_DWELL_MINUTES = 0.8
FALLBACK_BUS_SPEED_KMH = 28.0
WALKING_SPEED_KMH = 4.8
OSRM_HARD_TIMEOUT_SECONDS = 5.0
OSRM_FOOT_BASE = "https://routing.openstreetmap.de/routed-foot"
OSRM_FOOT_URL = f"{OSRM_FOOT_BASE}/route/v1/foot"
PHOTON_API_URL = "https://photon.komoot.io/api/"
OVERPASS_API_URL = "https://overpass-api.de/api/interpreter"
SRI_LANKA_BBOX = "79.5,5.9,81.9,9.9"

_HALTS_CACHE: dict[tuple[float, float, int], list[dict[str, Any]]] = {}


def haversine_km(lat1: float, lng1: float, lat2: float, lng2: float) -> float:
    """Compute great-circle distance in kilometres."""
    r = 6371.0
    phi1, phi2 = math.radians(lat1), math.radians(lat2)
    dphi = math.radians(lat2 - lat1)
    dlambda = math.radians(lng2 - lng1)
    a = math.sin(dphi / 2) ** 2 + math.cos(phi1) * math.cos(phi2) * math.sin(dlambda / 2) ** 2
    return 2 * r * math.atan2(math.sqrt(a), math.sqrt(1 - a))


async def _http_get_json(url: str, params: dict[str, Any]) -> dict[str, Any]:
    """Perform an external GET request guarded by a strict 5-second timeout."""
    timeout = httpx.Timeout(OSRM_HARD_TIMEOUT_SECONDS, connect=2.5, read=3.0)

    async def _do_request() -> dict[str, Any]:
        async with httpx.AsyncClient(timeout=timeout) as client:
            resp = await client.get(url, params=params, headers={"User-Agent": "VesAI-SriLanka-Transit/1.0"})
            resp.raise_for_status()
            return resp.json()

    return await asyncio.wait_for(_do_request(), timeout=OSRM_HARD_TIMEOUT_SECONDS)


# Keep backwards-compatible name used by tests/mocks
async def _osrm_get_json(url: str, params: dict[str, Any]) -> dict[str, Any]:
    return await _http_get_json(url, params)


async def geocode_place_photon(place_query: str) -> Optional[dict[str, Any]]:
    """Dynamically geocode any Sri Lankan city, junction, or bus halt using OpenStreetMap Photon API."""
    query = (place_query or "").strip()
    if not query:
        return None
    try:
        data = await _http_get_json(
            PHOTON_API_URL,
            params={
                "q": f"{query} Sri Lanka",
                "bbox": SRI_LANKA_BBOX,
                "limit": 1,
            },
        )
        features = data.get("features") or []
        if features:
            feat = features[0]
            coords = feat.get("geometry", {}).get("coordinates") or []
            props = feat.get("properties") or {}
            if len(coords) >= 2:
                lng, lat = float(coords[0]), float(coords[1])
                return {
                    "name": props.get("name") or query,
                    "lat": lat,
                    "lng": lng,
                    "district": props.get("county") or props.get("city") or "",
                    "state": props.get("state") or "",
                    "source": "photon_live",
                }
    except Exception:
        pass
    return None


async def snap_to_road_osrm(lat: float, lng: float) -> tuple[float, float, str]:
    """Snap coordinates to the nearest drivable road via public OSRM /nearest endpoint."""
    settings = get_settings()
    url = f"{settings.osrm_base_url}/nearest/v1/driving/{lng},{lat}"
    try:
        data = await _osrm_get_json(url, params={"number": 1})
        waypoints = data.get("waypoints") or []
        if waypoints and "location" in waypoints[0]:
            snapped_lng, snapped_lat = waypoints[0]["location"]
            return float(snapped_lat), float(snapped_lng), "osrm_live"
    except Exception:
        pass
    return lat, lng, "haversine_fallback"


async def fetch_route_segment_osrm(
    stops: list[BusStopSeed],
) -> tuple[float, float, list[list[float]], str]:
    """Query OSRM /route/v1/driving for distance (km), duration (min), and [lat, lng] polyline."""
    if len(stops) < 2:
        coords = [[s.lat, s.lng] for s in stops]
        return 0.0, 0.0, coords, "haversine_fallback"

    settings = get_settings()
    coord_str = ";".join(f"{s.lng},{s.lat}" for s in stops)
    url = f"{settings.osrm_base_url}/route/v1/driving/{coord_str}"
    try:
        data = await _osrm_get_json(
            url,
            params={"overview": "full", "geometries": "geojson"},
        )
        routes = data.get("routes") or []
        if routes:
            r0 = routes[0]
            distance_km = float(r0.get("distance", 0.0)) / 1000.0
            duration_min = float(r0.get("duration", 0.0)) / 60.0
            raw_coords = r0.get("geometry", {}).get("coordinates", [])
            polyline = [[float(lat), float(lng)] for lng, lat in raw_coords]
            if not polyline:
                polyline = [[s.lat, s.lng] for s in stops]
            return distance_km, duration_min, polyline, "osrm_live"
    except Exception:
        pass

    # Deterministic Haversine fallback
    total_km = sum(
        haversine_km(stops[i].lat, stops[i].lng, stops[i + 1].lat, stops[i + 1].lng) * 1.22
        for i in range(len(stops) - 1)
    )
    duration_min = (total_km / FALLBACK_BUS_SPEED_KMH) * 60.0
    polyline = [[s.lat, s.lng] for s in stops]
    return total_km, duration_min, polyline, "haversine_fallback"


async def get_route_geometry(route_number: str) -> dict[str, Any]:
    """Return OSRM road-snapped polyline and stops for Leaflet rendering."""
    route = get_route(route_number)
    stops = list(route.stops)
    distance_km, raw_min, polyline, source = await fetch_route_segment_osrm(stops)
    return {
        "route_number": route.route_number,
        "name": route.name,
        "origin": route.origin,
        "destination": route.destination,
        "provinces": route.provinces,
        "color_hex": route.color_hex,
        "avg_speed_kmh": route.avg_speed_kmh,
        "distance_km": round(distance_km, 2),
        "estimated_full_trip_minutes": max(15, round(raw_min * BUS_CONGESTION_FACTOR + len(stops) * STOP_DWELL_MINUTES)),
        "osrm_source": source,
        "stops": [
            {"name": s.name, "name_si": s.name_si, "lat": s.lat, "lng": s.lng}
            for s in stops
        ],
        "polyline": polyline,
    }


def _resolve_direction_stops(route: BusRouteSeed, current_idx: int, detected_destination: str) -> tuple[str, list[BusStopSeed]]:
    """Order downstream stops based on destination terminus."""
    dest_lower = (detected_destination or "").lower()
    first_stop = route.stops[0]
    last_stop = route.stops[-1]

    going_toward_first = (
        first_stop.name.lower() in dest_lower
        or any(alias in dest_lower for alias in first_stop.aliases)
    )
    going_toward_last = (
        last_stop.name.lower() in dest_lower
        or any(alias in dest_lower for alias in last_stop.aliases)
    )

    if going_toward_first and not going_toward_last:
        downstream = list(reversed(route.stops[: current_idx + 1]))
        return f"Toward {first_stop.name}", downstream
    if going_toward_last:
        downstream = list(route.stops[current_idx:])
        return f"Toward {last_stop.name}", downstream
    if current_idx >= len(route.stops) // 2:
        downstream = list(reversed(route.stops[: current_idx + 1]))
        return f"Toward {first_stop.name}", downstream
    downstream = list(route.stops[current_idx:])
    return f"Toward {last_stop.name}", downstream


async def predict_bus_position_and_etas(
    route_number: str,
    nearest_landmark: str,
    detected_destination: str = "",
) -> OsrmPredictionResult:
    """Snap a reported Sri Lankan landmark (unified DB, seeded stop, OR Photon-geocoded) to OSRM roads & compute ETAs."""
    route = get_route(route_number)
    matched_stop = find_stop_in_route(route, nearest_landmark)
    unified_stop = find_unified_stop_by_name(nearest_landmark, route_number=route.route_number)
    unified_route = get_unified_route(route.route_number)

    geocode_source = "seeded_stop"
    landmark_label = matched_stop.name if matched_stop else nearest_landmark

    if matched_stop is not None:
        anchor_lat, anchor_lng = matched_stop.lat, matched_stop.lng
        current_idx = route.stops.index(matched_stop)
    elif unified_stop is not None:
        anchor_lat, anchor_lng = unified_stop["latitude"], unified_stop["longitude"]
        landmark_label = unified_stop["name_en"]
        nearest_seeded = resolve_stop_by_coords(route, anchor_lat, anchor_lng)
        current_idx = route.stops.index(nearest_seeded)
        geocode_source = "unified_sri_lanka_db"
    else:
        # Dynamic island-wide Photon geocoding for any unlisted Sri Lankan town, junction, or halt
        photon_hit = await geocode_place_photon(nearest_landmark)
        if photon_hit is not None:
            anchor_lat, anchor_lng = photon_hit["lat"], photon_hit["lng"]
            landmark_label = photon_hit["name"]
            nearest_seeded = resolve_stop_by_coords(route, anchor_lat, anchor_lng)
            current_idx = route.stops.index(nearest_seeded)
            geocode_source = "photon_osrm_dynamic"
        else:
            fallback_stop = route.stops[len(route.stops) // 2]
            anchor_lat, anchor_lng = fallback_stop.lat, fallback_stop.lng
            landmark_label = fallback_stop.name
            current_idx = route.stops.index(fallback_stop)
            geocode_source = "fallback_stop"

    snapped_lat, snapped_lng, snap_source = await snap_to_road_osrm(anchor_lat, anchor_lng)
    direction, downstream_stops = _resolve_direction_stops(route, current_idx, detected_destination)

    # Prepend dynamic snapped point if Photon geocoded a custom junction not matching the first downstream stop
    if geocode_source == "photon_osrm_dynamic":
        custom_origin = BusStopSeed(landmark_label, landmark_label, snapped_lat, snapped_lng)
        if downstream_stops and downstream_stops[0].name.lower() == landmark_label.lower():
            downstream_stops[0] = custom_origin
        else:
            downstream_stops = [custom_origin, *downstream_stops]

    downstream_etas: list[StopEta] = []
    source_used = snap_source
    corridor_speed = route.avg_speed_kmh or FALLBACK_BUS_SPEED_KMH

    if len(downstream_stops) >= 2:
        settings = get_settings()
        coord_str = ";".join(f"{s.lng},{s.lat}" for s in downstream_stops)
        url = f"{settings.osrm_base_url}/route/v1/driving/{coord_str}"
        legs = None
        try:
            data = await _osrm_get_json(url, params={"overview": "false"})
            routes = data.get("routes") or []
            if routes and routes[0].get("legs"):
                legs = routes[0]["legs"]
                source_used = "osrm_live"
        except Exception:
            legs = None

        cum_dist_km = 0.0
        cum_min = 0.0
        for idx, stop in enumerate(downstream_stops):
            if idx == 0:
                downstream_etas.append(
                    StopEta(
                        stop_name=stop.name,
                        lat=round(snapped_lat, 6),
                        lng=round(snapped_lng, 6),
                        eta_minutes=0,
                        distance_km=0.0,
                    )
                )
                continue

            if legs and idx - 1 < len(legs):
                leg_km = float(legs[idx - 1].get("distance", 0.0)) / 1000.0
                leg_min = (float(legs[idx - 1].get("duration", 0.0)) / 60.0) * BUS_CONGESTION_FACTOR + STOP_DWELL_MINUTES
            else:
                prev = downstream_stops[idx - 1]
                leg_km = haversine_km(prev.lat, prev.lng, stop.lat, stop.lng) * 1.22
                leg_min = (leg_km / corridor_speed) * 60.0 + STOP_DWELL_MINUTES
                source_used = "haversine_fallback"

            cum_dist_km += leg_km
            cum_min += leg_min
            downstream_etas.append(
                StopEta(
                    stop_name=stop.name,
                    lat=stop.lat,
                    lng=stop.lng,
                    eta_minutes=max(1, round(cum_min)),
                    distance_km=round(cum_dist_km, 2),
                )
            )
    else:
        downstream_etas.append(
            StopEta(
                stop_name=landmark_label,
                lat=round(snapped_lat, 6),
                lng=round(snapped_lng, 6),
                eta_minutes=0,
                distance_km=0.0,
            )
        )

    next_stop_str = (
        f"Next halt {downstream_etas[1].stop_name} in ~{downstream_etas[1].eta_minutes} min ({downstream_etas[1].distance_km} km)."
        if len(downstream_etas) > 1
        else "At route terminus."
    )

    fare_info = None
    if unified_route:
        fare_info = {
            "normal_fare_lkr": unified_route.get("normal_fare_lkr"),
            "semi_luxury_fare_lkr": unified_route.get("semi_luxury_fare_lkr"),
            "luxury_fare_lkr": unified_route.get("luxury_fare_lkr"),
            "operator_type": unified_route.get("operator_type"),
        }

    return OsrmPredictionResult(
        route_number=route.route_number,
        direction=direction,
        snapped_landmark=landmark_label,
        predicted_lat=round(snapped_lat, 6),
        predicted_lng=round(snapped_lng, 6),
        speed_kmh=corridor_speed,
        osrm_source=source_used,
        geocode_source=geocode_source,
        matched_stop_id=unified_stop["stop_id"] if unified_stop else None,
        serving_routes=unified_stop["routes"] if unified_stop else [route.route_number],
        fare_info=fare_info,
        downstream_etas=downstream_etas,
        summary=f"Route {route.route_number} snapped to {landmark_label} ({direction}). {next_stop_str}",
    )


async def _http_post_text(url: str, data: dict[str, Any]) -> dict[str, Any]:
    """Perform an external POST form request guarded by a strict 5-second timeout."""
    timeout = httpx.Timeout(OSRM_HARD_TIMEOUT_SECONDS, connect=2.5, read=3.5)

    async def _do_post() -> dict[str, Any]:
        async with httpx.AsyncClient(timeout=timeout) as client:
            resp = await client.post(url, data=data, headers={"User-Agent": "VesAI-SriLanka-Transit/1.0"})
            resp.raise_for_status()
            return resp.json()

    return await asyncio.wait_for(_do_post(), timeout=OSRM_HARD_TIMEOUT_SECONDS)


async def fetch_osm_bus_halts(lat: float, lng: float, radius_m: int = 2500) -> dict[str, Any]:
    """Query real Sri Lankan bus halts via OpenStreetMap Overpass API with Photon & seeded fallback."""
    clamped_radius = max(400, min(int(radius_m), 10000))
    cache_key = (round(lat, 2), round(lng, 2), clamped_radius)

    if cache_key in _HALTS_CACHE:
        return {
            "source": "overpass_cached",
            "halts": _HALTS_CACHE[cache_key],
        }

    # 1. Try OpenStreetMap Overpass API node["highway"="bus_stop"]
    overpass_ql = (
        f"[out:json][timeout:4];"
        f'(node["highway"="bus_stop"](around:{clamped_radius},{lat},{lng});'
        f'node["public_transport"="platform"]["bus"="yes"](around:{clamped_radius},{lat},{lng}););'
        f"out body 45;"
    )
    try:
        data = await _http_post_text(OVERPASS_API_URL, data={"data": overpass_ql})
        elements = data.get("elements") or []
        halts: list[dict[str, Any]] = []
        seen: set[tuple[float, float]] = set()
        for el in elements:
            elat = el.get("lat")
            elng = el.get("lon")
            if elat is None or elng is None:
                continue
            key = (round(float(elat), 5), round(float(elng), 5))
            if key in seen:
                continue
            seen.add(key)
            tags = el.get("tags") or {}
            name = tags.get("name") or tags.get("name:en") or tags.get("name:si") or "Bus Halt"
            halts.append({
                "id": f"osm-{el.get('id')}",
                "name": name,
                "name_si": tags.get("name:si") or "",
                "lat": round(float(elat), 6),
                "lng": round(float(elng), 6),
                "distance_m": round(haversine_km(lat, lng, float(elat), float(elng)) * 1000),
                "source": "osm_overpass",
            })
        if halts:
            halts.sort(key=lambda h: h["distance_m"])
            _HALTS_CACHE[cache_key] = halts
            return {"source": "osm_overpass", "halts": halts}
    except Exception:
        pass

    # 2. Fallback to OpenStreetMap Photon bus stop search near coordinates
    try:
        pdata = await _http_get_json(
            PHOTON_API_URL,
            params={
                "q": "bus stop",
                "lat": lat,
                "lon": lng,
                "bbox": SRI_LANKA_BBOX,
                "limit": 20,
            },
        )
        features = pdata.get("features") or []
        halts = []
        for idx, feat in enumerate(features):
            coords = feat.get("geometry", {}).get("coordinates") or []
            props = feat.get("properties") or {}
            if len(coords) < 2:
                continue
            flng, flat = float(coords[0]), float(coords[1])
            halts.append({
                "id": f"photon-{idx}",
                "name": props.get("name") or "Bus Halt",
                "name_si": "",
                "lat": round(flat, 6),
                "lng": round(flng, 6),
                "distance_m": round(haversine_km(lat, lng, flat, flng) * 1000),
                "source": "osm_photon",
            })
        if halts:
            halts.sort(key=lambda h: h["distance_m"])
            _HALTS_CACHE[cache_key] = halts
            return {"source": "osm_photon", "halts": halts}
    except Exception:
        pass

    # 3. Deterministic seeded stops fallback sorted by proximity
    from app.data.sri_lanka_routes import ROUTES_BY_NUMBER

    seeded_halts: list[dict[str, Any]] = []
    seen_names: set[str] = set()
    for r in ROUTES_BY_NUMBER.values():
        for s in r.stops:
            if s.name in seen_names:
                continue
            seen_names.add(s.name)
            seeded_halts.append({
                "id": f"seed-{s.name.lower().replace(' ', '-')}",
                "name": s.name,
                "name_si": s.name_si,
                "lat": s.lat,
                "lng": s.lng,
                "distance_m": round(haversine_km(lat, lng, s.lat, s.lng) * 1000),
                "source": "seeded_corridor",
            })
    seeded_halts.sort(key=lambda h: h["distance_m"])
    return {"source": "seeded_corridor", "halts": seeded_halts[:20]}


async def snap_walk_point_osrm(lat: float, lng: float) -> dict[str, Any]:
    """Snap any clicked map coordinate onto the nearest walkable road/footpath via OSRM /nearest."""
    settings = get_settings()
    candidates = [
        (f"{OSRM_FOOT_BASE}/nearest/v1/foot/{lng},{lat}", "osrm_foot_nearest"),
        (f"{settings.osrm_base_url}/nearest/v1/driving/{lng},{lat}", "osrm_driving_nearest"),
    ]
    for url, source_label in candidates:
        try:
            data = await _osrm_get_json(url, params={"number": 1})
            waypoints = data.get("waypoints") or []
            if waypoints and "location" in waypoints[0]:
                slng, slat = waypoints[0]["location"]
                road_name = (waypoints[0].get("name") or "").strip() or "Nearest Road Point"
                return {
                    "lat": round(float(slat), 6),
                    "lng": round(float(slng), 6),
                    "name": road_name,
                    "source": source_label,
                }
        except Exception:
            continue
    return {
        "lat": round(float(lat), 6),
        "lng": round(float(lng), 6),
        "name": "Selected Map Location",
        "source": "raw_fallback",
    }


async def compute_walking_route_osrm(
    from_lat: float,
    from_lng: float,
    to_lat: float,
    to_lng: float,
) -> dict[str, Any]:
    """Compute a live pedestrian walking route along real roads using routed-foot (with OSRM street fallback)."""
    settings = get_settings()
    candidates = [
        (f"{OSRM_FOOT_URL}/{from_lng},{from_lat};{to_lng},{to_lat}", "osrm_foot_live", False),
        (f"{settings.osrm_base_url}/route/v1/driving/{from_lng},{from_lat};{to_lng},{to_lat}", "osrm_street_walk_fallback", True),
    ]

    for url, source_label, rescale_to_walk in candidates:
        try:
            data = await _http_get_json(
                url,
                params={"overview": "full", "geometries": "geojson", "steps": "true"},
            )
            routes = data.get("routes") or []
            if routes:
                r0 = routes[0]
                dist_m = round(float(r0.get("distance", 0.0)))
                if rescale_to_walk:
                    dur_min = max(1, round(((dist_m / 1000.0) / WALKING_SPEED_KMH) * 60.0))
                else:
                    dur_min = max(1, round(float(r0.get("duration", 0.0)) / 60.0))

                raw_coords = r0.get("geometry", {}).get("coordinates", [])
                polyline = [[float(lat), float(lng)] for lng, lat in raw_coords]
                if not polyline:
                    polyline = [[from_lat, from_lng], [to_lat, to_lng]]

                steps: list[dict[str, Any]] = []
                for leg in r0.get("legs") or []:
                    for st in leg.get("steps") or []:
                        maneuver = st.get("maneuver") or {}
                        m_type = (maneuver.get("type") or "walk").replace("_", " ")
                        m_mod = maneuver.get("modifier") or ""
                        road = (st.get("name") or "").strip() or "footpath"
                        ref_code = (st.get("ref") or "").strip()
                        if m_type == "depart":
                            instruction = f"Head {m_mod or 'forward'} towards {road}".strip()
                        elif m_type == "arrive":
                            instruction = f"Arrive at destination on {road}"
                        else:
                            instruction = f"Turn {m_mod} onto {road}".replace("  ", " ").strip() if m_mod else f"Continue onto {road}"

                        loc = maneuver.get("location") or []
                        steps.append({
                            "type": m_type,
                            "modifier": m_mod,
                            "instruction": instruction,
                            "distance_m": round(float(st.get("distance", 0.0))),
                            "name": road,
                            "ref": ref_code,
                            "location": [float(loc[1]), float(loc[0])] if len(loc) >= 2 else None,
                        })

                return {
                    "osrm_source": source_label,
                    "distance_m": dist_m,
                    "duration_minutes": dur_min,
                    "polyline": polyline,
                    "steps": steps[:16],
                }
        except Exception:
            continue

    # Haversine pedestrian fallback only if both routing servers fail
    dist_km = haversine_km(from_lat, from_lng, to_lat, to_lng) * 1.18
    dist_m = max(10, round(dist_km * 1000))
    dur_min = max(1, round((dist_km / WALKING_SPEED_KMH) * 60.0))
    return {
        "osrm_source": "haversine_foot_fallback",
        "distance_m": dist_m,
        "duration_minutes": dur_min,
        "polyline": [[from_lat, from_lng], [to_lat, to_lng]],
        "steps": [
            {
                "type": "depart",
                "modifier": "straight",
                "instruction": f"Head towards destination ({dist_m} m)",
                "distance_m": dist_m,
                "name": "Local footpath",
                "location": [from_lat, from_lng],
            }
        ],
    }
