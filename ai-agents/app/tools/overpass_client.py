"""Multi-mirror OpenStreetMap Overpass API client with 12s timeout, failover, and file/memory caching."""

from __future__ import annotations

import asyncio
import hashlib
import json
import math
from pathlib import Path
from typing import Any
import httpx

OVERPASS_MIRRORS: tuple[str, ...] = (
    "https://overpass-api.de/api/interpreter",
    "https://overpass.kumi.systems/api/interpreter",
    "https://maps.mail.ru/osm/tools/overpass/api/interpreter",
)

OVERPASS_TIMEOUT_SECONDS = 12.0
CACHE_DIR = Path(__file__).resolve().parents[2] / ".cache" / "overpass"
_MEMORY_CACHE: dict[str, dict[str, Any]] = {}


def _haversine_m(lat1: float, lng1: float, lat2: float, lng2: float) -> int:
    r = 6371000.0
    p1, p2 = math.radians(lat1), math.radians(lat2)
    dp = math.radians(lat2 - lat1)
    dl = math.radians(lng2 - lng1)
    a = math.sin(dp / 2) ** 2 + math.cos(p1) * math.cos(p2) * math.sin(dl / 2) ** 2
    return round(2 * r * math.atan2(math.sqrt(a), math.sqrt(1 - a)))


def _cache_read(key: str) -> dict[str, Any] | None:
    if key in _MEMORY_CACHE:
        return _MEMORY_CACHE[key]
    path = CACHE_DIR / f"{key}.json"
    if path.exists():
        try:
            data = json.loads(path.read_text(encoding="utf-8"))
            _MEMORY_CACHE[key] = data
            return data
        except Exception:
            return None
    return None


def _cache_write(key: str, payload: dict[str, Any]) -> None:
    _MEMORY_CACHE[key] = payload
    try:
        CACHE_DIR.mkdir(parents=True, exist_ok=True)
        (CACHE_DIR / f"{key}.json").write_text(json.dumps(payload, ensure_ascii=False), encoding="utf-8")
    except Exception:
        pass


async def _post_overpass_mirror(mirror_url: str, overpass_ql: str) -> dict[str, Any]:
    """Send an Overpass QL query to a single mirror guarded by a 12-second timeout."""
    timeout = httpx.Timeout(OVERPASS_TIMEOUT_SECONDS, connect=4.0, read=10.0)

    async def _do_post() -> dict[str, Any]:
        async with httpx.AsyncClient(timeout=timeout) as client:
            resp = await client.post(
                mirror_url,
                data={"data": overpass_ql},
                headers={"User-Agent": "VesAI-SriLanka-Transit/1.0"},
            )
            resp.raise_for_status()
            return resp.json()

    return await asyncio.wait_for(_do_post(), timeout=OVERPASS_TIMEOUT_SECONDS)


async def query_overpass_with_failover(overpass_ql: str) -> tuple[dict[str, Any] | None, str]:
    """Try each Overpass mirror in order until one succeeds."""
    for mirror in OVERPASS_MIRRORS:
        try:
            data = await _post_overpass_mirror(mirror, overpass_ql)
            if isinstance(data, dict) and "elements" in data:
                return data, mirror
        except Exception:
            continue
    return None, "unavailable"


