#!/bin/sh
# Entrypoint of the production fpm target. The environment is only known when the container starts, so the
# configuration, routes and events are cached here instead of in the image. If that fails, the container does not
# start, and the deploy keeps the previous release.
#
# Do not cache the views here. Their cache is in the storage volume, which the previous release still uses, and
# view:cache clears it first.
set -e

cache_commands='php artisan config:cache && php artisan event:cache && php artisan route:cache'

# php-fpm starts as root. A log file that root creates in the storage volume would not be writable for the app.
if [ "$(id -u)" = 0 ]; then
    su -s /bin/sh www-data -c "$cache_commands"
else
    sh -c "$cache_commands"
fi

exec docker-php-entrypoint "$@"
