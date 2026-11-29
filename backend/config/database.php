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

    $setting = static function (
        string $key,
        string $environmentName,
        string $default
    ) use ($local, $environment): string {
        if (array_key_exists($key, $local) && is_scalar($local[$key])) {
            return (string) $local[$key];
        }

        return $environment($environmentName) ?? $default;
    };

    return [
        'host' => $setting('host', 'HOSPITAL_DB_HOST', '127.0.0.1'),
        'port' => $setting('port', 'HOSPITAL_DB_PORT', '3306'),
        'database' => $setting('database', 'HOSPITAL_DB_NAME', 'hospital_system'),
        'user' => $setting('user', 'HOSPITAL_DB_USER', 'root'),
        'password' => $setting('password', 'HOSPITAL_DB_PASSWORD', ''),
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
