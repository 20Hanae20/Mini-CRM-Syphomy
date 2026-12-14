# Rapport d’audit du front-end Mini-CRM (`AtlasCRM`)

Légende des statuts : ✅ Fait · 🟡 Partiel · ❌ Absent · ❓ Non vérifié

---

## 1. État du projet

### Arborescence de `src/`

- `src/` : Racine du code source applicatif (11 198 lignes au total sur l’ensemble des fichiers `.js`, `.jsx`, `.mjs`, `.css`).
- `src/app/` : Configuration centrale de l’application (`App.jsx`, `router.jsx`).
- `src/app/guards/` : Gardes de routage authentifié, public uniquement et par rôle (`ProtectedRoute.jsx`, `PublicOnlyRoute.jsx`, `RoleGuard.jsx`).
- `src/app/layout/` : Coque d’interface principale (`AppLayout.jsx`, `Sidebar.jsx`, `Topbar.jsx`, `CommandPalette.jsx`).
- `src/app/pages/` : Pages d’erreur système (`ForbiddenPage.jsx`, `NotFoundPage.jsx`).
- `src/app/providers/` : Fournisseurs globaux de contexte (`AppProviders.jsx`, `ThemeProvider.jsx`, `ToastProvider.jsx`).
- `src/features/` : Modules métier découpés par domaine fonctionnel.
- `src/features/assignment/` : Point d’entrée et routes du module d’assignation (`index.js`, `routes.jsx`).
- `src/features/assignment/mocks/` : Logique mock d’attribution (`MANUAL`, `ROUND_ROBIN`, `LOAD_BALANCING`, masse).
- `src/features/assignment/pages/` : Page d’administration des règles d’assignation (`AssignmentPage.jsx`).
- `src/features/assignment/services/` : Service API/mock d’assignation (`assignmentService.js`).
- `src/features/audit/` : Point d’entrée et routes du journal d’audit (`index.js`, `routes.jsx`).
- `src/features/audit/mocks/` : Filtrage mock des logs d’audit (`auditMock.js`).
- `src/features/audit/pages/` : Page du journal d’audit Avant/Après (`AuditPage.jsx`).
- `src/features/audit/services/` : Service API/mock des logs d’audit (`auditService.js`).
- `src/features/auth/` : Point d’entrée et routes d’authentification (`index.js`, `routes.jsx`).
- `src/features/auth/components/` : Formulaire de connexion et scène 3D + repli CSS (`LoginForm.jsx`, `LoginFunnel3D.jsx`, `LoginFunnelFallback.jsx`).
- `src/features/auth/context/` : Contexte utilisateur et gestion des jetons (`AuthContext.jsx`).
- `src/features/auth/mocks/` : Authentification mock, verrouillage 429 et tests (`authMock.js`, `authMock.test.mjs`).
- `src/features/auth/pages/` : Page de connexion (`LoginPage.jsx`).
- `src/features/auth/services/` : Service API/mock d’authentification (`authService.js`).
- `src/features/dashboard/` : Point d’entrée et routes du tableau de bord (`index.js`, `routes.jsx`).
- `src/features/dashboard/components/` : Graphiques Recharts, entonnoir 3D interactif et cartes KPI avec tilt (`DashboardCharts.jsx`, `PipelineFunnel3D.jsx`, `TiltKpiCard.jsx`).
- `src/features/dashboard/mocks/` : Agrégation mock des KPIs et séries temporelles (`dashboardMock.js`).
- `src/features/dashboard/pages/` : Page principale du tableau de bord (`DashboardOverviewPage.jsx`).
- `src/features/dashboard/services/` : Service API/mock du tableau de bord (`dashboardService.js`).
- `src/features/import/` : Point d’entrée et routes de l’import CSV (`index.js`, `routes.jsx`).
- `src/features/import/mocks/` : Parseur/validation CSV mock et tests (`importMock.js`, `importMock.test.mjs`).
- `src/features/import/pages/` : Page d’import CSV par lot (`ImportCsvPage.jsx`).
- `src/features/import/services/` : Service de téléchargement du modèle et envoi CSV (`importService.js`).
- `src/features/interactions/` : Point d’entrée du module interactions (`index.js`).
- `src/features/interactions/components/` : Timeline et formulaire d’ajout/suppression d’interactions (`LeadInteractionsSection.jsx`).
- `src/features/interactions/mocks/` : Logique mock des interactions et passage auto Nouveau → Contacté (`interactionsMock.js`).
- `src/features/interactions/services/` : Service API/mock des interactions (`interactionsService.js`).
- `src/features/leads/` : Point d’entrée et routes des leads (`index.js`, `routes.jsx`).
- `src/features/leads/components/` : Modale création/édition de lead (`LeadFormModal.jsx`).
- `src/features/leads/mocks/` : CRUD mock leads, détection doublons, anonymisation et tests (`leadsMock.js`, `leadsMock.test.mjs`).
- `src/features/leads/pages/` : Pages liste multicritères et fiche détaillée (`LeadsListPage.jsx`, `LeadDetailPage.jsx`).
- `src/features/leads/services/` : Service API/mock des leads (`leadsService.js`).
- `src/features/notifications/` : Point d’entrée du module notifications (`index.js`).
- `src/features/notifications/mocks/` : Liste et marquage lu/non lu des notifications (`notificationsMock.js`).
- `src/features/notifications/services/` : Service API/mock des notifications (`notificationsService.js`).
- `src/features/pipeline/` : Point d’entrée et routes du Kanban (`index.js`, `routes.jsx`).
- `src/features/pipeline/components/` : Cartes, colonnes et modale de motif perte/réouverture (`KanbanCard.jsx`, `KanbanColumn.jsx`, `StageTransitionModal.jsx`).
- `src/features/pipeline/mocks/` : Tableau Kanban et transitions d’étapes avec verrouillage optimiste (`pipelineMock.js`).
- `src/features/pipeline/pages/` : Page pipeline Kanban `@dnd-kit` (`PipelineKanbanPage.jsx`).
- `src/features/pipeline/services/` : Service API/mock du pipeline (`pipelineService.js`).
- `src/features/public-form/` : Point d’entrée et routes du formulaire public (`index.js`, `routes.jsx`).
- `src/features/public-form/components/` : Scène 3D flottante et repli SVG (`PublicFloating3D.jsx`).
- `src/features/public-form/mocks/` : Soumission Web-to-Lead, honeypot, déduplication silencieuse et rate-limit 429 (`publicFormMock.js`).
- `src/features/public-form/pages/` : Page publique `/contact` (`PublicContactPage.jsx`).
- `src/features/public-form/services/` : Service API/mock Web-to-Lead (`publicFormService.js`).
- `src/features/scoring/` : Point d’entrée du module scoring (`index.js`).
- `src/features/scoring/components/` : Carte de détail du score par règles (`ScoreBreakdownCard.jsx`).
- `src/features/tasks/` : Point d’entrée et routes des relances et tâches (`index.js`, `routes.jsx`).
- `src/features/tasks/mocks/` : Relances et tâches mock scopées par rôle (`tasksMock.js`).
- `src/features/tasks/pages/` : Page relances et tâches à l’heure de Casablanca (`TasksFollowUpsPage.jsx`).
- `src/features/tasks/services/` : Service API/mock des relances et tâches (`tasksService.js`).
- `src/features/users/` : Point d’entrée et routes utilisateurs/paramètres (`index.js`, `routes.jsx`).
- `src/features/users/components/` : Modales utilisateur et réassignation de portefeuille (`UserFormModal.jsx`, `ReassignLeadsModal.jsx`).
- `src/features/users/mocks/` : CRUD utilisateurs mock, réassignation et paramètres (`usersMock.js`).
- `src/features/users/pages/` : Pages gestion utilisateurs et paramètres CRM (`UsersPage.jsx`, `SettingsPage.jsx`).
- `src/features/users/services/` : Service API/mock utilisateurs et paramètres (`usersService.js`).
- `src/features/v2/` : Écrans et composants V2 désactivés par défaut via `VITE_ENABLE_V2` (`index.js`, `routes.jsx`).
- `src/features/v2/components/` : Badges et cartes expérimentales V2 (`EnrichmentCard.jsx`, `LeadsMapCard.jsx`, `MlScoreBadge.jsx`).
- `src/features/v2/pages/` : Page scoring prédictif ML V2 (`MlModelPage.jsx`).
- `src/shared/` : Socle partagé transverse entre modules.
- `src/shared/api/` : Client HTTP `axios`, intercepteurs JWT et normalisation des erreurs (`httpClient.js`, `apiError.js`).
- `src/shared/hooks/` : Hooks utilitaires (`useDebounce.js`, `useKeyboardShortcut.js`, `useReducedMotion.js`).
- `src/shared/mocks/` : Base mock persistée en `localStorage` avec 80 leads marocains (`crmStore.js`).
- `src/shared/theme/` : Constantes métier, rôles, étapes pipeline, sources et motifs (`tokens.js`).
- `src/shared/three/` : Utilitaires WebGL, coque 3D avec repli et état vide 3D (`ThreeCanvasShell.jsx`, `EmptyState3D.jsx`, `webglCapabilities.js`).
- `src/shared/ui/` : Composants d’interface réutilisables (`Button.jsx`, `Card.jsx`, `ConfirmDialog.jsx`, `DataTable.jsx`, `EmptyState.jsx`, `ErrorState.jsx`, `Input.jsx`, `Modal.jsx`, `ModuleShellPage.jsx`, `PageHeader.jsx`, `Select.jsx`, `Skeleton.jsx`, `StatusLabel.jsx`, `ToastContainer.jsx`, `index.js`).
- `src/shared/utils/` : Formatters MAD/Casablanca/CSV, validateurs, stockage local, règles métier et tests (`formatters.js`, `validators.js`, `storage.js`, `pipelineRules.js`, `pipelineRules.test.mjs`).

