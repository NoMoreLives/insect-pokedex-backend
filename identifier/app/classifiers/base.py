from typing import Protocol

from PIL import Image

from app.schemas import Prediction


class Classifier(Protocol):
    """Anything that can name an insect. Implement this to add a real model."""

    name: str

    def predict(self, image: Image.Image) -> list[Prediction]:
        """Return predictions for an RGB image, most confident first."""
        ...
