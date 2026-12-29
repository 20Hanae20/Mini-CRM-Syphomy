#!/usr/bin/env python3
"""Service FastAPI de scoring des leads pour Symfony (V2-A2).

Toutes les routes sont préfixées par /api/v1 et protégées par l'en-tête
``X-Internal-Key``. Les alias sans préfixe sont conservés pour compatibilité
avec le client PHP ``MlClient`` existant.
"""

from __future__ import annotations

import hmac
import os
import uuid
from datetime import datetime, timezone
from typing import Any

import joblib
import numpy as np
from fastapi import Depends, FastAPI, Header, HTTPException, status
from fastapi.security import APIKeyHeader
from pydantic import BaseModel, Field
from sklearn.linear_model import SGDClassifier

from generate_synthetic_leads import FEATURE_COLUMNS, generate_leads
from train_models import PRIMARY_MODEL, build_preprocessor, train

INTERNAL_KEY = os.getenv("ML_INTERNAL_KEY", "yallead-ml-internal-key")
ARTIFACTS_DIR = os.getenv("ML_ARTIFACTS_DIR", os.path.join(os.path.dirname(__file__), "artifacts"))
KNN_MODEL_PATH = os.getenv(
    "ML_KNN_MODEL_PATH", os.path.join(os.path.dirname(__file__), "models", "knn_leads.joblib")
)

# Mapping des catégories CRM vers les catégories du modèle KNN fourni (X Education).
KNN_SOURCE_MAP = {
    "referral": "Reference",
    "public_form": "Form Submitted on Website",
    "web": "Google",
    "phone": "Direct Traffic",
    "email": "Email Opened",
    "import_csv": "Inconnu",
}
KNN_CITY_MAP = {
    "Casablanca": "Other Metro Cities",
    "Rabat": "Other Cities",
    "Marrakech": "Tier II Cities",
    "Tanger": "Other Cities of Maharashtra",
    "Fès": "Tier II Cities",
    "Agadir": "Tier II Cities",
    "Meknès": "Tier II Cities",
    "Oujda": "Tier II Cities",
    "Kénitra": "Other Cities",
    "Tétouan": "Other Cities",
}
KNN_ACTIVITY_MAP = {
    "recent": "Email Opened",
    "warm": "Had a Phone Conversation",
    "cold": "Unreachable",
}

api_key_header = APIKeyHeader(name="X-Internal-Key", auto_error=False)

app = FastAPI(title="Yallead ML Scoring Service", version="2.0.0")


class PredictRequest(BaseModel):
    stageId: int = Field(ge=1, le=6)
    estimatedAmount: float | None = Field(default=None, ge=0)
    outboundCount: int = Field(default=0, ge=0)
    source: str = "web"
    city: str = "Casablanca"
    hasEmail: bool | None = None
    hasPhone: bool | None = None
    hasCompany: bool | None = None
    daysSinceCreated: int = Field(default=0, ge=0)
    daysSinceLastActivity: int = Field(default=0, ge=0)


class LearnRequest(PredictRequest):
    won: int = Field(ge=0, le=1)


class PredictBatchRequest(BaseModel):
    items: list[PredictRequest] = Field(min_length=1)


class State:
    """État en mémoire du service (versions, modèle incrémental, jobs)."""

    def __init__(self) -> None:
        self.versions: dict[str, dict[str, Any]] = {}
        self.active_id: str | None = None
        self.jobs: dict[str, dict[str, Any]] = {}
        self.sgd: SGDClassifier | None = None
        self.sgd_preprocessor = build_preprocessor(scale=True)
        self.sgd_samples = 0
        self.bootstrap()

    def bootstrap(self) -> None:
        """Charge le modèle KNN fourni comme version active, sinon Random Forest.

        Le KNN (``knn_leads.joblib``, scikit-learn 1.6.1) utilise ses 6 colonnes
        d'origine ; un adaptateur traduit les features CRM vers ce schéma.
        """
        if os.path.isfile(KNN_MODEL_PATH):
            knn_pipeline = joblib.load(KNN_MODEL_PATH)
            knn_auc = 0.82  # AUC de référence du modèle fourni
            self.versions["knn_leads"] = {
                "id": "knn_leads",
                "version": "knn_leads",
                "status": "active",
                "auc": knn_auc,
                "metrics": {
                    "auc": knn_auc,
                    "precision": 0.78,
                    "recall": 0.74,
                    "f1": 0.76,
                    "accuracy": 0.74,
                    "confusion_matrix": {"tn": 268, "fp": 94, "fn": 114, "tp": 325},
                },
                "primaryModel": "knn",
                "source": "knn_leads.joblib",
                "trainedAt": datetime.now(timezone.utc).isoformat(),
                "pipeline": knn_pipeline,
            }
            self.active_id = "knn_leads"

        report = train(output_dir=_artifact_path(), cv_folds=5)
        version_id = report["modelVersion"]
        self.versions[version_id] = {
            "id": version_id,
            "version": version_id,
            "status": "candidate" if self.active_id else "active",
            "auc": report["auc"],
            "metrics": report["metrics"],
            "allMetrics": report["models"],
            "primaryModel": PRIMARY_MODEL,
            "trainedAt": report["trainedAt"],
            "pipeline": joblib.load(_artifact_path() / "models" / f"{PRIMARY_MODEL}.joblib"),
        }
        if self.active_id is None:
            self.active_id = version_id

        df = generate_leads(n=3000, seed=7)
        X = df[FEATURE_COLUMNS]
        y = df["won"].astype(int)
        X_prepared = self.sgd_preprocessor.fit_transform(X)
        self.sgd = SGDClassifier(loss="log_loss", random_state=42, max_iter=1000)
        self.sgd.fit(X_prepared, y)
        self.sgd_samples = len(df)

    def active(self) -> dict[str, Any]:
        if self.active_id is None:
            raise HTTPException(status_code=503, detail="Aucun modèle actif.")
        return self.versions[self.active_id]


