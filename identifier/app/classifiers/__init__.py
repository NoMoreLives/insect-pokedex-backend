from app.classifiers.base import Classifier
from app.classifiers.stub import StubClassifier

__all__ = ["Classifier", "build_classifier"]


def build_classifier(name: str, labels: list[str]) -> Classifier:
    """Pick the classifier named by the CLASSIFIER setting.

    Import heavy models inside their own branch so the stub stays quick to start.
    """
    if name == "stub":
        return StubClassifier(labels)

    raise ValueError(f"Unknown classifier: {name!r}")
