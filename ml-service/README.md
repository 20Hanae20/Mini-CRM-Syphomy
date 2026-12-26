# V2-A1 — Service ML de scoring des leads

Entraînement supervisé du modèle de conversion des leads (cahier des charges section 9).

## Contrat de données

Les variables sont strictement alignées sur `LeadScoringService::features()` (Back-end) :

| Variable | Type | Description |
| --- | --- | --- |
| `stageId` | numérique | Étape du pipeline (1..6) |
| `estimatedAmount` | numérique | Montant estimé en MAD |
| `outboundCount` | numérique | Nombre de relances sortantes |
| `source` | catégorielle | Origine du lead |
| `city` | catégorielle | Ville |
| `hasEmail`, `hasPhone`, `hasCompany` | binaire | Présence des coordonnées |
| `daysSinceCreated` | numérique | Âge du lead en jours |
| `daysSinceLastActivity` | numérique | Jours depuis la dernière activité |
| `won` | cible | 1 = lead gagné, 0 = perdu |

**Le commercial assigné n'est jamais utilisé** (`commercialId`, `assignedCommercial`, `assignedUserId` exclus), afin d'éviter tout biais lié à l'attribution.

## Utilisation

```bash
pip install -r requirements.txt

# 1) Générer 4 000 leads clos synthétiques avec bruit (3000 à 5000 possibles)
python generate_synthetic_leads.py --n 4000 --seed 42

# 2) Entraîner les modèles et écrire les artefacts
python train_models.py

# 3) Tests
pytest -q
```

`--data <csv>` permet d'entraîner sur un jeu réel respectant le même schéma.

## Pipeline et modèles

- Préprocessing : `SimpleImputer` (médiane / mode) → `OneHotEncoder` (catégories) → `StandardScaler`.
- Découpage 80/20 stratifié + validation croisée 5 plis (AUC).
- Modèles :
  - `logistic_regression` (régression logistique),
  - `random_forest` (**modèle principal**, `primaryModel` dans `metrics.json`),
  - `hist_gradient_boosting`,
  - `knn` (modèle de référence fourni par l'équipe `knn_leads.joblib`, réentraîné sur le même pipeline pour compatibilité scikit-learn ≥ 1.8).

## Artefacts produits (`artifacts/`)

- `models/<nom>.joblib` : pipelines complets (préprocessing + classifieur), prêts pour `predict_proba`.
- `metrics.json` : `modelVersion`, `auc`, et pour chaque modèle `auc`, `precision`, `recall`, `f1`, `accuracy`, `confusion_matrix`, `cvAucMean`, `cvAucStd`.

Référence de calibration (`--n 4000 --seed 42`, bruit `0.75`) :

| Modèle | AUC test | AUC CV 5 plis |
| --- | --- | --- |
| logistic_regression | 0,8121 | 0,8230 |
| **random_forest (principal)** | **0,8003** | **0,8202** |
| hist_gradient_boosting | 0,7946 | 0,8153 |
| knn (référence) | 0,7679 | 0,7707 |

Les fichiers générés (`data/`, `artifacts/`) ne sont pas versionnés.

## Service FastAPI (V2-A2)

Démarrage local :

```bash
uvicorn app:app --host 0.0.0.0 --port 8000
```

Toutes les routes sont préfixées par `/api/v1` et exigent l'en-tête `X-Internal-Key`
(valeur par défaut en dev : `yallead-ml-internal-key`, surchargeable via `ML_INTERNAL_KEY`).

| Méthode | Route | Description |
| --- | --- | --- |
| GET | `/api/v1/health` | État du service, version active, nombre d'échantillons SGD |
| GET | `/api/v1/models` | Liste des versions et `activeId` |
| POST | `/api/v1/predict` | `{probability, score, category, factors:[3], version}` |
| POST | `/api/v1/predict/batch` | Prédictions multiples |
| POST | `/api/v1/train` | Lance un réentraînement asynchrone, retourne `job_id` |
| GET | `/api/v1/train/{job_id}` | Statut et métriques du job |
| POST | `/api/v1/learn` | Mise à jour incrémentale du `SGDClassifier` (`partial_fit`) |
| POST | `/api/v1/models/{id}/activate` | Active une version **uniquement si `AUC >= AUC actif`** (sinon `409`) |

Des alias sans préfixe (`/score`, `/retrain`, `/models/{version}/activate`, `/learn`, …)
sont conservés pour compatibilité avec `MlClient` côté Symfony. Le conteneur `ml` est
déclaré dans `docker-compose.yml` et branché via `ML_SERVICE_URL=http://ml:8000/api/v1`.

Tests : `pytest -q` (10 tests, dont `/predict` et l'en-tête de sécurité).