---

### Dépendances et versions (`package.json`)

**Scripts configurés (`package.json`) :**
- `dev`: `vite --port=3000 --host=0.0.0.0`
- `build`: `vite build`
- `preview`: `vite preview`
- `clean`: `rm -rf dist server.js`
- `lint`: `tsc --noEmit` *(exécute le typechecker TypeScript et non ESLint)*
- Script `test` : **❌ Absent** dans `package.json`.

**`dependencies` :**

| Paquet | Version (`package.json`) | Utilisation réelle dans `src/` |
| --- | --- | --- |
| `@dnd-kit/core` | `^6.3.1` | ✅ Utilisé (`PipelineKanbanPage.jsx`, `KanbanCard.jsx`, `KanbanColumn.jsx`) |
| `@dnd-kit/sortable` | `^10.0.0` | ❌ Non importé dans `src/` |
| `@dnd-kit/utilities` | `^3.2.2` | ✅ Utilisé (`KanbanCard.jsx`) |
| `@google/genai` | `^2.4.0` | ❌ Non importé dans `src/` |
| `@react-three/drei` | `^10.7.9` | ❌ Non importé dans `src/` (Three.js utilisé en impératif pur) |
| `@react-three/fiber` | `^9.8.2` | ❌ Non importé dans `src/` (Three.js utilisé en impératif pur) |
| `@tailwindcss/vite` | `^4.3.3` | ✅ Utilisé (`vite.config.ts`) |
| `@types/three` | `^0.187.0` | ✅ Typages Three.js |
| `@vitejs/plugin-react` | `^6.1.1` | ✅ Utilisé (`vite.config.ts`) |
| `axios` | `^1.22.0` | ✅ Utilisé (`src/shared/api/httpClient.js`) |
| `dotenv` | `^17.2.3` | ❌ Non importé dans `src/` |
| `express` | `^4.21.2` | ❌ Non importé dans `src/` |
| `framer-motion` | `^15.0.2` | ❌ Non importé dans `src/` |
| `lucide-react` | `^0.546.0` | ✅ Utilisé dans les composants UI et pages |
| `motion` | `^12.23.24` | ❌ Non importé dans `src/` |
| `react` | `^19.0.1` | ✅ Utilisé |
| `react-dom` | `^19.0.1` | ✅ Utilisé |
| `react-router-dom` | `^7.18.7` | ✅ Utilisé (`router.jsx`, pages, composants) |
| `recharts` | `^3.11.3` | ✅ Utilisé (`DashboardCharts.jsx`) |
| `three` | `^0.187.0` | ✅ Utilisé (`LoginFunnel3D.jsx`, `PipelineFunnel3D.jsx`, `PublicFloating3D.jsx`, `EmptyState3D.jsx`) |
| `vite` | `^8.3.0` | ✅ Utilisé |

**`devDependencies` :**

| Paquet | Version (`package.json`) | Remarque |
| --- | --- | --- |
| `@types/node` | `^22.14.0` | Typages Node |
| `@types/react` | `^19.3.0` | Typages React |
| `@types/react-dom` | `^19.3.0` | Typages ReactDOM |
| `@types/express` | `^4.17.21` | Typages Express (non utilisé) |
| `autoprefixer` | `^10.4.21` | PostCSS |
| `esbuild` | `^0.25.0` | Bundler |
| `tailwindcss` | `^4.3.3` | CSS (`src/index.css`) |
| `tsx` | `^4.21.0` | Exécuteur utilisé pour les tests `node:test` (`*.test.mjs`) |
| `typescript` | `^7.0.2` | Utilisé par `npm run lint` (`tsc --noEmit`) |

**Écarts par rapport à la stack attendue :**
- `vitest`, `@testing-library/react` et `eslint` sont **absents** de `package.json`. Les tests existants utilisent `node:test` + `assert/strict` (fichiers `*.test.mjs`) et aucun test de composant React n’est présent.
- `framer-motion`, `@react-three/fiber` et `@react-three/drei` sont installés mais jamais utilisés dans `src/`.

---

### Résultat de `npm run build`, `lint` et `test`

#### 1. `npm run build` (`vite build`) — Code retour : `0` (succès avec 4 avertissements)

```text
> react-example@0.0.0 build
> vite build

(!) Your Vite config uses features that are unsupported by `configLoader: 'native'`, which is planned to become the default in a future major version of Vite:
  - `__dirname` (vite.config.ts:22:40). Use `import.meta.dirname` instead
Set `VITE_CONFIG_NATIVE_IGNORE_WARNING=true` to suppress this warning.
vite v8.4.2 building client environment for production...
transforming...
✓ 2455 modules transformed.
rendering chunks...
computing gzip size...
dist/index.html                            1.26 kB │ gzip:   0.56 kB
dist/assets/index-5LPjYxup.css            52.85 kB │ gzip:   9.65 kB
dist/assets/EmptyState3D-BU5aWeKc.js       2.43 kB │ gzip:   1.34 kB
dist/assets/LoginFunnel3D-CkYKXpMh.js      5.21 kB │ gzip:   2.50 kB
dist/assets/index-C9H5B9sq.js          1,918.95 kB │ gzip: 533.71 kB
[plugin builtin:vite-reporter]
(!) Some chunks are larger than 500 kB after minification. Consider:
- Using dynamic import() to code-split the application
- Use build.rolldownOptions.output.codeSplitting to improve chunking: https://rolldown.rs/reference/OutputOptions.codeSplitting
- Adjust chunk size limit for this warning via build.chunkSizeWarningLimit.
[INEFFECTIVE_DYNAMIC_IMPORT] src/features/dashboard/components/PipelineFunnel3D.jsx is dynamically imported by src/features/dashboard/pages/DashboardOverviewPage.jsx but also statically imported by src/features/dashboard/pages/DashboardOverviewPage.jsx, dynamic import will not move module into another chunk.
[INEFFECTIVE_DYNAMIC_IMPORT] src/features/public-form/components/PublicFloating3D.jsx is dynamically imported by src/features/public-form/pages/PublicContactPage.jsx but also statically imported by src/features/public-form/pages/PublicContactPage.jsx, dynamic import will not move module into another chunk.
✓ built in 1.96s
```

#### 2. `npm run lint` (`tsc --noEmit`) — Code retour : `0` (aucune erreur)

```text
> react-example@0.0.0 lint
> tsc --noEmit
```
*(Remarque : ESLint n’étant pas configuré ni installé, `npm run lint` lance uniquement `tsc --noEmit`.)*

#### 3. `npm test` — Code retour : `1` (script manquant)

```text
npm error Missing script: "test"
npm error
npm error To see a list of scripts, run:
npm error   npm run
```

Exécution directe des 4 fichiers de tests existants via `npx --yes tsx --test src/shared/utils/pipelineRules.test.mjs src/features/auth/mocks/authMock.test.mjs src/features/leads/mocks/leadsMock.test.mjs src/features/import/mocks/importMock.test.mjs` — Code retour : `0` (`10` tests passés, `0` échoué) :

```text
TAP version 13
# Subtest: authMock valide connexion Admin, refus compte désactivé et blocage 429 après 5 tentatives
ok 1 - authMock valide connexion Admin, refus compte désactivé et blocage 429 après 5 tentatives
# Subtest: importMock & publicFormMock rules
    # Subtest: imports valid CSV rows and returns detailed rejection report for invalid rows
    ok 1 - imports valid CSV rows and returns detailed rejection report for invalid rows
    # Subtest: silently accepts honeypot bot submissions without saving and enforces 429 rate limiting
    ok 2 - silently accepts honeypot bot submissions without saving and enforces 429 rate limiting
ok 2 - importMock & publicFormMock rules
# Subtest: leadsMock & pipelineMock business rules
    # Subtest: rejects duplicate email with 409 unless Admin passes forceDuplicate
    ok 1 - rejects duplicate email with 409 unless Admin passes forceDuplicate
    # Subtest: detects optimistic concurrency conflict (409) when version is stale
    ok 2 - detects optimistic concurrency conflict (409) when version is stale
    # Subtest: enforces Kanban stage rules (cannot jump from Nouveau to Gagné, requires lostReason for Perdu)
    ok 3 - enforces Kanban stage rules (cannot jump from Nouveau to Gagné, requires lostReason for Perdu)
ok 3 - leadsMock & pipelineMock business rules
# Subtest: validation mot de passe exige 8 caractères, 1 majuscule, 1 chiffre
ok 4 - validation mot de passe exige 8 caractères, 1 majuscule, 1 chiffre
# Subtest: validation téléphone marocain +212 et contact lead
ok 5 - validation téléphone marocain +212 et contact lead
# Subtest: règles de transition pipeline 6 étapes
ok 6 - règles de transition pipeline 6 étapes
# Subtest: scoring par règles et division par zéro KPI
ok 7 - scoring par règles et division par zéro KPI
1..7
# tests 10
# suites 2
# pass 10
# fail 0
```

