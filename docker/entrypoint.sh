#!/bin/sh
set -eu

# Only migrate on web startup, not on ad hoc Artisan commands.
if [ "${1:-}" = apache2-foreground ]; then
    su -s /bin/sh -c 'php artisan migrate --force' www-data
fi

exec docker-php-entrypoint "$@"
