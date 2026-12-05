"""Tests for Ves AI - Flow Balance LK engines, math, optimization, predictions, and trust deduplication."""

import asyncio
from pathlib import Path
from unittest.mock import patch

import pytest
from httpx import ASGITransport, AsyncClient

from app.main import app


@pytest.fixture
def isolated_flow_db(tmp_path: Path):
    db_file = tmp_path / "test_flow_balance.db"
    with (
        patch("app.tools.flow_balance_db.DB_PATH", db_file),
        patch("app.tools.flow_balance_engine.DB_PATH", db_file),
    ):
        yield db_file


@pytest.mark.asyncio
async def test_left_behind_report_and_10m_deduplication(isolated_flow_db: Path) -> None:
    transport = ASGITransport(app=app)
    async with AsyncClient(transport=transport, base_url="http://test") as client:
        # 1. Canonical Sinhala voice report
        r1 = await asyncio.wait_for(
            client.post(
                "/api/v1/left-behind-report",
                json={
                    "text": "මහරගමට යන 138 බස් එකක් දැන් ගියා. ඒක පිරිලා. අපි 8 දෙනෙක් තාම මෙතන ඉන්නවා",
                    "reporter_source": "voice_si",
                },
            ),
            timeout=5.0,
        )
        assert r1.status_code == 200
        d1 = r1.json()
        assert d1["route"] == "138"
        assert d1["stop"] == "Pannipitiya"
        assert d1["direction"] == "Colombo"
        assert d1["event"] == "BUS_FULL"
        assert d1["left_behind_range"] == "4-10"
        assert d1["language"] == "si"
        assert d1["verification"] == "pending"

        # 2. Duplicate same-source tap inside 10-min window -> grouped_duplicates increments
        r2 = await asyncio.wait_for(
            client.post(
                "/api/v1/left-behind-report",
                json={
                    "route_hint": "138",
                    "stop_hint": "Pannipitiya",
                    "direction_hint": "Colombo",
                    "event_hint": "BUS_FULL",
                    "left_behind_range_hint": "4-10",
                    "reporter_source": "voice_si",
                },
            ),
            timeout=5.0,
        )
        assert r2.status_code == 200
        assert r2.json()["grouped_duplicates"] == 1

        # 3. Independent source corroboration upgrades verification -> verified
        r3 = await asyncio.wait_for(
            client.post(
                "/api/v1/left-behind-report",
                json={
                    "route_hint": "138",
                    "stop_hint": "Pannipitiya",
                    "direction_hint": "Colombo",
                    "event_hint": "BUS_SKIPPED",
                    "left_behind_range_hint": "10+",
                    "reporter_source": "commuter_tap",
                },
            ),
            timeout=5.0,
        )
        assert r3.status_code == 200
        d3 = r3.json()
        assert d3["event"] == "BUS_SKIPPED"
        assert d3["verification"] == "verified"

        trust = await asyncio.wait_for(client.get("/api/v1/trust-summary", params={"route": "138", "stop": "Pannipitiya"}), timeout=5.0)
        assert trust.status_code == 200
        tdata = trust.json()
        assert tdata["total_reports"] == 3
        assert tdata["independent_reports"] == 2
        assert tdata["grouped_duplicates"] == 1
        assert "Last-Seen Location + Confidence" in tdata["telemetry_honesty_note"]


@pytest.mark.asyncio
async def test_queue_debt_capacity_exchange_dispatch_and_predictions(isolated_flow_db: Path) -> None:
    transport = ASGITransport(app=app)
    async with AsyncClient(transport=transport, base_url="http://test") as client:
        # Queue Debt Q_{t+1} = max(0, Q_t + A_t - B_t)
        q1 = await asyncio.wait_for(
            client.post("/api/v1/queue-debt", json={"Q_t": 20, "A_t": 15, "B_t": 8}),
            timeout=5.0,
        )
        assert q1.status_code == 200
        assert q1.json()["Q_t_next"] == 27
        assert q1.json()["min_required_next_bus_capacity"] >= 27

        q2 = await asyncio.wait_for(
            client.post("/api/v1/queue-debt", json={"Q_t": 5, "A_t": 2, "B_t": 20}),
            timeout=5.0,
        )
        assert q2.status_code == 200
        assert q2.json()["Q_t_next"] == 0

        # Capacity Exchange + 6 overlay layers
        ex = await asyncio.wait_for(client.get("/api/v1/capacity-exchange"), timeout=5.0)
        assert ex.status_code == 200
        ex_data = ex.json()
        segs = {s["segment"]: s for s in ex_data["segments"]}
        assert "Pannipitiya → Maharagama" in segs
        assert segs["Maharagama → Nugegoda"]["status"] == "Balanced"
        assert set(ex_data["overlay_layers"].keys()) == {
            "passenger_queue_heatmap",
            "bus_occupancy",
            "left_behind_zones",
            "capacity_deficit_zones",
            "bus_bunching_zones",
            "predicted_demand_zones",
        }

        # Dispatch recommendations + SLTB & Private fleet context + human approval
        rec = await asyncio.wait_for(client.get("/api/v1/dispatch-recommendations"), timeout=5.0)
        assert rec.status_code == 200
        rec_data = rec.json()
        assert rec_data["human_in_the_loop"] is True
        assert rec_data["auto_dispatch_enabled"] is False
        assert rec_data["fleet_context"]["sltb_daily_fleet"] == 4442
        assert rec_data["fleet_context"]["private_daily_fleet"] == 15167
        assert len(rec_data["recommendations"]) >= 2

        # Simulation across all 6 KPIs
        sim = await asyncio.wait_for(
            client.post("/api/v1/dispatch-simulate", json={"route_number": "138", "reserve_buses": 1, "headway_hold_minutes": 5}),
            timeout=5.0,
        )
        assert sim.status_code == 200
        assert len(sim.json()["kpis"]) == 6

        # Crowd predictions with rain surge
        pred = await asyncio.wait_for(
            client.get("/api/v1/crowd-predictions", params={"route_number": "138", "weather": "rain"}),
            timeout=5.0,
        )
        assert pred.status_code == 200
        pdata = pred.json()
        assert len(pdata["hourly_curve"]) == 19
        assert pdata["weather_multiplier"] == 1.28
        assert any("Predicted High Crowding Risk" in a["title"] for a in pdata["proactive_alerts"])