---

### Liste des routes (`src/app/router.jsx` et `src/features/*/routes.jsx`)

| Chemin | Composant | Garde / Rôles autorisés |
| --- | --- | --- |
| `/login` | `LoginPage` (`src/features/auth/pages/LoginPage.jsx`) | `PublicOnlyRoute` (non authentifié ; redirige vers `/` si connecté) |
| `/contact` | `PublicContactPage` (`src/features/public-form/pages/PublicContactPage.jsx`) | Public (sans authentification) |
| `/403` | `ForbiddenPage` (`src/app/pages/ForbiddenPage.jsx`) | Public / tous |
| `/` (index) | `DashboardOverviewPage` (`src/features/dashboard/pages/DashboardOverviewPage.jsx`) | `ProtectedRoute` (`ROLE_ADMIN`, `ROLE_COMMERCIAL`) |
| `/leads` | `LeadsListPage` (`src/features/leads/pages/LeadsListPage.jsx`) | `ProtectedRoute` (`ROLE_ADMIN`, `ROLE_COMMERCIAL`) |
| `/leads/:id` | `LeadDetailPage` (`src/features/leads/pages/LeadDetailPage.jsx`) | `ProtectedRoute` (`ROLE_ADMIN`, `ROLE_COMMERCIAL` ; restreint côté mock aux leads assignés au commercial) |
| `/pipeline` | `PipelineKanbanPage` (`src/features/pipeline/pages/PipelineKanbanPage.jsx`) | `ProtectedRoute` (`ROLE_ADMIN`, `ROLE_COMMERCIAL`) |
| `/tasks` | `TasksFollowUpsPage` (`src/features/tasks/pages/TasksFollowUpsPage.jsx`) | `ProtectedRoute` (`ROLE_ADMIN`, `ROLE_COMMERCIAL`) |
| `/admin/users` | `UsersPage` (`src/features/users/pages/UsersPage.jsx`) | `ProtectedRoute` + `RoleGuard` (`ROLE_ADMIN` uniquement) |
| `/admin/settings` | `SettingsPage` (`src/features/users/pages/SettingsPage.jsx`) | `ProtectedRoute` + `RoleGuard` (`ROLE_ADMIN` uniquement) |
| `/admin/assignment` | `AssignmentPage` (`src/features/assignment/pages/AssignmentPage.jsx`) | `ProtectedRoute` + `RoleGuard` (`ROLE_ADMIN` uniquement) |
| `/admin/audit` | `AuditPage` (`src/features/audit/pages/AuditPage.jsx`) | `ProtectedRoute` + `RoleGuard` (`ROLE_ADMIN` uniquement) |
| `/admin/import` | `ImportCsvPage` (`src/features/import/pages/ImportCsvPage.jsx`) | `ProtectedRoute` + `RoleGuard` (`ROLE_ADMIN` uniquement) |
| `/v2/ml-model` | `MlModelPage` (`src/features/v2/pages/MlModelPage.jsx`) | Conditionnelle (`VITE_ENABLE_V2 === 'true'`), `ProtectedRoute` + `RoleGuard` (`ROLE_ADMIN`) |
| `/404` | `NotFoundPage` (`src/app/pages/NotFoundPage.jsx`) | Tous |
| `*` | `Navigate to="/404"` | Tous |

---

## 2. Écrans

| Écran | Statut | Fichiers | Ce qui manque | Boutons sans action |
| --- | --- | --- | --- | --- |
| **Connexion** | ✅ Fait | `src/features/auth/pages/LoginPage.jsx`, `src/features/auth/components/LoginForm.jsx`, `src/features/auth/components/LoginFunnel3D.jsx`, `src/features/auth/components/LoginFunnelFallback.jsx` | Rien de bloquant (pas de lien « Mot de passe oublié » mais non requis dans le périmètre mock). | Aucun |
| **Layout (sidebar, recherche Ctrl+K, notifications, thème)** | 🟡 Partiel | `src/app/layout/AppLayout.jsx`, `src/app/layout/Sidebar.jsx`, `src/app/layout/Topbar.jsx`, `src/app/layout/CommandPalette.jsx`, `src/app/providers/ThemeProvider.jsx` | 1) `CommandPalette.jsx` importe `getMockDb()` directement au lieu d’appeler `leadsService` (inopérant face à l’API réelle). 2) Dans `Topbar.jsx` (l. 139), le clic sur une notification ignore `n.leadId` et redirige toujours vers `/tasks` ou `/leads`. 3) Aucune gestion d’erreur si `notificationsService.list` échoue. | Aucun |
| **Profil** | 🟡 Partiel | `src/app/layout/Topbar.jsx` (l. 179-222) | Uniquement un menu déroulant affichant nom, rôle, email et « Se déconnecter ». Aucune page `/profile` en lecture seule dédiée (le changement de mot de passe est hors cahier des charges et hors API). | Aucun |
| **Liste des leads** | 🟡 Partiel | `src/features/leads/pages/LeadsListPage.jsx` | 1) `handleExportCsv` appelle `leadsService.list({ ..., page: 1, limit: 100 })` : tronque à 100 leads sans appeler `GET /export/leads`. 2) `maxAmount` présent dans `filters` et `leadsMock.js` mais sans champ dans l’UI. 3) Pas de bouton « Réinitialiser les filtres ». | Aucun |
| **Kanban** | ✅ Fait | `src/features/pipeline/pages/PipelineKanbanPage.jsx`, `src/features/pipeline/components/KanbanColumn.jsx`, `src/features/pipeline/components/KanbanCard.jsx`, `src/features/pipeline/components/StageTransitionModal.jsx` | Pas de filtre/recherche dans le board ni de création rapide de lead depuis la colonne « Nouveau ». | Aucun |
| **Formulaire lead** | 🟡 Partiel | `src/features/leads/components/LeadFormModal.jsx` | 1) `leadsService.checkDuplicate` n’est jamais appelé en pré-contrôle. 2) En édition, `mockUpdateLead` ne vérifie pas les doublons et la bannière 409 affiche toujours « Forcer la création (Admin) ». 3) Pas de sélecteur d’assignation de commercial à la création pour l’Admin. | Aucun |
| **Fiche lead** | 🟡 Partiel | `src/features/leads/pages/LeadDetailPage.jsx`, `src/features/interactions/components/LeadInteractionsSection.jsx`, `src/features/scoring/components/ScoreBreakdownCard.jsx` | 1) Pas de sélecteur pour réassigner le lead depuis la fiche. 2) Les blocs « Relances programmées » et « Tâches associées » sont en lecture seule (pas d’action « Marquer terminée » ni création de tâche depuis la fiche). 3) Le commercial voit et peut utiliser le bouton « Supprimer ». | Aucun |
| **Relances et tâches** | 🟡 Partiel | `src/features/tasks/pages/TasksFollowUpsPage.jsx` | 1) Impossible de modifier/supprimer une tâche ou reprogrammer une relance. 2) `loadData` dépend de `[taskLeadId]` (double appel au montage). 3) Aucun état `disabled`/chargement sur les boutons « Marquer terminée » et cases à cocher pendant la requête. | Aucun |
| **Tableau de bord** | 🟡 Partiel | `src/features/dashboard/pages/DashboardOverviewPage.jsx`, `src/features/dashboard/components/PipelineFunnel3D.jsx`, `src/features/dashboard/components/DashboardCharts.jsx`, `src/features/dashboard/components/TiltKpiCard.jsx` | 1) Aucun `.catch()` ni `<ErrorState />` : en cas d’erreur API, `loading` passe à `false` mais `data` reste `null`, laissant l’écran bloqué sur les `Skeleton` (`loading || !data`). 2) `INEFFECTIVE_DYNAMIC_IMPORT` annule le lazy loading de Three.js. | Aucun |
| **Utilisateurs** | ✅ Fait | `src/features/users/pages/UsersPage.jsx`, `src/features/users/components/UserFormModal.jsx`, `src/features/users/components/ReassignLeadsModal.jsx` | Pas de filtre par rôle/statut ni de réinitialisation de mot de passe ; pas de champ mot de passe à la création d’utilisateur. | Aucun |
| **Assignation** | 🟡 Partiel | `src/features/assignment/pages/AssignmentPage.jsx` | `assignmentService.assignSingle` n’est branché nulle part : le tableau des leads non assignés impose de passer par la case à cocher et l’action en masse. | Aucun |
| **Import CSV** | ✅ Fait | `src/features/import/pages/ImportCsvPage.jsx` | Pas de prévisualisation des lignes avant lancement ni d’historique des imports précédents. | Aucun |
| **Journal d’audit** | 🟡 Partiel | `src/features/audit/pages/AuditPage.jsx` | Pas de pagination, ni filtre par acteur, plage de dates ou type d’action ; codes bruts (`ASSIGNATION_AUTOMATIQUE`, `LEAD`, `USER`) affichés tels quels. | Aucun |
| **Paramètres** | 🟡 Partiel | `src/features/users/pages/SettingsPage.jsx` | Contient uniquement `scoreAmountThreshold` et `retentionMonths`. Aucune interface pour lister/anonymiser les leads expirés CNDP, ni raccourci/paramètres de profil. | Aucun |
| **Formulaire public** | 🟡 Partiel | `src/features/public-form/pages/PublicContactPage.jsx`, `src/features/public-form/components/PublicFloating3D.jsx` | 1) `publicFormMock.js` (l. 113) injecte `estimatedAmount: 25000` par défaut alors qu’aucun champ budget n’existe dans le formulaire. 2) `publicFormMock.js` (l. 9) bloque après 3 envois/minute au lieu des 10 envois/minute prévus au cahier. 3) `INEFFECTIVE_DYNAMIC_IMPORT` annule le lazy loading de `PublicFloating3D.jsx`. | Aucun |
| **Pages 403 et 404** | ✅ Fait | `src/app/pages/ForbiddenPage.jsx`, `src/app/pages/NotFoundPage.jsx` | Aucun manque bloquant (sur 403, le message mentionne uniquement « Votre profil commercial » même si un utilisateur non autorisé autre y accédait). | Aucun |

