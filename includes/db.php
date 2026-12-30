<?php
declare(strict_types=1);

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfgFile = __DIR__ . '/config.php';
    $cfg = file_exists($cfgFile) ? require $cfgFile : [];
    $mode = (int)($cfg['database_mode'] ?? 0);
    $mode = $mode === 1 ? 1 : 0;
    $database = $cfg['database'][$mode] ?? [];

    $host = (string)($database['host'] ?? '');
    $name = (string)($database['name'] ?? '');
    $user = (string)($database['user'] ?? '');
    $pass = (string)($database['pass'] ?? '');

    if ($host === '' || $name === '' || $user === '') {
        throw new RuntimeException('Database configuration is incomplete');
    }
    $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}

function app_config(string $key, string $default = ''): string {
    static $cfg = null;
    if ($cfg === null) {
        $cfgFile = __DIR__ . '/config.php';
        $cfg = file_exists($cfgFile) ? require $cfgFile : [];
    }
    return (string)($cfg[$key] ?? (getenv(strtoupper($key)) ?: $default));
}
