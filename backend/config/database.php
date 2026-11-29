<?php

declare(strict_types=1);

function getDatabaseSettings(): array
{
    $local = [];
    $localFile = __DIR__ . '/local.php';
    if (is_file($localFile)) {
        $loaded = require $localFile;
        if (is_array($loaded)) {
            $local = $loaded;
        }
    }

    $environment = static function (string $name): ?string {
        $value = getenv($name);
        return is_string($value) && $value !== '' ? $value : null;
    };

    $host = $environment('HOSPITAL_DB_HOST')
        ?: ($local['host'] ?? '127.0.0.1');
    $port = $environment('HOSPITAL_DB_PORT')
        ?: ($local['port'] ?? '3306');
    $database = $environment('HOSPITAL_DB_NAME')
        ?: ($local['database'] ?? 'hospital_system');
    $username = $environment('HOSPITAL_DB_USER')
        ?: ($local['user'] ?? 'root');
    $password = $environment('HOSPITAL_DB_PASSWORD')
        ?? ($local['password'] ?? '');

    return [
        'host' => (string) $host,
        'port' => (string) $port,
        'database' => (string) $database,
        'user' => (string) $username,
        'password' => (string) $password,
    ];
}

function getDatabaseConnection(): PDO
{
    $settings = getDatabaseSettings();

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $settings['host'],
        $settings['port'],
        $settings['database']
    );

    return new PDO($dsn, $settings['user'], $settings['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
