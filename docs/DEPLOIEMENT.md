# Mise en production

Le `Dockerfile` construit une image complète (assets, PHP, serveur web). Au démarrage, `docker/start.sh` exécute les migrations, crée les badges et les tags de base, puis lance le serveur. Les comptes de démonstration ne sont jamais créés en production.

Deux configurations sont possibles : Render et Neon (celle du site en ligne, gratuite) ou un hébergeur avec volume persistant.

## Render et Neon

1. **Neon** : créer un projet PostgreSQL et copier l'adresse de connexion directe (*Connection pooling* désactivé).
2. **Render** : créer un *Web Service* Docker depuis le dépôt, dans une région proche de celle de Neon, avec `/up` comme *Health Check Path*.
3. Définir les variables d'environnement :

| Variable | Valeur |
|---|---|
| `APP_KEY` | résultat de `php artisan key:generate --show` (à garder secrète) |
| `APP_URL` | adresse publique du service, sans `/` final |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | adresse copiée depuis Neon (à garder secrète) |

4. Après l'inscription sur le site, attribuer le rôle admin dans le *SQL Editor* de Neon, l'offre gratuite de Render n'ayant pas de terminal :

```sql
UPDATE users SET is_admin = true WHERE email = 'votre@email';
```

Limites de l'offre gratuite : le service s'endort après 15 minutes sans visite, et son disque est effacé à chaque redémarrage. Les données restent dans Neon, mais les avatars envoyés sont perdus.

## Hébergeur avec volume persistant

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
