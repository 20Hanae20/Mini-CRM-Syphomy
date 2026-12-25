# Yallead — Mini-CRM B2B (Maroc)

> *Yalla, on conclut.*

Livraison V1 stable : API REST Symfony (back-end) + React + Vite (front-end).

## Démarrage complet en une commande

### Prérequis
- [Docker Desktop](https://www.docker.com/products/docker-desktop/) démarré
- [Node.js](https://nodejs.org/) (v20+) et npm

### 1. Back-end (API Symfony)

Depuis la racine du projet :

```bash
docker compose up -d --build
```

Démarre : PHP-FPM, MySQL 8.4, Mailpit, nginx.

Puis initialiser la base de données et charger les fixtures de démo :

```bash
docker compose exec php php bin/console doctrine:database:create --if-not-exists
docker compose exec php php bin/console doctrine:migrations:migrate -n
docker compose exec php php bin/console doctrine:fixtures:load -n
```

Vérifier que l'API répond :

```bash
curl http://localhost:8000/api/v1/health
```

### 2. Front-end (React + Vite)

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

- Contrat d'API : `docs/contrat-api.md`
- OpenAPI interactif : `http://localhost:8000/api/doc`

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
