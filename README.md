# DevFlow — Clone Stack Overflow

DevFlow est une application web de questions-réponses inspirée de Stack Overflow, construite avec **Laravel 12** (API REST) et **Vue 3** (SPA). Elle implémente l'ensemble des fonctionnalités essentielles : authentification, votes, tags, commentaires, badges, signalements et modération.

---

## Table des matières

1. [Aperçu des fonctionnalités](#1-aperçu-des-fonctionnalités)
2. [Stack technique](#2-stack-technique)
3. [Prérequis](#3-prérequis)
4. [Installation](#4-installation)
5. [Variables d'environnement](#5-variables-denvironnement)
6. [Architecture du projet](#6-architecture-du-projet)
7. [Schéma de base de données](#7-schéma-de-base-de-données)
8. [Référence API](#8-référence-api)
9. [Frontend — Pages](#9-frontend--pages)
10. [Frontend — Composants](#10-frontend--composants)
11. [Frontend — Stores Pinia](#11-frontend--stores-pinia)
12. [Système de réputation](#12-système-de-réputation)
13. [Système de badges](#13-système-de-badges)
14. [Système de signalement](#14-système-de-signalement)
15. [Sécurité](#15-sécurité)
16. [Commandes utiles](#16-commandes-utiles)
17. [Mise en production](#17-mise-en-production)

---

## 1. Aperçu des fonctionnalités

| Fonctionnalité | Détail |
|---|---|
| Authentification | Inscription, connexion, déconnexion via Laravel Sanctum |
| Questions | Poser, modifier, supprimer, voter, sauvegarder, signaler |
| Réponses | Répondre, modifier, supprimer, voter, accepter, signaler |
| Commentaires | Commenter questions et réponses, supprimer |
| Tags | Créer automatiquement, filtrer par tag, page dédiée |
| Profil utilisateur | Bio, avatar généré, réputation, questions/réponses/favoris |
| Badges | 15 badges automatiques (bronze/argent/or) basés sur l'activité |
| Signalements | Bouton "Signaler" + page de modération admin |
| Recherche | Recherche fulltext sur titre et corps des questions |
| Questions connexes | Sidebar avec questions partageant des tags |
| Notifications toast | Feedback visuel animé pour toutes les actions |
| Page 404 | Page d'erreur personnalisée |

---

## 2. Stack technique

### Backend

| Composant | Version |
|---|---|
| PHP | ≥ 8.2 |
| Laravel | 12.x |
| Laravel Sanctum | 4.x (authentification token Bearer) |
| Base de données | SQLite (fichier `database/database.sqlite`) |
| Serveur de développement | `php artisan serve` |

### Frontend

| Composant | Version |
|---|---|
| Vue | 3.5 |
| Vue Router | 4.x |
| Pinia | 2.x (gestion d'état) |
| Axios | 1.x (client HTTP) |
| highlight.js | 11.x (coloration syntaxique du Markdown) |
| Vite | 7.x (bundler) |

### Build & outillage

| Outil | Rôle |
|---|---|
| `laravel-vite-plugin` | Intégration Vite ↔ Laravel |
| `@vitejs/plugin-vue` | Compilation des SFC Vue |
| `concurrently` | Lancer Laravel + Vite en parallèle |

---

## 3. Prérequis

- **PHP** 8.2 ou supérieur avec les extensions : `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`
- **Composer** 2.x
- **Node.js** 18+ et **npm** 9+
- Aucun serveur MySQL/PostgreSQL requis — SQLite est embarqué

---

## 4. Installation

```bash
# 1. Cloner le dépôt
git clone <url-du-repo> devflow
cd devflow

# 2. Installer les dépendances PHP
composer install

# 3. Copier le fichier d'environnement
cp .env.example .env

# 4. Générer la clé d'application
php artisan key:generate

# 5. Créer la base SQLite
touch database/database.sqlite

# 6. Exécuter les migrations
php artisan migrate

# 7. Peupler les badges
php artisan db:seed --class=BadgeSeeder

# 8. Installer les dépendances Node.js
npm install

# 9. Compiler les assets
npm run build
```

### Démarrage en développement

```bash
# Lance Laravel (port 8000), Vite HMR, queue worker et log watcher en parallèle
composer run dev
```

Puis ouvrez [http://localhost:8000](http://localhost:8000).

### Première mise en place rapide (script tout-en-un)

```bash
composer run setup
```

Ce script enchaîne automatiquement : `composer install`, copie `.env`, génère la clé, exécute les migrations, `npm install`, `npm run build`.

---

## 5. Variables d'environnement

Fichier `.env` (créé depuis `.env.example`) — les paramètres importants :

```dotenv
APP_NAME=DevFlow
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Base de données SQLite (chemin absolu ou relatif)
DB_CONNECTION=sqlite
DB_DATABASE=/chemin/absolu/vers/database/database.sqlite

# Stockage des avatars uploadés
FILESYSTEM_DISK=public
```

> En production, passer `APP_ENV=production`, `APP_DEBUG=false` et `APP_URL` avec l'adresse réelle (voir [Mise en production](#17-mise-en-production)).

---

## 6. Architecture du projet

```
devflow/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Controller.php           # Classe de base (AuthorizesRequests)
│   │   │   └── Api/
│   │   │       ├── AuthController.php   # Inscription, connexion, déconnexion, /me
│   │   │       ├── QuestionController.php
│   │   │       ├── AnswerController.php
│   │   │       ├── VoteController.php
│   │   │       ├── CommentController.php
│   │   │       ├── TagController.php
│   │   │       ├── UserController.php
│   │   │       ├── BookmarkController.php
│   │   │       ├── BadgeController.php
│   │   │       └── ReportController.php
│   │   └── Middleware/
│   │       └── EnsureUserIsAdmin.php    # Garde les routes /admin/*
│   ├── Models/
│   │   ├── User.php
│   │   ├── Question.php
│   │   ├── Answer.php
│   │   ├── Tag.php
│   │   ├── Vote.php
│   │   ├── Comment.php
│   │   ├── Badge.php
│   │   └── Report.php
│   ├── Policies/
│   │   ├── QuestionPolicy.php           # update/delete : propriétaire uniquement
│   │   └── AnswerPolicy.php
│   └── Services/
│       └── BadgeService.php             # Logique d'attribution automatique des badges
│
├── database/
│   ├── migrations/                      # 12 migrations dans l'ordre chronologique
│   └── seeders/
│       └── BadgeSeeder.php              # Peuple la table badges (15 badges)
│
├── resources/
│   ├── css/app.css                      # Tout le CSS custom (variables CSS, dark mode)
│   ├── js/
│   │   ├── app.js                       # Point d'entrée Vue
│   │   ├── App.vue                      # Shell : Navbar + RouterView + Toasts
│   │   ├── api.js                       # Instance Axios configurée
│   │   ├── components/
│   │   │   ├── AppNavbar.vue
│   │   │   ├── AppSidebar.vue
│   │   │   ├── QuestionCard.vue
│   │   │   ├── VoteWidget.vue
│   │   │   ├── CommentList.vue
│   │   │   ├── MarkdownRenderer.vue
│   │   │   ├── ConfirmModal.vue
│   │   │   ├── ReportButton.vue
│   │   │   └── ToastNotifications.vue
│   │   ├── pages/
│   │   │   ├── HomePage.vue
│   │   │   ├── QuestionPage.vue
│   │   │   ├── AskPage.vue
│   │   │   ├── UserPage.vue
│   │   │   ├── TagsPage.vue
│   │   │   ├── LoginPage.vue
│   │   │   ├── RegisterPage.vue
│   │   │   ├── AdminReportsPage.vue
│   │   │   └── NotFoundPage.vue
│   │   ├── router/index.js
│   │   └── stores/
│   │       ├── auth.js
│   │       └── notifications.js
│   └── views/app.blade.php              # Shell HTML unique (SPA)
│
└── routes/
    ├── api.php                          # Toutes les routes REST
    └── web.php                          # Route catch-all → app.blade.php
```

### Flux de données

```
Navigateur
  │
  ├─ Vue Router (SPA)
  │     └─ Pages & Composants → appels api.js (Axios)
  │
  └─ Axios → /api/* → Laravel (routes/api.php)
                         ├─ Middleware (auth:sanctum, throttle, EnsureUserIsAdmin)
                         ├─ Controllers → Models Eloquent → SQLite
                         └─ BadgeService (déclenché après chaque action éligible)
```

---

## 7. Schéma de base de données

### Table `users`

| Colonne | Type | Description |
|---|---|---|
| `id` | bigint PK | |
| `name` | string | Nom affiché |
| `username` | string unique | Identifiant URL (`alpha_dash`) |
| `email` | string unique | |
| `password` | string | Hashé avec bcrypt |
| `bio` | text nullable | Courte biographie |
| `avatar` | string nullable | Chemin vers le fichier uploadé |
| `location` | string nullable | |
| `website` | string nullable | URL |
| `reputation` | integer | Commence à 0, jamais < 1 |
| `is_admin` | boolean | Accès à la modération |
| `created_at` / `updated_at` | timestamp | |

### Table `questions`

| Colonne | Type | Description |
|---|---|---|
| `id` | bigint PK | |
| `user_id` | FK → users | |
| `title` | string | Min 15 caractères |
| `slug` | string unique | Généré automatiquement depuis le titre |
| `body` | longText | Markdown, min 30 caractères |
| `votes_count` | integer | Dénormalisé pour performance |
| `answers_count` | integer | Dénormalisé |
| `views` | integer | Incrémenté à chaque chargement |
| `accepted_answer_id` | FK → answers nullable | |
| `is_closed` | boolean | |

### Table `answers`

| Colonne | Type | Description |
|---|---|---|
| `id` | bigint PK | |
| `question_id` | FK → questions | |
| `user_id` | FK → users | |
| `body` | longText | Markdown, min 30 caractères |
| `votes_count` | integer | |
| `is_accepted` | boolean | |

### Table `tags`

| Colonne | Type | Description |
|---|---|---|
| `id` | bigint PK | |
| `name` | string unique | |
| `slug` | string unique | |
| `description` | text nullable | |
| `color` | string | Hex color aléatoire à la création |
| `questions_count` | integer | Dénormalisé |

**Table pivot** `question_tag` : `(question_id, tag_id)`

### Table `votes`

Relation polymorphique (`votable_type` / `votable_id`) sur `questions` et `answers`.

| Colonne | Type |
|---|---|
| `user_id` | FK → users |
| `votable_type` | string (`App\Models\Question` \| `App\Models\Answer`) |
| `votable_id` | bigint |
| `value` | tinyint (`1` ou `-1`) |

Contrainte unique : `(user_id, votable_type, votable_id)`

### Table `comments`

Relation polymorphique (`commentable_type` / `commentable_id`) sur `questions` et `answers`.

### Table `bookmarks`

| Colonne | Type |
|---|---|
| `user_id` | FK → users |
| `question_id` | FK → questions |

Contrainte unique : `(user_id, question_id)`

### Table `badges`

| Colonne | Type | Description |
|---|---|---|
| `slug` | string unique | Identifiant technique |
| `name` | string | Nom affiché |
| `description` | string | Critère d'obtention |
| `icon` | string | Emoji |
| `color` | string | Hex color |
| `tier` | enum | `bronze` \| `silver` \| `gold` |

**Table pivot** `user_badges` : `(user_id, badge_id)` — contrainte unique (un badge par utilisateur)

### Table `reports`

| Colonne | Type | Description |
|---|---|---|
| `user_id` | FK → users | Auteur du signalement |
| `reportable_type` | string | Classe du modèle signalé |
| `reportable_id` | bigint | ID du contenu signalé |
| `reason` | string | `spam`, `inappropriate`, `offensive`, `duplicate`, `misleading`, `other` |
| `details` | text nullable | Précisions libres (max 500 car.) |
| `status` | enum | `pending` \| `reviewed` \| `dismissed` |

Contrainte unique : `(user_id, reportable_type, reportable_id)` — impossible de signaler deux fois le même contenu.

---

## 8. Référence API

Toutes les routes sont préfixées par `/api`. Les réponses sont en JSON.

### Authentification

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/register` | — | Créer un compte |
| `POST` | `/login` | — | Connexion |
| `POST` | `/logout` | ✓ | Révoque le token actuel |
| `GET` | `/me` | ✓ | Profil de l'utilisateur connecté |

**Corps `/register`**
```json
{
  "name": "Alice Dupont",
  "username": "alice",
  "email": "alice@example.com",
  "password": "secret123",
  "password_confirmation": "secret123"
}
```

**Réponse `/login` et `/register`**
```json
{
  "user": {
    "id": 1, "name": "Alice Dupont", "username": "alice",
    "email": "alice@example.com", "avatar_url": "https://...",
    "reputation": 0, "is_admin": false
  },
  "token": "1|xxxxxxxxxxxxxxxx"
}
```

Le token doit être envoyé dans l'en-tête `Authorization: Bearer <token>` pour toutes les routes authentifiées.

---

### Questions

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `GET` | `/questions` | — | Liste paginée (15/page) |
| `GET` | `/questions/{slug}` | — | Détail complet (avec réponses, commentaires) |
| `POST` | `/questions` | ✓ | Créer une question |
| `PUT` | `/questions/{id}` | ✓ propriétaire | Modifier une question |
| `DELETE` | `/questions/{id}` | ✓ propriétaire | Supprimer une question |
| `GET` | `/questions/{id}/related` | — | 5 questions connexes (par tags) |

**Paramètres GET `/questions`**

| Paramètre | Valeurs | Description |
|---|---|---|
| `q` | texte libre | Recherche dans titre et corps |
| `tag` | slug du tag | Filtrer par tag |
| `sort` | `newest` (défaut), `votes`, `active`, `unanswered` | Tri |
| `page` | entier | Pagination |

**Corps POST `/questions`**
```json
{
  "title": "Comment utiliser les génériques en TypeScript ?",
  "body": "Je cherche à comprendre comment fonctionnent les types génériques...",
  "tags": ["typescript", "generics", "javascript"]
}
```

**Format de réponse (question)**
```json
{
  "id": 1,
  "title": "Comment utiliser les génériques en TypeScript ?",
  "slug": "comment-utiliser-les-generiques-en-typescript",
  "body": "Je cherche à comprendre...",
  "votes_count": 5,
  "answers_count": 2,
  "views": 134,
  "is_closed": false,
  "accepted_answer_id": 3,
  "created_at": "2026-04-27T10:00:00.000000Z",
  "updated_at": "2026-04-27T11:00:00.000000Z",
  "user": { "id": 1, "name": "Alice", "username": "alice", "avatar_url": "...", "reputation": 120 },
  "tags": [{ "id": 1, "name": "typescript", "slug": "typescript", "color": "#6366f1" }],
  "answers": [...],
  "comments": [...]
}
```

---

### Réponses

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/questions/{id}/answers` | ✓ | Poster une réponse |
| `PUT` | `/answers/{id}` | ✓ propriétaire | Modifier une réponse |
| `DELETE` | `/answers/{id}` | ✓ propriétaire | Supprimer une réponse |
| `POST` | `/answers/{id}/accept` | ✓ auteur question | Accepter une réponse |

---

### Votes

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/questions/{id}/vote` | ✓ | Voter pour une question |
| `POST` | `/answers/{id}/vote` | ✓ | Voter pour une réponse |

**Corps**
```json
{ "value": 1 }   // upvote
{ "value": -1 }  // downvote
```

**Comportement :**
- Voter deux fois avec la **même valeur** annule le vote
- Voter avec la valeur **opposée** change le vote (delta ×2 sur la réputation)
- Voter pour son **propre contenu** retourne une erreur 403

**Réponse**
```json
{ "votes_count": 6, "user_vote": 1 }
```

---

### Commentaires

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/questions/{id}/comments` | ✓ | Commenter une question |
| `POST` | `/answers/{id}/comments` | ✓ | Commenter une réponse |
| `DELETE` | `/comments/{id}` | ✓ propriétaire | Supprimer un commentaire |

---

### Tags

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `GET` | `/tags` | — | Tous les tags (avec nombre de questions) |
| `GET` | `/tags/popular` | — | Tags les plus utilisés |
| `GET` | `/tags/{slug}` | — | Détail d'un tag |

---

### Utilisateurs

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `GET` | `/users/{username}` | — | Profil public |
| `GET` | `/users/{username}/questions` | — | Questions paginées |
| `GET` | `/users/{username}/answers` | — | Réponses paginées |
| `GET` | `/users/{id}/badges` | — | Badges de l'utilisateur |
| `PUT` | `/me` | ✓ | Modifier son profil |
| `PUT` | `/me/password` | ✓ | Changer son mot de passe |

**Corps PUT `/me`**
```json
{
  "name": "Alice Dupont",
  "username": "alice_d",
  "bio": "Développeuse full-stack.",
  "location": "Paris, France",
  "website": "https://alice.dev"
}
```

**Corps PUT `/me/password`**
```json
{
  "current_password": "ancien",
  "password": "nouveau123",
  "password_confirmation": "nouveau123"
}
```

---

### Favoris

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/questions/{id}/bookmark` | ✓ | Toggle (ajouter/retirer) |
| `GET` | `/me/bookmarks` | ✓ | Liste des questions sauvegardées |

**Réponse POST**
```json
{ "bookmarked": true }
```

---

### Badges

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `GET` | `/badges` | — | Tous les badges disponibles |
| `GET` | `/users/{id}/badges` | — | Badges d'un utilisateur |

---

### Signalements

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/questions/{id}/report` | ✓ | Signaler une question |
| `POST` | `/answers/{id}/report` | ✓ | Signaler une réponse |
| `GET` | `/admin/reports` | ✓ admin | Liste paginée des signalements |
| `PUT` | `/admin/reports/{id}` | ✓ admin | Changer le statut d'un signalement |

**Corps POST**
```json
{
  "reason": "spam",
  "details": "Ce message fait la promotion d'un service externe."
}
```

Raisons valides : `spam` · `inappropriate` · `offensive` · `duplicate` · `misleading` · `other`

**Paramètre GET `/admin/reports`** : `?status=pending|reviewed|dismissed`

**Corps PUT `/admin/reports/{id}`**
```json
{ "status": "reviewed" }
```

---

### Limites de débit (Rate Limiting)

| Groupe | Limite | Appliqué sur |
|---|---|---|
| `auth` | 10 req/min par IP | Inscription, connexion |
| `votes` | 30 req/min par user | Routes de vote |
| `write` | 20 req/min par user | Création de contenu, signalements |
| `api` | 120 req/min par user | Toutes les autres routes |

---

## 9. Frontend — Pages

### `HomePage.vue` — `/`

Liste paginée des questions avec barre de tri (récentes, votes, actives, sans réponse). Filtre par tag via paramètre URL `?tag=`. Recherche via `?q=`. État vide contextuel avec appel à l'action adapté (connecté ou visiteur).

### `QuestionPage.vue` — `/questions/:slug`

Affichage complet d'une question avec :
- VoteWidget et bouton de favori
- Corps en Markdown rendu avec coloration syntaxique
- Édition inline (titre + corps + tags) pour le propriétaire
- Commentaires sous question et sous chaque réponse
- Liste des réponses triables (votes, date, acceptée en premier)
- Éditeur de réponse avec onglet aperçu Markdown
- Bouton "Signaler" pour les utilisateurs tiers
- Sidebar "Questions connexes" (chargée en arrière-plan)

### `AskPage.vue` — `/ask` *(authentifié)*

Formulaire de création de question avec validation en temps réel. Saisie de tags avec autocomplétion (datalist), suppression au backspace, et ajout automatique du tag en cours de saisie à la soumission.

### `UserPage.vue` — `/users/:username`

Profil utilisateur :
- **Hero** : avatar, nom, bio, localisation, site web, date d'inscription, stats de réputation/questions/réponses, badges
- **Onglets** : Questions / Réponses / Sauvegardées *(onglet visible uniquement sur son propre profil)*
- Chargement lazy par onglet (pas de requête inutile au chargement)
- **Modale d'édition** : deux onglets — Profil (nom, username, bio, localisation, site) et Mot de passe

### `TagsPage.vue` — `/tags`

Grille de tous les tags avec compteur de questions et lien vers le fil filtré.

### `AdminReportsPage.vue` — `/admin/reports` *(admin uniquement)*

Tableau de bord de modération. Filtres par statut (Tous / En attente / Traités / Rejetés). Pour chaque signalement : type de contenu, raison, auteur, détails libres, lien vers le contenu. Actions : **Marquer comme traité** / **Rejeter**. Redirige vers `/` si l'utilisateur n'est pas admin.

### `LoginPage.vue` — `/login`

### `RegisterPage.vue` — `/register`

### `NotFoundPage.vue` — `/*`

Page 404 personnalisée avec titre en dégradé et boutons de retour.

---

## 10. Frontend — Composants

### `AppNavbar.vue`

Barre de navigation fixe avec logo DevFlow, champ de recherche global (redirige vers `/?q=`), lien "Tags", bouton "Poser une question", menu déroulant utilisateur (profil, lien "Modération" si admin, déconnexion). Les visiteurs non connectés voient les boutons Connexion / Inscription.

### `QuestionCard.vue`

Carte de question réutilisable : statistiques (votes, réponses avec état accepté/répondu), titre cliquable, tags colorés, auteur avec avatar, date relative.

### `VoteWidget.vue`

Widget de vote autonome pour questions et réponses.
- Spinner SVG pendant la requête en cours
- Surlignage de la valeur votée (haut/bas)
- Tooltip discret pour les visiteurs non connectés (sans redirection)
- Visuel atténué pour les invités (`.vote-widget--guest`)
- Props : `type` (`question`|`answer`), `id`, `votes`, `accepted`

### `CommentList.vue`

Affichage, ajout et suppression de commentaires. La suppression passe par `ConfirmModal` pour éviter les suppressions accidentelles. Gère les relations polymorphiques (question ou réponse).

### `MarkdownRenderer.vue`

Rendu Markdown via `markdown-it`, avec highlight.js pour les blocs de code. Prend le contenu brut en prop et retourne du HTML sécurisé.

### `ConfirmModal.vue`

Modale de confirmation réutilisable montée via `<Teleport to="body">` pour éviter les problèmes de z-index.

| Prop | Type | Description |
|---|---|---|
| `modelValue` | Boolean | Ouverture/fermeture (v-model) |
| `title` | String | Titre de la modale |
| `description` | String | Texte explicatif |
| `confirmLabel` | String | Label du bouton de confirmation |
| `cancelLabel` | String | Label du bouton d'annulation |
| `variant` | `danger` \| `info` | Couleur du bouton de confirmation |
| `loading` | Boolean | Désactive le bouton pendant l'action |

### `ReportButton.vue`

Bouton discret "Signaler" qui ouvre un dropdown positionné dynamiquement avec `getBoundingClientRect()`. Sélection de la raison parmi 6 options, champ de détails facultatif, envoi vers l'API avec gestion d'erreur. Fermeture au clic extérieur. Redirige vers `/login` si non connecté.

### `ToastNotifications.vue`

Pile de notifications toast en position fixe bas-droite. Disparition automatique après 3,5 secondes, suppression au clic. Animées via `<TransitionGroup name="toast">` (glissement depuis la droite).

---

## 11. Frontend — Stores Pinia

### `stores/auth.js`

Gère l'état d'authentification global, persisté dans `localStorage`.

| Propriété / Méthode | Description |
|---|---|
| `user` | Objet utilisateur courant |
| `token` | Token Bearer Sanctum |
| `isAuthenticated` | Computed booléen |
| `login(credentials)` | POST `/login`, stocke user + token |
| `register(payload)` | POST `/register`, stocke user + token |
| `logout()` | POST `/logout`, efface l'état local |
| `fetchMe()` | Rafraîchit le profil depuis `/me` au démarrage de l'app |

### `stores/notifications.js`

| Propriété / Méthode | Description |
|---|---|
| `toasts` | Tableau des notifications actives |
| `add(message, type, duration)` | Ajoute un toast. Type : `success` \| `error` \| `info`. Durée par défaut : 3500 ms |
| `remove(id)` | Retire un toast par son identifiant |

---

## 12. Système de réputation

La réputation reflète la valeur apportée à la communauté. Elle est calculée automatiquement dans `VoteController` après chaque vote.

| Événement | Points |
|---|---|
| Question reçoit un upvote | +10 |
| Question reçoit un downvote | −2 |
| Réponse reçoit un upvote | +10 |
| Réponse reçoit un downvote | −2 |
| Vote annulé | Inversion du delta précédent |
| Vote changé (up → down ou inversement) | Delta ×2 appliqué |

**Règles** :
- La réputation ne peut jamais descendre en dessous de **1**
- Il est impossible de voter pour son propre contenu (réponse 403)

---

## 13. Système de badges

Les badges sont attribués automatiquement par `app/Services/BadgeService.php` après chaque action éligible. Chaque badge n'est attribué qu'une seule fois par utilisateur (contrainte unique en base).

### Badges disponibles

| Slug | Nom | Niveau | Critère |
|---|---|---|---|
| `first-question` | Débutant | Bronze | Première question posée |
| `first-answer` | Premier pas | Bronze | Première réponse postée |
| `prolific-answerer` | Répondeur | Bronze | 10 réponses postées |
| `scholar` | Érudit | Bronze | Première réponse acceptée |
| `teacher` | Professeur | Bronze | Réponse avec score ≥ 1 |
| `nice-question` | Bonne question | Bronze | Question avec score ≥ 10 |
| `good-question` | Très bonne question | Argent | Question avec score ≥ 25 |
| `great-question` | Excellente question | Or | Question avec score ≥ 100 |
| `nice-answer` | Bonne réponse | Bronze | Réponse avec score ≥ 10 |
| `good-answer` | Très bonne réponse | Argent | Réponse avec score ≥ 25 |
| `great-answer` | Excellente réponse | Or | Réponse avec score ≥ 100 |
| `popular-question` | Question populaire | Bronze | Question avec ≥ 100 vues |
| `notable-question` | Question notable | Argent | Question avec ≥ 1000 vues |
| `established` | Établi | Bronze | Réputation ≥ 100 |
| `trusted` | De confiance | Argent | Réputation ≥ 500 |

### Déclenchement automatique

| Action utilisateur | Méthode `BadgeService` appelée |
|---|---|
| Créer une question | `checkAndAwardForQuestion($user)` |
| Créer une réponse | `checkAndAwardForAnswer($user)` |
| Réponse acceptée | `checkAndAwardForAcceptedAnswer($answerAuthor)` |
| Upvote reçu | `checkAndAwardForVote($author, $votable, $value)` |
| Chargement d'une question | `checkAndAwardForViews($author, $question)` |

**Ajouter un badge** : l'insérer dans `BadgeSeeder`, le déclarer dans `BadgeService`, relancer `php artisan db:seed --class=BadgeSeeder`.

---

## 14. Système de signalement

### Flux utilisateur

1. Un utilisateur connecté clique sur **"Signaler"** sous une question ou une réponse (bouton absent sur son propre contenu).
2. Un dropdown s'ouvre avec 6 raisons prédéfinies et un champ de détails facultatif.
3. Le signalement est enregistré avec le statut `pending`.
4. Un utilisateur ne peut pas signaler deux fois le même contenu (contrainte unique + vérification serveur — réponse 409).

### Flux de modération

1. Un administrateur accède à `/admin/reports` via l'entrée "Modération" dans son menu de navigation.
2. Il filtre par statut : **Tous** / **En attente** / **Traités** / **Rejetés**.
3. Pour chaque signalement : type de contenu (Question/Réponse), raison, auteur du signalement, détails, lien vers le contenu.
4. Il peut **marquer comme traité** ou **rejeter** le signalement.

### Promouvoir un utilisateur en administrateur

```bash
php artisan user:admin admin@example.com            # donner les droits
php artisan user:admin admin@example.com --revoke   # les retirer
```

Un administrateur peut supprimer les questions, réponses et commentaires de tous les membres.

---

## 15. Sécurité

| Mécanisme | Implémentation |
|---|---|
| **Authentification** | Laravel Sanctum — tokens Bearer, `Authorization: Bearer <token>` |
| **Autorisation** | Laravel Policies (`QuestionPolicy`, `AnswerPolicy`) — seul le propriétaire peut modifier ; le propriétaire ou un admin peut supprimer |
| **Accès admin** | Middleware `EnsureUserIsAdmin` sur les routes `/admin/*` |
| **Rate limiting** | Par IP pour `auth`, par `user_id` ou IP pour les autres groupes |
| **Validation** | Règles Laravel sur tous les inputs (`required`, `min`, `max`, `unique`, `in`, `url`, etc.) |
| **Vote auto-infligé** | Vérifié côté serveur — retourne 403 |
| **Signalement dupliqué** | Contrainte unique en base + contrôle avant insertion (409 si doublon) |
| **XSS** | Markdown rendu par `markdown-it` avec `html: false` (HTML échappé, liens `javascript:` refusés) + en-tête CSP en production |
| **CSRF** | Non applicable — authentification pure Bearer token sans cookies de session |
| **Tokens expirés** | Intercepteur Axios redirige vers `/login` sur réponse 401 |

---

## 16. Commandes utiles

```bash
# Développement (Laravel + Vite HMR + Queue + Logs en parallèle)
composer run dev

# Build production
npm run build

# Migrations
php artisan migrate
php artisan migrate:fresh --seed    # Réinitialiser + seeders

# Seeders
php artisan db:seed --class=BadgeSeeder

# Shell interactif
php artisan tinker

# Lister toutes les routes API
php artisan route:list --path=api

# Vider tous les caches
php artisan optimize:clear

# Tests PHPUnit
composer run test

# Lier le stockage public (pour les avatars uploadés)
php artisan storage:link
```

---

## 17. Mise en production

Le `Dockerfile` construit une image complète (assets, PHP, serveur web). Au démarrage, `docker/start.sh` exécute les migrations, crée les badges et les tags de base, puis lance le serveur. Les comptes de démonstration ne sont jamais créés en production.

L'hébergeur doit fournir :

1. **Un volume persistant monté sur `/data`** : il contient la base SQLite et les avatars. Sans lui, tout est perdu à chaque redéploiement.
2. **Une seule instance** de l'application tant que SQLite est utilisé.
3. **Les variables d'environnement** :

| Variable | Valeur |
|---|---|
| `APP_KEY` | résultat de `php artisan key:generate --show` (à garder secret et ne plus changer) |
| `APP_URL` | adresse publique, ex. `https://devflow.example.com` |
| `PORT` | fournie par la plupart des plateformes, sinon `8080` |

Contrôle de santé : `GET /up`. Pour PostgreSQL, définir `DB_CONNECTION=pgsql` et `DB_URL` ; le volume reste nécessaire pour les avatars.

Après l'ouverture, inscrivez-vous sur le site puis lancez dans le conteneur : `php artisan user:admin votre@email`.

---

## Licence

Ce projet est distribué sous licence **MIT**.
