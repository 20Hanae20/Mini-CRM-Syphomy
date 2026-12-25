# Validation V1 — Rejeu T01 à T12 et démonstration sur PC neuf

## Démarrage en une commande (PC neuf)

```bash
docker compose up -d --build
docker compose ps
```

Vérification de santé :

```bash
curl http://localhost:8000/api/v1/health
# {"status":"ok"}
```

Comptes de démonstration chargés automatiquement par `AppFixtures` :
`admin@crm.ma` / `Admin123`, `commercial@crm.ma` / `Commercial123`.

## Rejeu des scénarios T01 à T12 (module B/C par un autre membre)

La collection [`postman_collection.json`](postman_collection.json) contient chaque scénario
avec des scripts de récupération automatique du `accessToken`, du `refreshToken`, du
`leadId` et du `mercureToken`. Elle a été rejouée contre l'API réelle avec MySQL 8.4.3 :

| Scénario | Résultat | Contrôle |
| --- | --- | --- |
| T01 | OK | Login admin + `GET /leads` paginé (80 leads de fixtures) |
| T02 | OK | 422 contact incomplet, 201 création, 409 doublon, `duplicate-check` |
| T03 | OK | Détail lead, 409 version périmée, anonymisation, suppression logique |
| T04 | OK | 6 étapes, board Kanban, `PATCH /leads/{id}/stage` (`toStageId`) |
| T05 | OK | `GET`/`PUT /settings/scoring` |
| T06 | OK | Export CSV (`;`, BOM, neutralisation formules) |
| T07 | OK | Modes d'assignation, assignation simple/masse, historique |
| T08 | OK | Création avec contact incomplet rejetée (422) |
| T09 | OK | Voter commercial (403 sur `ASSIGN`), version optimiste |
| T10 | OK | Modèle CSV + import multipart et rapport |
| T11 | OK | `POST /public/leads` avec `X-API-Key`, `accepted: true` |
| T12 | OK | Interaction (`summary` requis), relances, notifications, `read-all` |

Parcours transverses vérifiés : création d'utilisateur visible dans `GET /audit-logs`
(`CREATION_UTILISATEUR`), `GET /dashboard/summary`, `GET /notifications/mercure-token`
(topic privé + JWT), rafraîchissement du jeton (`/auth/refresh`) et déconnexion
(`/auth/logout`).

## Notes de contrat vérifiées pendant le rejeu

- `PATCH /api/v1/leads/{id}/stage` attend `{toStageId, version, ...}` (et non `stageId`).
- `POST /api/v1/leads/{leadId}/interactions` attend `{type, direction, summary}`.

Ces deux points sont reflétés dans `docs/contrat-api.md` et la collection Postman.

## CI

Les deux jobs GitHub Actions (`backend` : cs-fixer, phpstan, migrations, PHPUnit ;
`frontend` : lint, tests Vitest, build) sont verts sur la version livrée.
