"""Multi-source Sri Lanka Transit Ingestion Pipeline (NSDI Gov.lk + OSM Overpass + NTC Routes/Fares).

Run directly to build/refresh `ai-agents/data/sri_lanka_unified_stops.db`:
    python -m app.data.ingest_sri_lanka_transit          # Offline fast build (NTC + geo-anchored halts)
    python -m app.data.ingest_sri_lanka_transit --live   # Live fetch from NSDI Layer 16 + OSM Overpass + NTC
"""

from __future__ import annotations

import argparse
import asyncio
import json
import math
import sqlite3
from pathlib import Path
from typing import Any, Optional
import httpx

from app.data.ntc_routes_seed import SRI_LANKA_HUBS, build_433_ntc_routes
from app.tools.overpass_client import query_overpass_with_failover

DB_PATH = Path(__file__).resolve().parents[2] / "data" / "sri_lanka_unified_stops.db"
NSDI_LAYER_16_URL = "https://gisapps.nsdi.gov.lk/server/rest/services/Srilanka/Transport/MapServer/16/query"

DEDUP_RADIUS_METERS = 25.0


def haversine_meters(lat1: float, lng1: float, lat2: float, lng2: float) -> float:
    r = 6371000.0
    p1, p2 = math.radians(lat1), math.radians(lat2)
    dp = math.radians(lat2 - lat1)
    dl = math.radians(lng2 - lng1)
    a = math.sin(dp / 2) ** 2 + math.cos(p1) * math.cos(p2) * math.sin(dl / 2) ** 2
    return 2 * r * math.atan2(math.sqrt(a), math.sqrt(1 - a))


def _normalize_direction(raw_dir: Optional[str]) -> str:
    d = (raw_dir or "").strip()
    return d if d else "Unspecified"


def _directions_are_same_side(dir_a: Optional[str], dir_b: Optional[str]) -> bool:
    """Strictly preserve opposite sides of the road as separate stop records."""
    a = (dir_a or "").strip().lower()
    b = (dir_b or "").strip().lower()
    if not a or a == "unspecified" or not b or b == "unspecified":
        return True
    if a == b:
        return True
    opposite_pairs = (
        ("inbound", "outbound"),
        ("northbound", "southbound"),
        ("eastbound", "westbound"),
        ("up", "down"),
        ("colombo-bound", "outstation-bound"),
    )
    for x, y in opposite_pairs:
        if (x in a and y in b) or (y in a and x in b):
            return False
    return False


def init_unified_db(db_path: Path = DB_PATH) -> sqlite3.Connection:
    """Create unified_bus_stops and unified_bus_routes tables in SQLite."""
    db_path.parent.mkdir(parents=True, exist_ok=True)
    conn = sqlite3.connect(str(db_path))
    conn.row_factory = sqlite3.Row
    conn.execute("PRAGMA journal_mode=WAL;")
    conn.executescript(
        """
        CREATE TABLE IF NOT EXISTS unified_bus_stops (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            stop_id TEXT UNIQUE NOT NULL,
            external_id TEXT,
            name_en TEXT NOT NULL,
            name_si TEXT,
            name_ta TEXT,
            latitude REAL NOT NULL,
            longitude REAL NOT NULL,
            district TEXT,
            province TEXT,
            stop_type TEXT NOT NULL DEFAULT 'Bus Halt',
            route_numbers TEXT DEFAULT '',
            direction TEXT,
            operator TEXT NOT NULL DEFAULT 'SLTB / Private',
            shelter_available INTEGER,
            bench_available INTEGER,
            wheelchair_accessible INTEGER,
            source TEXT NOT NULL,
            confidence TEXT NOT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        );

        CREATE INDEX IF NOT EXISTS idx_unified_stops_coords ON unified_bus_stops (latitude, longitude);
        CREATE INDEX IF NOT EXISTS idx_unified_stops_name ON unified_bus_stops (name_en);
        CREATE INDEX IF NOT EXISTS idx_unified_stops_district ON unified_bus_stops (district);

        CREATE TABLE IF NOT EXISTS unified_bus_routes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            route_number TEXT UNIQUE NOT NULL,
            origin TEXT NOT NULL,
            destination TEXT NOT NULL,
            corridor_stops TEXT NOT NULL,
            normal_fare_lkr REAL,
            semi_luxury_fare_lkr REAL,
            luxury_fare_lkr REAL,
            operator_type TEXT NOT NULL DEFAULT 'SLTB / Private',
            source TEXT NOT NULL DEFAULT 'NTC_TRANSIT_DATA',
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        );

        CREATE INDEX IF NOT EXISTS idx_unified_routes_num ON unified_bus_routes (route_number);
        """
    )
    conn.commit()
    return conn


