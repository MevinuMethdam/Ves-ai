"""Configuration settings for the Ves AI Google ADK + FastAPI service."""

from functools import lru_cache
from pathlib import Path
from dotenv import load_dotenv
from pydantic_settings import BaseSettings, SettingsConfigDict

# Load ai-agents/.env into os.environ before Settings or google-adk initializes
ENV_PATH = Path(__file__).resolve().parents[1] / ".env"
load_dotenv(dotenv_path=ENV_PATH, override=False)


class Settings(BaseSettings):
    model_config = SettingsConfigDict(
        env_file=str(ENV_PATH),
        env_file_encoding="utf-8",
        extra="ignore",
    )

    app_name: str = "Ves AI Transit Agents"
    app_version: str = "0.2.0"
    google_api_key: str = ""
    gemini_api_key: str = ""
    ves_gemini_model: str = "gemini-2.5-flash"
    osrm_base_url: str = "http://router.project-osrm.org"
    cors_origins: str = "*"

    @property
    def effective_api_key(self) -> str:
        return self.google_api_key or self.gemini_api_key

    @property
    def cors_origin_list(self) -> list[str]:
        origins = [item.strip() for item in self.cors_origins.split(",") if item.strip()]
        return origins or ["*"]


@lru_cache
def get_settings() -> Settings:
    return Settings()