---

## 3. Règles métier

| Règle | Statut | Fichier(s) | Remarque |
| --- | --- | --- | --- |
| **Commercial limité à ses propres leads (liste, fiche, recherche, export, accès direct par URL)** | ✅ Fait | `src/features/leads/mocks/leadsMock.js`, `src/features/pipeline/mocks/pipelineMock.js`, `src/features/dashboard/mocks/dashboardMock.js`, `src/features/tasks/mocks/tasksMock.js`, `src/features/interactions/mocks/interactionsMock.js`, `src/app/layout/CommandPalette.jsx` | `scopeLeadsForActor` filtre sur `assigneeId === actor.id`. En accès direct par URL (`/leads/lead-2`), `mockGetLeadDetail` renvoie `403` affiché dans `ErrorState` (sans redirection vers `/403`). L’export CSV dans `LeadsListPage` réutilise `leadsService.list` (donc scopé au commercial, mais plafonné à 100 lignes). `CommandPalette.jsx` filtre côté mock sans appel API. |
| **Pages Admin interdites au commercial** | ✅ Fait | `src/app/router.jsx`, `src/app/guards/RoleGuard.jsx`, `src/app/layout/Sidebar.jsx`, `src/app/layout/CommandPalette.jsx`, `src/app/pages/ForbiddenPage.jsx` | Routes `/admin/*` enveloppées par `RoleGuard allowedRoles={[ROLES.ADMIN]}` -> redirection `/403` (vérifié dans Chromium sur `/admin/users`). Menu masqué dans `Sidebar` et `CommandPalette`. |
| **Gagné seulement depuis Proposition ; Perdu avec motif ; réouverture réservée à l’Admin avec motif** | 🟡 Partiel | `src/shared/utils/pipelineRules.js`, `src/features/pipeline/mocks/pipelineMock.js`, `src/features/pipeline/components/StageTransitionModal.jsx`, `src/features/pipeline/pages/PipelineKanbanPage.jsx`, `src/features/leads/pages/LeadDetailPage.jsx` | La validation centrale (`validateStageTransition`) et le mock respectent strictement les règles (Gagné uniquement depuis étape 4 ; Perdu étapes 1–4 avec `lostReason` ; réouverture Admin uniquement vers `Qualification` depuis Gagné et `Nouveau` depuis Perdu avec `reopenReason`). **Anomalie UI :** dans `PipelineKanbanPage.jsx` (l. 85-90) et `LeadDetailPage.jsx` (l. 100-105), si un Admin tente de rouvrir un lead clôturé vers une mauvaise étape cible (ex. Gagné → Nouveau), la modale s’ouvre quand même avant de renvoyer une erreur 422 après validation. |
| **Doublon sur email ou téléphone, à la création et à la modification ; forçage réservé à l’Admin** | 🟡 Partiel | `src/features/leads/mocks/leadsMock.js`, `src/features/leads/components/LeadFormModal.jsx`, `src/features/leads/services/leadsService.js` | **Défaut majeur :** `findDuplicateLead` et la vérification `forceDuplicate` + `ROLES.ADMIN` sont implémentés dans `mockCreateLead` (l. 129-139), mais **totalement absents de `mockUpdateLead` (l. 199-258)**. Modifier un lead avec l’email ou le téléphone d’un autre lead ne déclenche aucune erreur 409 en mode mock. De plus, `leadsService.checkDuplicate` n’est pas appelé dans `LeadFormModal.jsx` et n’envoie pas `excludeId` au backend réel. |
| **Au moins un email ou un téléphone ; téléphone normalisé en +212** | ✅ Fait | `src/shared/utils/validators.js`, `src/features/leads/components/LeadFormModal.jsx`, `src/features/leads/mocks/leadsMock.js`, `src/features/import/mocks/importMock.js` | `validateLeadContact` impose email ou téléphone ; `isValidPhoneMA` et `normalizePhoneMA` normalisent vers `+212XXXXXXXXX` (leads création/édition, import CSV, formulaire public). *Note :* `usersMock.js` (l. 47, 81) ne normalise pas `phone` sur les comptes utilisateurs. |
| **Appel ou email sortant : « Nouveau » passe à « Contacté »** | ✅ Fait | `src/features/interactions/mocks/interactionsMock.js` (l. 35-52), `src/features/interactions/components/LeadInteractionsSection.jsx` | Si `lead.stageId === 1`, `direction === 'OUTBOUND'` et `type === 'CALL' \| 'EMAIL'`, l’étape passe à `2`, `firstContactedAt` est renseigné, une entrée `stageHistory` est ajoutée et le score est recalculé. |
| **Relances « du jour » et « en retard » à l’heure du Maroc** | ✅ Fait | `src/shared/utils/pipelineRules.js` (l. 151-180), `src/shared/utils/formatters.js`, `src/features/tasks/mocks/tasksMock.js` | `getCasablancaDateKey` et `classifyFollowUp` comparent les dates `YYYY-MM-DD` en `timeZone: 'Africa/Casablanca'` et distinguent `OVERDUE`, `TODAY`, `UPCOMING`, `DONE` (y compris échéance du jour déjà passée -> `OVERDUE`). |
| **Scoring par règles et catégories Chaud, Tiède, Froid** | ✅ Fait | `src/shared/utils/pipelineRules.js` (l. 103-146), `src/features/scoring/components/ScoreBreakdownCard.jsx`, `src/features/users/mocks/usersMock.js` (l. 179-184) | Règles exactes : +20 téléphone, +15 entreprise, +20 montant > seuil, +10 par interaction sortante (plafonné à 30), -15 si inactif ≥ 7 jours (étapes 1–4), borné 0–100. Catégories `CHAUD` (≥ 70), `TIEDE` (40–69), `FROID` (< 40). |
| **Modes d’assignation MANUAL, ROUND_ROBIN, LOAD_BALANCING** | ✅ Fait | `src/features/assignment/mocks/assignmentMock.js` (l. 5-30), `src/features/assignment/pages/AssignmentPage.jsx` | Les 3 modes sont sélectionnables et appliqués par `pickNextAssignee` lors de la création de lead, du Web-to-Lead, de l’import CSV et de l’auto-répartition en masse (en excluant les commerciaux inactifs). |
| **Formules des 6 KPIs, avec division par zéro gérée** | ✅ Fait | `src/shared/utils/pipelineRules.js` (l. 185-227), `src/features/dashboard/pages/DashboardOverviewPage.jsx` | 1) `globalConversion` (`totalLeads > 0 ? won/total*100 : 0`) ; 2) `winRate` (`closedTotal > 0 ? won/closedTotal*100 : 0`) ; 3) `avgFirstContactHours` (`contactedLeads.length > 0 ? ... : 0`) ; 4) `wonAmount` ; 5) `pipelineAmount` (étapes 1–4) ; 6) `overdueFollowUpsCount` / `overdueRatio` (`openFollowUps.length > 0 ? ... : 0`). |
| **Consentement, honeypot, anonymisation d’un lead** | ✅ Fait | `src/features/public-form/pages/PublicContactPage.jsx`, `src/features/public-form/mocks/publicFormMock.js`, `src/features/leads/pages/LeadDetailPage.jsx`, `src/features/leads/mocks/leadsMock.js` (l. 260-296) | Consentement CNDP loi 09-08 obligatoire ; champ piège `website` (`sr-only`, `tabIndex={-1}`) retournant un succès silencieux sans écriture ; anonymisation réservée à `ROLE_ADMIN` remplaçant identité, email, téléphone et notes tout en conservant `estimatedAmount` et l’audit `ANONYMISATION_CNDP`. |