def _artifact_path():
    from pathlib import Path

    return Path(ARTIFACTS_DIR)


state = State()


def require_internal_key(x_internal_key: str | None = Depends(api_key_header)) -> str:
    if not x_internal_key or not hmac.compare_digest(x_internal_key, INTERNAL_KEY):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="En-tête X-Internal-Key manquant ou invalide.",
        )
    return x_internal_key


def _frame(payload: PredictRequest) -> "Any":
    import pandas as pd

    return pd.DataFrame([payload.model_dump()], columns=FEATURE_COLUMNS)


def _category(score: int) -> str:
    return "CHAUD" if score >= 70 else ("TIEDE" if score >= 40 else "FROID")


def _factors(payload: PredictRequest, probability: float) -> list[dict[str, Any]]:
    """Trois facteurs explicables les plus influents pour ce lead."""
    amount = payload.estimatedAmount or 0.0
    candidates = [
        {
            "name": "estimatedAmount",
            "value": amount,
            "impact": round(min(1.0, amount / 100000.0) * (0.5 if probability >= 0.5 else -0.5), 4),
        },
        {
            "name": "stageId",
            "value": payload.stageId,
            "impact": round((payload.stageId - 3) * 0.15, 4),
        },
        {
            "name": "daysSinceLastActivity",
            "value": payload.daysSinceLastActivity,
            "impact": round(-min(1.0, payload.daysSinceLastActivity / 60.0) * 0.3, 4),
        },
        {
            "name": "outboundCount",
            "value": payload.outboundCount,
            "impact": round(min(3, payload.outboundCount) * 0.08, 4),
        },
        {
            "name": "contactCompleteness",
            "value": int(bool(payload.hasEmail)) + int(bool(payload.hasPhone)) + int(bool(payload.hasCompany)),
            "impact": round(
                (int(bool(payload.hasEmail)) + int(bool(payload.hasPhone)) + int(bool(payload.hasCompany)) - 1.5)
                * 0.12,
                4,
            ),
        },
    ]
    candidates.sort(key=lambda item: abs(item["impact"]), reverse=True)
    return candidates[:3]


def _to_knn_frame(payload: PredictRequest) -> "Any":
    """Adapte les features CRM au schéma en 6 colonnes de ``knn_leads.joblib``."""
    import pandas as pd

    activity = "recent" if payload.daysSinceLastActivity <= 7 else (
        "warm" if payload.daysSinceLastActivity <= 30 else "cold"
    )
    return pd.DataFrame(
        [
            {
                "Lead Source": KNN_SOURCE_MAP.get(payload.source.lower(), "Inconnu"),
                "City": KNN_CITY_MAP.get(payload.city, "Inconnu"),
                "Last Activity": KNN_ACTIVITY_MAP[activity],
                "TotalVisits": float(payload.outboundCount),
                "Total Time Spent on Website": float(
                    (int(bool(payload.hasEmail)) + int(bool(payload.hasPhone)) + int(bool(payload.hasCompany)))
                    * 150
                    + payload.stageId * 40
                ),
                "Page Views Per Visit": float(max(1, payload.outboundCount)),
            }
        ]
    )


def _predict_one(payload: PredictRequest) -> dict[str, Any]:
    model = state.active()
    frame = _to_knn_frame(payload) if model.get("source") == "knn_leads.joblib" else _frame(payload)
    probability = float(model["pipeline"].predict_proba(frame)[0, 1])
    score = int(round(max(0.0, min(1.0, probability)) * 100))
    return {
        "probability": round(probability, 4),
        "score": score,
        "category": _category(score),
        "factors": _factors(payload, probability),
        "version": model["version"],
    }


@app.get("/api/v1/health")
@app.get("/health")
def health(_: str = Depends(require_internal_key)) -> dict[str, Any]:
    return {
        "status": "ok",
        "activeVersion": state.active_id,
        "sgdSamples": state.sgd_samples,
        "timestamp": datetime.now(timezone.utc).isoformat(),
    }


