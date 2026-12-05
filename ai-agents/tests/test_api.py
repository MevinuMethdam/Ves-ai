"""Tests for FastAPI endpoints, island-wide routes, base64 multimodal scans, and Photon/OSRM mocks."""

import asyncio
import base64
from unittest.mock import AsyncMock, patch

import pytest
from httpx import ASGITransport, AsyncClient

from app.main import app, orchestrator


@pytest.fixture(autouse=True)
def mock_external_osrm_and_photon():
    """Mock external OSRM, Photon, and Overpass HTTP requests with fast deterministic responses."""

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
        if "/nearest/v1/foot/" in url or "/nearest/v1/driving/" in url or "/nearest/" in url:
            coords_part = url.split("/v1/")[1].split("/")[1].split("?")[0]
            lng_s, lat_s = coords_part.split(",")
            return {
                "code": "Ok",
                "waypoints": [{"location": [float(lng_s), float(lat_s)], "name": "Katubedda-Kospelena Rd"}],
            }
        if "/routed-foot/" in url or "/route/v1/foot/" in url:
            return {
                "code": "Ok",
                "routes": [
                    {
                        "distance": 320.0,
                        "duration": 240.0,
                        "legs": [
                            {
                                "steps": [
                                    {
                                        "distance": 320.0,
                                        "name": "High Level Road",
                                        "maneuver": {"type": "turn", "modifier": "left"},
                                    }
                                ]
                            }
                        ],
                        "geometry": {
                            "type": "LineString",
                            "coordinates": [[79.8895, 6.8705], [79.8886, 6.8726]],
                        },
                    }
                ],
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

    async def _mock_http_post(url: str, data: dict) -> dict:
        if "overpass" in url:
            return {
                "elements": [
                    {
                        "type": "node",
                        "id": 1001,
                        "lat": 6.8726,
                        "lon": 79.8886,
                        "tags": {
                            "highway": "bus_stop",
                            "name": "Nugegoda Bo Tree Halt",
                            "name:si": "නුගේගොඩ",
                            "route_ref": "138;122",
                        },
                    },
                    {
                        "type": "way",
                        "id": 2002,
                        "center": {"lat": 6.7958, "lon": 79.8881},
                        "tags": {"highway": "bus_stop", "name": "Katubedda Campus Halt", "route_ref": "100;154"},
                    },
                    {
                        "type": "relation",
                        "id": 9001,
                        "tags": {"route": "bus", "ref": "101", "name": "Route 101 Moratuwa - Pettah"},
                        "members": [
                            {"type": "node", "ref": 1001, "role": "platform"},
                            {
                                "type": "way",
                                "ref": 5001,
                                "geometry": [
                                    {"lat": 6.8700, "lon": 79.8880},
                                    {"lat": 6.8726, "lon": 79.8886},
                                ],
                            },
                        ],
                    },
                ]
            }
        raise asyncio.TimeoutError("Unexpected POST URL")

    with (
        patch("app.tools.osrm_client._http_get_json", new=AsyncMock(side_effect=_mock_http_get)),
        patch("app.tools.osrm_client._http_post_text", new=AsyncMock(side_effect=_mock_http_post)),
        patch("app.tools.overpass_client._post_overpass_mirror", new=AsyncMock(side_effect=_mock_http_post)),
        patch("app.tools.overpass_client._cache_read", return_value=None),
    ):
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
        routes_list = routes_resp.json()["routes"]
        assert len(routes_list) >= 433
        route_nums = {r["route_number"] for r in routes_list}
        assert {"138", "122", "01", "02", "15", "87", "48", "99"}.issubset(route_nums)
        r138 = next(r for r in routes_list if r["route_number"] == "138")
        assert r138["normal_fare_lkr"] > 0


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
    assert data["nearest_stop"]["stop_id"].startswith("BS")
    assert data["fare_lkr"]["normal_fare_lkr"] > 0
    assert len(data["matching_routes"]) >= 1


@pytest.mark.asyncio
async def test_direct_plate_crowd_override_and_overpass_walk_endpoints() -> None:
    transport = ASGITransport(app=app)
    async with AsyncClient(transport=transport, base_url="http://test") as client:
        rep = await asyncio.wait_for(
            client.post(
                "/api/v1/report-bus",
                json={
                    "text": "138 passing Maharagama toward Pettah",
                    "bus_plate": "wp nb 1988",
                    "crowd_override": "overcrowded",
                },
            ),
            timeout=5.0,
        )
        assert rep.status_code == 200
        rdata = rep.json()
        assert rdata["data_source"] == "LIVE_CROWD_VERIFIED"
        assert rdata["extraction"]["bus_plate"] == "WP-NB-1988"
        assert rdata["extraction"]["crowd_level"] == "overcrowded"

        # 1. Unified Sri Lanka DB (<15ms) serves Nugegoda halts with rich metadata & LKR fares
        halts = await asyncio.wait_for(
            client.get("/api/v1/nearby-halts", params={"lat": 6.8726, "lng": 79.8886, "radius": 2500}),
            timeout=5.0,
        )
        assert halts.status_code == 200
        hdata = halts.json()
        assert hdata["source"] == "unified_sri_lanka_db"
        assert len(hdata["halts"]) >= 2
        assert hdata["halts"][0]["stop_id"].startswith("BS")
        assert "138" in hdata["halts"][0]["routes"]
        assert hdata["halts"][0]["normal_fare_lkr"] is not None

        # 2. Overpass fallback activates cleanly if unified DB has 0 hits in a remote area
        with patch("app.main.query_nearby_unified_stops", return_value=[]):
            osm_halts = await asyncio.wait_for(
                client.get("/api/v1/nearby-halts", params={"lat": 6.8726, "lng": 79.8886, "radius": 2500}),
                timeout=5.0,
            )
            assert osm_halts.status_code == 200
            odata = osm_halts.json()
            assert odata["source"] == "osm_overpass"
            assert odata["halts"][0]["name"] == "Nugegoda Bo Tree Halt"
            assert any(h["name"] == "Katubedda Campus Halt" for h in odata["halts"])
            assert set(odata["halts"][0]["routes"]) == {"101", "122", "138"}
            assert odata["routes"][0]["route_number"] == "101"

        snapped = await asyncio.wait_for(
            client.get("/api/v1/snap-walk-point", params={"lat": 6.7951, "lng": 79.8885}),
            timeout=5.0,
        )
        assert snapped.status_code == 200
        assert snapped.json()["name"] == "Katubedda-Kospelena Rd"

        island = await asyncio.wait_for(client.get("/api/v1/island-bus-network"), timeout=5.0)
        assert island.status_code == 200
        assert island.json()["route_count"] >= 1

        walk = await asyncio.wait_for(
            client.get(
                "/api/v1/walk-route",
                params={"from_lat": 6.8705, "from_lng": 79.8895, "to_lat": 6.8726, "to_lng": 79.8886},
            ),
            timeout=5.0,
        )
        assert walk.status_code == 200
        wdata = walk.json()
        assert wdata["osrm_source"] == "osrm_foot_live"
        assert wdata["distance_m"] == 320
        assert wdata["duration_minutes"] == 4
        assert "ref" in wdata["steps"][0]
        assert "High Level Road" in wdata["steps"][0]["instruction"]
