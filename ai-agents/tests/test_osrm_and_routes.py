"""Tests for island-wide Sri Lanka route datasets, Photon dynamic geocoding, and OSRM prediction."""

from unittest.mock import AsyncMock, patch
import asyncio
import pytest

from app.data.ingest_sri_lanka_transit import deduplicate_stops
from app.data.sri_lanka_routes import ROUTES_BY_NUMBER, find_stop_in_route, get_route
from app.tools.osrm_client import compute_walking_route_osrm, predict_bus_position_and_etas
from app.tools.overpass_client import query_overpass_with_failover
from app.tools.unified_db import find_routes_between_stops, query_nearby_unified_stops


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
    """Verify unified DB stops resolve locally and unlisted Sri Lankan places geocode via Photon."""

    async def _mock_http(url: str, params: dict) -> dict:
        if "photon.komoot.io" in url:
            return {
                "features": [
                    {
                        "geometry": {"coordinates": [79.9041, 6.8492]},
                        "properties": {"name": "Rattanapitiya", "city": "Boralesgamuwa"},
                    }
                ]
            }
        raise asyncio.TimeoutError("Simulated OSRM timeout")

    with patch("app.tools.osrm_client._http_get_json", new=AsyncMock(side_effect=_mock_http)):
        unified_pred = await asyncio.wait_for(
            predict_bus_position_and_etas(
                route_number="138",
                nearest_landmark="Delkanda",
                detected_destination="Pettah",
            ),
            timeout=5.0,
        )
        assert unified_pred.geocode_source == "unified_sri_lanka_db"
        assert unified_pred.matched_stop_id is not None

        prediction = await asyncio.wait_for(
            predict_bus_position_and_etas(
                route_number="138",
                nearest_landmark="Rattanapitiya",
                detected_destination="Pettah",
            ),
            timeout=5.0,
        )
    assert prediction.route_number == "138"
    assert prediction.snapped_landmark == "Rattanapitiya"
    assert prediction.geocode_source == "photon_osrm_dynamic"
    assert prediction.osrm_source == "haversine_fallback"
    assert prediction.downstream_etas[0].stop_name == "Rattanapitiya"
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


def test_spatial_deduplication_preserves_opposite_sides_and_unified_queries() -> None:
    """Ensure <=25m same-side stops merge (NSDI authority + OSM enrichment) while opposite-side stops stay separate."""
    raw = [
        {
            "external_id": "NSDI:16:1",
            "name_en": "Katubedda Halt",
            "name_si": None,
            "name_ta": None,
            "latitude": 6.7974,
            "longitude": 79.8884,
            "stop_type": "Bus Halt",
            "route_numbers": ["100"],
            "direction": "Inbound (Colombo-bound)",
            "shelter_available": None,
            "source": "NSDI_GOV_LK",
            "confidence": "OFFICIAL_NSDI",
        },
        {
            "external_id": "OSM:node:2",
            "name_en": "Katubedda Junction",
            "name_si": "කටුබැද්ද",
            "name_ta": "கட்டுபெத்தை",
            "latitude": 6.79745,
            "longitude": 79.88842,
            "stop_type": "Platform",
            "route_numbers": ["101", "154"],
            "direction": "Inbound (Colombo-bound)",
            "shelter_available": 1,
            "source": "OSM_OVERPASS",
            "confidence": "COMMUNITY_OSM",
        },
        {
            "external_id": "OSM:node:3",
            "name_en": "Katubedda Junction (Opposite)",
            "name_si": "කටුබැද්ද",
            "name_ta": None,
            "latitude": 6.79735,
            "longitude": 79.8885,
            "stop_type": "Bus Halt",
            "route_numbers": ["100", "101"],
            "direction": "Outbound (Panadura-bound)",
            "shelter_available": 1,
            "source": "OSM_OVERPASS",
            "confidence": "COMMUNITY_OSM",
        },
    ]
    deduped = deduplicate_stops(raw)
    assert len(deduped) == 2
    inbound = next(s for s in deduped if "Inbound" in (s["direction"] or ""))
    outbound = next(s for s in deduped if "Outbound" in (s["direction"] or ""))
    assert inbound["confidence"] == "OFFICIAL_NSDI"
    assert inbound["name_si"] == "කටුබැද්ද"
    assert set(inbound["route_numbers"]) == {"100", "101", "154"}
    assert outbound["external_id"] == "OSM:node:3"

    # Sub-15ms SQLite unified DB lookup near Moratuwa/Katubedda
    nearby = query_nearby_unified_stops(6.7972, 79.8886, radius_m=2000)
    assert len(nearby) >= 2
    routes = find_routes_between_stops("Moratuwa", "Colombo")
    assert any(r["route_number"] in ("100", "101") for r in routes)
