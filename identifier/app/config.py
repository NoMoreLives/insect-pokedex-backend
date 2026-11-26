from functools import lru_cache
from pathlib import Path

from pydantic import Field
from pydantic_settings import BaseSettings, SettingsConfigDict

SERVICE_ROOT = Path(__file__).resolve().parent.parent


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=SERVICE_ROOT / ".env", extra="ignore")

    # Required: the service refuses to start without it.
    identifier_token: str = Field(min_length=16)
    classifier: str = "stub"
    insects_path: Path = SERVICE_ROOT.parent / "data" / "insects.json"
    max_image_bytes: int = 10 * 1024 * 1024
    # Phones reach about 50 MP; anything bigger is refused before decoding.
    max_image_pixels: int = 60_000_000
    top_k: int = 5


@lru_cache
def get_settings() -> Settings:
    return Settings()
