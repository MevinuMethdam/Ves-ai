"""Sub-15ms SQLite query layer over the Sri Lanka Unified Bus Stop & Route Database."""

from __future__ import annotations

import json
import math
import sqlite3
from pathlib import Path
from typing import Any, Optional

from app.data.ingest_sri_lanka_transit import DB_PATH, haversine_meters

DEFAULT_DB_PATH = DB_PATH


def _ensure_db_exists(db_path: Path = DEFAULT_DB_PATH) -> Path:
    if not db_path.exists():
        import asyncio
        from app.data.ingest_sri_lanka_transit import run_ingestion

        try:
            asyncio.get_running_loop()
            # Build synchronously inside existing event loop via helper
            from app.data.ingest_sri_lanka_transit import (
                build_baseline_official_and_osm_stops,
                deduplicate_stops,
                init_unified_db,
            )
            from app.data.ntc_routes_seed import build_433_ntc_routes

            routes = build_433_ntc_routes()
            stops = deduplicate_stops(build_baseline_official_and_osm_stops(routes))
            conn = init_unified_db(db_path)
            for idx, s in enumerate(stops, start=1):
                conn.execute(
                    """
                    INSERT OR IGNORE INTO unified_bus_stops (
                        stop_id, external_id, name_en, name_si, name_ta,
                        latitude, longitude, district, province, stop_type,
                        route_numbers, direction, operator,
                        shelter_available, bench_available, wheelchair_accessible,
                        source, confidence
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    """,
                    (
                        f"BS{idx:05d}", s.get("external_id"), s["name_en"], s.get("name_si"), s.get("name_ta"),
                        s["latitude"], s["longitude"], s.get("district"), s.get("province"), s.get("stop_type") or "Bus Halt",
                        ", ".join(s.get("route_numbers") or []), s.get("direction"), s.get("operator") or "SLTB / Private",
                        s.get("shelter_available"), s.get("bench_available"), s.get("wheelchair_accessible"),
                        s["source"], s["confidence"],
                    ),
                )
            for r in routes:
                conn.execute(
                    """
                    INSERT OR IGNORE INTO unified_bus_routes (
                        route_number, origin, destination, corridor_stops,
                        normal_fare_lkr, semi_luxury_fare_lkr, luxury_fare_lkr,
                        operator_type, source
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    """,
                    (
                        r["route_number"], r["origin"], r["destination"],
                        json.dumps(r["corridor_stops"], ensure_ascii=False),
                        r["normal_fare_lkr"], r["semi_luxury_fare_lkr"], r["luxury_fare_lkr"],
                        r["operator_type"], r["source"],
                    ),
                )
            conn.commit()
            conn.close()
        except RuntimeError:
            asyncio.run(run_ingestion(live=False, db_path=db_path))
    return db_path


def _connect(db_path: Path = DEFAULT_DB_PATH) -> sqlite3.Connection:
    path = _ensure_db_exists(db_path)
    conn = sqlite3.connect(str(path), check_same_thread=False)
    conn.row_factory = sqlite3.Row
    return conn


def _parse_routes_list(raw: Optional[str]) -> list[str]:
    if not raw:
        return []
    return [tok.strip() for tok in str(raw).split(",") if tok.strip()]


def _row_to_stop_dict(row: sqlite3.Row, distance_m: Optional[int] = None, fare_lkr: Optional[float] = None) -> dict[str, Any]:
    routes = _parse_routes_list(row["route_numbers"])
    payload = {
        "id": row["stop_id"],
        "stop_id": row["stop_id"],
        "external_id": row["external_id"],
        "name": row["name_en"],
        "name_en": row["name_en"],
        "name_si": row["name_si"] or "",
        "name_ta": row["name_ta"] or "",
        "lat": float(row["latitude"]),
        "lng": float(row["longitude"]),
        "latitude": float(row["latitude"]),
        "longitude": float(row["longitude"]),
        "district": row["district"] or "",
        "province": row["province"] or "",
        "stop_type": row["stop_type"] or "Bus Halt",
        "routes": routes,
        "route_numbers": ", ".join(routes),
        "direction": row["direction"] or "",
        "operator": row["operator"] or "SLTB / Private",
        "shelter_available": None if row["shelter_available"] is None else bool(row["shelter_available"]),
        "bench_available": None if row["bench_available"] is None else bool(row["bench_available"]),
        "wheelchair_accessible": None if row["wheelchair_accessible"] is None else bool(row["wheelchair_accessible"]),
        "normal_fare_lkr": fare_lkr,
        "source": row["source"],
        "confidence": row["confidence"],
    }
    if distance_m is not None:
        payload["distance_m"] = distance_m
    return payload