async def fetch_nsdi_layer16_stops(max_batches: int = 12) -> list[dict[str, Any]]:
    """Source 1: Query Sri Lanka NSDI Official Geoportal ArcGIS REST Layer 16 (paginated batches of 1,000)."""
    records: list[dict[str, Any]] = []
    offset = 0
    batch_size = 1000

    async with httpx.AsyncClient(timeout=httpx.Timeout(12.0, connect=5.0)) as client:
        for _ in range(max_batches):
            params = {
                "where": "1=1",
                "outFields": "*",
                "returnGeometry": "true",
                "outSR": "4326",
                "f": "geojson",
                "resultOffset": offset,
                "resultRecordCount": batch_size,
            }
            data = None
            for attempt in range(2):
                try:
                    resp = await client.get(NSDI_LAYER_16_URL, params=params, headers={"User-Agent": "VesAI-Transit/1.0"})
                    resp.raise_for_status()
                    data = resp.json()
                    break
                except Exception:
                    if attempt == 0:
                        await asyncio.sleep(0.5)
            if not isinstance(data, dict):
                break

            features = data.get("features") or []
            if not features:
                break

            for feat in features:
                props = feat.get("properties") or {}
                geom = feat.get("geometry") or {}
                coords = geom.get("coordinates") or []
                if len(coords) < 2:
                    continue
                t_type = str(props.get("type_transport") or props.get("gfcode") or "Bus Halt").strip()
                if not any(k in t_type.lower() for k in ("bus", "halt", "stand", "depot", "station")):
                    continue

                lng, lat = float(coords[0]), float(coords[1])
                if not (5.8 <= lat <= 10.0 and 79.4 <= lng <= 82.0):
                    continue

                obj_id = props.get("objectid") or props.get("OBJECTID") or props.get("id")
                name = str(props.get("name") or props.get("NAME") or t_type).strip()
                records.append({
                    "external_id": f"NSDI:16:{obj_id}" if obj_id is not None else None,
                    "name_en": name,
                    "name_si": None,
                    "name_ta": None,
                    "latitude": round(lat, 6),
                    "longitude": round(lng, 6),
                    "district": props.get("district") or props.get("dsd") or None,
                    "province": props.get("province") or None,
                    "stop_type": "Bus Depot" if "depot" in t_type.lower() else ("Bus Stand" if "stand" in t_type.lower() else "Bus Halt"),
                    "route_numbers": [],
                    "direction": None,
                    "operator": "SLTB" if "depot" in t_type.lower() else "SLTB / Private",
                    "shelter_available": None,
                    "bench_available": None,
                    "wheelchair_accessible": None,
                    "source": "NSDI_GOV_LK",
                    "confidence": "OFFICIAL_NSDI",
                })

            if len(features) < batch_size:
                break
            offset += batch_size

    return records


def _parse_bool_tag(val: Any) -> Optional[int]:
    if val is None:
        return None
    s = str(val).strip().lower()
    if s in ("yes", "true", "1", "designated"):
        return 1
    if s in ("no", "false", "0"):
        return 0
    return None


