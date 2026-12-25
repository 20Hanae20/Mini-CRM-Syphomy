# Yallead — Mini-CRM B2B (Maroc)

> *Yalla, on conclut.*

Livraison V1 stable : API REST Symfony (back-end) + React + Vite (front-end).

## Démarrage complet en une commande

### Prérequis
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) démarré

### Lancer toute la stack (Back-end + Front-end + Base de données + Fixtures)

Depuis la racine du projet :

```bash
docker compose up -d
```

Cette commande unique :
- Démarre **MySQL 8.4**, **Mailpit**, **Mercure**, **PHP-FPM**, **Nginx** (`:8000`) et **Front-end React/Vite** (`:3000`) en mode API réelle.
- Génère automatiquement les clés JWT si absentes.
- Crée la base de données, exécute les migrations Doctrine et charge les fixtures de démo au premier démarrage.

Vérifier que l'API répond :

```bash
curl http://localhost:8000/api/v1/health
```

### Mode développement local (optionnel, sans conteneur front-end)

```bash
cd Front-end
cp .env.example .env
```

Éditer `Front-end/.env` pour appeler la **vraie API** (par défaut le front est en mode `mock`) :

```env
VITE_API_MODE="real"
VITE_API_URL="http://localhost:8000/api/v1"
VITE_ENABLE_V2="false"
VITE_PUBLIC_API_KEY="atlascrm_pub_demo_2026"
```

Puis installer et lancer :

```bash
npm install
npm run dev
```

## Accès

| Service | URL |
|---------|-----|
| Application front-end | http://localhost:3000 |
| API back-end | http://localhost:8000/api/v1 |
| Documentation OpenAPI | http://localhost:8000/api/doc |
| Mailpit (emails de test) | http://localhost:8025 |

Pour faire tester tes amies sur le même réseau Wi-Fi, donne-leur `http://<ton-ip-locale>:3000` (autoriser le port 3000 sur ton PC).

## Comptes de démo (chargés par les fixtures)

| Rôle | Email | Mot de passe |
|------|-------|--------------|
| Administrateur | admin@crm.ma | Admin123 |
| Commercial | commercial@crm.ma | Commercial123 |
| Commercial (désactivé, test 403) | karim.bennani@crm.ma | Commercial123 |

## Ajouter un lead "kiné" (test manuel)

1. Ouvrir http://localhost:3000
2. Se connecter en tant que commercial (`commercial@crm.ma` / `Commercial123`)
3. Aller dans **Leads** → **Ajouter un lead**
4. Renseigner, par exemple :
   - Prénom : `Fatima`
   - Nom : `Zahra`
   - Société : `Cabinet de kinésithérapie Al Amal`
   - Email : `fatima.zahra@kine-alamal.ma`
   - Téléphone : `+212 6 00 00 00 00`
   - Ville : `Casablanca`
   - Étape : `Nouveau`
5. Enregistrer. Le lead apparaît dans la liste et le Kanban.
6. Depuis la fiche du lead, ajouter une interaction (appel/email) ou une tâche de relance.

## Documentation

- Contrat d'API : [docs/contrat-api.md](docs/contrat-api.md)
- Spécification OpenAPI (JSON) : [docs/openapi.json](docs/openapi.json) ou `http://localhost:8000/api/doc`
- Collection Postman : [docs/yallead-v1.postman_collection.json](docs/yallead-v1.postman_collection.json)
- Rapport de recette V1 (T01–T12) : [docs/recette-v1.md](docs/recette-v1.md)

## Tag V1

```bash
git tag -a v1.0.0 -m "Release v1.0.0 - Yallead Mini-CRM V1"
git push origin v1.0.0
```

## Git (branche d'intégration V1)

```bash
git checkout main && git pull
git checkout -b feature/G1-integration-v1
git add <vos fichiers>
git commit -m "G1: intégration finale, tests de bout en bout et livraison V1"
git fetch origin && git merge origin/main   # avant de pousser
git push -u origin feature/G1-integration-v1
gh pr create --base main --title "[G1] Intégration finale, tests de bout en bout et livraison V1" --body "Closes #26"
```

Relecture par : les deux autres membres de l'équipe.
