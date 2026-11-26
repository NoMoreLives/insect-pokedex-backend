import json
from pathlib import Path


def load_labels(path: Path) -> list[str]:
    """The labels a classifier may return, in dex order."""
    insects = json.loads(path.read_text(encoding="utf-8"))
    return [insect["label"] for insect in insects]
