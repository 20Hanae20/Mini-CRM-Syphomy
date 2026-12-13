# Yallead — Mini-CRM B2B (Maroc)

> *Yalla, on conclut.*

Application front-end complète en **React + Vite (JavaScript JSX)** conçue pour les agences, PME et mini-shops au Maroc, prête à être connectée à une API Symfony (`/api/v1`).

## Caractéristiques locales & métier
- **Langues** : multilingue **FR / AR (RTL) / EN**
- **Devise** : Dirham marocain (**MAD**)
- **Fuseau horaire** : `Africa/Casablanca`
- **Téléphones** : validation et formatage marocain **`+212`**
- **Confidentialité** : consentement explicite sur le formulaire public `/contact` et anonymisation des leads par l'administrateur

## Démarrage rapide

```bash
npm install
npm run dev
```

Application servie par défaut sur `http://localhost:3000` (les visiteurs non connectés ouvrant `/` sont redirigés vers le site vitrine `/accueil`).

### Comptes de démonstration (mode mock)
- **Administrateur (`ROLE_ADMIN`)** : `admin@yallead.ma` (compte test : `admin@crm.ma`) / `Admin123`
- **Commercial (`ROLE_COMMERCIAL`)** : `commercial@yallead.ma` (compte test : `commercial@crm.ma`) / `Commercial123`
- **Compte désactivé (test 403)** : `karim.bennani@crm.ma` / `Commercial123`

## Variables d'environnement (`.env.example`)

| Variable | Description | Défaut |
| --- | --- | --- |
| `VITE_API_MODE` | `mock` (données locales) ou `real` (API Symfony) | `mock` |
| `VITE_API_URL` | URL de base de l'API Symfony | `http://localhost:8000/api/v1` |
| `VITE_ENABLE_V2` | Active les écrans V2 (Scoring ML, Carte Maroc, Enrichissement) | `false` |
| `VITE_PUBLIC_API_KEY` | Clé `X-API-Key` du formulaire public Web-to-Lead | `atlascrm-public-demo-key` |

## Architecture modulaire (équipe de 3 développeurs)

Le code est découpé par fonctionnalités isolées dans `src/features/*` avec import inter-modules uniquement via `index.js` :

- **`src/shared/`** : tokens CSS clair/sombre, formatteurs MAD/Casablanca/`+212`, validateurs, règles métier du pipeline, composants UI partagés, client HTTP Axios (JWT + file d'attente de rafraîchissement), helpers Three.js (`RoomEnvironment`, détection WebGL logiciel).
- **Module A (Administration & Accès)** : `auth`, `users`, `assignment` (`MANUAL`, `ROUND_ROBIN`, `LOAD_BALANCING`), `audit`, `notifications`.
- **Module B (Cœur Leads & Pipeline)** : `leads` (filtres multi-critères, déduplication 409, version optimiste 409, anonymisation), `pipeline` (Kanban 6 colonnes `@dnd-kit` + sélecteur clavier), `scoring`.
- **Module C (Engagement & Analytique)** : `interactions`, `tasks` (relances *Aujourd'hui / En retard / À venir*), `import` (CSV avec modèle et rapport de rejets), `public-form` (honeypot + 429 + 3D), `dashboard` (entonnoir 3D interactif, graphiques Recharts, classement commercial, exports CSV/PDF).
- **Extensions V2** (`src/features/v2/`) : désactivées par défaut (`VITE_ENABLE_V2=false`).

## Scripts disponibles

- `npm run dev` — Démarre le serveur de développement
- `npm run build` — Compile l'application de production dans `dist/`
- `npm run lint` — Vérifie le code source
- `npx --yes tsx --test src/**/*.test.mjs` — Exécute les tests unitaires métier
