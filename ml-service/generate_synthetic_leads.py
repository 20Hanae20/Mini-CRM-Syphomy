#!/usr/bin/env python3
"""Génère des leads clos synthétiques pour l'entraînement du scoring V2.

Les colonnes reprennent exactement le contrat ``LeadScoringService::features()``
côté Back-end. Le commercial assigné est volontairement exclu : le modèle ne doit
pas apprendre de biais lié à la personne qui traite le lead.

Le taux de conversion est généré par un logit latent avec bruit logistique
calibré, de façon à obtenir un AUC réaliste (~0,80 à 0,88) plutôt qu'un jeu
trivialement séparable.
"""

from __future__ import annotations

import argparse
import json
from pathlib import Path

import numpy as np
import pandas as pd

FEATURE_COLUMNS = [
    "stageId",
    "estimatedAmount",
    "outboundCount",
    "source",
    "city",
    "hasEmail",
    "hasPhone",
    "hasCompany",
    "daysSinceCreated",
    "daysSinceLastActivity",
]

SOURCES = ["web", "phone", "email", "referral", "import_csv", "public_form"]
CITIES = [
    "Casablanca",
    "Rabat",
    "Marrakech",
    "Tanger",
    "Fès",
    "Agadir",
    "Meknès",
    "Oujda",
    "Kénitra",
    "Tétouan",
]


def generate_leads(n: int = 4000, seed: int = 42, noise: float = 0.75) -> pd.DataFrame:
    """Retourne ``n`` leads clos avec la cible binaire ``won``."""
    rng = np.random.default_rng(seed)

    source = rng.choice(SOURCES, size=n, p=[0.22, 0.18, 0.16, 0.12, 0.18, 0.14])
    city = rng.choice(CITIES, size=n)
    has_email = rng.binomial(1, 0.88, size=n)
    has_phone = rng.binomial(1, 0.80, size=n)
    has_company = rng.binomial(1, 0.72, size=n)

    # Montant log-normal (en MAD), avec quelques valeurs manquantes (5 %).
    estimated_amount = np.round(rng.lognormal(mean=10.4, sigma=0.85, size=n), 2)
    estimated_amount[rng.random(n) < 0.05] = np.nan

    outbound_count = rng.poisson(lam=2.2, size=n).clip(0, 12)
    days_since_created = rng.integers(1, 180, size=n)
    days_since_last_activity = np.minimum(
        days_since_created, rng.gamma(shape=2.0, scale=9.0, size=n).astype(int)
    )

    # Stage du pipeline au moment de la clôture (1..6) : corrélé mais bruité.
    stage_prob = np.array([0.06, 0.10, 0.16, 0.22, 0.26, 0.20])
    stage_id = rng.choice([1, 2, 3, 4, 5, 6], size=n, p=stage_prob)

    # Logit latent : signal métier réaliste + interactions + bruit.
    source_effect = pd.Series(source).map(
        {
            "referral": 1.15,
            "public_form": 0.45,
            "phone": 0.30,
            "web": 0.15,
            "email": -0.10,
            "import_csv": -0.55,
        }
    ).to_numpy()
    city_effect = pd.Series(city).map(
        {
            "Casablanca": 0.30,
            "Rabat": 0.22,
            "Marrakech": 0.05,
            "Tanger": 0.08,
            "Fès": -0.05,
            "Agadir": -0.10,
            "Meknès": -0.18,
            "Oujda": -0.25,
            "Kénitra": -0.12,
            "Tétouan": -0.20,
        }
    ).to_numpy()
    amount_effect = 0.90 * np.tanh((np.nan_to_num(estimated_amount, nan=25000) - 25000) / 60000)
    contact_effect = 0.55 * has_email + 0.65 * has_phone + 0.35 * has_company
    activity_effect = -0.28 * np.log1p(days_since_last_activity)
    stage_effect = 0.42 * (stage_id - 3)
    # Effet non-linéaire modéré : trop de relances sans réponse récente = signal négatif.
    fatigue_effect = -0.18 * np.maximum(0, outbound_count - 4) * (
        days_since_last_activity > 14
    )

    logit = (
        -2.75
        + 2.4 * source_effect
        + 1.8 * city_effect
        + 2.2 * amount_effect
        + 2.0 * contact_effect
        + 1.6 * activity_effect
        + 2.2 * stage_effect
        + 1.5 * fatigue_effect
        + rng.logistic(scale=noise, size=n)
    )
    probability = 1.0 / (1.0 + np.exp(-logit))
    won = rng.binomial(1, probability)

    df = pd.DataFrame(
        {
            "stageId": stage_id,
            "estimatedAmount": estimated_amount,
            "outboundCount": outbound_count,
            "source": source,
            "city": city,
            "hasEmail": has_email,
            "hasPhone": has_phone,
            "hasCompany": has_company,
            "daysSinceCreated": days_since_created,
            "daysSinceLastActivity": days_since_last_activity,
            "won": won,
        }
    )

    # Quelques valeurs manquantes sur les binaires pour tester l'imputation.
    for col, rate in (("hasEmail", 0.02), ("hasPhone", 0.02), ("hasCompany", 0.03)):
        df[col] = df[col].astype(float)
        df.loc[rng.random(n) < rate, col] = np.nan

    return df[FEATURE_COLUMNS + ["won"]].sample(frac=1.0, random_state=seed).reset_index(drop=True)


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--n", type=int, default=4000, help="Nombre de leads clos (3000 à 5000).")
    parser.add_argument("--seed", type=int, default=42, help="Graine reproductible.")
    parser.add_argument("--noise", type=float, default=1.35, help="Échelle du bruit logistique.")
    parser.add_argument(
        "--output",
        type=Path,
        default=Path(__file__).parent / "data" / "synthetic_leads.csv",
        help="Chemin du CSV généré.",
    )
    args = parser.parse_args()

    if not 3000 <= args.n <= 5000:
        parser.error("--n doit être compris entre 3000 et 5000")

    df = generate_leads(n=args.n, seed=args.seed, noise=args.noise)
    args.output.parent.mkdir(parents=True, exist_ok=True)
    df.to_csv(args.output, index=False)

    summary = {
        "rows": int(len(df)),
        "won_rate": round(float(df["won"].mean()), 4),
        "columns": list(df.columns),
        "excluded_columns": ["commercialId", "assignedCommercial", "assignedUserId"],
        "seed": args.seed,
        "output": str(args.output),
    }
    print(json.dumps(summary, indent=2, ensure_ascii=False))


if __name__ == "__main__":
    main()
