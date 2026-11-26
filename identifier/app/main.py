import io
import secrets
import warnings
from collections.abc import AsyncIterator
from contextlib import asynccontextmanager
from typing import Annotated

from fastapi import Depends, FastAPI, Header, HTTPException, Request, UploadFile
from PIL import Image, ImageOps

from app.classifiers import build_classifier
from app.config import Settings, get_settings
from app.labels import load_labels
from app.schemas import HealthResponse, IdentifyResponse


@asynccontextmanager
async def lifespan(app: FastAPI) -> AsyncIterator[None]:
    # Load the model once at startup, not per request.
    settings = get_settings()
    app.state.classifier = build_classifier(
        settings.classifier, load_labels(settings.insects_path)
    )
    yield


app = FastAPI(title="Insect identifier", lifespan=lifespan)


def require_token(
    settings: Annotated[Settings, Depends(get_settings)],
    x_identifier_token: Annotated[str, Header()] = "",
) -> None:
    if not secrets.compare_digest(
        x_identifier_token.encode(), settings.identifier_token.encode()
    ):
        raise HTTPException(status_code=401, detail="Invalid identifier token.")


def decode_image(data: bytes, max_pixels: int) -> Image.Image:
    try:
        with warnings.catch_warnings():
            warnings.simplefilter("error", Image.DecompressionBombWarning)
            image = Image.open(io.BytesIO(data), formats=("JPEG", "PNG", "WEBP"))
            if image.width * image.height > max_pixels:
                raise ValueError("too many pixels")
            # Apply the phone's rotation, then drop any transparency.
            return ImageOps.exif_transpose(image).convert("RGB")
    except Exception as error:  # Pillow raises many types for malformed files
        raise HTTPException(
            status_code=422, detail="The file is not a readable image."
        ) from error


@app.get("/health")
def health(request: Request) -> HealthResponse:
    return HealthResponse(status="ok", model=request.app.state.classifier.name)


# A plain def, so FastAPI runs this blocking work in its thread pool.
@app.post("/identify", dependencies=[Depends(require_token)])
def identify(
    request: Request,
    image: UploadFile,
    settings: Annotated[Settings, Depends(get_settings)],
) -> IdentifyResponse:
    data = image.file.read(settings.max_image_bytes + 1)
    if len(data) > settings.max_image_bytes:
        raise HTTPException(status_code=422, detail="The image is too large.")

    classifier = request.app.state.classifier
    predictions = classifier.predict(decode_image(data, settings.max_image_pixels))

    return IdentifyResponse(
        model=classifier.name, predictions=predictions[: settings.top_k]
    )