---

## 4. Branchement API

### Les composants appellent-ils uniquement les services ?

**Non.** Une violation directe existe dans `src/app/layout/CommandPalette.jsx` (ligne 5), qui importe `{ getMockDb } from '../../shared/mocks/crmStore.js'` et lit `db.leads` directement en mémoire/localStorage sans passer par `leadsService`. Tous les autres composants, pages et contextes appellent uniquement les modules `*Service.js` (et les utilitaires purs `pipelineRules.js`, `formatters.js`, `validators.js`).

### Tableau des routes du contrat API

*(Note : aucun fichier de contrat OpenAPI/Swagger externe n’est présent dans le dépôt ; les « routes du contrat » ci-dessous recensent l’intégralité des routes HTTP attendues par le front dans `src/features/*/services/*.js` et la base `VITE_API_URL = 'http://localhost:8000/api/v1'` définie dans `src/shared/api/httpClient.js`.)*

| Route attendue (`/api/v1/...`) | Fonction du service | Mock présent | Différences / écarts constatés |
| --- | --- | --- | --- |
| `POST /auth/login` | `authService.login` (`src/features/auth/services/authService.js`) | ✅ (`mockLogin`) | Attend `{ accessToken, refreshToken, user }` en réponse. |
| `POST /auth/refresh` | `authService.refresh` (`src/features/auth/services/authService.js`) | ✅ (`mockRefreshToken`) | Envoie `{ refreshToken }`. Utilise `httpClient` directement : risque de blocage de la file 401 si `/auth/refresh` renvoie 401 pendant `isRefreshing = true` (voir section JWT ci-dessous). |
| `GET /auth/me` | `authService.me` (`src/features/auth/services/authService.js`) | ✅ (`mockFetchMe`) | Attend l’objet utilisateur directement dans `res.data`. |
| `POST /auth/logout` | `authService.logout` (`src/features/auth/services/authService.js`) | ✅ (vidage localStorage) | Ignore silencieusement les erreurs réseau (`.catch(() => {})`). |
| `GET /leads` | `leadsService.list` (`src/features/leads/services/leadsService.js`) | ✅ (`mockListLeads`) | En mode mock retourne aussi `users: db.users` dans la réponse pour afficher les noms des commerciaux ; en mode réel, si `/leads` ne renvoie pas `users`, le filtre et la colonne commercial dans `LeadsListPage.jsx` (l. 121, 298) afficheront « Non assigné » et une liste vide. |
| `GET /leads/duplicate-check` | `leadsService.checkDuplicate` (`src/features/leads/services/leadsService.js`) | ✅ (`mockDuplicateCheck`) | **Écart :** le paramètre `excludeId` est passé à `mockDuplicateCheck` mais **omis** dans l’appel réel `httpClient.get('/leads/duplicate-check', { params: { email, phone } })` (l. 29). De plus, fonction jamais appelée par l’UI. |
| `GET /leads/:id` | `leadsService.getById` (`src/features/leads/services/leadsService.js`) | ✅ (`mockGetLeadDetail`) | Attend un agrégat complet `{ lead, assignee, interactions, followUps, tasks, stageHistory, assignmentHistory, users, settings }` en un seul endpoint. |
| `POST /leads` | `leadsService.create` (`src/features/leads/services/leadsService.js`) | ✅ (`mockCreateLead`) | Envoie `forceDuplicate` dans le payload. |
| `PATCH /leads/:id` | `leadsService.update` (`src/features/leads/services/leadsService.js`) | ✅ (`mockUpdateLead`) | Envoie `version` pour le verrouillage optimiste. Côté mock, ne contrôle pas les doublons. |
| `POST /leads/:id/anonymize` | `leadsService.anonymize` (`src/features/leads/services/leadsService.js`) | ✅ (`mockAnonymizeLead`) | Conforme. |
| `DELETE /leads/:id` | `leadsService.remove` (`src/features/leads/services/leadsService.js`) | ✅ (`mockDeleteLead`) | Conforme. |
| `GET /export/leads` *(absent)* | ❌ Absent | ❌ Absent | `LeadsListPage.jsx` simule l’export via `leadsService.list({ ..., limit: 100 })`, plafonné à 100 lignes au lieu d’appeler `GET /export/leads`. |
| `GET /leads` *(recherche globale Ctrl+K)* | ❌ Non branché | ❌ Lit `crmStore.js` | `CommandPalette.jsx` n’appelle pas `leadsService.list`. |
| `POST /leads/:leadId/interactions` | `interactionsService.create` (`src/features/interactions/services/interactionsService.js`) | ✅ (`mockCreateInteraction`) | Envoie aussi `followUpDueAt` et `followUpNote` dans le même payload ; attend `{ interaction, lead }`. |
| `DELETE /interactions/:id` | `interactionsService.remove` (`src/features/interactions/services/interactionsService.js`) | ✅ (`mockDeleteInteraction`) | Conforme. |
| `GET /pipeline/stages` | `pipelineService.getStages` (`src/features/pipeline/services/pipelineService.js`) | ✅ (`PIPELINE_STAGES`) | **Écart :** pas de `try/catch` ni `normalizeApiError(err)` contrairement aux autres services (l. 7-10) ; méthode par ailleurs jamais appelée dans l’UI. |
| `GET /pipeline/board` | `pipelineService.getBoard` (`src/features/pipeline/services/pipelineService.js`) | ✅ (`mockGetPipelineBoard`) | Attend `{ columns, users }`. |
| `PATCH /leads/:leadId/stage` | `pipelineService.transitionStage` (`src/features/pipeline/services/pipelineService.js`) | ✅ (`mockTransitionStage`) | Envoie `{ toStageId, lostReason, reopenReason, version }`. |
| `GET /follow-ups` | `tasksService.listAll` (`src/features/tasks/services/tasksService.js`) | ✅ (`mockListFollowUpsAndTasks`) | Attend `{ followUps, tasks, leads }` en un seul appel sur `/follow-ups`, incluant `bucket` pré-calculé (`TODAY`/`OVERDUE`/`UPCOMING`/`DONE`) et `leads` pour le `<Select>` de création de tâche. |
| `PATCH /interactions/:id/follow-up` | `tasksService.completeFollowUp` (`src/features/tasks/services/tasksService.js`) | ✅ (`mockCompleteFollowUp`) | Envoie `{ status: 'DONE' }`. |
| `POST /tasks` | `tasksService.createTask` (`src/features/tasks/services/tasksService.js`) | ✅ (`mockCreateTask`) | Conforme. |
| `PATCH /tasks/:id` | `tasksService.toggleTask` (`src/features/tasks/services/tasksService.js`) | ✅ (`mockToggleTask`) | Envoie `PATCH /tasks/:id` sans corps (`body` vide) pour inverser le statut. |
| `GET /dashboard/summary`, `/by-source`, `/by-user`, `/trend`, `/lost-reasons` | `dashboardService.getDashboardData` (`src/features/dashboard/services/dashboardService.js`) | ✅ (`mockGetDashboardSummary`) | En mode réel, envoie 5 requêtes parallèles (`.catch(() => ({ data: [] }))` sur `/by-user` uniquement). En mode réel, `summaryRes.data` doit fournir `{ kpis, stageSummary, recentLeads }`. |
| `GET /users` | `usersService.list` (`src/features/users/services/usersService.js`) | ✅ (`mockListUsers`) | Attend `leadsCount` et `activeLeadsCount` par utilisateur. |
| `POST /users` | `usersService.create` (`src/features/users/services/usersService.js`) | ✅ (`mockCreateUser`) | N’envoie pas de mot de passe initial dans `UserFormModal.jsx`. |
| `PATCH /users/:id` | `usersService.update` (`src/features/users/services/usersService.js`) | ✅ (`mockUpdateUser`) | Conforme. |
| `PATCH /users/:id/status` | `usersService.toggleStatus` (`src/features/users/services/usersService.js`) | ✅ (`mockToggleUserStatus`) | Envoie `{ isActive }`. |
| `POST /users/:fromUserId/reassign-leads` | `usersService.reassignLeads` (`src/features/users/services/usersService.js`) | ✅ (`mockReassignUserLeads`) | Envoie `{ toUserId }`, attend `{ reassignedCount }`. |
| `GET /settings/scoring` et `PUT /settings/scoring` | `usersService.getSettings` / `updateSettings` (`src/features/users/services/usersService.js`) | ✅ (`mockGetCrmSettings` / `mockUpdateCrmSettings`) | Regroupe `scoreAmountThreshold` et `retentionMonths` sous `/settings/scoring`. |
| `GET /settings/assignment` et `PUT /settings/assignment` | `assignmentService.getOverview` / `updateMode` (`src/features/assignment/services/assignmentService.js`) | ✅ (`mockGetAssignmentOverview` / `mockUpdateAssignmentMode`) | `GET /settings/assignment` doit aussi renvoyer `{ mode, commercials, unassignedLeads }`. |
| `PUT /leads/:leadId/assignee` | `assignmentService.assignSingle` (`src/features/assignment/services/assignmentService.js`) | ✅ (`mockAssignLead`) | Service prêt mais jamais appelé dans l’UI. |
| `POST /leads/bulk-assign` | `assignmentService.bulkAssign` (`src/features/assignment/services/assignmentService.js`) | ✅ (`mockBulkAssign`) | Envoie `{ leadIds, assigneeId, mode }`, attend `{ assignedCount }`. |
| `GET /audit-logs` | `auditService.list` (`src/features/audit/services/auditService.js`) | ✅ (`mockListAuditLogs`) | Passe `{ entityType, search }` en query params. |
| `POST /leads/import` | `importService.uploadCsv` (`src/features/import/services/importService.js`) | ✅ (`mockImportCsvText`) | Envoie `multipart/form-data` (`file`) avec progression `onUploadProgress` ; attend `{ totalRows, importedCount, rejectedCount, errors }`. |
| `POST /public/leads` | `publicFormService.submitLead` (`src/features/public-form/services/publicFormService.js`) | ✅ (`mockSubmitPublicLead`) | Ajoute le header `X-API-Key` depuis `VITE_PUBLIC_API_KEY`. |
| `GET /notifications`, `PATCH /notifications/:id/read`, `POST /notifications/read-all` | `notificationsService.list` / `markAsRead` / `markAllAsRead` (`src/features/notifications/services/notificationsService.js`) | ✅ (`notificationsMock.js`) | En mode réel, `markAsRead` et `markAllAsRead` supposent que l’API retourne la liste complète mise à jour des notifications (`setNotifications(updated)` dans `Topbar.jsx` l. 47-53). |

