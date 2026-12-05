"""SQLite persistence layer for Unserved Passenger Demand (Queue Debt & Left-Behind Intelligence)."""

from __future__ import annotations

import math
import sqlite3
from datetime import datetime, timezone
from pathlib import Path
from typing import Any, Optional

DB_PATH = Path(__file__).resolve().parents[2] / "data" / "flow_balance.db"

_SCHEMA_SQL = """
CREATE TABLE IF NOT EXISTS unserved_passenger_demands (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    route TEXT NOT NULL,
    stop TEXT NOT NULL,
    direction TEXT NOT NULL,
    event TEXT NOT NULL,
    left_behind_range TEXT NOT NULL,
    estimated_count INTEGER NOT NULL,
    language TEXT NOT NULL,
    verification TEXT NOT NULL DEFAULT 'pending',
    dedup_group_key TEXT NOT NULL,
    reporter_source TEXT NOT NULL DEFAULT 'commuter_tap',
    raw_input TEXT DEFAULT '',
    confidence REAL NOT NULL DEFAULT 0.78,
    created_at TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_unserved_route_stop ON unserved_passenger_demands(route, stop);
CREATE INDEX IF NOT EXISTS idx_unserved_dedup ON unserved_passenger_demands(dedup_group_key);
"""


def _connect(db_path: Optional[Path] = None) -> sqlite3.Connection:
    resolved = db_path or DB_PATH
    resolved.parent.mkdir(parents=True, exist_ok=True)
    conn = sqlite3.connect(str(resolved))
    conn.row_factory = sqlite3.Row
    conn.executescript(_SCHEMA_SQL)
    return conn


def build_dedup_group_key(route: str, stop: str, dt: Optional[datetime] = None) -> str:
    """Group duplicate sightings on the same route, stop, and 10-minute reporting window."""
    ts = dt or datetime.now(timezone.utc)
    bucket_10m = int(math.floor(ts.timestamp() / 600))
    norm_stop = stop.strip().lower().replace(" ", "_")
    return f"{route.strip()}|{norm_stop}|{bucket_10m}"


def insert_left_behind_event(
    *,
    route: str,
    stop: str,
    direction: str,
    event: str,
    left_behind_range: str,
    estimated_count: int,
    language: str,
    reporter_source: str = "commuter_tap",
    raw_input: str = "",
    confidence: float = 0.78,
    db_path: Optional[Path] = None,
) -> dict[str, Any]:
    """Insert an unserved passenger demand record and auto-upgrade verification on corroboration."""
    now = datetime.now(timezone.utc)
    dedup_key = build_dedup_group_key(route, stop, now)

    with _connect(db_path) as conn:
        existing_rows = conn.execute(
            "SELECT id, reporter_source, verification FROM unserved_passenger_demands WHERE dedup_group_key = ?",
            (dedup_key,),
        ).fetchall()

        distinct_sources = {r["reporter_source"] for r in existing_rows}
        distinct_sources.add(reporter_source)

        is_verified = (
            reporter_source == "operator_crew"
            or len(existing_rows) >= 1 and len(distinct_sources) >= 2
            or len(existing_rows) >= 2
        )
        verification = "verified" if is_verified else "pending"

        cur = conn.execute(
            """
            INSERT INTO unserved_passenger_demands (
                route, stop, direction, event, left_behind_range,
                estimated_count, language, verification, dedup_group_key,
                reporter_source, raw_input, confidence, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            """,
            (
                route,
                stop,
                direction,
                event,
                left_behind_range,
                estimated_count,
                language,
                verification,
                dedup_key,
                reporter_source,
                raw_input,
                round(float(confidence), 2),
                now.isoformat(),
            ),
        )
        row_id = int(cur.lastrowid or 0)

        if is_verified and existing_rows:
            conn.execute(
                "UPDATE unserved_passenger_demands SET verification = 'verified' WHERE dedup_group_key = ?",
                (dedup_key,),
            )

        group_count = len(existing_rows) + 1
        grouped_duplicates = max(0, group_count - len(distinct_sources))
        conn.commit()

    return {
        "id": row_id,
        "route": route,
        "stop": stop,
        "direction": direction,
        "event": event,
        "left_behind_range": left_behind_range,
        "estimated_count": estimated_count,
        "language": language,
        "verification": verification,
        "dedup_group_key": dedup_key,
        "group_report_count": group_count,
        "independent_reports": len(distinct_sources),
        "grouped_duplicates": grouped_duplicates,
        "created_at": now.isoformat(),
    }


def list_left_behind_events(
    route: Optional[str] = None,
    stop: Optional[str] = None,
    limit: int = 50,
    db_path: Optional[Path] = None,
) -> list[dict[str, Any]]:
    """Return recent unserved passenger demand rows filtered optionally by route/stop."""
    with _connect(db_path) as conn:
        clauses: list[str] = []
        params: list[Any] = []
        if route:
            clauses.append("route = ?")
            params.append(route.strip())
        if stop:
            clauses.append("LOWER(stop) = LOWER(?)")
            params.append(stop.strip())
        where_sql = f"WHERE {' AND '.join(clauses)}" if clauses else ""
        sql = f"SELECT * FROM unserved_passenger_demands {where_sql} ORDER BY id DESC LIMIT ?"
        params.append(limit)
        rows = conn.execute(sql, tuple(params)).fetchall()
        return [dict(r) for r in rows]


def summarize_unserved_by_stop(db_path: Optional[Path] = None) -> dict[tuple[str, str], dict[str, Any]]:
    """Aggregate deduplicated left-behind backlog per (route, stop) without inflating duplicates."""
    rows = list_left_behind_events(limit=250, db_path=db_path)
    grouped: dict[str, list[dict[str, Any]]] = {}
    for row in rows:
        grouped.setdefault(row["dedup_group_key"], []).append(row)

    stop_totals: dict[tuple[str, str], dict[str, Any]] = {}
    for key, items in grouped.items():
        latest = items[0]
        # Use max(estimated_count) inside the 10-min duplicate group so 100 passengers
        # reporting the exact same missed bus doesn't multiply demand by 100x.
        group_est = max(int(i["estimated_count"]) for i in items)
        pair = (latest["route"], latest["stop"])
        bucket = stop_totals.setdefault(
            pair,
            {
                "route": latest["route"],
                "stop": latest["stop"],
                "estimated_left_behind": 0,
                "raw_reports": 0,
                "independent_windows": 0,
                "grouped_duplicates": 0,
                "verified_reports": 0,
                "latest_created_at": latest["created_at"],
            },
        )
        distinct_sources = {i["reporter_source"] for i in items}
        bucket["estimated_left_behind"] += group_est
        bucket["raw_reports"] += len(items)
        bucket["independent_windows"] += max(1, len(distinct_sources))
        bucket["grouped_duplicates"] += max(0, len(items) - len(distinct_sources))
        bucket["verified_reports"] += sum(1 for i in items if i["verification"] == "verified")

    return stop_totals
