#!/bin/sh
set -e

if [ "$1" = "apache2-foreground" ]; then
    chown www-data:www-data public/uploads public/media
    runuser -u www-data -- php bin/console cache:warmup --no-interaction
    runuser -u www-data -- php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
fi

exec "$@"
