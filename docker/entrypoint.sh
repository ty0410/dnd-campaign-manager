#!/bin/sh
# Arranque de la aplicación: valida la configuración, prepara el almacenamiento
# y (opcionalmente) migra la base de datos antes de iniciar Apache.
set -eu

cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo "ERROR: APP_KEY está vacío. Genera una clave y defínela en .env.docker." >&2
    exit 1
fi

if [ "${APP_ENV:-production}" = "production" ] && [ "${APP_DEBUG:-false}" = "true" ]; then
    echo "ERROR: APP_DEBUG=true no está permitido en producción." >&2
    exit 1
fi

# El volumen de imágenes se monta como root: se entrega a www-data.
mkdir -p storage/app/public storage/logs storage/framework/cache storage/framework/sessions storage/framework/views
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
php artisan storage:link --force >/dev/null 2>&1 || true

# Espera a la base de datos y migra.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    attempts=0
    until php artisan migrate --force; do
        attempts=$((attempts + 1))
        if [ "$attempts" -ge 10 ]; then
            echo "ERROR: no se pudo migrar la base de datos." >&2
            exit 1
        fi
        echo "Base de datos no disponible; reintento $attempts/10..."
        sleep 3
    done
fi

if [ "${APP_ENV:-production}" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

# Lo creado como root (cachés, registros) debe poder usarlo Apache.
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec "$@"
