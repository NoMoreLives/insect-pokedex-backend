import io

import pytest
from fastapi.testclient import TestClient
from PIL import Image

from app.classifiers import build_classifier
from app.config import get_settings
from app.labels import load_labels
from app.main import app

HEADERS = {"X-Identifier-Token": "test-token-for-pytest"}


@pytest.fixture
def client():
    with TestClient(app) as test_client:
        yield test_client


def image_bytes(colour="green", size=(32, 32), fmt="JPEG"):
    buffer = io.BytesIO()
    Image.new("RGB", size, colour).save(buffer, fmt)
    return buffer.getvalue()


def identify(client, data, headers=HEADERS):
    return client.post("/identify", files={"image": ("bug.jpg", data)}, headers=headers)


def test_health(client):
    assert client.get("/health").json() == {"status": "ok", "model": "stub"}


@pytest.mark.parametrize("fmt", ["JPEG", "PNG", "WEBP"])
def test_returns_ranked_known_labels(client, fmt):
    response = identify(client, image_bytes(fmt=fmt))
    assert response.status_code == 200
    body = response.json()
    assert body["model"] == "stub"
    assert len(body["predictions"]) == get_settings().top_k

    confidences = [p["confidence"] for p in body["predictions"]]
    assert confidences == sorted(confidences, reverse=True)
    known = set(load_labels(get_settings().insects_path))
    assert {p["label"] for p in body["predictions"]} <= known


def test_same_image_gets_same_answer(client):
    data = image_bytes()
    assert identify(client, data).json() == identify(client, data).json()


def test_stub_produces_both_high_and_low_confidence(client):
    tops = [
        identify(client, image_bytes(colour=(n * 10, 0, 0))).json()["predictions"][0]
        for n in range(20)
    ]
    assert any(p["confidence"] >= 0.6 for p in tops)
    assert any(p["confidence"] < 0.6 for p in tops)


@pytest.mark.parametrize("headers", [{}, {"X-Identifier-Token": "wrong"}])
def test_rejects_bad_token(client, headers):
    assert identify(client, image_bytes(), headers).status_code == 401


@pytest.mark.parametrize("data", [b"not an image", image_bytes()[:200], b""])
def test_rejects_unreadable_images(client, data):
    assert identify(client, data).status_code == 422


def test_rejects_unsupported_format(client):
    assert identify(client, image_bytes(fmt="GIF")).status_code == 422


def test_rejects_too_many_pixels(client):
    small_limit = get_settings().model_copy(update={"max_image_pixels": 100})
    app.dependency_overrides[get_settings] = lambda: small_limit
    try:
        assert identify(client, image_bytes()).status_code == 422
    finally:
        app.dependency_overrides.clear()


def test_rejects_too_many_bytes(client):
    small_limit = get_settings().model_copy(update={"max_image_bytes": 100})
    app.dependency_overrides[get_settings] = lambda: small_limit
    try:
        assert identify(client, image_bytes()).status_code == 422
    finally:
        app.dependency_overrides.clear()


def test_unknown_classifier_is_an_error():
    with pytest.raises(ValueError):
        build_classifier("nope", [])
