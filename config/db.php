<?php
/**
 * Creates the PDO connection used by the CIRS application.
 */
declare(strict_types=1);

$environmentFile = dirname(__DIR__) . '/.env';
if (is_file($environmentFile)) {
    $environmentLines = file($environmentFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($environmentLines === false) {
        throw new RuntimeException('Unable to read the application environment file.');
    }
    foreach ($environmentLines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim(trim($value), "\"'");
        if (preg_match('/^[A-Z][A-Z0-9_]*$/D', $key) === 1 && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

$dbHost = getenv('CIRS_DB_HOST') ?: 'localhost';
$dbName = getenv('CIRS_DB_NAME') ?: 'cirs_db';
$dbUser = getenv('CIRS_DB_USER') ?: 'root';
$dbPassword = getenv('CIRS_DB_PASSWORD');
$dbPassword = $dbPassword === false ? '' : $dbPassword;

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
$pdo = new PDO($dsn, $dbUser, $dbPassword, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_STRINGIFY_FETCHES => false,
]);
