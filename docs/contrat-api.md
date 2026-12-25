# Contrat d'API Mini-CRM

Version actuelle : `/api/v1`. La documentation interactive est disponible sur `/api/doc`.

## Conventions communes

- Les corps et propriétés JSON sont en `camelCase`.
- Les dates sont des chaînes ISO 8601 en UTC, terminées par `Z`.
- Tous les identifiants sont renvoyés en chaînes, y compris les identifiants numériques.
- `stageId` est un entier compris entre 1 et 6.
- Les données utilisateur ne contiennent jamais `password_hash`.
- Les erreurs `400`, `401`, `403`, `404`, `409`, `422` et `429` utilisent la forme `{"code":"HTTP_409","message":"..."}`. Les informations disponibles `existingLead`, `conflictVersion` et `retryAfter` sont ajoutées à la racine.
- Le navigateur est autorisé depuis `http://localhost:3000` uniquement. Les en-têtes `Authorization` et `X-API-Key` sont autorisés.

## Utilisateur

Les réponses utilisateur contiennent exactement les champs publics suivants :

```json
{
  "id": "12",
  "firstName": "Hanae",
  "lastName": "Example",
  "email": "hanae@example.test",
  "role": "ROLE_COMMERCIAL",
  "phone": "+212600000000",
  "city": "Rabat",
  "isActive": true,
  "approvalStatus": "APPROVED",
  "createdAt": "2026-01-10T08:00:00Z"
}
```

## Lead

Le normalizer de lead expose les champs partagés avec le front : `estimatedAmount`, `assigneeId`, `notes`, `score`, `scoreCategory`, `outboundCount`, `isAnonymized` et `consentAt`, ainsi que les champs usuels `id`, `firstName`, `lastName`, `company`, `email`, `phone`, `stageId`, `createdAt` et `updatedAt`.

## Liste paginée

`GET /api/v1/users` accepte `page` (défaut 1) et `limit` (défaut 20, maximum 100). Le résultat suit ce format ; `items` et `users` contiennent la page courante :

```json
{
  "items": [],
  "total": 0,
  "page": 1,
  "limit": 20,
  "totalPages": 0,
  "users": []
}
```

## Routes du contrat

Toutes les routes sont préfixées par `/api/v1`. Les exemples de corps utilisent les noms `camelCase`. Les paramètres de requête sont transmis dans l'URL; les corps sont JSON, sauf l'import CSV (`multipart/form-data`). Les routes implémentées à ce jour sont marquées **active** et apparaissent dans OpenAPI.

### Santé et authentification

| Méthode | Route | Requête | Résultat |
|---|---|---|---|
| GET | `/health` | — | `{status}` (**active**) |
| POST | `/auth/register` | `{firstName, lastName, email, password}` | Confirmation de demande |
| POST | `/auth/login` | `{email, password}` | `{user, accessToken, refreshToken, expiresIn}` |
| POST | `/auth/refresh` | `{refreshToken}` | Nouveaux jetons |
| POST | `/auth/forgot-password` | `{email}` | Confirmation générique |
| POST | `/auth/reset-password` | `{token, password}` | Confirmation de réinitialisation |
| GET | `/auth/me` | Bearer token | Utilisateur courant (**active**) |
| PATCH | `/auth/me` | `{firstName, lastName}` | Utilisateur mis à jour |
| PUT | `/auth/me/password` | `{currentPassword, newPassword}` | Confirmation de changement |
| POST | `/auth/logout` | Bearer token | Confirmation de déconnexion |

### Utilisateurs et paramètres

| Méthode | Route | Requête | Résultat |
|---|---|---|---|
| GET | `/users` | `page`, `limit` | Liste paginée (**active**) |
| POST | `/users` | Champs du formulaire utilisateur | Utilisateur créé |
| PATCH | `/users/{id}` | Champs utilisateur à modifier | Utilisateur mis à jour |
| PATCH | `/users/{id}/status` | `{isActive}` | Statut mis à jour |
| DELETE | `/users/{id}` | — | Suppression/refus d'inscription |
| POST | `/users/{id}/reassign-leads` | `{toUserId}` | Résultat du transfert |
| GET | `/settings/scoring` | — | Paramètres de scoring |
| PUT | `/settings/scoring` | Paramètres de scoring | Paramètres enregistrés |
| GET | `/settings/assignment` | — | Mode et configuration d'affectation |
| PUT | `/settings/assignment` | `{mode}` | Configuration enregistrée |

### Leads, pipeline et affectations