def query_nearby_unified_stops(
    lat: float,
    lng: float,
    radius_m: int = 2500,
    limit: int = 50,
    db_path: Path = DEFAULT_DB_PATH,
) -> list[dict[str, Any]]:
    """Query unified_bus_stops within radius_m in <15ms using SQL bounding-box + Haversine sort."""
    deg_lat = (radius_m / 111320.0) * 1.15
    cos_lat = max(0.2, math.cos(math.radians(lat)))
    deg_lng = (radius_m / (111320.0 * cos_lat)) * 1.15

    conn = _connect(db_path)
    try:
        rows = conn.execute(
            """
            SELECT * FROM unified_bus_stops
            WHERE latitude BETWEEN ? AND ?
              AND longitude BETWEEN ? AND ?
            """,
            (lat - deg_lat, lat + deg_lat, lng - deg_lng, lng + deg_lng),
        ).fetchall()

        # Preload fare lookup for primary route numbers referenced by nearby stops
        route_nums: set[str] = set()
        for r in rows:
            for rn in _parse_routes_list(r["route_numbers"])[:3]:
                route_nums.add(rn)

        fare_by_route: dict[str, float] = {}
        if route_nums:
            placeholders = ",".join("?" for _ in route_nums)
            fare_rows = conn.execute(
                f"SELECT route_number, normal_fare_lkr FROM unified_bus_routes WHERE route_number IN ({placeholders})",
                tuple(route_nums),
            ).fetchall()
            for fr in fare_rows:
                if fr["normal_fare_lkr"] is not None:
                    fare_by_route[fr["route_number"]] = float(fr["normal_fare_lkr"])

        results: list[dict[str, Any]] = []
        for r in rows:
            dist = round(haversine_meters(lat, lng, float(r["latitude"]), float(r["longitude"])))
            if dist <= radius_m:
                r_list = _parse_routes_list(r["route_numbers"])
                rep_fare = next((fare_by_route[rn] for rn in r_list if rn in fare_by_route), None)
                results.append(_row_to_stop_dict(r, distance_m=dist, fare_lkr=rep_fare))

        results.sort(key=lambda item: item["distance_m"])
        return results[:limit]
    finally:
        conn.close()


def find_unified_stop_by_name(
    query: str,
    route_number: Optional[str] = None,
    db_path: Path = DEFAULT_DB_PATH,
) -> Optional[dict[str, Any]]:
    """Match an English, Sinhala, or Tamil stop name against unified_bus_stops."""
    q = (query or "").strip()
    if not q:
        return None
    like_q = f"%{q}%"

    conn = _connect(db_path)
    try:
        rows = conn.execute(
            """
            SELECT * FROM unified_bus_stops
            WHERE LOWER(name_en) LIKE LOWER(?)
               OR name_si LIKE ?
               OR name_ta LIKE ?
            ORDER BY
                CASE
                    WHEN LOWER(name_en) = LOWER(?) OR name_si = ? OR name_ta = ? THEN 0
                    WHEN LOWER(name_en) LIKE LOWER(?) THEN 1
                    ELSE 2
                END,
                CASE WHEN confidence = 'OFFICIAL_NSDI' THEN 0 ELSE 1 END
            LIMIT 15
            """,
            (like_q, like_q, like_q, q, q, q, f"{q}%"),
        ).fetchall()
        if not rows:
            return None

        chosen = rows[0]
        if route_number:
            for r in rows:
                if route_number in _parse_routes_list(r["route_numbers"]):
                    chosen = r
                    break

        r_list = _parse_routes_list(chosen["route_numbers"])
        fare = None
        if r_list:
            target_r = route_number if route_number in r_list else r_list[0]
            fr = conn.execute(
                "SELECT normal_fare_lkr FROM unified_bus_routes WHERE route_number = ?",
                (target_r,),
            ).fetchone()
            if fr and fr["normal_fare_lkr"] is not None:
                fare = float(fr["normal_fare_lkr"])

        return _row_to_stop_dict(chosen, fare_lkr=fare)
    finally:
        conn.close()


