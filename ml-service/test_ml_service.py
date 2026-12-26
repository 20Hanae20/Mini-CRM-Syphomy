"""Tests de non-régression du service ML (données synthétiques + entraînement)."""

from __future__ import annotations

import json
from pathlib import Path

import joblib
import pandas as pd

from generate_synthetic_leads import FEATURE_COLUMNS, generate_leads
from train_models import PRIMARY_MODEL, build_models, train


def test_generate_leads_shape_and_no_commercial_column() -> None:
    df = generate_leads(n=3000, seed=7)
    assert len(df) == 3000
    assert list(df.columns) == FEATURE_COLUMNS + ["won"]
    assert set(df["won"].unique()) == {0, 1}
    assert not any("commercial" in col.lower() or "user" in col.lower() for col in df.columns)


def test_preprocessor_handles_missing_values() -> None:
    df = generate_leads(n=100, seed=1)
    X = df[FEATURE_COLUMNS]
    for name, pipeline in build_models().items():
        transformed = pipeline.named_steps["preprocessor"].fit_transform(X)
        assert transformed.shape[0] == len(X)
        assert name in build_models()


def test_train_writes_metrics_and_joblib(tmp_path: Path) -> None:
    df = generate_leads(n=3000, seed=42)
    report = train(data=df, output_dir=tmp_path, cv_folds=3)

    assert report["primaryModel"] == PRIMARY_MODEL
    assert set(report["models"]) == {
        "logistic_regression",
        "random_forest",
        "hist_gradient_boosting",
        "knn",
    }
    assert 0.80 <= report["auc"] <= 0.95

    metrics_file = tmp_path / "metrics.json"
    assert metrics_file.is_file()
    saved = json.loads(metrics_file.read_text(encoding="utf-8"))
    assert saved["auc"] == report["auc"]
    for metrics in report["models"].values():
        for key in ("auc", "precision", "recall", "f1", "accuracy", "confusion_matrix"):
            assert key in metrics
        assert set(metrics["confusion_matrix"]) == {"tn", "fp", "fn", "tp"}
        assert metrics["cvAucMean"] > 0.7

    for name in report["models"]:
        model_file = tmp_path / "models" / f"{name}.joblib"
        assert model_file.is_file()
        pipeline = joblib.load(model_file)
        proba = pipeline.predict_proba(df[FEATURE_COLUMNS].head(10))[:, 1]
        assert proba.shape == (10,)


def test_generated_csv_roundtrip(tmp_path: Path) -> None:
    df = generate_leads(n=3000, seed=11)
    csv = tmp_path / "leads.csv"
    df.to_csv(csv, index=False)
    loaded = pd.read_csv(csv)
    pd.testing.assert_frame_equal(df, loaded)