| Méthode | Route | Requête | Résultat |
|---|---|---|---|
| GET | `/leads` | Filtres et pagination | `{items, total, page, limit, totalPages}` |
| POST | `/leads` | Champs du lead, dont `stageId` | Lead créé |
| GET | `/leads/{id}` | — | Détail du lead |
| PATCH | `/leads/{id}` | Champs du lead à modifier | Lead mis à jour |
| DELETE | `/leads/{id}` | — | Confirmation de suppression |
| POST | `/leads/{id}/anonymize` | — | Lead anonymisé |
| GET | `/leads/duplicate-check` | `email`, `phone`, `excludeId` optionnel | Résultat de détection |
| GET | `/export/leads` | Filtres de leads | Fichier CSV |
| POST | `/leads/import` | Champ multipart `file` (CSV) | Résumé de l'import |
| GET | `/pipeline/stages` | — | Étapes du pipeline |
| GET | `/pipeline/board` | — | Colonnes, leads et utilisateurs |
| PATCH | `/leads/{id}/stage` | `{toStageId, version, ...}` | Lead déplacé |
| PUT | `/leads/{id}/assignee` | `{assigneeId}` | Affectation mise à jour |
| POST | `/leads/bulk-assign` | `{leadIds, assigneeId, mode}` | Résultat des affectations |

### Interactions, relances et tâches

| Méthode | Route | Requête | Résultat |
|---|---|---|---|
| POST | `/leads/{leadId}/interactions` | Données d'interaction | Interaction créée |
| DELETE | `/interactions/{id}` | — | Suppression |
| GET | `/follow-ups` | — | Relances, tâches et leads (**active**) |
| PATCH | `/interactions/{id}/follow-up` | `{status: "DONE"}` ou `{dueAt}` | Relance mise à jour |
| POST | `/tasks` | Données de tâche | Tâche créée |
| PATCH | `/tasks/{id}` | Champs de tâche à modifier | Tâche mise à jour |
| DELETE | `/tasks/{id}` | — | Suppression |

### Tableau de bord, notifications et audit

| Méthode | Route | Requête | Résultat |
|---|---|---|---|
| GET | `/dashboard/summary` | `period` | Indicateurs du tableau de bord |
| GET | `/dashboard/by-source` | `period` | Répartition par source |
| GET | `/dashboard/by-user` | `period` | Classement des utilisateurs |
| GET | `/dashboard/trend` | `period` | Évolution temporelle |
| GET | `/dashboard/lost-reasons` | `period` | Répartition des motifs de perte |
| GET | `/notifications` | Bearer token | Notifications (**active**) |
| PATCH | `/notifications/{id}/read` | — | Notification lue |
| POST | `/notifications/read-all` | — | Notifications marquées comme lues |
| GET | `/audit-logs` | Filtres `entityType`, `search` | `[{id, actorId, actorName, action, entityType, entityId, entityLabel, before, after, createdAt}]` (**active**) |
| GET | `/notifications/mercure-token` | Bearer token | `{hubUrl, topic, token}` d'abonnement au topic privé (**active**) |
| GET | `/leads/{id}/assignments` | Bearer token | Historique des affectations du lead (**active**) |
| GET | `/imports/{id}` et `/imports/{id}/errors` | Bearer token | Rapport et erreurs d'import (**active**) |

### Formulaire public

| Méthode | Route | Requête | Résultat |
|---|---|---|---|
| POST | `/public/leads` | `{firstName, lastName, company, email, phone, city, notes, consentCndp, website}` et `X-API-Key` | Confirmation de soumission |

Les routes publiques ne transmettent pas le jeton Bearer. Les autres routes authentifiées utilisent `Authorization: Bearer <accessToken>`.

Le schéma OpenAPI des routes actuellement disponibles est publié sur [`/api/doc`](http://localhost:8000/api/doc) et en JSON sur [`/api/doc.json`](http://localhost:8000/api/doc.json).

## Livraison V1 (v1.0.0)

- Démarrage complet en une commande (migrations + fixtures + front réel) et scénarios T01 à T12 : voir le [`README.md`](../README.md) à la racine.
- Collection Postman prête à importer : [`postman_collection.json`](postman_collection.json).
- Notifications temps réel : chaque notification est publiée sur le topic privé `http://yallead.local/notifications/{userId}` via Mercure ; le front obtient un JWT d'abonnement par `GET /api/v1/notifications/mercure-token` et retombe sur un rechargement périodique si le hub est indisponible.
