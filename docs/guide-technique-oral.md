# Documentation technique complète
## Guide d'explication et de préparation à l'oral

Ce document présente l'architecture et les principaux choix de Yallead, puis propose un
scénario de démonstration et des réponses courtes aux questions qui peuvent être posées.
Les liens vers le contrat API et les README des composants complètent les détails de
référence.

## Sommaire

1. [Présentation du projet](#1-présentation-du-projet)
2. [Architecture générale](#2-architecture-générale)
3. [Technologies et services](#3-technologies-et-services)
4. [Organisation du code](#4-organisation-du-code)
5. [Modèle métier et données](#5-modèle-métier-et-données)
6. [Fonctionnement des parcours clés](#6-fonctionnement-des-parcours-clés)
7. [API, authentification et autorisations](#7-api-authentification-et-autorisations)
8. [Configuration, installation et tests](#8-configuration-installation-et-tests)
9. [Sécurité, confidentialité et limites](#9-sécurité-confidentialité-et-limites)
10. [Démonstration conseillée](#10-démonstration-conseillée)
11. [Trame de présentation orale](#11-trame-de-présentation-orale)
12. [Questions fréquentes du jury](#12-questions-fréquentes-du-jury)
13. [Pistes d'évolution](#13-pistes-dévolution)

## 1. Présentation du projet

**Yallead** est un mini-CRM B2B destiné aux agences, PME et petites entreprises qui veulent
suivre leurs prospects et leurs activités commerciales dans un espace commun.
Le produit couvre le cycle d'un lead, de sa création à sa clôture, plutôt que de se limiter
à une simple liste de contacts.

### Objectifs métier

- Centraliser les informations et l'historique des prospects.
- Visualiser le pipeline de vente et les étapes de progression.
- Répartir les leads entre les commerciaux et suivre leur charge.
- Programmer les relances et les tâches afin de limiter les oublis.
- Aider à prioriser le travail grâce au scoring et au tableau de bord.
- Proposer une interface adaptée au contexte marocain : français, anglais, arabe/RTL,
  dirham, fuseau `Africa/Casablanca` et téléphones `+212`.

### Profils utilisateurs

| Profil | Responsabilités principales |
| --- | --- |
| Administrateur (`ROLE_ADMIN`) | Gérer les utilisateurs et paramètres, consulter l'audit, affecter et superviser les leads |
| Commercial (`ROLE_COMMERCIAL`) | Consulter et traiter ses leads, enregistrer les interactions et relances |
| Visiteur du formulaire public | Soumettre une demande de contact sans accéder à l'espace CRM |

Le périmètre fonctionnel inclut aussi l'import/export CSV, les notifications, le formulaire
Web-to-Lead et, en extension, le scoring ML, l'enrichissement et la carte.

## 2. Architecture générale

```mermaid
flowchart LR
    U[Utilisateur] --> FE[React + Vite]
    FE -->|HTTP JSON /api/v1| NG[Nginx]
    NG --> PHP[Symfony 7.4 / PHP-FPM]
    PHP --> DB[(MySQL 8.4)]
    PHP -->|événements SSE| HUB[Mercure]
    PHP -->|emails de développement| MAIL[Mailpit]
    PHP -->|messages asynchrones| MSG[Symfony Messenger]
    MSG --> ENR[Enrichissement]
    PHP -->|HTTP interne| ML[FastAPI / scikit-learn]
    FE -->|abonnement temps réel| HUB
```

Le front appelle le backend Symfony via une API REST versionnée. Le backend centralise
l'authentification, les règles métier, l'accès aux données et l'autorisation. Doctrine ORM
communique avec MySQL. Des services spécialisés complètent le parcours : Mercure pour le
temps réel, Messenger pour certaines tâches asynchrones et FastAPI pour le scoring ML.

En développement, Docker Compose décrit les services et leur réseau. L'interface peut
aussi fonctionner en mode mock sans API, notamment pour le développement UI.

## 3. Technologies et services

| Composant | Technologies | Rôle |
| --- | --- | --- |
| Front-end | React 19, JavaScript/JSX, Vite, React Router, Axios | Interface web et appels API |
| Back-end | PHP 8.3+, Symfony 7.4, Doctrine ORM | API REST, sécurité et logique métier |
| Base de données | MySQL 8.4.3 | Stockage métier |
| Documentation API | NelmioApiDoc / OpenAPI | Contrat lisible et Swagger UI |
| Temps réel | Mercure | Publication et abonnement aux notifications |
| Files asynchrones | Symfony Messenger avec transport Doctrine | Traitements différés, dont l'enrichissement |
| Scoring avancé | Python, FastAPI, scikit-learn | Prédiction de probabilité de conversion |
| Conteneurs locaux | Docker Compose, Nginx | Démarrage reproductible des composants |

### Services et ports en développement

| Service | Adresse locale | Usage |
| --- | --- | --- |
| Front-end Vite | `http://localhost:3000` | Application web |
| API Symfony | `http://localhost:8000/api/v1` | API REST |
| Swagger UI | `http://localhost:8000/api/doc` | Exploration interactive des endpoints |
| Mercure | `http://localhost:3001/.well-known/mercure` | Hub d'événements |
| Mailpit | `http://localhost:8025` | Consultation des emails générés |
| Service ML | Réseau Docker uniquement | Prédictions appelées par le backend |

## 4. Organisation du code

```text
Back-end/       API Symfony, contrôleurs, services, entités, migrations et tests
Front-end/      application React, pages, composants, services API et tests
ml-service/     API FastAPI, entraînement et tests des modèles de scoring
docs/           contrat API, schéma OpenAPI, collections Postman, recette et ce guide
docker-compose.yml
                orchestration locale de la stack complète
```

### Back-end Symfony

Le backend est organisé principalement par domaines métier sous `Back-end/src/` :

- `Auth`, `User` : comptes, rôles et authentification.
- `Lead`, `Pipeline`, `Assignment` : prospects, étapes et répartition.
- `Interaction`, `Task` : historique commercial et actions à faire.
- `Dashboard`, `Scoring` : indicateurs et score de conversion.
- `Import`, `PublicLead` : import CSV et formulaire Web-to-Lead.
- `Notification`, `Audit` : événements destinés aux utilisateurs et traçabilité.
- `Enrichment` : enrichissement de données, notamment en traitement différé.
- `Entity`, `Repository`, `Shared` : modèle Doctrine, requêtes et composants partagés.

Les routes API sont regroupées sous le préfixe `/api/v1` dans
[`Back-end/config/routes.yaml`](../Back-end/config/routes.yaml). Les entités Doctrine sont
dans `Back-end/src/Entity/`, les migrations dans `Back-end/migrations/` et les tests dans
`Back-end/tests/`.

### Front-end React

Le point d'entrée est `Front-end/src/main.jsx`. Le routeur de
`Front-end/src/app/router.jsx` assemble les routes des fonctionnalités et applique les
protections d'accès. Les fonctionnalités sont isolées sous `Front-end/src/features/` :
leads, pipeline, utilisateurs, affectation, tâches, notifications, audit, tableau de bord
et autres domaines.

Les éléments mutualisés sont regroupés sous `Front-end/src/shared/` : client HTTP,
formatteurs et validateurs, composants UI, traductions et thème. Le client Axios ajoute le
jeton d'accès aux requêtes et gère un rafraîchissement coordonné lorsqu'une requête reçoit
un `401`.

### Service ML

`ml-service/app.py` expose les endpoints FastAPI. `train_models.py` entraîne les modèles ;
`generate_synthetic_leads.py` produit des données synthétiques de test. Les artefacts sont
conservés dans le volume du service et ne sont pas requis dans le dépôt pour lancer le
parcours CRM de base.

## 5. Modèle métier et données

Les principales entités Doctrine sont :

| Entité | Rôle |
| --- | --- |
| `User` | Utilisateur, rôle, activation et statut d'approbation |
| `Lead` | Prospect, coordonnées, montant, score, étape et commercial assigné |
| `PipelineStage` | Étape ordonnée et activable du pipeline |
| `Interaction` | Appel, email, rendez-vous ou note liés à un lead ; peut porter une relance |
| `Task` | Action planifiée, éventuellement associée à un lead et un commercial |
| `Assignment` | Historique d'affectation d'un lead |
| `AuditLog` | Trace des actions métier pertinentes |
| `Notification` | Notification destinée à un utilisateur |
| `ImportBatch` / `ImportError` | Suivi d'un import et des lignes rejetées |
| `LeadEnrichment` / `MlModelVersion` | Résultats d'enrichissement et métadonnées de modèles |

Un lead référence une étape obligatoire et peut être associé à un commercial. Il conserve
également une version utilisée pour détecter les mises à jour concurrentes. Les emails et
téléphones disposent de formes normalisées afin de faciliter la recherche de doublons.
L'historique commercial est représenté par des interactions, des tâches et l'historique
d'affectation.

### Pipeline

Les fixtures définissent six étapes ordonnées : **Nouveau**, **Qualification**,
**Proposition / Devis**, **Négociation**, **Gagné** et **Perdu**. Les étapes gagnée/perdue
matérialisent la clôture ; les autres correspondent au suivi actif du prospect.

Les fixtures de démonstration créent cinq comptes (un administrateur, trois commerciaux
actifs et un compte commercial désactivé), les six étapes et 80 leads, avec des interactions,
des tâches et des paramètres initiaux.

## 6. Fonctionnement des parcours clés

### Création d'un lead dans le CRM

1. L'interface collecte les coordonnées et les informations commerciales.
2. Le backend vérifie qu'un email ou un téléphone est fourni.
3. Une recherche de doublon compare les coordonnées normalisées. Un conflit renvoie `409` ;
   seul un administrateur peut forcer la création d'un doublon.
4. Le lead commence à l'étape **Nouveau**. Il est affecté au commercial courant,
   explicitement choisi par l'administrateur, ou distribué selon le mode d'affectation.
5. Le backend enregistre le lead puis publie l'événement d'affectation s'il y a lieu.
6. Un message d'enrichissement est mis en file pour un traitement différé.

### Affectation des leads

Le paramètre d'affectation permet trois stratégies :

- `MANUAL` : pas d'affectation automatique ;
- `ROUND_ROBIN` : distribution circulaire entre les commerciaux actifs ;
- `LOAD_BALANCING` : choix du commercial ayant le moins de leads actifs, avec des critères
  de départage déterministes.

### Scoring

Le backend calcule un score par règles (coordonnées disponibles, montant, relances et
activité récente). Si le client ML est configuré et répond avec un résultat valide, le
backend peut utiliser ce score et enregistrer la version du modèle. Si le service ML est
indisponible, le scoring par règles permet au parcours métier de continuer.

Le modèle ML reçoit des variables dérivées telles que l'étape, le montant, la source, la
ville, la présence de coordonnées et l'ancienneté. Les identifiants et l'identité du
commercial ne font pas partie des variables décrites par le service ML.

### Relances et notifications

Une interaction peut inclure une date de prochaine relance et une note de suivi. Les tâches
sont présentées par échéance et statut. Les notifications peuvent être consultées via l'API
et publiées en temps réel via Mercure ; le front peut revenir à une actualisation périodique
si le hub n'est pas disponible.

### Formulaire public et enrichissement

Le formulaire public utilise une clé d'API (`X-API-Key`) plutôt qu'un jeton utilisateur.
Il collecte le consentement associé à la demande et applique des contrôles anti-abus.
L'enrichissement est déclenché de façon asynchrone ; le fournisseur mock est le mode de
développement par défaut, les fournisseurs réels nécessitent une configuration dédiée.

## 7. API, authentification et autorisations

Toutes les routes versionnées sont préfixées par `/api/v1`. Les requêtes métier utilisent
JSON ; l'import CSV utilise `multipart/form-data`. La plupart des endpoints protégés
attendent :

```http
Authorization: Bearer <accessToken>
```

Les routes de connexion et le formulaire public ont des mécanismes d'accès spécifiques.
L'API renvoie des identifiants sous forme de chaînes dans les réponses documentées et utilise
des propriétés JSON en `camelCase`. Les listes peuvent être paginées. Les erreurs documentées
incluent notamment `401` (non authentifié), `403` (non autorisé), `404` (introuvable),
`409` (conflit) et `422` (données invalides).

Les protections sont appliquées côté serveur : les contrôles de rôle et les règles d'accès
par lead ne reposent pas uniquement sur les gardes de navigation du front. Les commerciaux
ont une visibilité limitée à leurs données selon les règles du domaine ; les fonctions
d'administration sont réservées à `ROLE_ADMIN`.

Références :

- [Contrat API](contrat-api.md)
- [OpenAPI JSON](openapi.json) et Swagger UI sur `/api/doc`
- [Collection Postman](yallead-v1.postman_collection.json)

## 8. Configuration, installation et tests

### Démarrage recommandé

À la racine du projet :

```bash
docker compose up -d
```

L'API se vérifie via `GET http://localhost:8000/api/v1/health`. Pour voir l'état des
conteneurs, exécuter `docker compose ps`. Pour arrêter sans supprimer les données :
`docker compose down`.

### Modes du front

- `VITE_API_MODE=mock` : données simulées par les services front.
- `VITE_API_MODE=real` : appels vers Symfony, dont la base est indiquée par `VITE_API_URL`.
- `VITE_ENABLE_V2=true` : active les écrans d'extension V2.

Les variables de développement et les clés privées doivent rester dans des fichiers locaux
non versionnés. Ne pas réutiliser les secrets de démonstration pour un déploiement réel.

### Vérifications disponibles

```bash
# Back-end, depuis Back-end/
vendor/bin/php-cs-fixer fix --dry-run --diff
vendor/bin/phpstan analyse --configuration=phpstan.neon
php vendor/bin/phpunit

# Front-end, depuis Front-end/
npm run lint
npm test
npm run build

# Service ML, depuis ml-service/
pytest -q
```

Le projet fournit aussi des scénarios de recette (`docs/recette-v1.md`,
`docs/validation-v1.md`) et des collections Postman. Pour les commandes d'installation et
de migration, consulter le [README racine](../README.md) et les README des composants.

## 9. Sécurité, confidentialité et limites

- Les mots de passe utilisateurs sont gérés par le hasher Symfony ; les réponses publiques
  ne doivent pas exposer leur hash.
- Les routes API utilisent une authentification sans état basée sur jeton ; le formulaire
  public utilise une clé dédiée.
- Les rôles, les permissions par lead, l'état du compte et la détection de doublons sont
  contrôlés côté serveur.
- Le lead prend en charge l'anonymisation. Le formulaire public prévoit un consentement ;
  ces mécanismes techniques ne constituent pas, à eux seuls, une certification de conformité
  juridique.
- Le service ML est interne au réseau Docker et reçoit des caractéristiques dérivées, pas
  l'identité du commercial assigné.
- Les valeurs de sécurité présentes dans la configuration de démonstration sont destinées
  à un environnement local uniquement. Avant toute mise en production, générer des secrets,
  définir CORS/TLS et revoir les politiques d'accès, sauvegarde, rétention et journalisation.

## 10. Démonstration conseillée

### Préparation

1. Démarrer `docker compose up -d` et vérifier l'API de santé.
2. Ouvrir `http://localhost:3000` et se connecter avec un compte de démonstration.
3. Vérifier que les fixtures sont chargées ; garder Mailpit et Swagger UI disponibles.
4. Pour montrer les écrans V2, vérifier que `VITE_ENABLE_V2` est activé dans l'environnement.

### Parcours de 5 à 7 minutes

1. **Tableau de bord** : expliquer les indicateurs qui synthétisent l'activité.
2. **Pipeline** : présenter les six étapes et déplacer un lead.
3. **Fiche lead** : montrer les coordonnées, le score et l'historique d'interactions.
4. **Relance** : créer ou compléter une prochaine action et montrer son échéance.
5. **Administration** : présenter les comptes, les modes d'affectation ou le journal d'audit
   avec le compte administrateur.
6. **API / extensions** : montrer `/api/doc` ou le formulaire public. Garder ML, carte et
   enrichissement comme une courte partie complémentaire si le temps le permet.

Pour chaque écran, expliquer le besoin métier avant le détail technique. Une démonstration
courte et reproductible vaut mieux qu'une visite de toutes les pages.

## 11. Trame de présentation orale

### Présentation d'environ 90 secondes

> « Yallead est un mini-CRM B2B conçu pour centraliser le suivi commercial des prospects.
> Un lead progresse dans un pipeline à six étapes ; les commerciaux enregistrent les
> interactions et les relances, tandis que l'administrateur gère les utilisateurs et la
> répartition des prospects. Le front est développé en React et communique avec une API
> Symfony versionnée, qui persiste les données dans MySQL. Le projet ajoute des notifications
> temps réel via Mercure et un service Python séparé pour le scoring ML. Nous avons aussi un
> mode mock et une stack Docker pour faciliter la démonstration et le développement. »

### Répartition du temps suggérée

| Temps | Sujet |
| --- | --- |
| 0:00–0:30 | Problème métier et public cible |
| 0:30–1:15 | Fonctionnalités principales et rôles |
| 1:15–2:00 | Architecture front, API, base et services |
| 2:00–5:30 | Démonstration d'un lead et d'une relance |
| 5:30–6:30 | Sécurité, tests, limites et prochaines étapes |

### Points à mémoriser

- **Lead** : prospect à convertir, doté d'un propriétaire, d'une étape et d'un historique.
- **Pipeline** : représentation visuelle des étapes de vente.
- **API versionnée** : contrat partagé entre les clients et le backend.
- **JWT** : jeton d'accès envoyé par le front sur les routes protégées.
- **Mercure** : hub qui diffuse les notifications sans interrogation continue de l'API.
- **Messenger** : file qui permet de déporter des travaux hors de la requête utilisateur.
- **Scoring par règles** : score déterministe lorsque le modèle ML n'est pas disponible.
- **Scoring ML** : estimation statistique fondée sur des caractéristiques du lead, pas une
  garantie qu'il sera converti.

## 12. Questions fréquentes du jury

**Pourquoi séparer React et Symfony ?**  
Cela sépare l'interface du domaine métier et permet à l'API versionnée d'être consommée par
différents clients. Les règles de sécurité restent centralisées dans le backend.

**Pourquoi Docker Compose ?**  
Il décrit les dépendances et les services nécessaires à la démonstration dans une stack
reproductible, sans demander une installation locale de chaque runtime.

**Que se passe-t-il si le service ML est indisponible ?**  
Le client ML du backend peut renvoyer une absence de résultat ; le service de scoring utilise
alors le score par règles pour ne pas bloquer la gestion quotidienne des leads.

**Comment éviter les doublons ?**  
Le backend recherche les coordonnées normalisées et renvoie un conflit `409`. La création
forcée est réservée à l'administrateur.

**Comment les commerciaux ne voient-ils pas tous les leads ?**  
Les règles de visibilité et d'accès sont appliquées côté serveur, en complément des écrans
et gardes de route du front.

**À quoi sert la version du lead ?**  
Elle sert à repérer les modifications concurrentes. Un conflit de version peut être renvoyé
en `409` au lieu d'écraser silencieusement la mise à jour d'un autre utilisateur.

**Pourquoi garder un mode mock ?**  
Il permet de développer et présenter l'interface sans dépendre de la disponibilité de l'API.
Le mode réel reste nécessaire pour tester l'intégration complète.

**Le score ML prédit-il avec certitude la vente ?**  
Non. Il fournit une estimation utile à la priorisation à partir de données d'entraînement.
La décision commerciale reste humaine et la qualité dépend des données et de l'évaluation
du modèle.

## 13. Pistes d'évolution

Les suites possibles comprennent le renforcement des tests de parcours de bout en bout,
l'observabilité des files et services externes, une gestion opérationnelle des secrets et
des sauvegardes pour un déploiement, ainsi que l'évaluation continue des performances du
modèle sur des données de conversion réelles et autorisées.

## Références du dépôt

- [README principal](../README.md)
- [README Back-end](../Back-end/README.md)
- [README Front-end](../Front-end/README.md)
- [README du service ML](../ml-service/README.md)
- [Contrat d'API](contrat-api.md)
- [Rapport de recette](recette-v1.md) et [validation](validation-v1.md)
