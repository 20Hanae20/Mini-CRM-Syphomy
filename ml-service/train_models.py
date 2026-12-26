#!/usr/bin/env python3
"""Entraîne les trois modèles de scoring des leads et sauvegarde métriques + joblib.

Pipeline : imputation (médiane / mode) -> OneHot -> mise à l'échelle -> classifieur.
Modèles : régression logistique, Random Forest (principal), HistGradientBoosting.
Découpage 80/20 stratifié + validation croisée 5 plis sur le jeu d'entraînement.

Aucune variable d'identification du commercial assigné n'est utilisée.
"""

from __future__ import annotations

import argparse
import json
from datetime import datetime, timezone
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.ensemble import HistGradientBoostingClassifier, RandomForestClassifier
from sklearn.impute import SimpleImputer
from sklearn.linear_model import LogisticRegression
from sklearn.neighbors import KNeighborsClassifier
from sklearn.metrics import (
    accuracy_score,
    confusion_matrix,
    f1_score,
    precision_score,
    recall_score,
    roc_auc_score,
)
from sklearn.model_selection import StratifiedKFold, cross_val_score, train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder, StandardScaler

from generate_synthetic_leads import FEATURE_COLUMNS, generate_leads

NUMERIC_FEATURES = [
    "stageId",
    "estimatedAmount",
    "outboundCount",
    "hasEmail",
    "hasPhone",
    "hasCompany",
    "daysSinceCreated",
    "daysSinceLastActivity",
]
CATEGORICAL_FEATURES = ["source", "city"]
PRIMARY_MODEL = "random_forest"
TARGET = "won"


def build_preprocessor(scale: bool = True) -> ColumnTransformer:
    """Préprocessing partagé : imputation, OneHot et mise à l'échelle."""
    numeric_steps = [("imputer", SimpleImputer(strategy="median"))]
    if scale:
        numeric_steps.append(("scaler", StandardScaler()))

    return ColumnTransformer(
        transformers=[
            ("num", Pipeline(numeric_steps), NUMERIC_FEATURES),
            (
                "cat",
                Pipeline(
                    [
                        ("imputer", SimpleImputer(strategy="most_frequent")),
                        (
                            "onehot",
                            OneHotEncoder(handle_unknown="ignore", sparse_output=False),
                        ),
                    ]
                ),
                CATEGORICAL_FEATURES,
            ),
        ],
        remainder="drop",
        verbose_feature_names_out=False,
    )


def build_models() -> dict[str, Pipeline]:
    """Retourne les trois pipelines nommés."""
    return {
        "logistic_regression": Pipeline(
            [
                ("preprocessor", build_preprocessor(scale=True)),
                (
                    "classifier",
                    LogisticRegression(max_iter=1000, class_weight="balanced", random_state=42),
                ),
            ]
        ),
        "random_forest": Pipeline(
            [
                ("preprocessor", build_preprocessor(scale=True)),
                (
                    "classifier",
                    RandomForestClassifier(
                        n_estimators=200,
                        max_depth=12,
                        min_samples_leaf=5,
                        class_weight="balanced_subsample",
                        n_jobs=-1,
                        random_state=42,
                    ),
                ),
            ]
        ),
        "hist_gradient_boosting": Pipeline(
            [
                ("preprocessor", build_preprocessor(scale=True)),
                (
                    "classifier",
                    HistGradientBoostingClassifier(
                        max_iter=150,
                        max_depth=5,
                        learning_rate=0.06,
                        l2_regularization=1.0,
                        random_state=42,
                    ),
                ),
            ]
        ),
        # Modèle de référence fourni par l'équipe (knn_leads.joblib),
        # réentraîné sur le même pipeline pour compatibilité scikit-learn >= 1.8.
        "knn": Pipeline(
            [
                ("preprocessor", build_preprocessor(scale=True)),
                ("classifier", KNeighborsClassifier(n_neighbors=15, weights="distance", n_jobs=-1)),
            ]
        ),
    }


