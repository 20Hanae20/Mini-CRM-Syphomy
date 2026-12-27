# Recette V1 — Scénarios de bout en bout (T01–T12)

Exécuté contre la stack Docker (`http://localhost:8000/api/v1`, MySQL 8.4, Mailpit, Mercure, Front-end `http://localhost:3000`).

## Résultats E2E (12/12 PASS)

| Scénario | Périmètre | Résultat | Détail observé |
|---|---|---|---|
| **T01** | Auth login Admin/Commercial, `/auth/me`, refresh, compte désactivé `403` | PASS | Admin/Commercial `200`, Refresh `200`, `karim.bennani@crm.ma` `403` |
| **T02** | Inscription `/auth/register`, liste `/users`, `/auth/forgot-password` | PASS | Register `201`, liste utilisateurs paginée `200` |
| **T03** | Profil `PATCH /auth/me` & mot de passe actuel erroné | PASS | Profil mis à jour `200`, mauvais mot de passe rejeté `422` |
| **T04** | Paramètres d'affectation & Journal d'audit | PASS | Mode `ROUND_ROBIN` `200`, `/audit-logs` `200` |
| **T05** | Liste des leads, filtres & paramètres de scoring | PASS | Liste paginée `200`, seuil scoring `25000` |
| **T06** | Étapes du pipeline & tableau Kanban | PASS | `/pipeline/stages` `200`, `/pipeline/board` `200` |
| **T07** | Détail lead & export CSV | PASS | `/leads/{id}` `200`, `/export/leads` CSV `200` |
| **T08** | Création lead, rejet sans contact (`422`) & doublon (`409`) | PASS | Lead créé `201`, sans contact `422`, doublon `409` |
| **T09** | Réassignation, détection doublon & transition Kanban avec `version` | PASS | Réassigné `200`, déplacé à l'étape 2 (`toStageId`) `200` |
| **T10** | Import CSV multipart (`/leads/import`) | PASS | Traitement multipart `200` avec rapport lignes valides/rejetées |
| **T11** | Formulaire public Web-to-Lead (`/public/leads`) & honeypot | PASS | Clé `atlascrm_pub_demo_2026` `200`, honeypot `200` |
| **T12** | Interactions, relances, tâches CRUD, notifications & dashboard | PASS | Tous les endpoints `200`/`201` |

## Tests unitaires & lint Front-end

- `npm run lint` (`eslint src && tsc --noEmit`) : PASS
- `npm test` (`vitest run`) : 29 fichiers, 99 tests PASS
