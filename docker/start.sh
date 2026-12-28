#!/bin/sh
# Démarrage en production. DATA_DIR doit être un volume persistant :
# il contient les avatars et, avec SQLite, la base de données.
set -e

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY manquante. Générez-la avec : php artisan key:generate --show" >&2
    exit 1
fi

mkdir -p "$DATA_DIR/public"
rm -rf storage/app/public
ln -s "$DATA_DIR/public" storage/app/public

if [ "$DB_CONNECTION" = "sqlite" ]; then
    export DB_DATABASE="${DB_DATABASE:-$DATA_DIR/database.sqlite}"
    export DB_JOURNAL_MODE="${DB_JOURNAL_MODE:-WAL}" DB_BUSY_TIMEOUT="${DB_BUSY_TIMEOUT:-5000}"
    [ -f "$DB_DATABASE" ] || touch "$DB_DATABASE"
fi

php artisan storage:link --force
php artisan migrate --force
php artisan db:seed --force
php artisan optimize

# La plateforme termine le HTTPS ; le serveur écoute en HTTP sur $PORT.
export SERVER_NAME=":${PORT}"
exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile 2>&1
