# DevFlow

[![CI](https://github.com/mdltech1/devflow/actions/workflows/ci.yml/badge.svg)](https://github.com/mdltech1/devflow/actions/workflows/ci.yml)

Plateforme de questions-réponses pour développeurs francophones, inspirée de Stack Overflow : API REST **Laravel 12** et application monopage **Vue 3**.

**Site en ligne : [devflow-n73v.onrender.com](https://devflow-n73v.onrender.com)** (hébergement gratuit : la première page peut mettre environ une minute à s'ouvrir)

![Page d'accueil](docs/images/accueil.png)

| Question | Mobile |
|---|---|
| ![Page d'une question](docs/images/question.png) | ![Accueil sur mobile](docs/images/mobile.png) |

## Fonctionnalités

- **Questions et réponses** en Markdown avec coloration du code, tags, recherche, tri et questions connexes
- **Votes et réputation**, réponse acceptée, 15 badges attribués automatiquement
- **Commentaires, favoris** et profils avec avatar
- **Modération** : signalements, page d'administration, suppression des contenus

## Démarrer

Prérequis : PHP 8.2+ (`pdo_sqlite`, `gd`), Composer 2, Node.js 22+. Aucun serveur de base de données : SQLite suffit en local.

```bash
git clone https://github.com/mdltech1/devflow.git
cd devflow
composer run setup      # dépendances, .env, base de démonstration, build
php artisan serve       # http://localhost:8000
```

Compte de démonstration : `alice@devflow.io` / `password` (jamais créé en production).
Pour développer avec rechargement à chaud : `php artisan serve` et `npm run dev` dans deux terminaux.

## Architecture

```
Vue 3 (SPA) ── JSON + token Bearer ──▶ routes/api.php
                                          │
   Http/Requests   validation et normalisation des entrées
   Policies        qui a le droit de faire quoi
   Http/Controllers  orchestration, sans logique métier
   Services        règles métier transactionnelles (votes, réponses, badges)
   Models          relations, scopes de recherche
   Http/Resources  forme exacte du JSON renvoyé
```

Côté frontend : `pages/` (une par route), `components/`, `stores/` (Pinia) et `utils/` (fonctions pures, testées).

### Choix techniques

| Choix | Raison |
|---|---|
| Compteurs dénormalisés (`votes_count`, `answers_count`) | Tri et listes sans agrégation ; mis à jour dans la même transaction que l'action |
| Réputation stockée brute, bornée à 1 à l'affichage | Borner au stockage permettait de gagner des points en annulant un vote négatif |
| Verrou de ligne pendant un vote | Deux votes simultanés ne faussent pas le score (PostgreSQL/MySQL ; SQLite sérialise déjà les écritures) |
| Trait `IsPost` | Questions et réponses partagent votes, commentaires et nettoyage des relations polymorphiques |
| `Model::shouldBeStrict()` hors production | Une requête N+1 ou un attribut oublié fait échouer les tests |

## Sécurité

- **XSS** : le HTML des utilisateurs est échappé au rendu (`markdown-it`, `html: false`), avec une *Content Security Policy* en seconde barrière
- **Données privées** : email et statut admin n'apparaissent que dans `CurrentUserResource` ; un test le vérifie sur chaque route publique
- **Autorisations** : policies côté serveur ; `is_admin` et `reputation` ne sont pas assignables en masse
- **Sessions** : tokens Sanctum valables 30 jours, révoqués sur les autres appareils au changement de mot de passe
- **Abus** : limites de débit par IP, par compte visé et par utilisateur

**Compromis assumé** : le token est conservé dans `localStorage`, plus simple pour une API utilisable hors navigateur, mais lisible en cas de faille XSS. L'authentification Sanctum par cookie `httpOnly` serait l'étape suivante.

## Qualité

```bash
composer lint     # Pint (style) et PHPStan/Larastan niveau 6
composer test     # tests PHPUnit de l'API
npm run lint      # ESLint
npm test          # Vitest : rendu Markdown, utilitaires
```

La CI exécute ces contrôles sur SQLite **et** PostgreSQL, audite les dépendances, puis construit et démarre l'image Docker de production.

## Documentation

- [Référence de l'API](docs/API.md)
- [Mise en production](docs/DEPLOIEMENT.md)

## Limites connues

- Pas de réinitialisation du mot de passe ni de vérification d'email : aucun service d'envoi n'est branché
- Sur le site en ligne, les avatars envoyés sont perdus à chaque redémarrage : l'offre gratuite n'a pas de disque persistant
- Recherche par `LIKE`, suffisante à cette échelle ; un index plein texte serait nécessaire au-delà

## Licence

[MIT](LICENSE)
