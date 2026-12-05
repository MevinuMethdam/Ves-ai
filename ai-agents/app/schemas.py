"""Pydantic schemas for Ves AI multi-agent inputs, outputs, and REST endpoints."""

from typing import Any, Literal, Optional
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
    geocode_source: Literal["seeded_stop", "unified_sri_lanka_db", "photon_osrm_dynamic", "fallback_stop"] = "seeded_stop"
    matched_stop_id: Optional[str] = None
    serving_routes: list[str] = Field(default_factory=list)
    fare_info: Optional[dict[str, Any]] = None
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
    nearest_stop: Optional[dict[str, Any]] = None
    matching_routes: list[dict[str, Any]] = Field(default_factory=list)
    fare_lkr: Optional[dict[str, Any]] = None
    capacity_verified_alternatives: list[dict[str, Any]] = Field(default_factory=list)
    occupancy_tier: Optional[dict[str, Any]] = None
    stop_queue_debt: Optional[dict[str, Any]] = None


class LeftBehindReportRequest(BaseModel):
    """Request payload for POST /api/v1/left-behind-report."""

    text: Optional[str] = None
    route_hint: Optional[str] = None
    stop_hint: Optional[str] = None
    direction_hint: Optional[str] = None
    event_hint: Optional[Literal["BUS_FULL", "BUS_SKIPPED"]] = None
    left_behind_range_hint: Optional[Literal["1-3", "4-10", "10+"]] = None
    language_hint: Optional[Literal["si", "ta", "en"]] = None
    reporter_source: str = "commuter_tap"


class LeftBehindReportResponse(BaseModel):
    """Response payload for POST /api/v1/left-behind-report."""

    status: str = "ok"
    route: str
    stop: str
    direction: str
    event: Literal["BUS_FULL", "BUS_SKIPPED"]
    left_behind_range: Literal["1-3", "4-10", "10+"]
    language: str
    verification: Literal["pending", "verified"]
    estimated_count: int
    dedup_group_key: str
    group_report_count: int
    grouped_duplicates: int
    queue_debt: dict[str, Any]
    trust_summary: dict[str, Any]


class QueueDebtRequest(BaseModel):
    """Request payload for POST /api/v1/queue-debt."""

    Q_t: int = Field(default=20, ge=0)
    A_t: int = Field(default=15, ge=0)
    B_t: int = Field(default=8, ge=0)
    headway_minutes: int = Field(default=12, ge=1, le=120)
    seated_capacity: int = Field(default=52, ge=10, le=120)
    standing_capacity: int = Field(default=18, ge=0, le=80)
    route: Optional[str] = "138"
    stop: Optional[str] = "Pannipitiya"


class DispatchSimulateRequest(BaseModel):
    """Request payload for POST /api/v1/dispatch-simulate."""

    route_number: str = "138"
    reserve_buses: int = Field(default=1, ge=1, le=4)
    headway_hold_minutes: int = Field(default=5, ge=0, le=20)
    base_left_behind: int = Field(default=45, ge=0)
    base_wait_minutes: int = Field(default=18, ge=1)