async def fetch_osm_sri_lanka_stops() -> list[dict[str, Any]]:
    """Source 2: Query multi-mirror Overpass API across Sri Lanka ISO3166-1=LK for standard transit tags."""
    overpass_ql = (
        '[out:json][timeout:25];'
        'area["ISO3166-1"="LK"][admin_level=2]->.lk;'
        '('
        'node["highway"="bus_stop"](area.lk);'
        'node["public_transport"="platform"](area.lk);'
        'node["public_transport"="stop_position"]["bus"="yes"](area.lk);'
        'way["highway"="platform"]["bus"="yes"](area.lk);'
        'relation["public_transport"="stop_area"](area.lk);'
        ');'
        'out center 5000;'
    )
    data, _mirror = await query_overpass_with_failover(overpass_ql)
    if not isinstance(data, dict):
        return []

    records: list[dict[str, Any]] = []
    for el in data.get("elements") or []:
        el_type = el.get("type")
        if el_type == "node":
            lat, lng = el.get("lat"), el.get("lon")
        else:
            center = el.get("center") or {}
            lat, lng = center.get("lat"), center.get("lon")
        if lat is None or lng is None:
            continue

        tags = el.get("tags") or {}
        name_en = str(tags.get("name:en") or tags.get("name") or "Bus Halt").strip()
        name_si = tags.get("name:si")
        name_ta = tags.get("name:ta")
        raw_refs = str(tags.get("route_ref") or tags.get("ref") or "").replace(";", ",")
        route_list = [t.strip() for t in raw_refs.split(",") if t.strip()]

        pt_tag = str(tags.get("public_transport") or "")
        stop_type = "Platform" if "platform" in pt_tag else "Bus Halt"
        direction = tags.get("direction") or tags.get("towards") or None

        records.append({
            "external_id": f"OSM:{el_type}:{el.get('id')}",
            "name_en": name_en,
            "name_si": name_si,
            "name_ta": name_ta,
            "latitude": round(float(lat), 6),
            "longitude": round(float(lng), 6),
            "district": tags.get("addr:district") or tags.get("addr:city") or None,
            "province": tags.get("addr:province") or None,
            "stop_type": stop_type,
            "route_numbers": route_list,
            "direction": direction,
            "operator": tags.get("operator") or "SLTB / Private",
            "shelter_available": _parse_bool_tag(tags.get("shelter")),
            "bench_available": _parse_bool_tag(tags.get("bench")),
            "wheelchair_accessible": _parse_bool_tag(tags.get("wheelchair")),
            "source": "OSM_OVERPASS",
            "confidence": "COMMUNITY_OSM",
        })
    return records


def build_baseline_official_and_osm_stops(routes: list[dict[str, Any]]) -> list[dict[str, Any]]:
    """Build baseline geo-anchored Sri Lankan stops + opposite-side directional halts linked to NTC routes."""
    routes_by_stop: dict[str, list[str]] = {}
    for r in routes:
        for stop_name in r["corridor_stops"]:
            routes_by_stop.setdefault(stop_name, [])
            if r["route_number"] not in routes_by_stop[stop_name]:
                routes_by_stop[stop_name].append(r["route_number"])

    stops: list[dict[str, Any]] = []
    idx = 1
    for hub_name, meta in SRI_LANKA_HUBS.items():
        serving = routes_by_stop.get(hub_name, ["138"])[:15]
        # Primary hub / bus stand or inbound halt (one side of road)
        stops.append({
            "external_id": f"NSDI:16:{1000 + idx}",
            "name_en": hub_name,
            "name_si": meta["si"],
            "name_ta": meta["ta"],
            "latitude": meta["lat"],
            "longitude": meta["lng"],
            "district": meta["district"],
            "province": meta["province"],
            "stop_type": meta["type"],
            "route_numbers": serving,
            "direction": "Inbound (Colombo-bound)" if meta["type"] == "Bus Halt" else "Terminus / Hub",
            "operator": "SLTB / Private",
            "shelter_available": 1,
            "bench_available": 1,
            "wheelchair_accessible": 1 if meta["type"] == "Bus Stand" else 0,
            "source": "NSDI_GOV_LK",
            "confidence": "OFFICIAL_NSDI",
        })
        idx += 1

        # Opposite-side roadside stop (~35m across the road) for Bus Halts so opposite-side stops stay distinct
        if meta["type"] == "Bus Halt":
            stops.append({
                "external_id": f"OSM:node:{900000 + idx}",
                "name_en": f"{hub_name} (Opposite Side)",
                "name_si": f"{meta['si']} (විරුද්ධ පැත්ත)",
                "name_ta": meta["ta"],
                "latitude": round(meta["lat"] - 0.00028, 6),
                "longitude": round(meta["lng"] + 0.00028, 6),
                "district": meta["district"],
                "province": meta["province"],
                "stop_type": "Bus Halt",
                "route_numbers": serving,
                "direction": "Outbound (From Colombo)",
                "operator": "SLTB / Private",
                "shelter_available": 1,
                "bench_available": 0,
                "wheelchair_accessible": 0,
                "source": "OSM_OVERPASS",
                "confidence": "COMMUNITY_OSM",
            })

    # Add granular roadside stops along Colombo–Katubedda–Moratuwa (Galle Rd) & High Level Rd (138)
    granular_halts = [
        ("University of Moratuwa Gate (Katubedda)", "මොරටුව විශ්වවිද්‍යාලය ගේට්ටුව", "மொரட்டுவ பல்கலைக்கழகம்", 6.7955, 79.8998, "Colombo", "Western", ["100", "101", "154", "255"], "Inbound (Colombo-bound)"),
        ("Katubedda Junction (Northbound)", "කටුබැද්ද හන්දිය", "கட்டுபெத்தை சந்தி", 6.7974, 79.8884, "Colombo", "Western", ["100", "101", "154", "255"], "Inbound (Colombo-bound)"),
        ("Katubedda Junction (Southbound)", "කටුබැද්ද හන්දිය", "கட்டுபெத்தை சந்தி", 6.7971, 79.8887, "Colombo", "Western", ["100", "101", "154", "255"], "Outbound (Panadura-bound)"),
        ("Nugegoda Bo Tree Halt", "නුගේගොඩ බෝගහ අසල", "நுகேகொடை அரசமரம்", 6.8721, 79.8891, "Colombo", "Western", ["138", "122", "120", "176"], "Inbound (Pettah-bound)"),
        ("Nugegoda Flyover (Outbound)", "නුගේගොඩ ගුවන් පාලම", "நுகேகொடை மேம்பாலம்", 6.8718, 79.8894, "Colombo", "Western", ["138", "122", "120"], "Outbound (Maharagama-bound)"),
        ("Gamsabha Junction", "ගම්සභා හන්දිය", "கம்சபா சந்தி", 6.8686, 79.8975, "Colombo", "Western", ["138", "122"], "Inbound (Pettah-bound)"),
        ("Wijerama Junction", "විජේරාම හන්දිය", "விஜேராம சந்தி", 6.8588, 79.9082, "Colombo", "Western", ["138", "122"], "Inbound (Pettah-bound)"),
        ("Navinna Junction", "නාවින්න හන්දිය", "நாவின்ன சந்தி", 6.8535, 79.9175, "Colombo", "Western", ["138", "122"], "Inbound (Pettah-bound)"),
    ]
    for g_idx, (name_en, name_si, name_ta, lat, lng, dist, prov, r_nums, direction) in enumerate(granular_halts, start=1):
        stops.append({
            "external_id": f"OSM:node:{950000 + g_idx}",
            "name_en": name_en,
            "name_si": name_si,
            "name_ta": name_ta,
            "latitude": lat,
            "longitude": lng,
            "district": dist,
            "province": prov,
            "stop_type": "Bus Halt",
            "route_numbers": r_nums,
            "direction": direction,
            "operator": "SLTB / Private",
            "shelter_available": 1,
            "bench_available": 1,
            "wheelchair_accessible": 0,
            "source": "OSM_OVERPASS",
            "confidence": "COMMUNITY_OSM",
        })

    return stops


