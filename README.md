# Yallead — Mini-CRM B2B (V1)

Mini-CRM B2B pour agences, PME et mini-shops au Maroc : pipeline commercial en 6 étapes,
gestion des leads, utilisateurs et rôles, affectation intelligente, scoring, relances,
notifications temps réel (Mercure) et journal d'audit.

Version livrée : **v1.0.0**

## Prérequis

- Docker Desktop (Docker Compose v2) uniquement. Aucun PHP, Node ou MySQL local n'est nécessaire.

## Démarrage complet en une commande (PC neuf)

Depuis la racine du dépôt :

```bash
docker compose up -d --build
```

Cette unique commande :

1. construit l'image PHP 8.3 / Symfony 7.4,
2. démarre MySQL 8.4.3, Mailpit, Mercure, Nginx et le front Vite,
3. génère la paire de clés JWT,
4. exécute les migrations Doctrine,
5. charge les fixtures (`AppFixtures` : 5 utilisateurs, 6 étapes, 80 leads, interactions, tâches, paramètres),
6. lance le front en `VITE_API_MODE=real` branché sur l'API.

Attendre que `docker compose ps` affiche les services `Up` (le premier démarrage prend
quelques minutes pour `npm ci` et la construction de l'image PHP).

Arrêt :

```bash
docker compose down
```

Réinitialisation complète (base vide puis fixtures) :

```bash
docker compose down -v && docker compose up -d --build
```

## URLs et comptes de démonstration

| Service | URL |
| --- | --- |
| Application front (mode réel) | http://localhost:3000 |
| API REST (`/api/v1`) | http://localhost:8000/api/v1 |
| Santé API | http://localhost:8000/api/v1/health |
| Documentation OpenAPI (Swagger UI) | http://localhost:8000/api/doc |
| Schéma OpenAPI JSON | http://localhost:8000/api/doc.json |
| Mercure (SSE) | http://localhost:3001/.well-known/mercure |
| Mailpit | http://localhost:8025 |

| Rôle | Email | Mot de passe |
| --- | --- | --- |
| Administrateur | `admin@crm.ma` | `Admin123` |
| Commercial | `commercial@crm.ma` | `Commercial123` |
| Commercial | `youssef.amrani@crm.ma` | `Commercial123` |
| Commercial | `nadia.tazi@crm.ma` | `Commercial123` |
| Commercial désactivé | `karim.bennani@crm.ma` | `Commercial123` |

Clé publique du formulaire Web-to-Lead : `test-public-api-key` (en-tête `X-API-Key`).

## Scénarios de démonstration T01 à T12

Chaque scénario peut être rejoué dans l'interface ou via la collection Postman
[`docs/postman_collection.json`](docs/postman_collection.json). Les variables `baseUrl`,
`accessToken`, `refreshToken`, `leadId` et `userId` sont renseignées automatiquement.

| Scénario | Parcours | Point de contrôle |
| --- | --- | --- |
| T01 | Login admin + `GET /api/v1/leads` (filtres, tri, pagination) | Liste paginée, token Bearer émis |
| T02 | `POST /api/v1/leads` avec contact manquant, puis création valide + doublon | 422 puis 201 puis 409 avec `existingLead` |
| T03 | `GET /api/v1/leads/{id}`, `PATCH` (stale version), `POST /anonymize`, `DELETE` | Version optimiste 409, anonymisation RGPD, soft delete |
| T04 | `GET /api/v1/pipeline/stages`, `GET /api/v1/pipeline/board`, `PATCH /leads/{id}/stage` | 6 colonnes, transitions légales uniquement |
| T05 | `GET`/`PUT /api/v1/settings/scoring`, score des leads | Seuil et rétention recalculent les scores |
| T06 | `GET /api/v1/export/leads` | CSV avec BOM, séparateur `;`, neutralisation des formules |
| T07 | `GET`/`PUT /api/v1/settings/assignment`, `PUT /leads/{id}/assignee`, `POST /leads/bulk-assign` | 3 modes (manuel, tour de rôle, équilibrage), journalisation |
| T08 | Création de lead via API / formulaire avec contact incomplet | 422 sans création |
| T09 | Attribution par un commercial + vérification doublon + version périmée | Voter `ASSIGN`, 409 sur version obsolète |
| T10 | `POST /api/v1/leads/import` (CSV 90 valides / 10 invalides) + rapports | `successRows=90`, `errorRows=10`, rapport consultable |
| T11 | `POST /api/v1/public/leads` avec `X-API-Key` | Lead public créé, notification envoyée, honeypot ignoré |
| T12 | Interactions, relances en retard, tâches et `GET /api/v1/follow-ups` | Passage automatique à « Contacté », buckets T12, notifications |

### Parcours transverses (modules A et C)

- **Comptes et audit (A3–A7)** : créer un utilisateur dans ` Administration > Utilisateurs `,
  vérifier qu'il apparaît dans ` Administration > Audit ` avec l'action `CREATION_UTILISATEUR`
  et le comparatif Avant/Après, puis tester le changement de mode d'assignation et la
  réassignation de portefeuille.
- **Notifications temps réel (A8 / C5)** : ouvrir une session commerciale
  (`commercial@crm.ma`) et, depuis une autre session admin, assigner un nouveau lead à ce
  commercial : la cloche s'incrémente **sans recharger la page** grâce à l'abonnement
  Mercure sur un topic privé. Si le hub Mercure est arrêté, la topbar bascule
  automatiquement sur un rechargement périodique de 15 s.
- **Tableau de bord (C6)** : `GET /api/v1/dashboard/summary`, `by-source`, `by-user`,
  `trend`, `lost-reasons` avec filtre `period` (`7d`, `30d`, `90d`, `all`).

## Validation (CI et locale)

```bash
# Back-end
cd Back-end
composer install
vendor/bin/php-cs-fixer fix --dry-run --diff
vendor/bin/phpstan analyse --configuration=phpstan.neon
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php vendor/bin/phpunit

# Front-end
cd Front-end
npm ci
npm run lint
npm test
npm run build
```

La CI GitHub exécute ces deux jobs sur chaque pull request vers `main`.

## Documentation de l'API

- Contrat détaillé et conventions : [`docs/contrat-api.md`](docs/contrat-api.md).
- Schéma OpenAPI interactif : `/api/doc` (JSON : `/api/doc.json`).
- Collection Postman prête à importer : [`docs/postman_collection.json`](docs/postman_collection.json).

## Structure

```
Back-end/   Symfony 7.4 (modules Auth, User, Assignment, Audit, Lead, Pipeline,
            Interaction, Task, Import, Notification/Mercure, Scoring, Dashboard, Shared)
Front-end/  React 19 + Vite (mode mock par défaut, mode réel via VITE_API_MODE=real)
docs/       Contrat API, collection Postman
docker-compose.yml  Pile complète (mysql, php, nginx, mailpit, mercure, frontend)
```
