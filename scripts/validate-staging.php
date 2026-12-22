<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

function validateStaging(): array
{
    $root = dirname(__DIR__);

    $expectedPath =
        '/home/u268804017/domains/staging.tamimaquinarias.com/public_html/back';

    $expectedDatabase = 'u268804017_stagingtami';
    $expectedHost = '82.197.82.125';
    $expectedUrl = 'https://apitami.staging.tamimaquinarias.com';

    if (realpath($root) !== $expectedPath) {
        throw new RuntimeException('Ruta no autorizada.');
    }

    require_once $root . '/vendor/autoload.php';

    $app = require $root . '/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    if (config('app.url') !== $expectedUrl ||
        config('database.default') !== 'mysql') {
        throw new RuntimeException('Entorno no autorizado.');
    }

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
        throw new RuntimeException('Conexion no autorizada.');
    }

    $database = $connection->getPdo()
        ->query('SELECT DATABASE()')
        ->fetchColumn();

    if ($database !== $expectedDatabase) {
        throw new RuntimeException('Base de datos no autorizada.');
    }

    return $config;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        validateStaging();

        echo "OK: Entorno de staging validado.\n";
        exit(0);

    } catch (Throwable $exception) {
        fwrite(STDERR, "ERROR: Entorno de staging no autorizado.\n");
        exit(1);
    }
}