---

### Gestion du JWT, du rafraîchissement et des erreurs 401, 403, 409, 422, 429

- **JWT et rafraîchissement (`src/shared/api/httpClient.js`, `src/features/auth/services/authService.js`, `src/features/auth/context/AuthContext.jsx`) :**
  - Les jetons `{ accessToken, refreshToken }` sont stockés dans `localStorage` (`atlascrm_tokens`) et injectés automatiquement dans `Authorization: Bearer ...` par l’intercepteur de requête (`httpClient.js:68-74`).
  - L’intercepteur de réponse (`httpClient.js:76-110`) intercepte les erreurs `401`, verrouille avec `isRefreshing` et met en file d’attente les requêtes concurrentes dans `pendingQueue` pour les rejouer avec le nouveau jeton.
  - **Bug critique en mode API réel :** `authService.refresh()` (ligne 41) appelle `httpClient.post('/auth/refresh', ...)` sans flag `_retry: true` (ni instance Axios séparée). Si le serveur renvoie `401` sur `/auth/refresh` pendant que `isRefreshing === true`, l’intercepteur entre dans `if (isRefreshing)` (ligne 83) et empile la requête `/auth/refresh` dans `pendingQueue` qui attend sa propre résolution — provoquant un **deadlock infini** (promesse jamais résolue, `onUnauthorized` jamais appelé).
- **Erreurs `401` :** Normalisées dans `apiError.js` (`Session expirée ou identifiants invalides.`), affichées dans `LoginForm.jsx` avec compteur d’essais en mode mock (`authMock.js:69-73`).
- **Erreurs `403` :** Route admin interdite gérée par `RoleGuard.jsx` -> `/403` (`ForbiddenPage.jsx`). Compte désactivé au login (`403`) affiché en alerte spécifique dans `LoginForm.jsx` (`Compte désactivé`). Accès direct par URL à un lead non assigné au commercial -> `403` affiché dans `ErrorState` sur `LeadDetailPage.jsx`.
- **Erreurs `409` :**
  - Doublon lead à la création (`409` avec `details.existingLead`) géré dans `LeadFormModal.jsx` (l. 95-96, bannière d’alerte + bouton de forçage réservé `ROLE_ADMIN`). *Absent sur `mockUpdateLead`.*
  - Conflit de version optimiste (`409` avec `conflictVersion`) géré dans `PipelineKanbanPage.jsx` (l. 66, toast d’erreur + rechargement `loadBoard()`) et `LeadDetailPage.jsx` (l. 83, toast + `loadDetail()`). Dans `LeadFormModal.jsx` (l. 94-99), un 409 de version sans `existingLead` affiche `serverError` dans la modale sans recharger automatiquement la fiche.
- **Erreurs `422` :** Normalisées dans `apiError.js` (`Données ou transition non valides.`), renvoyées par `pipelineMock.js`, `usersMock.js`, `assignmentMock.js`, `tasksMock.js`, `importMock.js`, `publicFormMock.js` et affichées par toast ou message inline.
- **Erreurs `429` :** Verrouillage connexion après 5 échecs / 60s (`authMock.js`) avec bannière dédiée ambre `Accès temporairement limité (429)` dans `LoginForm.jsx` (l. 47-60). Rate-limit Web-to-Lead dans `publicFormMock.js` réglé à 3 envois / 60s (écart avec les 10 envois / 60s du cahier) affiché en alerte dans `PublicContactPage.jsx`.

---

## 5. Interface et qualité

### Vérification par écran

*(Vérifications effectuées : lecture intégrale du code + session headless Chromium via `playwright-cli` sur les viewports `1440×900`, `768×1024` et `390×844`, test du mode sombre et de `prefers-reduced-motion: reduce`. Les points marqués « Non vérifié » n’ont pas été testés directement au clavier / lecteur d’écran / contexte WebGL perdu.)*

