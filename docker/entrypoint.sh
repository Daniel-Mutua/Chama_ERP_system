#!/bin/sh
set -eu

# Most hosts route traffic to the port exposed in the PORT environment
# variable. Apache defaults to 80, so adapt only when the platform requires
# another internal port.
if [ "${PORT:-80}" != "80" ]; then
    sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
    sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
fi

exec docker-php-entrypoint "$@"
