# Mise en production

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
