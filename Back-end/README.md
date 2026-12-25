# Backend Yallead

API REST du Mini-CRM, initialisée avec Symfony 7.4 LTS et PHP 8.2+.

Version : **V1 stable** - tag `v1.0.0`.

## Démarrage complet

### Avec Docker (recommandé)

Lancer l'application completement en une commande :

```bash
docker compose up -d
```

Attendre que MySQL soit en santé (`docker compose ps`), puis charger les fixtures :

```bash
docker compose exec php bin/console doctrine:fixtures:load --no-interaction -n
```

L'application sera accessible sur `http://localhost:8000`.

### En local (Windows)

Depuis le dossier `Back-end` :

```bash
composer install
```

Générer la paire de clés JWT :

```bash
php bin/console lexik:jwt:generate-keypair --overwrite
```

Lancer le serveur Symfony :

```bash
symfony server:start
```

Pour l'arrêter, exécuter `symfony server:stop`.

L'application sera accessible sur `http://localhost:8000`.

## Configuration .env

```bash
cp .env .env.local
```

Ajuster les variables si nécessaire (DATABASE_URL, JWT_PASSPHRASE, etc.).

## OpenAPI / Postman

Le contrat d'API complet est documenté :

- **Markdown** : `docs/contrat-api.md`
- **JSON** : `http://localhost:8000/api/doc.json` (depuis l'app locale)
- **Interface interactive** : `http://localhost:8000/api/doc`

Collection Postman disponible ou générable depuis l'OpenAPI spec.

## Routes principales (V1)

| Méthode | Route | Description |
| --- | --- | --- |
| `GET` | `/api/v1/health` | Contrôle de disponibilité |
| `POST` | `/api/v1/auth/login` | Connexion utilisateur |
| `GET` | `/api/v1/auth/me` | Utilisateur courant |
| `GET` | `/api/v1/users` | Liste des utilisateurs |
| `GET` | `/api/v1/leads` | Liste des leads avec filtres |
| `POST` | `/api/v1/leads` | Créer un lead |
| `PATCH` | `/api/v1/leads/{id}` | Modifier un lead |
| `DELETE` | `/api/v1/leads/{id}` | Supprimer un lead |
| `GET` | `/api/v1/follow-ups` | Relances, tâches et leads |
| `POST` | `/api/v1/tasks` | Créer une tâche |
| `PATCH` | `/api/v1/tasks/{id}` | Mettre à jour une tâche |
| `DELETE` | `/api/v1/tasks/{id}` | Supprimer une tâche |
| `GET` | `/api/v1/notifications` | Notifications de l'utilisateur |
| `POST` | `/api/v1/notifications/read-all` | Marquer toutes les notifications comme lues |

## Tests

```bash
php vendor/bin/phpunit
```

L'URL de base utilisée par le front-end est `http://localhost:8000/api/v1`.

Pour les scénarios T01 à T12, chaque développeur rejoue les tests du module d'un autre membre de l'équipe.