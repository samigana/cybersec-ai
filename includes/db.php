<?php
/**
 * PDO database connection (single shared instance).
 * Real prepared statements (no emulation), exceptions on error.
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        config('db.host'),
        (int) config('db.port', 3306),
        config('db.name'),
        config('db.charset', 'utf8mb4')
    );

    $pdo = new PDO($dsn, (string) config('db.user'), (string) config('db.pass'), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ]);

    // Keep database timestamps (CURRENT_TIMESTAMP) consistent with PHP's timezone.
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    // Strict mode: invalid values are rejected instead of being silently truncated.
    $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

    return $pdo;
}