| Écran | Chargement | Vide | Erreur | Succès | 768 px & Mobile (390 px) | Mode sombre | Clavier & Contrastes | 3D & repli sans WebGL |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| **Connexion** | Bouton `loading` (`LoginForm.jsx`) | N/A | Alerte `role="alert"` 401/403/429 | Toast + redirection | ✅ `overflowX: false` à 768 et 390 px (panneau gauche masqué `< lg`) | ✅ `LoginPage.jsx` + toggle thème fonctionnel | Labels + `aria-label` présents ; parcours complet au clavier : **❓ Non vérifié** | `LoginFunnel3D.jsx` + `ThreeCanvasShell` -> `LoginFunnelFallback` (CSS). Repli `prefers-reduced-motion` : ✅ ; perte contexte WebGL : **❓ Non vérifié** en exécution |
| **Layout (Topbar, Sidebar, Recherche, Notifications)** | ❌ Pas de loader sur notifications | ✅ « Aucune notification récente » / « Aucun résultat » | ❌ Aucune gestion d’erreur sur `notificationsService` | Toast info (déconnexion, tout marquer lu) | ✅ `overflowX: false` ; tiroir mobile `lg:hidden` | ⚠️ Lors du basculement dynamique sur `/`, un léger décalage visuel transitoire a été observé sur `surface-glass` (`Topbar`/`Sidebar`) et boutons pendant la ré-instanciation WebGL ; après stabilisation (600 ms), `rgba(14,22,41,0.78)` et `rgb(14,22,41)` sont bien appliqués | Raccourci `Ctrl+K` / `Cmd+K` et `Escape` sur `Modal` ; focus trap dans modales/tiroir mobile : ❌ Absent (`Modal.jsx`, `Sidebar.jsx`) | N/A |
| **Profil** | N/A | N/A | N/A | N/A | Menu dans `Topbar.jsx` | Menu dans `Topbar.jsx` | **❓ Non vérifié** | N/A |
| **Liste des leads** | ✅ `TableSkeleton` (`DataTable`) | ✅ `EmptyState` + `EmptyState3D` | ✅ `ErrorState` + Réessayer | ✅ Toast création / export CSV | ✅ `overflowX: false` global (tableau scrollable horizontalement dans `.overflow-x-auto`) ; inputs `type="date"` affichent `mm/dd/yyyy` en locale navigateur `en-US` | ⚠️ `EmptyState` n’hérite pas de `isDark` (l’objet 3D vide reste en palette claire) | Tri clavier via `<button>` dans `<th>` ; lignes `<tr>` cliquables **sans `tabIndex` ni `onKeyDown`** (`DataTable.jsx:76-83`) | `EmptyState3D` via `ThreeCanvasShell` (repli icône `Box`) ; `prefers-reduced-motion` : ✅ |
| **Kanban** | ✅ 6 `Skeleton` | ✅ « Aucun lead à cette étape » par colonne | ✅ `ErrorState` + Réessayer | ✅ Toast transition | ✅ `overflowX: false` global (scroll horizontal interne du board `overflow-x-auto`) | ✅ Colonnes et cartes adaptées | ✅ `KeyboardSensor` `@dnd-kit` + `<select>` d’étape dédié au clavier sur chaque carte | Pas de WebGL (CSS uniquement `rotate-[1.5deg] scale-[1.03]`, conforme) |
| **Formulaire lead** | ✅ Bouton `loading` | N/A | ✅ Alerte 409 + validation champs + `serverError` | ✅ Callback + toast | ✅ Grille responsive `sm:grid-cols-2/3` (`Modal.jsx` déborde verticalement sans `max-h-[90vh] overflow-y-auto` sur petits écrans) | ✅ Modale `surface-glass` | `Escape` ferme la modale ; pas de focus trap | N/A |
| **Fiche lead** | ✅ 4 `Skeleton` | ✅ Messages vides par bloc (interactions, relances, tâches, historiques) | ✅ `ErrorState` + toast 409/422 | ✅ Toasts CRUD / étape / CNDP | ✅ `overflowX: false` à 768 et 390 px | ✅ Adapté | Stepper en `<button>` ; contraste global : **❓ Non vérifié** exhaustive | N/A |
| **Relances et tâches** | ✅ 2 `Skeleton` | ✅ `EmptyState` (relances) / texte (tâches) | ✅ `ErrorState` + toast | ✅ Toasts | ✅ `overflowX: false` à 768 et 390 px | ⚠️ `EmptyState` sans `isDark` | Onglets `role="tablist"` / `role="tab"` + `aria-selected` | `EmptyState3D` si onglet vide |
| **Tableau de bord** | ✅ 6 `Skeleton` | ✅ Messages vides par graphique | ❌ **Absent** (pas de `.catch()` ni `ErrorState` dans `DashboardOverviewPage.jsx`) | N/A (export CSV/PDF direct) | ✅ `overflowX: false` à 768 et 390 px | ✅ Entonnoir 3D réagit à `isDark` | `TiltKpiCard` et synthèse 6 étapes cliquables ; clavier sur canvas 3D non navigable (compensé par la liste de boutons « Synthèse des 6 étapes » à côté) | `PipelineFunnel3D.jsx` + `PipelineFunnelFallback` ; repli `prefers-reduced-motion` : ✅ (`0` canvas, boutons visibles). **Défaut :** `INEFFECTIVE_DYNAMIC_IMPORT` annule le code-splitting lazy de Three.js |
| **Utilisateurs** | ✅ `TableSkeleton` | ✅ `EmptyState` | ✅ `ErrorState` + toast | ✅ Toasts | ✅ `overflowX: false` à 768 et 390 px | ⚠️ `EmptyState` sans `isDark` | Boutons d’actions avec `aria-label` | `EmptyState3D` si vide |
| **Assignation** | ✅ 3 `Skeleton` | ✅ `EmptyState` si file vide | ✅ `ErrorState` + toast | ✅ Toasts | ✅ `overflowX: false` à 768 et 390 px (tableau encapsulé `overflow-x-auto`) | ⚠️ `EmptyState` sans `isDark` | Cases à cocher avec `aria-label` ; cartes modes en `<button>` | `EmptyState3D` si vide |
| **Import CSV** | ✅ Barre de progression (%) | ✅ Zone drag-and-drop initiale | ✅ Alerte `role="alert"` + tableau erreurs | ✅ Toast + cartes bilan | ✅ `overflowX: false` à 768 et 390 px | ✅ Adapté | `<input type="file" className="sr-only">` déclenché par bouton | `EmptyState3D` si tableau erreurs vide |
| **Journal d’audit** | ✅ `TableSkeleton` | ✅ `EmptyState` | ✅ `ErrorState` | N/A (lecture seule) | ✅ `overflowX: false` à 768 et 390 px | ⚠️ `EmptyState` sans `isDark` | Accordéon `<button aria-expanded>` | `EmptyState3D` si vide |
| **Paramètres** | ✅ `Skeleton` | N/A | ✅ `ErrorState` (sans `onRetry`) + toast | ✅ Toast | ✅ `overflowX: false` à 768 et 390 px | ✅ Adapté | Labels explicites et `hint` reliés par `aria-describedby` | N/A |
| **Formulaire public** | ✅ Bouton `loading` | N/A | ✅ Validation par champ + alerte 422/429 | ✅ Écran confirmation + référence | ✅ `overflowX: false` à 768 et 390 px | ✅ Adapté | Honeypot `aria-hidden="true"` `tabIndex={-1}` ; `<label>` de « Votre besoin » sans `htmlFor` (`PublicContactPage.jsx:257`) | `PublicFloating3D.jsx` + `PublicFloatingFallback` (SVG) ; **Défaut :** `INEFFECTIVE_DYNAMIC_IMPORT` annule le lazy loading |
| **Pages 403 et 404** | N/A | N/A | Pages d’erreur dédiées | N/A | ✅ `overflowX: false` à 768 et 390 px | ✅ Adapté | `<Link>` + `<Button>` accessible | N/A |

**Contrôle de la fluidité 3D :**
- Sur les 4 scènes (`LoginFunnel3D.jsx`, `PipelineFunnel3D.jsx`, `PublicFloating3D.jsx`, `EmptyState3D.jsx`), la détection de rendu logiciel (`SwiftShader` / `llvmpipe` / `softpipe`) passe par `scheduleAfterDraw(renderer, tick)` avec pause de 80 ms après `fenceSync` pour éviter de saturer le CPU, et par `requestAnimationFrame` sur GPU matériel ; `RoomEnvironment`, géométries et matériaux sont libérés dans le cleanup `useEffect`.
- En revanche, le lazy loading demandé pour Three.js est **partiellement inefficace** : `PipelineFunnel3D.jsx` et `PublicFloating3D.jsx` exportent à la fois le composant 3D par défaut et le composant `*Fallback` nommé, obligeant `DashboardOverviewPage.jsx` et `PublicContactPage.jsx` à les importer statiquement. Résultat confirmé par `vite build` : le chunk principal `index-C9H5B9sq.js` pèse **1 918,95 kB** (533,71 kB gzip) car Three.js y est inclus dès le chargement initial.

---

### Fichiers de plus de 200 lignes (`wc -l`)

| Fichier | Lignes (`wc -l`) |
| --- | --- |
| `src/features/leads/pages/LeadDetailPage.jsx` | 479 |
| `src/features/leads/pages/LeadsListPage.jsx` | 408 |
| `src/features/assignment/pages/AssignmentPage.jsx` | 347 |
| `src/features/auth/components/LoginFunnel3D.jsx` | 331 |
| `src/shared/mocks/crmStore.js` | 328 |
| `src/features/leads/mocks/leadsMock.js` | 322 |
| `src/features/dashboard/pages/DashboardOverviewPage.jsx` | 310 |
| `src/features/tasks/pages/TasksFollowUpsPage.jsx` | 307 |
| `src/features/users/pages/UsersPage.jsx` | 305 |
| `src/features/public-form/pages/PublicContactPage.jsx` | 301 |
| `src/features/dashboard/components/PipelineFunnel3D.jsx` | 296 |
| `src/features/leads/components/LeadFormModal.jsx` | 258 |
| `src/features/import/pages/ImportCsvPage.jsx` | 238 |
| `src/features/import/mocks/importMock.js` | 237 |
| `src/shared/utils/pipelineRules.js` | 231 |
| `src/app/layout/Topbar.jsx` | 226 |
| `src/features/interactions/components/LeadInteractionsSection.jsx` | 220 |
| `src/features/dashboard/components/DashboardCharts.jsx` | 213 |

---

### Code dupliqué identifié

1. **Mapping score -> température/ton (`hot` / `warm` / `cold` et `Chaud` / `Tiède` / `Froid`) :**
   - `src/features/leads/pages/LeadsListPage.jsx` (l. 160-161)
   - `src/features/dashboard/pages/DashboardOverviewPage.jsx` (l. 116-117)
   - `src/features/pipeline/components/KanbanCard.jsx` (l. 26-27)
   - `src/features/scoring/components/ScoreBreakdownCard.jsx` (l. 11-12, variante via `category`)
2. **Résolution `userId` -> nom complet (`getUserName` / `findUserName`) :**
   - `src/features/leads/pages/LeadsListPage.jsx` (l. 120-123)
   - `src/features/leads/pages/LeadDetailPage.jsx` (l. 175-179)
   - `src/features/pipeline/components/KanbanColumn.jsx` (l. 12-15)
   - `src/features/interactions/components/LeadInteractionsSection.jsx` (l. 73-76)
3. **Logique d’ouverture de la modale de transition (`handleStageClick` / `handleRequestStageChange`, y compris la condition redondante `if (check.requiresReason ...)` écrite deux fois de suite) :**
   - `src/features/leads/pages/LeadDetailPage.jsx` (l. 89-118)
   - `src/features/pipeline/pages/PipelineKanbanPage.jsx` (l. 74-103)
4. **Création d’entrées dans le journal d’audit (`db.auditLogs.unshift(...)`) :**
   - Fonction `appendAudit` uniquement dans `src/features/users/mocks/usersMock.js` (l. 6-19), mais dupliquée en objets littéraux dans `src/features/leads/mocks/leadsMock.js` (l. 183, 243, 282, 308), `src/features/pipeline/mocks/pipelineMock.js` (l. 95), `src/features/assignment/mocks/assignmentMock.js` (l. 61, 148) et `src/features/import/mocks/importMock.js` (l. 214).
5. **Boilerplate Three.js (`WebGLRenderer`, `RoomEnvironment` PMREM, `webglcontextlost`/`restored`, `scheduleAfterDraw`, cleanup) :**
   - Répété dans `LoginFunnel3D.jsx`, `PipelineFunnel3D.jsx`, `PublicFloating3D.jsx` et `EmptyState3D.jsx`.