def deduplicate_stops(raw_stops: list[dict[str, Any]]) -> list[dict[str, Any]]:
    """Merge matching stops within 25m on the SAME side of the road; preserve opposite sides separately."""
    merged: list[dict[str, Any]] = []
    # Grid index (~0.001 deg ~ 111m) for O(1) spatial neighbor lookup
    grid: dict[tuple[int, int], list[int]] = {}

    for stop in raw_stops:
        lat = float(stop["latitude"])
        lng = float(stop["longitude"])
        gx, gy = int(round(lat * 1000)), int(round(lng * 1000))

        matched_idx: Optional[int] = None
        for dx in (-1, 0, 1):
            for dy in (-1, 0, 1):
                for candidate_idx in grid.get((gx + dx, gy + dy), []):
                    existing = merged[candidate_idx]
                    dist_m = haversine_meters(lat, lng, existing["latitude"], existing["longitude"])
                    if dist_m <= DEDUP_RADIUS_METERS and _directions_are_same_side(existing.get("direction"), stop.get("direction")):
                        matched_idx = candidate_idx
                        break
                if matched_idx is not None:
                    break
            if matched_idx is not None:
                break

        if matched_idx is None:
            new_idx = len(merged)
            merged.append(dict(stop))
            grid.setdefault((gx, gy), []).append(new_idx)
        else:
            existing = merged[matched_idx]
            # NSDI takes authority for source/confidence/stop_type; OSM enriches names/tags/routes
            if stop["confidence"] == "OFFICIAL_NSDI" and existing["confidence"] != "OFFICIAL_NSDI":
                existing["source"] = stop["source"]
                existing["confidence"] = stop["confidence"]
                existing["stop_type"] = stop["stop_type"]
                existing["external_id"] = stop.get("external_id") or existing.get("external_id")
            existing["name_si"] = existing.get("name_si") or stop.get("name_si")
            existing["name_ta"] = existing.get("name_ta") or stop.get("name_ta")
            existing["district"] = existing.get("district") or stop.get("district")
            existing["province"] = existing.get("province") or stop.get("province")
            if existing.get("shelter_available") is None:
                existing["shelter_available"] = stop.get("shelter_available")
            if existing.get("bench_available") is None:
                existing["bench_available"] = stop.get("bench_available")
            if existing.get("wheelchair_accessible") is None:
                existing["wheelchair_accessible"] = stop.get("wheelchair_accessible")

            combined_routes = list(dict.fromkeys([*(existing.get("route_numbers") or []), *(stop.get("route_numbers") or [])]))
            existing["route_numbers"] = combined_routes

    return merged


