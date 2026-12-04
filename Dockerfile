# syntax=docker/dockerfile:1

# --- Base commune : FrankenPHP (serveur web + PHP 8.2) --------------------
FROM dunglas/frankenphp:1-php8.2 AS base

WORKDIR /app

# Extension nécessaire pour parler à MySQL (OPcache est déjà incluse).
RUN install-php-extensions pdo_mysql

# --- Développement : utilisé par compose.yaml, le code est monté en volume --
FROM base AS dev

# PCOV mesure la couverture de code, zip permet à Composer d'extraire les paquets.
RUN install-php-extensions pcov zip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# --- Build : prépare le code de production (cette étape est jetée ensuite) ---
FROM dev AS build

ENV APP_ENV=prod

# Les dépendances d'abord : cette couche reste en cache tant que composer.lock ne change pas.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && composer run-script --no-dev post-install-cmd \
    && php bin/console asset-map:compile

# --- Production : uniquement le code et ses dépendances, sans Composer -------
FROM base AS prod

ENV APP_ENV=prod
# Port non privilégié : pas besoin des droits root pour l'ouvrir.
ENV SERVER_NAME=":8080"

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && useradd --no-create-home app \
    && chown -R app:app /config/caddy /data/caddy

COPY --from=build --chown=app:app /app /app

# L'application ne tourne pas en root : une faille dans le code donnerait moins de pouvoir à un attaquant.
USER app

EXPOSE 8080
