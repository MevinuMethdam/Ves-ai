"""Tests for FastAPI endpoints, island-wide routes, base64 multimodal scans, and Photon/OSRM mocks."""

import asyncio
import base64
from unittest.mock import AsyncMock, patch

import pytest
from httpx import ASGITransport, AsyncClient

from app.main import app, orchestrator


@pytest.fixture(autouse=True)
def mock_external_osrm_and_photon():
    """Mock external OSRM and Photon HTTP requests with fast deterministic responses."""

    async def _mock_http_get(url: str, params: dict) -> dict:
        if "photon.komoot.io" in url:
            return {
                "features": [
                    {
                        "geometry": {"coordinates": [80.5877, 7.2654]},
                        "properties": {"name": "Peradeniya", "city": "Kandy"},
                    }
                ]
            }
        if "/nearest/" in url:
            coords_part = url.split("/driving/")[1].split("?")[0]
            lng_s, lat_s = coords_part.split(",")
            return {
                "code": "Ok",
                "waypoints": [{"location": [float(lng_s), float(lat_s)]}],
            }
        if "/route/" in url:
            coords_part = url.split("/driving/")[1].split("?")[0]
            points = coords_part.split(";")
            legs = [{"distance": 3200.0, "duration": 280.0} for _ in range(max(0, len(points) - 1))]
            raw_geom = [[float(p.split(",")[0]), float(p.split(",")[1])] for p in points]
            return {
                "code": "Ok",
                "routes": [
                    {
                        "distance": sum(l["distance"] for l in legs),
                        "duration": sum(l["duration"] for l in legs),
                        "legs": legs,
                        "geometry": {"type": "LineString", "coordinates": raw_geom},
                    }
                ],
            }
        raise asyncio.TimeoutError("Unexpected external URL")

    with patch("app.tools.osrm_client._http_get_json", new=AsyncMock(side_effect=_mock_http_get)):
        yield


def test_adk_agents_initialized() -> None:
    assert orchestrator.extractor_agent.name == "multimodal_extractor_agent"
    assert orchestrator.predictor_agent.name == "osrm_predictor_agent"
    assert orchestrator.advisor_agent.name == "commute_advisor_agent"
    assert len(orchestrator.report_pipeline.sub_agents) == 2


@pytest.mark.asyncio
async def test_health_and_island_wide_routes() -> None:
    transport = ASGITransport(app=app)
    async with AsyncClient(transport=transport, base_url="http://test") as client:
        resp = await asyncio.wait_for(client.get("/health"), timeout=5.0)
        assert resp.status_code == 200
        data = resp.json()
        assert data["status"] == "healthy"
        assert set(data["seeded_routes"]) == {"138", "122", "01", "02", "15", "87", "48", "99"}

        routes_resp = await asyncio.wait_for(client.get("/api/v1/routes"), timeout=5.0)
        assert routes_resp.status_code == 200
        assert len(routes_resp.json()["routes"]) == 8


@pytest.mark.asyncio
async def test_report_bus_singlish_and_base64_image() -> None:
    dummy_b64 = "data:image/jpeg;base64," + base64.b64encode(b"\xff\xd8\xff\xe0dummyjpeg").decode()
    transport = ASGITransport(app=app)
    async with AsyncClient(transport=transport, base_url="http://test") as client:
        resp = await asyncio.wait_for(
            client.post(
                "/api/v1/report-bus",
                json={
                    "text": "01 Kandy bus ekak Mawanella pass kara Kandy paththata, godak senaga",
                    "image_base64": dummy_b64,
                },
            ),
            timeout=5.0,
        )
    assert resp.status_code == 200
    data = resp.json()
    assert data["ai_engine"] in ("Gemini 2.5 Flash Live", "Local Fallback")
    assert data["extraction"]["route_number"] == "01"
    assert data["extraction"]["nearest_landmark"] == "Mawanella"
    assert data["extraction"]["detected_destination"] == "Kandy"
    assert data["extraction"]["crowd_level"] == "high"
    assert data["prediction"]["snapped_landmark"] == "Mawanella"


@pytest.mark.asyncio
async def test_report_bus_multipart_image_and_sinhala() -> None:
    transport = ASGITransport(app=app)
    async with AsyncClient(transport=transport, base_url="http://test") as client:
        resp = await asyncio.wait_for(
            client.post(
                "/api/v1/report-bus",
                data={"text": "122 රත්නපුර පැත්තට මීපේ අසල සෙනඟ නෑ", "route_hint": "122"},
                files={"image": ("ves_shielded_board.jpg", b"\xff\xd8\xff\xe0dummyjpeg", "image/jpeg")},
            ),
            timeout=5.0,
        )
    assert resp.status_code == 200
    data = resp.json()
    assert data["extraction"]["route_number"] == "122"
    assert data["extraction"]["nearest_landmark"] == "Meepe"
    assert data["extraction"]["crowd_level"] == "low"


@pytest.mark.asyncio
async def test_commute_advice_bilingual() -> None:
    payload = {
        "route_number": "138",
        "origin_stop": "Nugegoda",
        "destination_stop": "Pettah",
        "active_buses": [
            {
                "bus_id": "WP-ND-4512",
                "route_number": "138",
                "direction": "Toward Pettah",
                "nearest_landmark": "Maharagama",
                "predicted_lat": 6.8473,
                "predicted_lng": 79.9265,
                "crowd_level": "overcrowded",
                "confidence": 0.9,
                "minutes_since_report": 1,
            },
            {
                "bus_id": "WP-NC-8810",
                "route_number": "138",
                "direction": "Toward Pettah",
                "nearest_landmark": "Pannipitiya",
                "predicted_lat": 6.8467,
                "predicted_lng": 79.9491,
                "crowd_level": "low",
                "confidence": 0.88,
                "minutes_since_report": 2,
            },
        ],
    }
    transport = ASGITransport(app=app)
    async with AsyncClient(transport=transport, base_url="http://test") as client:
        resp = await asyncio.wait_for(client.post("/api/v1/commute-advice", json=payload), timeout=5.0)
    assert resp.status_code == 200
    data = resp.json()
    assert data["recommended_bus"]["bus_id"] == "WP-NC-8810"
    assert "Nugegoda" in data["advice_en"]
    assert "නුගේගොඩ" in data["advice_si"]