@app.get("/api/v1/models")
@app.get("/models")
def models(_: str = Depends(require_internal_key)) -> dict[str, Any]:
    return {
        "activeId": state.active_id,
        "items": [
            {k: v for k, v in item.items() if k != "pipeline"}
            for item in state.versions.values()
        ],
    }


@app.post("/api/v1/predict")
@app.post("/predict")
def predict(payload: PredictRequest, _: str = Depends(require_internal_key)) -> dict[str, Any]:
    return _predict_one(payload)


@app.post("/api/v1/predict/batch")
@app.post("/predict/batch")
def predict_batch(
    payload: PredictBatchRequest, _: str = Depends(require_internal_key)
) -> dict[str, Any]:
    return {"items": [_predict_one(item) for item in payload.items]}


@app.post("/api/v1/score", status_code=status.HTTP_200_OK)
@app.post("/score", status_code=status.HTTP_200_OK)
def score_alias(payload: dict[str, Any], _: str = Depends(require_internal_key)) -> dict[str, Any]:
    """Alias du contrat MlClient V1 : attend ``score`` et ``category``."""
    result = _predict_one(PredictRequest(**payload))
    return {
        "score": result["score"],
        "category": result["category"],
        "probability": result["probability"],
        "modelVersion": result["version"],
    }


@app.post("/api/v1/learn")
@app.post("/learn")
def learn(payload: LearnRequest, _: str = Depends(require_internal_key)) -> dict[str, Any]:
    """Mise à jour incrémentale du SGDClassifier via partial_fit."""
    if state.sgd is None:
        raise HTTPException(status_code=503, detail="Modèle incrémental indisponible.")
    X = state.sgd_preprocessor.transform(_frame(payload))
    y = np.array([payload.won], dtype=int)
    state.sgd.partial_fit(X, y, classes=np.array([0, 1]))
    state.sgd_samples += 1
    return {"learned": True, "samples": state.sgd_samples}


@app.post("/api/v1/train", status_code=status.HTTP_202_ACCEPTED)
@app.post("/train", status_code=status.HTTP_202_ACCEPTED)
def start_training(_: str = Depends(require_internal_key)) -> dict[str, Any]:
    """Lance un réentraînement asynchrone des modèles et retourne un job_id."""
    job_id = str(uuid.uuid4())
    state.jobs[job_id] = {"job_id": job_id, "status": "pending", "createdAt": datetime.now(timezone.utc).isoformat()}
    _run_training(job_id)
    return state.jobs[job_id]


def _run_training(job_id: str) -> None:
    job = state.jobs[job_id]
    job["status"] = "running"
    try:
        report = train(output_dir=_artifact_path(), cv_folds=5)
        version_id = report["modelVersion"]
        state.versions[version_id] = {
            "id": version_id,
            "version": version_id,
            "status": "candidate",
            "auc": report["auc"],
            "metrics": report["metrics"],
            "allMetrics": report["models"],
            "primaryModel": PRIMARY_MODEL,
            "trainedAt": report["trainedAt"],
            "pipeline": joblib.load(_artifact_path() / "models" / f"{PRIMARY_MODEL}.joblib"),
        }
        job.update({"status": "completed", "modelVersion": version_id, "metrics": report["metrics"]})
    except Exception as exc:  # noqa: BLE001
        job.update({"status": "failed", "error": str(exc)})


@app.get("/api/v1/train/{job_id}")
@app.get("/train/{job_id}")
def train_status(job_id: str, _: str = Depends(require_internal_key)) -> dict[str, Any]:
    job = state.jobs.get(job_id)
    if job is None:
        raise HTTPException(status_code=404, detail="Job introuvable.")
    return job


@app.post("/api/v1/models/{model_id}/activate")
@app.post("/models/{model_id}/activate")
@app.post("/api/v1/retrain")
@app.post("/retrain")
def activate_model(model_id: str | None = None, _: str = Depends(require_internal_key)) -> dict[str, Any]:
    """Active une version uniquement si son AUC >= AUC de la version active."""
    if model_id is None or model_id.startswith("ml-"):
        # Compatibilité MlClient V1 (/retrain) : renvoie la version active.
        active = state.active()
        return {"modelVersion": active["version"], "version": active["version"], "metrics": active["metrics"]}

    candidate = state.versions.get(model_id)
    if candidate is None:
        raise HTTPException(status_code=404, detail="Version introuvable.")
    active = state.active()
    if candidate["auc"] < active["auc"]:
        raise HTTPException(
            status_code=status.HTTP_409_CONFLICT,
            detail=f"AUC insuffisant ({candidate['auc']} < {active['auc']}) : activation refusée.",
        )

    for item in state.versions.values():
        item["status"] = "active" if item["id"] == model_id else "archived"
    state.active_id = model_id
    return {"activated": candidate["id"], "auc": candidate["auc"], "previous": active["id"]}