def _parse_overpass_transit(
    data: dict[str, Any],
    center_lat: float,
    center_lng: float,
    source_mirror: str,
) -> dict[str, Any]:
    """Extract bus stops and OSM bus route relations (with stop->route ref mapping)."""
    elements = data.get("elements") or []
    routes: list[dict[str, Any]] = []
    node_to_routes: dict[int, set[str]] = {}
    raw_stops: list[dict[str, Any]] = []

    # Pass 1: parse bus route relations and map member stop node IDs -> route refs
    for el in elements:
        if el.get("type") != "relation":
            continue
        tags = el.get("tags") or {}
        if tags.get("route") != "bus":
            continue
        ref = str(tags.get("ref") or tags.get("name") or f"OSM-{el.get('id')}").strip()
        name = tags.get("name") or f"Route {ref}"
        color = tags.get("colour") or tags.get("color") or "#0284C7"
        if not color.startswith("#") and len(color) in (3, 6):
            color = f"#{color}"

        polylines: list[list[list[float]]] = []
        stop_coords: list[dict[str, Any]] = []

        for member in el.get("members") or []:
            m_type = member.get("type")
            m_ref = member.get("ref")
            m_role = (member.get("role") or "").lower()

            if m_type == "node" and m_ref is not None:
                node_to_routes.setdefault(int(m_ref), set()).add(ref)
                if "lat" in member and "lon" in member and ("stop" in m_role or "platform" in m_role or m_role == ""):
                    stop_coords.append({
                        "lat": round(float(member["lat"]), 6),
                        "lng": round(float(member["lon"]), 6),
                    })
            elif m_type == "way" and member.get("geometry"):
                seg = [
                    [round(float(pt["lat"]), 6), round(float(pt["lon"]), 6)]
                    for pt in member["geometry"]
                    if "lat" in pt and "lon" in pt
                ]
                if len(seg) >= 2:
                    polylines.append(seg)

        routes.append({
            "id": f"osm-rel-{el.get('id')}",
            "route_number": ref,
            "name": name,
            "from": tags.get("from") or "",
            "to": tags.get("to") or "",
            "operator": tags.get("operator") or "",
            "color_hex": color if color.startswith("#") else "#0284C7",
            "polylines": polylines,
            "stop_count": len(stop_coords),
            "source": "osm_overpass",
        })

    # Pass 2: parse bus stop / platform nodes AND way["highway"="bus_stop"] elements
    seen_coords: set[tuple[float, float]] = set()
    for el in elements:
        el_type = el.get("type")
        if el_type == "node":
            elat = el.get("lat")
            elng = el.get("lon")
        elif el_type == "way":
            tags_way = el.get("tags") or {}
            if tags_way.get("highway") != "bus_stop" and tags_way.get("public_transport") != "platform":
                continue
            center = el.get("center") or {}
            elat = center.get("lat")
            elng = center.get("lon")
            if (elat is None or elng is None) and el.get("geometry"):
                geom = [g for g in el["geometry"] if "lat" in g and "lon" in g]
                if geom:
                    elat = sum(float(g["lat"]) for g in geom) / len(geom)
                    elng = sum(float(g["lon"]) for g in geom) / len(geom)
        else:
            continue

        if elat is None or elng is None:
            continue
        lat_f = round(float(elat), 6)
        lng_f = round(float(elng), 6)
        coord_key = (round(lat_f, 5), round(lng_f, 5))
        if coord_key in seen_coords:
            continue
        seen_coords.add(coord_key)

        tags = el.get("tags") or {}
        el_id = el.get("id")
        ref_set = set(node_to_routes.get(int(el_id), set())) if (el_type == "node" and el_id is not None) else set()

        # Also check route_ref tag on the stop itself (common in Sri Lanka OSM tagging)
        raw_route_ref = tags.get("route_ref") or tags.get("bus_routes") or ""
        for token in str(raw_route_ref).replace(";", ",").split(","):
            tok = token.strip()
            if tok:
                ref_set.add(tok)

        name = tags.get("name") or tags.get("name:en") or tags.get("name:si") or "Bus Halt"
        name_si = tags.get("name:si") or ""
        raw_stops.append({
            "id": f"osm-{el_type}-{el_id}",
            "name": name,
            "name_si": name_si,
            "lat": lat_f,
            "lng": lng_f,
            "distance_m": _haversine_m(center_lat, center_lng, lat_f, lng_f),
            "routes": sorted(ref_set),
            "source": "osm_overpass",
        })

    raw_stops.sort(key=lambda s: s["distance_m"])
    return {
        "source": "osm_overpass",
        "mirror": source_mirror,
        "halts": raw_stops,
        "routes": routes,
    }


