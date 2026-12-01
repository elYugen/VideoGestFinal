#!/bin/sh
# Prépare les dossiers inscriptibles (volumes neufs appartenant à root), puis lance la commande :
# php-fpm reste root (ses workers tournent en www-data), les commandes artisan tournent en www-data.
set -e
cd /var/www/html

mkdir -p storage/app/library storage/app/backups storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown www-data:www-data storage storage/app storage/app/library storage/app/backups \
    storage/framework storage/framework/cache storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [ "$1" = "php-fpm" ]; then
    exec "$@"
fi

exec su-exec www-data "$@"
