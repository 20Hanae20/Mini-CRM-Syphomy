"""Tests du service FastAPI : prédiction, sécurité et cycle de vie des modèles."""

from __future__ import annotations

import os

from fastapi.testclient import TestClient

os.environ.setdefault("ML_INTERNAL_KEY", "test-internal-key")

from app import INTERNAL_KEY, app, state  # noqa: E402

client = TestClient(app)
HEADERS = {"X-Internal-Key": INTERNAL_KEY}

SAMPLE = {
    "stageId": 5,
    "estimatedAmount": 45000.0,
    "outboundCount": 2,
    "source": "referral",
    "city": "Casablanca",
    "hasEmail": True,
    "hasPhone": True,
    "hasCompany": True,
    "daysSinceCreated": 12,
    "daysSinceLastActivity": 2,
}


def test_security_header_required() -> None:
    assert client.get("/api/v1/health").status_code == 401
    assert client.get("/api/v1/models", headers={"X-Internal-Key": "wrong"}).status_code == 401
    assert client.post("/api/v1/predict", json=SAMPLE).status_code == 401
    assert client.get("/api/v1/health", headers=HEADERS).status_code == 200


def test_predict_contract() -> None:
    response = client.post("/api/v1/predict", json=SAMPLE, headers=HEADERS)
    assert response.status_code == 200
    data = response.json()
    assert set(data) == {"probability", "score", "category", "factors", "version"}
    assert 0.0 <= data["probability"] <= 1.0
    assert 0 <= data["score"] <= 100
    assert data["category"] in {"CHAUD", "TIEDE", "FROID"}
    assert len(data["factors"]) == 3
    assert all("name" in factor and "impact" in factor for factor in data["factors"])
    assert data["version"] == state.active_id


def test_predict_batch_and_models() -> None:
    batch = client.post("/api/v1/predict/batch", json={"items": [SAMPLE, SAMPLE]}, headers=HEADERS)
    assert batch.status_code == 200
    assert len(batch.json()["items"]) == 2

    models = client.get("/api/v1/models", headers=HEADERS)
    assert models.status_code == 200
    assert models.json()["activeId"] == state.active_id
    assert models.json()["items"]


def test_learn_updates_sgd_incrementally() -> None:
    before = client.get("/api/v1/health", headers=HEADERS).json()["sgdSamples"]
    response = client.post("/api/v1/learn", json={**SAMPLE, "won": 1}, headers=HEADERS)
    assert response.status_code == 200
    assert response.json() == {"learned": True, "samples": before + 1}


def test_train_job_and_activation_rule() -> None:
    started = client.post("/api/v1/train", headers=HEADERS)
    assert started.status_code == 202
    job_id = started.json()["job_id"]
    job = client.get(f"/api/v1/train/{job_id}", headers=HEADERS)
    assert job.status_code == 200
    assert job.json()["status"] == "completed"
    new_version = job.json()["modelVersion"]

    # Activation uniquement si AUC >= actif (sinon 409, règle V2-A2).
    activate = client.post(f"/api/v1/models/{new_version}/activate", headers=HEADERS)
    current_auc = state.versions[state.active_id]["auc"]
    candidate_auc = state.versions[new_version]["auc"]
    if candidate_auc >= current_auc:
        assert activate.status_code == 200
        assert activate.json()["activated"] == new_version
    else:
        assert activate.status_code == 409
        assert state.active_id != weaker_id

    # Inconnue : 404.
    assert client.post("/api/v1/models/does-not-exist/activate", headers=HEADERS).status_code == 404


def test_knn_leads_model_loaded_as_candidate_and_primary_is_active() -> None:
    assert "knn_leads" in state.versions
    assert state.versions["knn_leads"]["source"] == "knn_leads.joblib"
    assert state.versions["knn_leads"]["status"] == "candidate"
    assert state.versions[state.active_id]["status"] == "active"
    response = client.post("/api/v1/predict", json=SAMPLE, headers=HEADERS)
    assert response.status_code == 200
    assert response.json()["version"] == state.active_id
    assert 0.0 <= response.json()["probability"] <= 1.0


def test_activation_rejects_lower_auc() -> None:
    active = state.versions[state.active_id]
    weaker_id = "weaker-candidate"
    state.versions[weaker_id] = {
        **active,
        "id": weaker_id,
        "version": weaker_id,
        "status": "candidate",
        "auc": active["auc"] - 0.10,
    }
    response = client.post(f"/api/v1/models/{weaker_id}/activate", headers=HEADERS)
    assert response.status_code == 409
    assert state.active_id != weaker_id
    state.versions.pop(weaker_id, None)