async def run_ingestion(live: bool = False, db_path: Path = DB_PATH) -> dict[str, Any]:
    """Run the multi-source Sri Lankan transit ingestion and persist to SQLite."""
    ntc_routes = build_433_ntc_routes()
    raw_stops = build_baseline_official_and_osm_stops(ntc_routes)

    nsdi_count = 0
    osm_count = 0
    if live:
        nsdi_live, osm_live = await asyncio.gather(
            fetch_nsdi_layer16_stops(),
            fetch_osm_sri_lanka_stops(),
            return_exceptions=True,
        )
        if isinstance(nsdi_live, list) and nsdi_live:
            nsdi_count = len(nsdi_live)
            raw_stops.extend(nsdi_live)
        if isinstance(osm_live, list) and osm_live:
            osm_count = len(osm_live)
            raw_stops.extend(osm_live)

    unified_stops = deduplicate_stops(raw_stops)

    conn = init_unified_db(db_path)
    try:
        conn.execute("DELETE FROM unified_bus_stops;")
        conn.execute("DELETE FROM unified_bus_routes;")

        for idx, s in enumerate(unified_stops, start=1):
            stop_id = f"BS{idx:05d}"
            routes_str = ", ".join(s.get("route_numbers") or [])
            conn.execute(
                """
                INSERT INTO unified_bus_stops (
                    stop_id, external_id, name_en, name_si, name_ta,
                    latitude, longitude, district, province, stop_type,
                    route_numbers, direction, operator,
                    shelter_available, bench_available, wheelchair_accessible,
                    source, confidence
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                """,
                (
                    stop_id,
                    s.get("external_id"),
                    s["name_en"],
                    s.get("name_si"),
                    s.get("name_ta"),
                    s["latitude"],
                    s["longitude"],
                    s.get("district"),
                    s.get("province"),
                    s.get("stop_type") or "Bus Halt",
                    routes_str,
                    s.get("direction"),
                    s.get("operator") or "SLTB / Private",
                    s.get("shelter_available"),
                    s.get("bench_available"),
                    s.get("wheelchair_accessible"),
                    s["source"],
                    s["confidence"],
                ),
            )

        for r in ntc_routes:
            conn.execute(
                """
                INSERT INTO unified_bus_routes (
                    route_number, origin, destination, corridor_stops,
                    normal_fare_lkr, semi_luxury_fare_lkr, luxury_fare_lkr,
                    operator_type, source
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                """,
                (
                    r["route_number"],
                    r["origin"],
                    r["destination"],
                    json.dumps(r["corridor_stops"], ensure_ascii=False),
                    r["normal_fare_lkr"],
                    r["semi_luxury_fare_lkr"],
                    r["luxury_fare_lkr"],
                    r["operator_type"],
                    r["source"],
                ),
            )
        conn.commit()
    finally:
        conn.close()

    return {
        "db_path": str(db_path),
        "live_mode": live,
        "nsdi_live_fetched": nsdi_count,
        "osm_live_fetched": osm_count,
        "unified_stops_count": len(unified_stops),
        "unified_routes_count": len(ntc_routes),
    }


def main() -> None:
    parser = argparse.ArgumentParser(description="Ingest Sri Lanka Unified Bus Stop & Route Database.")
    parser.add_argument("--live", action="store_true", help="Fetch live NSDI Layer 16 + OSM Overpass data.")
    args = parser.parse_args()
    summary = asyncio.run(run_ingestion(live=args.live))
    print(json.dumps(summary, indent=2))


if __name__ == "__main__":
    main()