async def fetch_nearby_transit(lat: float, lng: float, radius: int = 3000) -> dict[str, Any]:
    """Fetch ALL real Sri Lankan bus stops and OSM bus route relations around (lat, lng)."""
    clamped_radius = max(400, min(int(radius), 8000))
    cache_raw = f"nearby_v2:{round(lat, 2)}:{round(lng, 2)}:{clamped_radius}"
    cache_key = hashlib.sha1(cache_raw.encode("utf-8")).hexdigest()[:16]

    cached = _cache_read(cache_key)
    if cached is not None:
        # Recompute distances relative to caller's exact coordinates
        halts = [
            {**h, "distance_m": _haversine_m(lat, lng, float(h["lat"]), float(h["lng"]))}
            for h in cached.get("halts", [])
        ]
        halts.sort(key=lambda h: h["distance_m"])
        return {**cached, "halts": halts, "cached": True}

    overpass_ql = (
        f"[out:json][timeout:11];"
        f"("
        f'node["highway"="bus_stop"](around:{clamped_radius},{lat},{lng});'
        f'node["public_transport"="platform"](around:{clamped_radius},{lat},{lng});'
        f'way["highway"="bus_stop"](around:{clamped_radius},{lat},{lng});'
        f'relation["route"="bus"](around:{clamped_radius},{lat},{lng});'
        f");"
        f"out center geom;"
    )

    data, mirror = await query_overpass_with_failover(overpass_ql)
    if data is not None:
        parsed = _parse_overpass_transit(data, lat, lng, mirror)
        if parsed["halts"] or parsed["routes"]:
            _cache_write(cache_key, parsed)
            return {**parsed, "cached": False}

    # Resilient fallback: Photon bus stop search + seeded corridor stops
    from app.tools.osrm_client import fetch_osm_bus_halts

    fallback = await fetch_osm_bus_halts(lat=lat, lng=lng, radius_m=clamped_radius)
    return {
        "source": fallback.get("source", "seeded_corridor"),
        "mirror": mirror,
        "halts": fallback.get("halts", []),
        "routes": [],
        "cached": False,
    }


async def fetch_island_bus_network() -> dict[str, Any]:
    """Fetch and cache Sri Lanka-wide OSM bus route relations (fallback to seeded 9-province corridors)."""
    cache_key = "island_bus_network_lk_v1"
    cached = _cache_read(cache_key)
    if cached is not None:
        return {**cached, "cached": True}

    # Bounding box covering all of Sri Lanka (5.9,79.5 to 9.9,81.9)
    overpass_ql = (
        "[out:json][timeout:11];"
        "("
        'relation["route"="bus"]["ref"](5.9,79.5,9.9,81.9);'
        ");"
        "out geom 80;"
    )

    data, mirror = await query_overpass_with_failover(overpass_ql)
    if data is not None:
        parsed = _parse_overpass_transit(data, 7.65, 80.35, mirror)
        if parsed["routes"]:
            payload = {
                "source": "osm_overpass_island",
                "mirror": mirror,
                "route_count": len(parsed["routes"]),
                "routes": parsed["routes"],
            }
            _cache_write(cache_key, payload)
            return {**payload, "cached": False}

    # Deterministic fallback using seeded 9-province Sri Lankan corridors
    from app.data.sri_lanka_routes import ROUTES_BY_NUMBER

    seeded_routes = [
        {
            "id": f"seed-{r.route_number}",
            "route_number": r.route_number,
            "name": r.name,
            "from": r.origin,
            "to": r.destination,
            "operator": "SLTB / NTC",
            "color_hex": r.color_hex,
            "polylines": [[[s.lat, s.lng] for s in r.stops]],
            "stop_count": len(r.stops),
            "source": "seeded_corridor",
        }
        for r in ROUTES_BY_NUMBER.values()
    ]
    return {
        "source": "seeded_corridor",
        "mirror": mirror,
        "route_count": len(seeded_routes),
        "routes": seeded_routes,
        "cached": False,
    }
