<?php
/**
 * Database connection provider (Microsoft SQL Server via PDO sqlsrv).
 */

require_once __DIR__ . '/config.php';

/**
 * Create or reuse the shared PDO connection to SQL Server.
 *
 * @throws PDOException When the database connection fails.
 */
function get_db_connection(): PDO
{
    static $pdoInstance = null;

    if ($pdoInstance instanceof PDO) {
        return $pdoInstance;
    }

    $db = app_config('db');
    $dsn = sprintf('sqlsrv:Server=%s;Database=%s', $db['host'], $db['database']);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    $pdoInstance = new PDO($dsn, $db['username'], $db['password'], $options);

    return $pdoInstance;
}
