#!/bin/bash
set -Eeuo pipefail

trap 'echo "ERROR: Fallo en post-despliegue, linea $LINENO" >&2' ERR

echo "Iniciando post-despliegue de TAMI Maquinarias"

# 1. Validar directorio y entorno
if [ ! -f artisan ] || [ ! -f composer.lock ] || [ ! -f .env ]; then
    echo "ERROR: Directorio Laravel incompleto"
    exit 1
fi

command -v php >/dev/null
command -v composer >/dev/null

php scripts/validate-staging.php



# 3. Instalar dependencias
echo "Instalando dependencias..."

composer install \
    --prefer-dist \
    --no-interaction \
    --no-dev \
    --optimize-autoloader

# 4. Limpiar caches de configuracion
php artisan config:clear
php artisan route:clear
php artisan view:clear

# 5. Validar nuevamente el entorno
php scripts/validate-staging.php

# 6. Ejecutar migraciones autorizadas
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "Ejecutando migraciones automaticas..."

    php artisan migrate --force
else
    echo "Migraciones deshabilitadas para esta ejecucion"
fi

php artisan migrate:status

# 7. Verificar enlace de almacenamiento
if [ ! -L public/storage ]; then
    php artisan storage:link
fi

# 8. Actualizar caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Post-despliegue completado correctamente"
