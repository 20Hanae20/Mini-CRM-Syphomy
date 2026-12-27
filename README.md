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

## V2 - Enrichissement, devises et carte

### Enrichissement asynchrone (V2-C1)

- Code : `Back-end/src/Enrichment` (`MockProvider`, `RealProvider` Hunter.io + REST Countries), table `lead_enrichment`, message `EnrichLeadMessage` traité par le transport Messenger `async` (`doctrine://default?queue_name=enrich`).
- Variables à renseigner dans `Back-end/.env.local` (fichier non versionné, à enregistrer **sans BOM**) :

```dotenv
ENRICHISSEMENT_MODE=mock
HUNTER_API_KEY=
RESTCOUNTRIES_API_KEY=
```

`mock` est le mode par défaut (données fixes, aucun appel externe). Passer à `real` avec une clé Hunter.io et une clé REST Countries pour l'enrichissement réel.

- Lancer le worker Messenger pour consommer la file :

```bash
docker compose exec php php bin/console messenger:consume async -vv
```

La création d'un lead ne bloque jamais : le message est mis en file, retenté après 5 s (2 tentatives maximum puis statut `FAILED`), et le résultat est mis en cache s'il existe déjà.

### Devises, carte et écrans (V2-C2)

- Conversion des montants estimés MAD → EUR / USD via `https://open.er-api.com/v6/latest/MAD`, taux mis en cache 24 h avec lien vers la source (taux de secours si l'API est indisponible).
- Géocodage des villes via Nominatim / OpenStreetMap (1 requête/seconde maximum, résultats en cache, User-Agent `Mini-CRM-Syphomy`, attribution © OpenStreetMap contributors).
- Endpoints (authentification JWT requise, Admin ou commercial assigné au lead) :
  - `GET /api/v1/leads/{id}/enrichment` : enrichissement, conversion de devise et coordonnées de la ville ;
  - `GET /api/v1/leads/map` : points géocodés des leads et villes non localisées.
- Front (`VITE_ENABLE_V2=true`) : `EnrichmentCard` sur la fiche lead, carte Leaflet + React-Leaflet (`LeadMapCard`) sur `/v2/carte`, `v2Service` en modes mock et réel.

## Tag V1

```bash
git tag -a v1.0.0 -m "Release v1.0.0 - Yallead Mini-CRM V1"
git push origin v1.0.0
```
