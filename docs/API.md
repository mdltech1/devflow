# Référence API

Toutes les routes sont préfixées par `/api`. Les réponses sont en JSON.

## Authentification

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
    "reputation": 1, "is_admin": false
  },
  "token": "1|xxxxxxxxxxxxxxxx"
}
```

Le token doit être envoyé dans l'en-tête `Authorization: Bearer <token>` pour toutes les routes authentifiées.

---

## Questions

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `GET` | `/questions` | — | Liste paginée (15/page) |
| `GET` | `/questions/{slug}` | — | Détail complet (avec réponses, commentaires) |
| `POST` | `/questions` | ✓ | Créer une question |
| `PUT` | `/questions/{id}` | ✓ propriétaire | Modifier une question |
| `DELETE` | `/questions/{id}` | ✓ propriétaire ou admin | Supprimer une question |
| `GET` | `/questions/{id}/related` | — | 5 questions connexes (par tags) |

**Paramètres GET `/questions`**

| Paramètre | Valeurs | Description |
|---|---|---|
| `per_page` | 1 à 50 | Taille de page (15 par défaut) |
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

## Réponses

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/questions/{id}/answers` | ✓ | Poster une réponse |
| `PUT` | `/answers/{id}` | ✓ propriétaire | Modifier une réponse |
| `DELETE` | `/answers/{id}` | ✓ propriétaire ou admin | Supprimer une réponse |
| `POST` | `/answers/{id}/accept` | ✓ auteur question | Accepter une réponse |

---

## Votes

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
- Voter avec la valeur **opposée** remplace le vote
- Voter pour son **propre contenu** retourne une erreur 403

**Réponse**
```json
{ "votes_count": 6, "user_vote": 1 }
```

---

## Commentaires

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/questions/{id}/comments` | ✓ | Commenter une question |
| `POST` | `/answers/{id}/comments` | ✓ | Commenter une réponse |
| `DELETE` | `/comments/{id}` | ✓ propriétaire ou admin | Supprimer un commentaire |

---

## Tags

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `GET` | `/tags` | — | Tous les tags (avec nombre de questions) |
| `GET` | `/tags/popular` | — | Tags les plus utilisés |
| `GET` | `/tags/{slug}` | — | Détail d'un tag |

---

## Utilisateurs

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `GET` | `/users/{username}` | — | Profil public |
| `GET` | `/users/{username}/questions` | — | Questions paginées |
| `GET` | `/users/{username}/answers` | — | Réponses paginées |
| `PUT` | `/me` | ✓ | Modifier son profil |
| `PUT` | `/me/password` | ✓ | Changer son mot de passe (révoque les autres sessions) |
| `POST` | `/me/avatar` | ✓ | Téléverser un avatar (`multipart/form-data`, 2 Mo max) |
| `GET` | `/stats` | — | Nombre de questions, tags et membres |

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

## Favoris

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `POST` | `/questions/{id}/bookmark` | ✓ | Toggle (ajouter/retirer) |
| `GET` | `/me/bookmarks` | ✓ | Liste des questions sauvegardées |

**Réponse POST**
```json
{ "bookmarked": true }
```

---

## Badges

| Méthode | Route | Auth | Description |
|---|---|---|---|
| `GET` | `/badges` | — | Tous les badges disponibles |
| `GET` | `/users/{username}/badges` | — | Badges d'un utilisateur |

---

## Signalements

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

## Limites de débit (Rate Limiting)

| Groupe | Limite | Appliqué sur |
|---|---|---|
| `auth` | 10 req/min par IP et par email visé | Inscription, connexion |
| `votes` | 30 req/min par user | Routes de vote |
| `write` | 20 req/min par user | Écriture de contenu, profil, signalements |
| `api` | 120 req/min par user | Toutes les autres routes |

---

## Pagination et erreurs

Les listes paginées renvoient `data`, `links` et `meta` (`current_page`, `last_page`, `per_page`, `total`).

| Code | Signification |
|---|---|
| `201` / `204` | Créé / réussi sans contenu |
| `401` | Token absent, invalide ou expiré (30 jours) |
| `403` | Action non autorisée |
| `409` | Contenu déjà signalé |
| `422` | Validation : `{ "message": "...", "errors": { "champ": ["..."] } }` |
| `429` | Limite de débit atteinte |

`GET /questions/{slug}` est public ; avec un token valide, la réponse ajoute `user_vote` (question et réponses) et `is_bookmarked`.
