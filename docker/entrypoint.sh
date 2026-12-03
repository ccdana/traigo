#!/bin/sh
# Arranque de los contenedores de Traigo.
#   TRAIGO_PREPARAR=true     (solo «app») espera la base, migra y, si está vacía,
#                            carga los datos reales de Traigo.
#   TRAIGO_DEV=true          (compose.yaml) instala dependencias y crea el .env
#                            si falta.
#   TRAIGO_DATOS_PRUEBA=true (desarrollo) PIN 1234 y stock de ejemplo.
set -eu
cd /var/www/html

# Lo que escriba artisan tiene que poder leerlo y cambiarlo Apache.
como_web() { runuser -u www-data -- "$@"; }

if [ "${TRAIGO_DEV:-false}" = "true" ]; then
    if [ "${TRAIGO_PREPARAR:-false}" = "true" ]; then
        [ -f .env ] || cp .env.example .env
        if [ ! -f vendor/autoload.php ] || [ composer.lock -nt vendor/autoload.php ]; then
            composer install --no-interaction --no-progress --prefer-dist
            touch vendor/autoload.php
        fi
        grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force --no-interaction
        # Una configuración en caché de tu PC apuntaría a otra base.
        php artisan config:clear --no-interaction
    fi
    # En Linux la carpeta montada puede no ser de www-data.
    como_web test -w storage/logs || chmod -R a+rwX storage bootstrap/cache || true
elif [ -z "${APP_KEY:-}" ]; then
    echo 'Falta APP_KEY en .env.production. Genera una con:' >&2
    echo '  docker compose -f compose.prod.yaml --env-file .env.production run --rm --no-deps --entrypoint php app artisan key:generate --show' >&2
    exit 1
fi

if [ "${APP_ENV:-production}" = "production" ]; then
    como_web php artisan config:cache --no-interaction
    como_web php artisan route:cache --no-interaction
    como_web php artisan view:cache --no-interaction
    como_web php artisan event:cache --no-interaction
fi

if [ "${TRAIGO_PREPARAR:-false}" = "true" ]; then
    intentos=0
    until pg_isready -q -h "$DB_HOST" -p "${DB_PORT:-5432}" -U "$DB_USERNAME" -d "$DB_DATABASE"; do
        intentos=$((intentos + 1))
        if [ "$intentos" -ge 60 ]; then
            echo "La base de datos no responde en $DB_HOST." >&2
            exit 1
        fi
        sleep 2
    done
    como_web php artisan migrate --force --no-interaction
    if [ "${TRAIGO_DATOS_PRUEBA:-false}" = "true" ]; then
        como_web php artisan traigo:arranque --prueba --no-interaction
    else
        como_web php artisan traigo:arranque --no-interaction
    fi
fi

# Los comandos de PHP (como las tareas programadas) corren como www-data.
if [ "$1" = "php" ]; then
    exec runuser -u www-data -- "$@"
fi
exec "$@"
