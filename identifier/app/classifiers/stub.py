import hashlib
import random

from PIL import Image

from app.schemas import Prediction


class StubClassifier:
    """Placeholder: its answers are FAKE and have nothing to do with the photo.

    The same image always gets the same answer, and some images get a low
    confidence so the "unidentified" path can be tried too.
    """

    name = "stub"

    def __init__(self, labels: list[str]) -> None:
        self._labels = labels

    def predict(self, image: Image.Image) -> list[Prediction]:
        rng = random.Random(hashlib.sha256(image.tobytes()).digest())
        labels = rng.sample(self._labels, k=len(self._labels))

        predictions = []
        confidence = rng.uniform(0.4, 0.98)
        remaining = 1.0
        for label in labels:
            predictions.append(Prediction(label=label, confidence=round(confidence, 4)))
            remaining -= confidence
            confidence = min(confidence, remaining) * 0.6

        return predictions
