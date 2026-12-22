<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Impedir la ejecución desde el navegador.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

function validateProduction(): array
{
    $root = dirname(__DIR__);

    // Configuración autorizada de producción.
    $expectedPath =
        '/home/u268804017/domains/tamimaquinarias.com/public_html/back';

    $expectedDatabase = 'u268804017_tamidb';
    $expectedHost = '82.197.82.125';
    $expectedUrl = 'https://apitami.tamimaquinarias.com';

    // 1. Validar la ubicación del backend.
    if (realpath($root) !== $expectedPath) {
        throw new RuntimeException(
            'Ruta de producción no autorizada.'
        );
    }

    // 2. Verificar los archivos necesarios.
    if (
        !is_file($root . '/.env') ||
        !is_file($root . '/artisan') ||
        !is_file($root . '/vendor/autoload.php')
    ) {
        throw new RuntimeException(
            'Instalación Laravel incompleta.'
        );
    }

    // 3. Cargar Laravel.
    require_once $root . '/vendor/autoload.php';

    $app = require $root . '/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    // 4. Validar el entorno efectivo.
    if (
        config('app.env') !== 'production' ||
        config('app.url') !== $expectedUrl ||
        config('database.default') !== 'mysql'
    ) {
        throw new RuntimeException(
            'Entorno de producción no autorizado.'
        );
    }

    // 5. Validar la configuración de la conexión.
    $connection = DB::connection('mysql');
    $config = $connection->getConfig();

    if (
        ($config['driver'] ?? null) !== 'mysql' ||
        ($config['database'] ?? null) !== $expectedDatabase ||
        ($config['host'] ?? null) !== $expectedHost ||
        (string) ($config['port'] ?? '') !== '3306' ||
        !empty($config['url']) ||
        !empty($config['unix_socket']) ||
        !empty($config['read']) ||
        !empty($config['write']) ||
        !empty($config['prefix'])
    ) {
        throw new RuntimeException(
            'Conexión de producción no autorizada.'
        );
    }

    // 6. Confirmar la base de datos de la conexión real.
    $database = $connection->getPdo()
        ->query('SELECT DATABASE()')
        ->fetchColumn();

    if ($database !== $expectedDatabase) {
        throw new RuntimeException(
            'Base de datos de producción no autorizada.'
        );
    }

    return $config;
}

// Ejecutar la validación cuando se invoque directamente.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        validateProduction();

        echo "OK: Entorno de producción validado.\n";
        exit(0);

    } catch (Throwable $exception) {
        fwrite(
            STDERR,
            "ERROR: Entorno de producción no autorizado.\n"
        );

        exit(1);
    }
}
