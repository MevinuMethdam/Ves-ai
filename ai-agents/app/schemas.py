"""Pydantic schemas for Ves AI multi-agent inputs, outputs, and REST endpoints."""

from typing import Literal, Optional
from pydantic import BaseModel, Field


CrowdLevel = Literal["low", "medium", "high", "overcrowded"]


class BusExtractionResult(BaseModel):
    """Structured output produced by multimodal_extractor_agent."""

    route_number: str = Field(
        ...,
        description="Sri Lankan bus route number such as '138', '122', '01', '02', '15', '87', '48', '99', or 'unknown'.",
    )
    bus_plate: Optional[str] = Field(
        default=None,
        description="Sri Lankan bus registration plate if reported or visible (e.g., 'WP-NB-1988', 'SP-ND-7402').",
    )
    detected_destination: str = Field(
        ...,
        description="Destination terminus detected from report or bus board (e.g., 'Pettah', 'Kandy', 'Galle', 'Jaffna', 'Badulla').",
    )
    nearest_landmark: str = Field(
        ...,
        description="Nearest Sri Lankan town, junction, or bus halt mentioned (e.g., 'Maharagama', 'Peradeniya', 'Dambulla', 'Vavuniya').",
    )
    crowd_level: CrowdLevel = Field(
        default="medium",
        description="Estimated passenger crowd density: low, medium, high, or overcrowded.",
    )
    confidence: float = Field(
        default=0.75,
        ge=0.0,
        le=1.0,
        description="Model confidence score between 0.0 and 1.0.",
    )
    language_detected: str = Field(
        default="singlish",
        description="Detected input language/script: sinhala, singlish, tamil, english, or multimodal.",
    )
    raw_summary: str = Field(
        default="",
        description="Short normalized summary of what the commuter or camera reported.",
    )


class StopEta(BaseModel):
    stop_name: str
    lat: float
    lng: float
    eta_minutes: int
    distance_km: float


class OsrmPredictionResult(BaseModel):
    """Output produced by osrm_predictor_agent."""

    route_number: str
    direction: str
    snapped_landmark: str
    predicted_lat: float
    predicted_lng: float
    speed_kmh: float
    osrm_source: Literal["osrm_live", "haversine_fallback"] = "osrm_live"
    geocode_source: Literal["seeded_stop", "photon_osrm_dynamic", "fallback_stop"] = "seeded_stop"
    downstream_etas: list[StopEta] = Field(default_factory=list)
    summary: str = ""


class ReportBusResponse(BaseModel):
    """Response payload for POST /api/v1/report-bus."""

    status: str = "ok"
    ai_engine: str = "Local Fallback"
    data_source: Literal["LIVE_CROWD_VERIFIED"] = "LIVE_CROWD_VERIFIED"
    agent_pipeline: list[str]
    used_live_gemini: bool
    extraction: BusExtractionResult
    prediction: OsrmPredictionResult


class ActiveBusSnapshot(BaseModel):
    """Active bus state supplied by Laravel DB or simulator for commute advice."""

    bus_id: Optional[str] = None
    route_number: str
    direction: str = "inbound"
    nearest_landmark: str
    predicted_lat: float
    predicted_lng: float
    crowd_level: CrowdLevel = "medium"
    confidence: float = 0.85
    minutes_since_report: int = 2


class CommuteAdviceRequest(BaseModel):
    """Request payload for POST /api/v1/commute-advice."""

    route_number: str = "138"
    origin_stop: str = "Nugegoda"
    destination_stop: str = "Pettah"
    query_text: Optional[str] = None
    active_buses: list[ActiveBusSnapshot] = Field(default_factory=list)


class RecommendedBus(BaseModel):
    bus_id: str
    route_number: str
    nearest_landmark: str
    crowd_level: CrowdLevel
    eta_minutes: int
    predicted_lat: float
    predicted_lng: float


class CommuteAdviceResponse(BaseModel):
    """Response payload for POST /api/v1/commute-advice."""

    status: str = "ok"
    ai_engine: str = "Local Fallback"
    agent_pipeline: list[str]
    used_live_gemini: bool
    route_number: str
    origin_stop: str
    destination_stop: str
    advice_en: str
    advice_si: str
    recommended_bus: Optional[RecommendedBus] = None
    evaluated_buses: list[RecommendedBus] = Field(default_factory=list)
