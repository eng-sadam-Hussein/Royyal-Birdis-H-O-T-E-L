<?php
/**
 * Database connection (coursework requirement 3).
 * Every page gets the same PDO connection by calling db().
 */

/** Read one configuration value from the protected local file. */
function config(string $key, $default = null)
{
    static $values = null;
    if ($values === null) {
        // The automatic tests use their own file and their own database.
        $file = getenv('RBH_ENV') === 'test' ? 'config.test.php' : 'config.local.php';
        $path = __DIR__ . '/' . $file;
        if (!is_file($path)) {
            http_response_code(500);
            exit('Setup is not finished: copy backend/config/config.example.php to config.local.php.');
        }
        // Values that are missing in the local file come from the example file.
        $values = array_merge(require __DIR__ . '/config.example.php', require $path);
    }
    return $values[$key] ?? $default;
}

/** Return the shared PDO connection to MySQL. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db_host'),
            config('db_port'),
            config('db_name')
        );
        try {
            $pdo = new PDO($dsn, config('db_user'), config('db_pass'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            // Same time zone in MySQL as in PHP (Africa/Mogadishu, UTC+3).
            $pdo->exec("SET time_zone = '+03:00'");
        } catch (PDOException $error) {
            error_log('Database connection failed, code ' . $error->getCode());
            http_response_code(503);
            exit('The database is not available right now. Please try again in a moment.');
        }
    }
    return $pdo;
}

/** Run a prepared statement. All values are bound, so SQL injection is not possible. */
function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}
