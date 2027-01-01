# Yallead — Mini-CRM B2B

> *Yalla, on conclut.*

Application CRM pour agences, PME et mini-shops au Maroc. Elle centralise le suivi des
prospects dans un pipeline commercial à six étapes et réunit la gestion des leads,
l'affectation des commerciaux, le scoring, les relances, les notifications et le reporting.

Version de référence : **v1.0.0** (`v1.0.0`).

## Sommaire

- [Fonctionnalités](#fonctionnalités)
- [Prérequis et démarrage rapide](#prérequis-et-démarrage-rapide)
- [Accès et comptes de démonstration](#accès-et-comptes-de-démonstration)
- [Configuration](#configuration)
- [Développement et tests](#développement-et-tests)
- [Documentation](#documentation)
- [Extensions V2](#extensions-v2)

## Fonctionnalités

- Gestion des leads et de leur cycle de vie dans un pipeline de six étapes.
- Comptes administrateur et commerciaux, rôles, affectation manuelle ou automatique.
- Interactions, relances, tâches, import CSV, exports et tableau de bord.
- Scoring par règles et, en option, scoring par apprentissage automatique.
- Formulaire public Web-to-Lead, journal d'audit et notifications temps réel avec Mercure.
- Interface en français, anglais et arabe (RTL), avec MAD et formats adaptés au Maroc.

## Prérequis

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) avec Docker Compose v2.
  Docker fournit PHP, Node.js et MySQL ; aucune installation locale de ces outils n'est
  requise pour démarrer l'application complète.

## Prérequis et démarrage rapide

Depuis la racine du dépôt, démarrer l'application complète :

```bash
docker compose up -d
```

Au premier démarrage, la stack prépare les clés JWT, la base et les migrations, puis charge
les données de démonstration si la base est vide. Elle démarre les services suivants :

- MySQL 8.4.3 et le backend Symfony / PHP-FPM, servi par Nginx ;
- le front React / Vite en mode API réel ;
- Mercure pour les événements temps réel, Mailpit pour les emails de développement ;
- le service ML FastAPI utilisé par les extensions de scoring.

Vérifier que l'API est disponible :

```bash
curl http://localhost:8000/api/v1/health
```

Pour arrêter la stack, sans supprimer les données :

```bash
docker compose down
```

Pour réinitialiser aussi les volumes de données (base, modèles ML et dépendances installées) :

```bash
docker compose down -v
docker compose up -d
```

> `docker compose down -v` supprime les données locales de démonstration. Ne l'utilisez pas
> si vous souhaitez les conserver.

## Accès et comptes de démonstration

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

Ces identifiants et cette clé sont réservés au développement et aux démonstrations locales ;
ils ne doivent pas être utilisés en production.

## Configuration

Les variables d'environnement principales sont configurées par Docker Compose. Pour une
exécution locale, utiliser des fichiers `.env.local` non versionnés et adapter notamment :

| Variable | Rôle |
| --- | --- |
| `VITE_API_MODE` | `mock` pour les données locales du front ou `real` pour l'API Symfony |
| `VITE_API_URL` | URL de base de l'API, par défaut `http://localhost:8000/api/v1` |
| `VITE_ENABLE_V2` | Active les écrans d'extension (scoring ML, enrichissement, carte) |
| `DATABASE_URL` | Connexion Doctrine à MySQL |
| `ML_SERVICE_URL` / `ML_INTERNAL_KEY` | URL et authentification interne du service ML |
| `ENRICHISSEMENT_MODE` | `mock` (par défaut) ou `real` pour l'enrichissement externe |

Les variables front et backend sont détaillées dans les README de [Front-end](Front-end/README.md)
et de [Back-end](Back-end/README.md). Ne jamais committer de secrets ni de clés réelles.

## Développement et tests

Commandes principales pour vérifier les composants indépendamment :

```bash
# Back-end (depuis Back-end/)
composer install
vendor/bin/php-cs-fixer fix --dry-run --diff
vendor/bin/phpstan analyse --configuration=phpstan.neon
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php vendor/bin/phpunit

# Front-end (depuis Front-end/)
npm ci
npm run lint
npm test
npm run build

# Service ML (depuis ml-service/)
pip install -r requirements.txt
pytest -q
```

Avec Docker, les commandes backend peuvent être exécutées dans le conteneur PHP, par exemple :
`docker compose exec php php bin/console debug:router`.

Les scénarios de démonstration et de recette T01 à T12 sont décrits dans
[`docs/recette-v1.md`](docs/recette-v1.md) et [`docs/validation-v1.md`](docs/validation-v1.md).

## Documentation

- **Guide technique complet et préparation à l'oral** : [`docs/guide-technique-oral.md`](docs/guide-technique-oral.md)
- Contrat détaillé et conventions : [`docs/contrat-api.md`](docs/contrat-api.md)
- Schéma OpenAPI interactif : `http://localhost:8000/api/doc` ([`docs/openapi.json`](docs/openapi.json))
- Collections Postman : [`docs/yallead-v1.postman_collection.json`](docs/yallead-v1.postman_collection.json), [`docs/postman_collection.json`](docs/postman_collection.json)
- Détails du [backend Symfony](Back-end/README.md), du [front React](Front-end/README.md) et du [service ML](ml-service/README.md)
- Rapport du front : [`Front-end/RAPPORT-FRONT.md`](Front-end/RAPPORT-FRONT.md)

## Extensions V2

Les écrans V2 sont configurables avec `VITE_ENABLE_V2=true`. La stack Docker active cette
option. Ils ajoutent l'enrichissement asynchrone des leads, l'intégration du service ML,
la conversion MAD/EUR/USD et la carte des leads au Maroc.

Pour tester l'enrichissement en mode réel, configurer les clés dans `Back-end/.env.local` ;
le mode `mock` ne nécessite aucun accès externe :

```dotenv
ENRICHISSEMENT_MODE=mock
HUNTER_API_KEY=
RESTCOUNTRIES_API_KEY=
```

Le traitement asynchrone est consommé par un worker Messenger :

```bash
docker compose exec php php bin/console messenger:consume async -vv
```

Le scoring ML expose des prédictions et des opérations de gestion de modèles via le service
FastAPI ; en cas d'indisponibilité, le backend utilise son scoring par règles.
La documentation ML et les routes complémentaires figurent dans
[`ml-service/README.md`](ml-service/README.md) et [`docs/contrat-api.md`](docs/contrat-api.md).

## Tag V1

```bash
git tag -a v1.0.0 -m "Release v1.0.0 - Yallead Mini-CRM V1"
git push origin v1.0.0
```