def evaluate(y_true: np.ndarray, y_pred: np.ndarray, y_proba: np.ndarray) -> dict:
    """Calcule l'ensemble des métriques demandées."""
    tn, fp, fn, tp = confusion_matrix(y_true, y_pred, labels=[0, 1]).ravel()
    return {
        "auc": round(float(roc_auc_score(y_true, y_proba)), 4),
        "precision": round(float(precision_score(y_true, y_pred, zero_division=0)), 4),
        "recall": round(float(recall_score(y_true, y_pred, zero_division=0)), 4),
        "f1": round(float(f1_score(y_true, y_pred, zero_division=0)), 4),
        "accuracy": round(float(accuracy_score(y_true, y_pred)), 4),
        "confusion_matrix": {
            "tn": int(tn),
            "fp": int(fp),
            "fn": int(fn),
            "tp": int(tp),
        },
    }


def train(
    data: pd.DataFrame | None = None,
    output_dir: Path = Path(__file__).parent / "artifacts",
    test_size: float = 0.2,
    cv_folds: int = 5,
    seed: int = 42,
) -> dict:
    """Entraîne, évalue et persiste les trois modèles."""
    df = data if data is not None else generate_leads(n=4000, seed=seed)
    missing = [col for col in FEATURE_COLUMNS + [TARGET] if col not in df.columns]
    if missing:
        raise ValueError(f"Colonnes manquantes dans les données : {missing}")

    X = df[FEATURE_COLUMNS]
    y = df[TARGET].astype(int)
    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=test_size, stratify=y, random_state=seed
    )
    cv = StratifiedKFold(n_splits=cv_folds, shuffle=True, random_state=seed)

    output_dir.mkdir(parents=True, exist_ok=True)
    models_dir = output_dir / "models"
    models_dir.mkdir(parents=True, exist_ok=True)

    version = "v2-a1-" + datetime.now(timezone.utc).strftime("%Y%m%d%H%M%S")
    report: dict = {
        "modelVersion": version,
        "trainedAt": datetime.now(timezone.utc).isoformat(),
        "primaryModel": PRIMARY_MODEL,
        "features": FEATURE_COLUMNS,
        "excludedFeatures": ["commercialId", "assignedCommercial", "assignedUserId"],
        "dataset": {
            "rows": int(len(df)),
            "trainRows": int(len(X_train)),
            "testRows": int(len(X_test)),
            "wonRate": round(float(y.mean()), 4),
            "testSize": test_size,
            "cvFolds": cv_folds,
            "seed": seed,
        },
        "models": {},
    }

    for name, pipeline in build_models().items():
        cv_scores = cross_val_score(
            pipeline, X_train, y_train, cv=cv, scoring="roc_auc", n_jobs=1
        )
        pipeline.fit(X_train, y_train)
        y_pred = pipeline.predict(X_test)
        y_proba = pipeline.predict_proba(X_test)[:, 1]
        metrics = evaluate(y_test.to_numpy(), y_pred, y_proba)
        metrics["cvAucMean"] = round(float(cv_scores.mean()), 4)
        metrics["cvAucStd"] = round(float(cv_scores.std()), 4)
        report["models"][name] = metrics

        joblib.dump(pipeline, models_dir / f"{name}.joblib")

    report["auc"] = report["models"][PRIMARY_MODEL]["auc"]
    report["metrics"] = report["models"][PRIMARY_MODEL]

    (output_dir / "metrics.json").write_text(
        json.dumps(report, indent=2, ensure_ascii=False) + "\n", encoding="utf-8"
    )
    return report


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--data", type=Path, help="CSV de leads clos (sinon généré).")
    parser.add_argument("--output", type=Path, default=Path(__file__).parent / "artifacts")
    parser.add_argument("--seed", type=int, default=42)
    args = parser.parse_args()

    df = pd.read_csv(args.data) if args.data else None
    report = train(data=df, output_dir=args.output, seed=args.seed)
    print(json.dumps(report, indent=2, ensure_ascii=False))


if __name__ == "__main__":
    main()
