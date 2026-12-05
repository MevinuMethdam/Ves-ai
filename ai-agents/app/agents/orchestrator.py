"""Google ADK Multi-Agent Orchestrator for Ves AI."""

from __future__ import annotations

import json
import os
import uuid
from typing import Any, Optional

from google.adk.agents import SequentialAgent
from google.adk.runners import Runner
from google.adk.sessions import InMemorySessionService
from google.genai import types

from app.agents.commute_advisor import (
    CommuteAdviceDraft,
    build_commute_advisor_agent,
    evaluate_active_buses,
    fallback_generate_advice,
    find_best_stops_and_fares,
)
from app.agents.multimodal_extractor import (
    build_multimodal_extractor_agent,
    fallback_extract_bus_report,
    normalize_bus_plate,
)
from app.agents.osrm_predictor import build_osrm_predictor_agent
from app.config import get_settings
from app.schemas import (
    BusExtractionResult,
    CommuteAdviceRequest,
    CommuteAdviceResponse,
    OsrmPredictionResult,
    ReportBusResponse,
)
from app.tools.flow_balance_db import summarize_unserved_by_stop
from app.tools.flow_balance_engine import compute_queue_debt, get_occupancy_tier
from app.tools.osrm_client import predict_bus_position_and_etas

APP_NAME = "ves_ai_transit"


