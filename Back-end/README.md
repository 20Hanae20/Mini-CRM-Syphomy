# Backend Yallead

API REST du Mini-CRM, initialisée avec Symfony 7.4 LTS et PHP 8.2+.

## Démarrage

Depuis le dossier `Back-end` :

```bash
composer install
symfony server:start
```

Le serveur Symfony est fourni par Symfony CLI (installable avec Scoop), ce n'est
pas une commande `scoop symfony`. Pour l'arrêter, exécuter `symfony server:stop`.

## Routes disponibles

| Méthode | Route | Réponse |
| --- | --- | --- |
| `GET` | `/demo/comptes` | Page HTML rendue avec Twig |
| `GET` | `/demo/relances` | Page HTML rendue avec Twig |
| `GET` | `/api/v1/auth/me` | Utilisateur fixe `Kawtar Saydi` au format JSON |
| `GET` | `/api/v1/users` | Les cinq utilisateurs de `crmStore.js` au format JSON |
| `GET` | `/api/v1/follow-ups` | Relances, tâches et leads fixes au format JSON |
| `GET` | `/api/v1/notifications` | Deux notifications fixes au format JSON |
| `GET` | `/api/v1/health` | Contrôle de disponibilité JSON |

Les utilisateurs retournés par les routes API sont des données de démonstration
en mémoire, sans authentification ni base de données. Il n'y a donc pas encore
d'entités Doctrine ni de repositories : ils seront utiles quand les données
seront persistées en base.

Les routes des relances et notifications sont également provisoires et sans
sécurité. Elles seront complétées avec les modules correspondants.

## Tests

```bash
php vendor/bin/phpunit
php bin/console debug:router
```

L'URL de base utilisée par le front-end est `http://localhost:8000/api/v1`.
