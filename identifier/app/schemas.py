from pydantic import BaseModel, Field


class Prediction(BaseModel):
    label: str
    confidence: float = Field(ge=0, le=1)


class IdentifyResponse(BaseModel):
    model: str
    predictions: list[Prediction]


class HealthResponse(BaseModel):
    status: str
    model: str
