# syntax=docker/dockerfile:1
#
# Image de production CreatorOS (arm64 / Mac mini M1 compris).
# Contexte de build : le dossier app/ ; fichiers de configuration : contexte additionnel « config » (deploy/docker).
# Node n'est utilisé que pendant le build (assets) : il n'est pas dans l'image finale.

# --- Assets (Tailwind, Alpine, Chart.js, FullCalendar) -----------------------------------------
FROM node:22-alpine AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# --- Dépendances PHP (sans les outils de développement) ----------------------------------------
FROM composer:2 AS vendor
WORKDIR /build
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

# --- PHP-FPM : application, worker de file d'attente et planificateur ---------------------------
FROM php:8.4-fpm-alpine AS app

RUN apk add --no-cache icu-libs libzip mariadb-client su-exec \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libzip-dev linux-headers \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip bcmath opcache pcntl \
    && apk del .build-deps

COPY --from=config php/php.ini /usr/local/etc/php/conf.d/zz-creatoros.ini
COPY --from=config php/www.conf /usr/local/etc/php-fpm.d/zz-creatoros.conf
COPY --from=config php/entrypoint.sh /usr/local/bin/creatoros-entrypoint
RUN chmod +x /usr/local/bin/creatoros-entrypoint

WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /build /var/www/html
COPY --from=assets --chown=www-data:www-data /build/public/build /var/www/html/public/build

ENTRYPOINT ["creatoros-entrypoint"]
CMD ["php-fpm"]

# --- Nginx : fichiers statiques, proxy PHP-FPM, diffusion des vidéos (X-Accel-Redirect) ---------
FROM nginx:1.27-alpine AS web
COPY --from=config nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