class VesAgentOrchestrator:
    """Coordinates the 3 Google ADK agents with resilient local fallbacks."""

    def __init__(self) -> None:
        self.session_service = InMemorySessionService()
        self.extractor_agent = build_multimodal_extractor_agent()
        self.predictor_agent = build_osrm_predictor_agent()
        self.advisor_agent = build_commute_advisor_agent()

        self.report_pipeline = SequentialAgent(
            name="ves_report_pipeline",
            description="Extracts multimodal Sinhala/Singlish/Tamil bus reports and predicts OSRM road coordinates and ETAs.",
            sub_agents=[self.extractor_agent, self.predictor_agent],
        )

        self.report_runner = Runner(
            app_name=APP_NAME,
            agent=self.report_pipeline,
            session_service=self.session_service,
            auto_create_session=True,
        )
        self.advisor_runner = Runner(
            app_name=APP_NAME,
            agent=self.advisor_agent,
            session_service=self.session_service,
            auto_create_session=True,
        )

    def _has_usable_gemini_key(self) -> bool:
        settings = get_settings()
        key = settings.effective_api_key.strip()
        if not key or key.startswith("your_"):
            return False
        # Ensure google-genai client sees GOOGLE_API_KEY
        os.environ.setdefault("GOOGLE_API_KEY", key)
        return True

    @staticmethod
    def _parse_state_model(value: Any, model_cls: type) -> Optional[Any]:
        if value is None:
            return None
        if isinstance(value, model_cls):
            return value
        if isinstance(value, dict):
            return model_cls.model_validate(value)
        if isinstance(value, str):
            cleaned = value.strip()
            if cleaned.startswith("```"):
                cleaned = cleaned.strip("`")
                if cleaned.startswith("json"):
                    cleaned = cleaned[4:].strip()
            return model_cls.model_validate(json.loads(cleaned))
        return None

    async def process_bus_report(
        self,
        text: Optional[str] = None,
        route_hint: Optional[str] = None,
        bus_plate: Optional[str] = None,
        crowd_override: Optional[str] = None,
        audio_bytes: Optional[bytes] = None,
        audio_mime: str = "audio/webm",
        image_bytes: Optional[bytes] = None,
        image_mime: str = "image/jpeg",
    ) -> ReportBusResponse:
        """Run multimodal_extractor_agent -> osrm_predictor_agent via Google ADK (or fallback)."""
        used_live_gemini = False
        extraction: Optional[BusExtractionResult] = None
        prediction: Optional[OsrmPredictionResult] = None

        normalized_plate = normalize_bus_plate(bus_plate)
        valid_override = crowd_override if crowd_override in ("low", "medium", "high", "overcrowded") else None

        if self._has_usable_gemini_key():
            parts: list[types.Part] = []
            prompt_lines = [
                "Analyze this Sri Lankan crowd-sourced bus report and pass it through the pipeline.",
            ]
            if route_hint:
                prompt_lines.append(f"Route hint from commuter UI: {route_hint}")
            if normalized_plate:
                prompt_lines.append(f"Reported bus registration plate: {normalized_plate}")
            if valid_override:
                prompt_lines.append(f"Commuter crowd density selection: {valid_override}")
            if text:
                prompt_lines.append(f"Commuter text/transcript: {text}")
            if image_bytes:
                prompt_lines.append("Attached is a privacy-shielded bus front-board camera image.")
            if audio_bytes:
                prompt_lines.append("Attached is a commuter voice report audio clip.")

            parts.append(types.Part.from_text(text="\n".join(prompt_lines)))
            if image_bytes:
                parts.append(types.Part.from_bytes(data=image_bytes, mime_type=image_mime))
            if audio_bytes:
                parts.append(types.Part.from_bytes(data=audio_bytes, mime_type=audio_mime))

            session_id = f"report-{uuid.uuid4().hex[:10]}"
            try:
                async for _event in self.report_runner.run_async(
                    user_id="ves-commuter",
                    session_id=session_id,
                    new_message=types.Content(role="user", parts=parts),
                ):
                    pass

                session = await self.session_service.get_session(
                    app_name=APP_NAME,
                    user_id="ves-commuter",
                    session_id=session_id,
                )
                if session and session.state:
                    extraction = self._parse_state_model(
                        session.state.get("bus_extraction"),
                        BusExtractionResult,
                    )
                    prediction = self._parse_state_model(
                        session.state.get("osrm_prediction"),
                        OsrmPredictionResult,
                    )
                if extraction is not None:
                    used_live_gemini = True
            except Exception:
                extraction = None
                prediction = None

        if extraction is None:
            extraction = fallback_extract_bus_report(
                text=text,
                route_hint=route_hint,
                bus_plate=normalized_plate,
                crowd_override=valid_override,
                has_audio=bool(audio_bytes),
                has_image=bool(image_bytes),
            )

        if normalized_plate:
            extraction.bus_plate = normalized_plate
        elif extraction.bus_plate:
            extraction.bus_plate = normalize_bus_plate(extraction.bus_plate)

        if valid_override:
            extraction.crowd_level = valid_override  # type: ignore[assignment]

        if prediction is None:
            prediction = await predict_bus_position_and_etas(
                route_number=extraction.route_number,
                nearest_landmark=extraction.nearest_landmark,
                detected_destination=extraction.detected_destination,
            )

        return ReportBusResponse(
            status="ok",
            ai_engine="Gemini 2.5 Flash Live" if used_live_gemini else "Local Fallback",
            data_source="LIVE_CROWD_VERIFIED",
            agent_pipeline=["multimodal_extractor_agent", "osrm_predictor_agent"],
            used_live_gemini=used_live_gemini,
            extraction=extraction,
            prediction=prediction,
        )

    async def generate_commute_advice(self, req: CommuteAdviceRequest) -> CommuteAdviceResponse:
        """Evaluate active buses via OSRM and run commute_advisor_agent for Sinhala + English guidance."""
        evaluated = await evaluate_active_buses(
            route_number=req.route_number,
            origin_stop=req.origin_stop,
            destination_stop=req.destination_stop,
            active_buses=req.active_buses,
        )
        unified_context = find_best_stops_and_fares(
            origin_stop=req.origin_stop,
            destination_stop=req.destination_stop,
            route_number=req.route_number,
        )

        draft: Optional[CommuteAdviceDraft] = None
        used_live_gemini = False

        if self._has_usable_gemini_key():
            session_id = f"advice-{uuid.uuid4().hex[:10]}"
            context_payload = {
                "route_number": req.route_number,
                "origin_stop": req.origin_stop,
                "destination_stop": req.destination_stop,
                "commuter_query": req.query_text or "",
                "unified_stop_and_fares": unified_context,
                "evaluated_buses": [b.model_dump() for b in evaluated],
            }
            prompt = (
                "Evaluate these active crowd-reported Sri Lankan buses and generate bilingual Sinhala + English advice.\n"
                f"Context JSON:\n{json.dumps(context_payload, ensure_ascii=False)}"
            )
            try:
                async for _event in self.advisor_runner.run_async(
                    user_id="ves-commuter",
                    session_id=session_id,
                    new_message=types.Content(role="user", parts=[types.Part.from_text(text=prompt)]),
                ):
                    pass
                session = await self.session_service.get_session(
                    app_name=APP_NAME,
                    user_id="ves-commuter",
                    session_id=session_id,
                )
                if session and session.state:
                    draft = self._parse_state_model(
                        session.state.get("commute_advice"),
                        CommuteAdviceDraft,
                    )
                if draft is not None:
                    used_live_gemini = True
            except Exception:
                draft = None

        if draft is None:
            draft = fallback_generate_advice(
                route_number=req.route_number,
                origin_stop=req.origin_stop,
                destination_stop=req.destination_stop,
                evaluated_buses=evaluated,
                unified_context=unified_context,
            )

        recommended = None
        if evaluated:
            recommended = next(
                (b for b in evaluated if b.bus_id == draft.recommended_bus_id),
                evaluated[0],
            )

        selected_fare = unified_context.get("selected_route_fare")
        fare_lkr = None
        if selected_fare:
            fare_lkr = {
                "route_number": selected_fare["route_number"],
                "normal_fare_lkr": selected_fare.get("normal_fare_lkr"),
                "semi_luxury_fare_lkr": selected_fare.get("semi_luxury_fare_lkr"),
                "luxury_fare_lkr": selected_fare.get("luxury_fare_lkr"),
            }

        occ_tier = get_occupancy_tier(recommended.crowd_level) if recommended else None
        stop_unserved = summarize_unserved_by_stop().get((req.route_number, req.origin_stop), {})
        q_current = int(stop_unserved.get("estimated_left_behind", 0))
        stop_qd = compute_queue_debt(q_t=q_current, a_t=6, b_t=0, route=req.route_number, stop=req.origin_stop)

        return CommuteAdviceResponse(
            status="ok",
            ai_engine="Gemini 2.5 Flash Live" if used_live_gemini else "Local Fallback",
            agent_pipeline=["osrm_predictor_agent", "commute_advisor_agent"],
            used_live_gemini=used_live_gemini,
            route_number=req.route_number,
            origin_stop=req.origin_stop,
            destination_stop=req.destination_stop,
            advice_en=draft.advice_en,
            advice_si=draft.advice_si,
            recommended_bus=recommended,
            evaluated_buses=evaluated,
            nearest_stop=unified_context.get("nearest_stop"),
            matching_routes=unified_context.get("matching_routes") or [],
            fare_lkr=fare_lkr,
            capacity_verified_alternatives=unified_context.get("capacity_verified_alternatives") or [],
            occupancy_tier=occ_tier,
            stop_queue_debt=stop_qd,
        )
