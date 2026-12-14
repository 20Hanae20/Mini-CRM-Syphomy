# Backend Yallead

API REST du Mini-CRM, initialisée avec Symfony 7.4 LTS et PHP 8.2+.

## Démarrage

Depuis ce dossier :

```bash
composer install
php -S 127.0.0.1:8000 -t public
```

Le point de contrôle initial est disponible sur `GET /api/v1/health` et renvoie
`{"status":"ok"}`. L'URL de base utilisée par le front-end est
`http://localhost:8000/api/v1`.