def get_unified_route(route_number: str, db_path: Path = DEFAULT_DB_PATH) -> Optional[dict[str, Any]]:
    """Fetch a route record with corridor stops and LKR fares from unified_bus_routes."""
    conn = _connect(db_path)
    try:
        row = conn.execute(
            "SELECT * FROM unified_bus_routes WHERE route_number = ?",
            ((route_number or "").strip(),),
        ).fetchone()
        if not row:
            return None
        return {
            "route_number": row["route_number"],
            "origin": row["origin"],
            "destination": row["destination"],
            "corridor_stops": json.loads(row["corridor_stops"] or "[]"),
            "normal_fare_lkr": row["normal_fare_lkr"],
            "semi_luxury_fare_lkr": row["semi_luxury_fare_lkr"],
            "luxury_fare_lkr": row["luxury_fare_lkr"],
            "operator_type": row["operator_type"],
            "source": row["source"],
        }
    finally:
        conn.close()


def list_unified_routes(limit: int = 500, db_path: Path = DEFAULT_DB_PATH) -> list[dict[str, Any]]:
    """Return unified routes ordered by core corridors first."""
    conn = _connect(db_path)
    try:
        rows = conn.execute(
            """
            SELECT * FROM unified_bus_routes
            ORDER BY
                CASE WHEN route_number IN ('138','122','01','02','15','87','48','99','100','101','120','154','255') THEN 0 ELSE 1 END,
                id ASC
            LIMIT ?
            """,
            (limit,),
        ).fetchall()
        return [
            {
                "route_number": r["route_number"],
                "name": f"{r['origin']} - {r['destination']}",
                "origin": r["origin"],
                "destination": r["destination"],
                "corridor_stops": json.loads(r["corridor_stops"] or "[]"),
                "normal_fare_lkr": r["normal_fare_lkr"],
                "semi_luxury_fare_lkr": r["semi_luxury_fare_lkr"],
                "luxury_fare_lkr": r["luxury_fare_lkr"],
                "operator_type": r["operator_type"],
                "source": r["source"],
            }
            for r in rows
        ]
    finally:
        conn.close()


def find_routes_between_stops(
    origin_query: str,
    dest_query: str,
    db_path: Path = DEFAULT_DB_PATH,
) -> list[dict[str, Any]]:
    """Find NTC/unified routes connecting an origin stop/city and destination stop/city."""
    o_low = (origin_query or "").strip().lower()
    d_low = (dest_query or "").strip().lower()
    if not o_low or not d_low:
        return []

    conn = _connect(db_path)
    try:
        rows = conn.execute("SELECT * FROM unified_bus_routes").fetchall()
        matches: list[dict[str, Any]] = []
        for r in rows:
            stops = [s.lower() for s in json.loads(r["corridor_stops"] or "[]")]
            orig = r["origin"].lower()
            dest = r["destination"].lower()
            has_o = o_low in orig or any(o_low in s for s in stops)
            has_d = d_low in dest or any(d_low in s for s in stops)
            if has_o and has_d:
                matches.append({
                    "route_number": r["route_number"],
                    "origin": r["origin"],
                    "destination": r["destination"],
                    "corridor_stops": json.loads(r["corridor_stops"] or "[]"),
                    "normal_fare_lkr": r["normal_fare_lkr"],
                    "semi_luxury_fare_lkr": r["semi_luxury_fare_lkr"],
                    "luxury_fare_lkr": r["luxury_fare_lkr"],
                    "operator_type": r["operator_type"],
                    "source": r["source"],
                })
        return matches[:15]
    finally:
        conn.close()
