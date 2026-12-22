
#!/bin/bash
set -Eeuo pipefail

trap 'echo "ERROR: Fallo en post-despliegue de producción, linea $LINENO" >&2' ERR

echo "Iniciando post-despliegue de producción TAMI"

# 1. Ubicar el directorio del proyecto.
ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)"
cd "$ROOT_DIR"

# 2. Verificar archivos necesarios.
if [ ! -f artisan ] || [ ! -f composer.lock ] || [ ! -f .env ]; then
    echo "ERROR: Directorio Laravel incompleto"
    exit 1
fi

# 3. Verificar herramientas.
command -v php >/dev/null
command -v composer >/dev/null

# 4. Impedir migraciones no autorizadas.
if [ "${RUN_MIGRATIONS:-false}" != "false" ]; then
    echo "ERROR: Migraciones de producción no habilitadas"
    exit 1
fi

# 5. Validar el entorno antes de realizar cambios.
php scripts/validate-production.php

# 6. Instalar dependencias.
echo "Instalando dependencias de producción..."

composer install \
    --prefer-dist \
    --no-interaction \
    --no-dev \
    --optimize-autoloader

# 7. Limpiar caches de Laravel.
php artisan config:clear
php artisan route:clear
php artisan view:clear

# 8. Validar nuevamente el entorno.
php scripts/validate-production.php

# 9. Consultar estado de las migraciones.
echo "Verificando estado de migraciones..."
php artisan migrate:status

echo "Migraciones automáticas deshabilitadas"

# 10. Verificar enlace de almacenamiento.
if [ ! -L public/storage ]; then
    php artisan storage:link
fi

# 11. Generar caches optimizadas.
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 12. Validación final.
php scripts/validate-production.php

echo "Post-despliegue de producción completado correctamente"