6. **Génération de téléchargement Blob CSV :**
   - Centralisée dans `downloadCsv` (`src/shared/utils/formatters.js`, l. 100-123) et réimplémentée à la main dans `importService.downloadTemplate` (`src/features/import/services/importService.js`, l. 6-16).

---

### Textes non français / codes techniques exposés dans l’interface

- `src/features/assignment/pages/AssignmentPage.jsx` (l. 21, 28, 35, 75, 121) : libellés `MANUAL`, `ROUND_ROBIN`, `LOAD_BALANCING` affichés dans les titres de cartes et les toasts (« Mode d’assignation mis à jour : ROUND_ROBIN »).
- `src/features/users/components/UserFormModal.jsx` (l. 108-109) : `ROLE_COMMERCIAL` et `ROLE_ADMIN` affichés entre parenthèses dans les options du `<Select>`.
- `src/features/audit/pages/AuditPage.jsx` (l. 112, 115) : `log.entityType` brut (`LEAD`, `USER`, `SETTINGS`) et clés d’objet `before`/`after` en anglais (`assigneeId`, `isActive`, `estimatedAmount`, `scoreAmountThreshold`, `retentionMonths`).
- `src/features/leads/pages/LeadDetailPage.jsx` (l. 377, 428) : `ah.mode` brut (`MANUAL_BULK_USER`, `MANUAL_BULK`, `MANUAL`) et `v{lead.version}` (« Version verrouillage : v1 »).
- `src/shared/mocks/crmStore.js` (l. 246) : mot anglais `Round-Robin` dans la notification `notif-4`.
- `src/features/auth/mocks/authMock.js` (l. 101) : message d’erreur technique `Refresh token manquant.` (en anglais partiel).
- `src/app/layout/Topbar.jsx` (l. 83) : raccourci `Ctrl+K` (standard clavier, mais non adapté en `⌘K` sur macOS).
- `src/features/leads/pages/LeadsListPage.jsx` (l. 319, 330) : les champs natifs `<input type="date">` affichent le placeholder système `mm/dd/yyyy` lorsque la locale du navigateur est anglophone (constaté visuellement sur mobile 390 px).

---

## 6. Synthèse — Les 10 problèmes les plus graves

| # | Priorité | Problème constaté (avec fichiers) | Responsable | Correction proposée |
| --- | --- | --- | --- | --- |
| **1** | **P1** | **Détection de doublon absente lors de la modification d’un lead** : `mockUpdateLead` (`src/features/leads/mocks/leadsMock.js:199-258`) ne vérifie jamais `findDuplicateLead` ; `leadsService.checkDuplicate` ne transmet pas `excludeId` en mode réel (`leadsService.js:29`) et `LeadFormModal.jsx` affiche « Forcer la création (Admin) » même en édition. | **Nouhail** | Appeler `findDuplicateLead(db, nextLead, id)` dans `mockUpdateLead` avec prise en charge de `forceDuplicate` (Admin uniquement), transmettre `excludeId` dans `leadsService.checkDuplicate`, et adapter le libellé de forçage en mode édition dans `LeadFormModal.jsx`. |
| **2** | **P1** | **Recherche globale (`Ctrl+K`) couplée en direct au store mock** : `src/app/layout/CommandPalette.jsx:5` importe `getMockDb()` depuis `crmStore.js`, rendant la recherche globale totalement non fonctionnelle lorsque `VITE_API_MODE=real`. | **Kawtar** | Remplacer l’accès direct à `getMockDb()` par un appel asynchrone debouncé à `leadsService.list({ search, limit: 6 })` avec gestion d’état de chargement et d’erreur. |
| **3** | **P1** | **Deadlock potentiel sur erreur 401 lors du rafraîchissement JWT** : `authService.refresh()` (`src/features/auth/services/authService.js:41`) passe par `httpClient.post('/auth/refresh')` sans marquer `_retry` ni utiliser un client nu, si bien qu’un 401 sur `/auth/refresh` pendant `isRefreshing === true` (`src/shared/api/httpClient.js:82-95`) empile la requête dans sa propre file d’attente `pendingQueue`. | **Kawtar** | Exclure `/auth/refresh` (et `/auth/login`) de l’intercepteur 401 ou utiliser une instance Axios dédiée sans intercepteur dans `authService.refresh()`, et garantir l’appel à `onUnauthorized()` + rejet propre de la file. |
| **4** | **P1** | **Bouton « Supprimer » visible et utilisable par le commercial sur la fiche lead** : `LeadDetailPage.jsx:219-222` affiche le bouton « Supprimer » sans vérifier `isAdmin`, et `leadsMock.js:304` autorise le commercial à supprimer ses propres leads alors que la suppression est réservée à l’Admin. | **Nouhail** | Masquer le bouton « Supprimer » lorsque `!isAdmin` dans `LeadDetailPage.jsx` et renvoyer `403` dans `mockDeleteLead` si `actor?.role !== ROLES.ADMIN`. |
| **5** | **P1** | **Absence de gestion d’erreur sur le Tableau de bord** : `DashboardOverviewPage.jsx:49-56` n’a ni `.catch()` ni `<ErrorState />` ; en cas d’échec de `dashboardService.getDashboardData`, `data` reste `null` et l’écran reste bloqué sur les `Skeleton` indéfiniment. | **Hanae** | Ajouter un état `error`, un bloc `.catch((err) => ...)` et un `<ErrorState message={error} onRetry={loadDashboard} />` dans `DashboardOverviewPage.jsx`. |
| **6** | **P2** | **Export CSV de la liste des leads tronqué à 100 lignes et sans appel `GET /export/leads`** : `LeadsListPage.jsx:87-94` appelle `leadsService.list({ ..., page: 1, limit: 100 })`, perdant tous les leads au-delà du 100e et n’appelant pas `GET /export/leads`. | **Nouhail** | Ajouter `leadsService.exportCsv(filters)` (appelant `GET /export/leads` en mode réel et récupérant tous les leads filtrés sans limite 100 en mode mock). |
| **7** | **P2** | **Clic sur une notification ignorant `leadId` + aucune gestion d’erreur** : dans `Topbar.jsx:139`, le clic redirige uniquement vers `/tasks` ou `/leads` alors que chaque notification porte `n.leadId` ; `notificationsService.list` n’a aucun `.catch()`. | **Hanae** | Rediriger vers `/leads/${n.leadId}` lorsqu’un `leadId` est présent (ou `/tasks` pour les relances sans cible directe) et gérer les erreurs dans `Topbar.jsx`. |
| **8** | **P2** | **Chargement paresseux Three.js inopérant (`INEFFECTIVE_DYNAMIC_IMPORT`)** : `PipelineFunnel3D.jsx` et `PublicFloating3D.jsx` exportent leurs fallbacks dans le même fichier, annulant `React.lazy` et gonflant le bundle principal à **1 918,95 kB** (`vite build`). | **Hanae** | Déplacer `PipelineFunnelFallback` et `PublicFloatingFallback` dans des fichiers séparés (comme `LoginFunnelFallback.jsx`) pour isoler Three.js dans des chunks asynchrones distincts. |
| **9** | **P2** | **Anomalies fonctionnelles sur Web-to-Lead, Relances et Réouverture pipeline** : 1) `publicFormMock.js` attribue `estimatedAmount: 25000` par défaut et bloque après 3 envois/min (cahier : 10/min) ; 2) `TasksFollowUpsPage.jsx:46-52` déclenche un double fetch via `[taskLeadId]` et manque d’état `disabled` par ligne ; 3) `PipelineKanbanPage.jsx:85` et `LeadDetailPage.jsx:100` ouvrent la modale de réouverture même vers une étape cible invalide avant de renvoyer 422. | **Hanae** (Web-to-Lead, Relances) & **Nouhail** (Pipeline) | 1) Mettre `estimatedAmount` à `0` par défaut et passer la limite à `10` envois/min dans `publicFormMock.js`. 2) Sortir `taskLeadId` des dépendances de `loadData` et bloquer les actions pendant la requête dans `TasksFollowUpsPage.jsx`. 3) N’ouvrir `StageTransitionModal` pour réouverture que vers `Qualification` (depuis Gagné) ou `Nouveau` (depuis Perdu). |
| **10** | **P3** | **Page profil en lecture seule absente, outillage qualité incomplet (`vitest`, `@testing-library/react`, `eslint`, script `test`) et dette de duplication / fichiers > 200 lignes** : 18 fichiers dépassent 200 lignes, `npm test` échoue (`Missing script`), `EmptyState` ignore `isDark`, et `DataTable` manque de navigation clavier sur les lignes. | **Kawtar** (profil lecture seule, outillage, UI partagée) & **Nouhail / Hanae** (découpage > 200 lignes) | Ajouter une page `/profile` en lecture seule (hors changement de mot de passe), configurer `vitest`, `@testing-library/react`, `eslint` et `"test"`, extraire les helpers dupliqués et propager `isDark` dans `EmptyState.jsx` + clavier sur `DataTable.jsx`. |
