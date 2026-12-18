# Contribution

## Prerequisites

- Docker Desktop
- Git
- Node.js 22 only for direct front-end development

## Local setup

From the repository root:

```powershell
docker compose up -d --build
docker compose ps
```

The application is available at:

- Backend: http://localhost:8000
- API health: http://localhost:8000/api/v1/health
- Mailpit: http://localhost:8025

Stop the stack:

```powershell
docker compose down
```

## Backend validation

```powershell
docker compose exec php vendor/bin/php-cs-fixer fix --dry-run --diff
docker compose exec php vendor/bin/phpstan analyse --configuration=phpstan.neon
docker compose exec php php bin/console doctrine:migrations:migrate --env=test --no-interaction
docker compose exec php php vendor/bin/phpunit
```

## Front-end validation

From `Front-end/`:

```powershell
npm ci
npm run lint
npm test
npm run build
```

Use npm only. Do not add or commit `bun.lock`.

## Pull requests

1. Create a feature branch.
2. Run the local validations above.
3. Open a pull request toward `main`.
4. Keep the PR mergeable and wait for both CI jobs.
5. Request and obtain at least one approval before merging.
