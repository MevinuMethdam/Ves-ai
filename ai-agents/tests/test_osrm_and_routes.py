"""Tests for island-wide Sri Lanka route datasets, Photon dynamic geocoding, and OSRM prediction."""

from unittest.mock import AsyncMock, patch
import asyncio
import pytest

from app.data.sri_lanka_routes import ROUTES_BY_NUMBER, find_stop_in_route, get_route
from app.tools.osrm_client import compute_walking_route_osrm, predict_bus_position_and_etas
from app.tools.overpass_client import query_overpass_with_failover


def test_island_wide_routes_and_aliases() -> None:
    assert set(ROUTES_BY_NUMBER.keys()) == {"138", "122", "01", "02", "15", "87", "48", "99"}

    r138 = get_route("138")
    assert find_stop_in_route(r138, "Pitakotuwa").name == "Pettah"
    assert find_stop_in_route(r138, "මහරගම").name == "Maharagama"

    r01 = get_route("1")
    assert r01.route_number == "01"
    assert find_stop_in_route(r01, "Kandy").name == "Kandy"

    r87 = get_route("87")
    assert find_stop_in_route(r87, "Jaffna").name == "Jaffna"


@pytest.mark.asyncio
async def test_photon_dynamic_geocoding_and_osrm_fallback() -> None:
    """Verify unlisted Sri Lankan places geocode via Photon and survive OSRM timeouts cleanly."""

    async def _mock_http(url: str, params: dict) -> dict:
        if "photon.komoot.io" in url:
            return {
                "features": [
                    {
                        "geometry": {"coordinates": [79.9032, 6.8655]},
                        "properties": {"name": "Delkanda", "city": "Nugegoda"},
                    }
                ]
            }
        raise asyncio.TimeoutError("Simulated OSRM timeout")

    with patch("app.tools.osrm_client._http_get_json", new=AsyncMock(side_effect=_mock_http)):
        prediction = await asyncio.wait_for(
            predict_bus_position_and_etas(
                route_number="138",
                nearest_landmark="Delkanda",
                detected_destination="Pettah",
            ),
            timeout=5.0,
        )
    assert prediction.route_number == "138"
    assert prediction.snapped_landmark == "Delkanda"
    assert prediction.geocode_source == "photon_osrm_dynamic"
    assert prediction.osrm_source == "haversine_fallback"
    assert prediction.downstream_etas[0].stop_name == "Delkanda"
    assert prediction.downstream_etas[-1].stop_name == "Pettah"
    assert prediction.downstream_etas[-1].eta_minutes > 0


@pytest.mark.asyncio
async def test_overpass_mirror_failover_and_walk_street_fallback() -> None:
    """Verify Overpass fails over across mirrors and walk route uses OSRM street fallback before Haversine."""

    async def _mirror_post(mirror_url: str, ql: str) -> dict:
        if "overpass-api.de" in mirror_url:
            raise asyncio.TimeoutError("Primary mirror overloaded")
        return {"elements": [{"type": "node", "id": 1, "lat": 6.77, "lon": 79.88, "tags": {"highway": "bus_stop", "name": "Katubedda"}}]}

    with patch("app.tools.overpass_client._post_overpass_mirror", new=AsyncMock(side_effect=_mirror_post)):
        data, used_mirror = await query_overpass_with_failover("[out:json];node(1);out;")
    assert data is not None
    assert "kumi.systems" in used_mirror
    assert data["elements"][0]["tags"]["name"] == "Katubedda"

    async def _walk_http(url: str, params: dict) -> dict:
        if "routed-foot" in url:
            raise asyncio.TimeoutError("Foot router slow")
        return {
            "routes": [
                {
                    "distance": 400.0,
                    "duration": 45.0,
                    "legs": [{"steps": [{"distance": 400.0, "name": "Galle Road", "maneuver": {"type": "depart"}}]}],
                    "geometry": {"coordinates": [[79.885, 6.795], [79.888, 6.798]]},
                }
            ]
        }

    with patch("app.tools.osrm_client._http_get_json", new=AsyncMock(side_effect=_walk_http)):
        walk = await compute_walking_route_osrm(6.795, 79.885, 6.798, 79.888)
    assert walk["osrm_source"] == "osrm_street_walk_fallback"
    assert walk["distance_m"] == 400
    assert walk["duration_minutes"] == 5
    assert len(walk["polyline"]) == 2
