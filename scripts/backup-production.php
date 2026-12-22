<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

umask(0077);

require_once __DIR__ . '/validate-production.php';

$workspace = null;
$lock = null;
$exitCode = 1;
$stage = 'validacion del entorno';

try {
    $config = validateProduction();
    $database = $config['database'];

    // Verificar motores de almacenamiento.
    $stage = 'validacion de motores';

    $tables = DB::connection('mysql')->select(
        "SELECT ENGINE AS engine
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_TYPE = 'BASE TABLE'"
    );

    if (count($tables) === 0) {
        throw new RuntimeException('Base de datos sin tablas.');
    }

    foreach ($tables as $table) {
        if (strtoupper((string) $table->engine) !== 'INNODB') {
            throw new RuntimeException('Motor no autorizado.');
        }
    }

    // Preparar almacenamiento privado.
    $stage = 'preparacion de directorios';

    $base = '/home/u268804017/backups-tami';
    $directory = $base . 	'/production';

    foreach ([$base, $directory] as $path) {
        if (is_link($path)) {
            throw new RuntimeException('Ruta insegura.');
        }

        if (!is_dir($path) && !mkdir($path, 0700)) {
            throw new RuntimeException('Error creando directorio.');
        }

        clearstatcache(true, $path);

        if (
            realpath($path) !== $path ||
            (fileperms($path) & 0777) !== 0700
        ) {
            throw new RuntimeException('Permisos incorrectos.');
        }
    }

    // Evitar respaldos simultaneos.
    $stage = 'bloqueo de respaldo';

    $lockPath = $directory . '/backup.lock';

    if (is_link($lockPath) ||
        (file_exists($lockPath) && !is_file($lockPath))) {
        throw new RuntimeException('Bloqueo inseguro.');
    }

    $lock = fopen($lockPath, 'c');

    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        throw new RuntimeException('Respaldo en ejecucion.');
    }

    // Crear espacio temporal privado.
    $stage = 'preparacion temporal';

    $identifier = gmdate('Ymd_His')
        . '_' . bin2hex(random_bytes(8));

    $candidate = $directory . '/.pending_' . $identifier;

    if (!mkdir($candidate, 0700)) {
        throw new RuntimeException('Error creando espacio temporal.');
    }

    $workspace = $candidate;

    $credentials = $workspace . '/client.cnf';
    $sql = $workspace . '/database.sql';
    $compressed = $sql . '.gz';

    $quote = static function (string $value): string {
        if (str_contains($value, "\0")) {
            throw new RuntimeException('Valor de conexion invalido.');
        }

        return '"' . strtr($value, [
            '\\' => '\\\\',
            '"' => '\\"',
            "\n" => '\\n',
            "\r" => '\\r',
            "\t" => '\\t',
        ]) . '"';
    };

    $options = "[client]\n"
        . "protocol=tcp\n"
        . "host=" . $quote((string) $config['host']) . "\n"
        . "port=" . $quote((string) $config['port']) . "\n"
        . "user=" . $quote((string) $config['username']) . "\n"
        . "password=" . $quote((string) $config['password']) . "\n";

    if (!empty($config['options'][PDO::MYSQL_ATTR_SSL_CA])) {
        $options .= "ssl-ca=" . $quote(
            (string) $config['options'][PDO::MYSQL_ATTR_SSL_CA]
        ) . "\nssl-verify-server-cert\n";
    }

    if (file_put_contents($credentials, $options) !== strlen($options) ||
        !chmod($credentials, 0600)) {
        throw new RuntimeException('Error preparando credenciales.');
    }

    unset($options, $config);

    // Generar respaldo.
    $stage = 'generacion del respaldo MariaDB';

    $dump = new Process([
        '/usr/bin/mariadb-dump',
        '--defaults-file=' . $credentials,
        '--single-transaction',
        '--quick',
        '--skip-lock-tables',
        '--no-tablespaces',
        '--triggers',
        '--routines',
        '--events',
        '--result-file=' . $sql,
        $database,
    ]);

    $dump->setTimeout(300);
    $dump->mustRun();

    if (!unlink($credentials)) {
        throw new RuntimeException('Error eliminando credenciales.');
    }

    clearstatcache(true, $sql);

    if (!is_file($sql) || filesize($sql) <= 0) {
        throw new RuntimeException('Respaldo vacio.');
    }

    // Comprimir y verificar.
    $stage = 'compresion del respaldo';

    $gzip = new Process([
        '/usr/bin/gzip',
        '--',
        $sql,
    ]);

    $gzip->setTimeout(120);
    $gzip->mustRun();

    $stage = 'verificacion de integridad';

    $verify = new Process([
        '/usr/bin/gzip',
        '-t',
        '--',
        $compressed,
    ]);

    $verify->setTimeout(120);
    $verify->mustRun();

    if (!chmod($compressed, 0600)) {
        throw new RuntimeException('Permisos incorrectos.');
    }

    $hash = hash_file('sha256', $compressed);

    if ($hash === false) {
        throw new RuntimeException('Error calculando SHA256.');
    }

    $checksum = $hash . "  database.sql.gz\n";

    $checksumPath = $workspace . '/database.sql.gz.sha256';

    if (file_put_contents($checksumPath, $checksum) !== strlen($checksum) ||
        !chmod($checksumPath, 0600)) {
        throw new RuntimeException('Error guardando SHA256.');
    }

    $check = new Process(
        ['/usr/bin/sha256sum', '-c', 'database.sql.gz.sha256'],
        $workspace
    );

    $check->setTimeout(120);
    $check->mustRun();

    // Publicar respaldo completo.
    $stage = 'publicacion del respaldo';

    $destination = $directory . '/production_' . $identifier;

    if (file_exists($destination) ||
        is_link($destination) ||
        !rename($workspace, $destination)) {
        throw new RuntimeException('Error publicando respaldo.');
    }

    $workspace = null;
    $exitCode = 0;

    echo "OK: Respaldo generado y verificado.\n";
    echo "Directorio: production_" . $identifier . "\n";
    echo "SHA256: " . $hash . "\n";

} catch (Throwable $exception) {
    fwrite(STDERR, "ERROR: Fallo durante " . $stage . ".\n");

} finally {
    if ($workspace !== null && is_dir($workspace)) {
        foreach ([
            'client.cnf',
            'database.sql',
            'database.sql.gz',
            'database.sql.gz.sha256',
        ] as $file) {
            $path = $workspace . '/' . $file;

            if (is_file($path) || is_link($path)) {
                if (!unlink($path)) {
                    $exitCode = 1;
                }
            }
        }

        if (!rmdir($workspace)) {
            $exitCode = 1;
        }
    }

    if (is_resource($lock)) {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

exit($exitCode);
