# Backend Yallead (V1)

API REST du Mini-CRM, Symfony 7.4 LTS / PHP 8.3+, MySQL 8.4.3.

## Démarrage rapide

Le plus simple est le démarrage complet depuis la racine du dépôt :

```bash
docker compose up -d --build
```

Cette commande génère les clés JWT, exécute les migrations, charge les fixtures et
démarre l'API sur `http://localhost:8000/api/v1` (voir le `README.md` racine).

## Démarrage manuel (développement isolé)

```bash
composer install
php bin/console lexik:jwt:generate-keypair --overwrite
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php -S 127.0.0.1:8000 -t public public/index.php
```

## Documentation et contrat

- OpenAPI (Swagger UI) : `http://localhost:8000/api/doc`
- Schéma JSON : `http://localhost:8000/api/doc.json`
- Contrat d'API : [`../docs/contrat-api.md`](../docs/contrat-api.md)
- Collection Postman : [`../docs/postman_collection.json`](../docs/postman_collection.json)
- Santé : `GET /api/v1/health`

## Modules

`Auth`, `User`, `Assignment`, `Audit`, `Lead`, `Pipeline`, `Interaction`, `Task`,
`Import`, `Notification` (dont `Notification/Mercure`), `Scoring`, `Dashboard`, `Shared`.

## Validation

```bash
vendor/bin/php-cs-fixer fix --dry-run --diff
vendor/bin/phpstan analyse --configuration=phpstan.neon
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php vendor/bin/phpunit
```

L'URL de base utilisée par le front-end est `http://localhost:8000/api/v1`.
