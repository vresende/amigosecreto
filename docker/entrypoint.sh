#!/bin/sh
set -e

# Only the "app" container prepares the project; the queue worker just waits for it.
if [ "${CONTAINER_ROLE:-app}" = "app" ]; then
    [ -f .env ] || cp .env.example .env
    [ -d vendor ] || composer install --no-interaction --prefer-dist

    if ! grep -q '^APP_KEY=base64' .env; then
        php artisan key:generate --force
    fi

    until php artisan db:show >/dev/null 2>&1; do
        echo "Aguardando o MySQL..."
        sleep 2
    done

    php artisan migrate --force
    php artisan storage:link >/dev/null 2>&1 || true
else
    until [ -f vendor/autoload.php ] && php artisan migrate:status >/dev/null 2>&1; do
        echo "Aguardando o app preparar o projeto..."
        sleep 3
    done
fi

exec "$@"
