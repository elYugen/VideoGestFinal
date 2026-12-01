#!/usr/bin/env bash
# Met à jour CreatorOS sur le Mac mini : récupère le code, reconstruit, migre, met en cache.
# Usage : ./deploy/deploy.sh   (depuis n'importe où)
set -euo pipefail

cd "$(dirname "$0")"

if [ ! -f ../app/.env ]; then
    echo "app/.env introuvable : copie app/.env.production.example vers app/.env et complète-le." >&2
    exit 1
fi

compose() {
    docker compose --env-file ../app/.env -f compose.yaml "$@"
}

artisan() {
    compose exec -T -u www-data app php artisan "$@"
}

if [ "${1:-}" != "--no-pull" ]; then
    git -C .. pull --ff-only
fi

compose build
compose up -d --remove-orphans

artisan migrate --force
artisan db:seed --force
artisan optimize
artisan queue:restart

echo "CreatorOS est à jour. Accès : https://<nom-du-mac>.<tailnet>.ts.net (via tailscale serve)."
