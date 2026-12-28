# --- Assets Vue/Vite ---
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# --- Application ---
FROM dunglas/frankenphp:1-php8.3
RUN install-php-extensions pdo_sqlite pdo_pgsql gd opcache zip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize=4M\npost_max_size=5M\nexpose_php=Off\n' > "$PHP_INI_DIR/conf.d/app.ini"
# Le port 8080 n'exige aucun privilège. Certains hébergeurs (Render) refusent
# d'exécuter un binaire portant une capability : on la retire.
RUN setcap -r /usr/local/bin/frankenphp
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --no-dev --optimize && chmod +x docker/start.sh

ENV APP_ENV=production APP_DEBUG=false APP_NAME=DevFlow LOG_CHANNEL=stderr LOG_LEVEL=warning \
    DB_CONNECTION=sqlite DATA_DIR=/data PORT=8080 QUEUE_CONNECTION=sync
EXPOSE 8080
CMD ["docker/start.sh"]
