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

## Routes exposées

| Méthode | Route | Réponse |
|---|---|---|
| GET | `/api/v1/health` | État du service |
| GET | `/api/v1/auth/me` | Utilisateur courant |
| GET | `/api/v1/users` | Liste paginée des utilisateurs |
| GET | `/api/v1/follow-ups` | Relances, tâches et leads associés |
| GET | `/api/v1/notifications` | Notifications de l'utilisateur courant |

Le détail des paramètres et réponses est publié dans OpenAPI sur `/api/doc`.
