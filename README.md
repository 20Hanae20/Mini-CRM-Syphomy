# Yallead — Mini-CRM B2B (V1)

> *Yalla, on conclut.*

Mini-CRM B2B pour agences, PME et mini-shops au Maroc : pipeline commercial en 6 étapes,
gestion des leads, utilisateurs et rôles, affectation intelligente, scoring, relances,
notifications temps réel (Mercure) et journal d'audit.

Version livrée : **v1.0.0**

## Prérequis

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (Docker Compose v2). Aucun PHP, Node ou MySQL local n'est nécessaire.

## Démarrage complet en une commande (PC neuf)

Depuis la racine du dépôt :

```bash
docker compose up -d
```

Cette unique commande :

1. démarre MySQL 8.4.3, Mailpit, Mercure, PHP-FPM, Nginx (`:8000`) et le front Vite (`:3000`),
2. génère la paire de clés JWT si absente,
3. crée la base de données et exécute les migrations Doctrine,
4. charge les fixtures (`AppFixtures` : 5 utilisateurs, 6 étapes, 80 leads, interactions, tâches, paramètres) au premier démarrage,
5. lance le front en `VITE_API_MODE=real` branché sur l'API.

Vérifier que l'API répond :

```bash
curl http://localhost:8000/api/v1/health
```

Arrêt / réinitialisation complète :

```bash
docker compose down
# ou pour réinitialiser la base avec les fixtures :
docker compose down -v && docker compose up -d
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
| Commercial désactivé (test `403`) | `karim.bennani@crm.ma` | `Commercial123` |

Clé publique du formulaire Web-to-Lead : `atlascrm_pub_demo_2026` (en-tête `X-API-Key`).

## Scénarios de démonstration T01 à T12

Chaque scénario peut être rejoué dans l'interface ou via les collections Postman
[`docs/postman_collection.json`](docs/postman_collection.json) / [`docs/yallead-v1.postman_collection.json`](docs/yallead-v1.postman_collection.json).

- Rapport de recette E2E V1 : [`docs/recette-v1.md`](docs/recette-v1.md) et [`docs/validation-v1.md`](docs/validation-v1.md)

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

## Documentation de l'API

- Contrat détaillé et conventions : [`docs/contrat-api.md`](docs/contrat-api.md)
- Schéma OpenAPI interactif : `http://localhost:8000/api/doc` ([`docs/openapi.json`](docs/openapi.json))
- Collections Postman : [`docs/yallead-v1.postman_collection.json`](docs/yallead-v1.postman_collection.json), [`docs/postman_collection.json`](docs/postman_collection.json)

## Tag V1

```bash
git tag -a v1.0.0 -m "Release v1.0.0 - Yallead Mini-CRM V1"
git push origin v1.0.0
```
