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
