<?php
declare(strict_types=1);

if (!defined('APP_DEBUG')) {
    require_once __DIR__ . '/config.php';
}

// Local override (XAMPP). Live uses the production block below.
if (is_file(__DIR__ . '/database.local.php')) {
    require_once __DIR__ . '/database.local.php';
} else {
    // Live MySQL — set real values on the server only (do not commit secrets).
    // On events.ajce.in these are configured in the deployed copy of this file.
    define('DB_HOST', getenv('AJCE_DB_HOST') ?: 'localhost');
    define('DB_PORT', getenv('AJCE_DB_PORT') ?: '3306');
    define('DB_NAME', getenv('AJCE_DB_NAME') ?: 'eventsajce_db');
    define('DB_USER', getenv('AJCE_DB_USER') ?: 'eventsajce_root');
    define('DB_PASS', getenv('AJCE_DB_PASS') ?: '');
    define('DB_CHARSET', 'utf8mb4');
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        database_unavailable($exception);
    }

    return $pdo;
}

function database_unavailable(PDOException $exception): void
{
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Database connection failed: " . $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    $detail = defined('APP_DEBUG') && APP_DEBUG
        ? $exception->getMessage()
        : 'Check that MySQL is running and that database/schema.sql has been imported.';

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Database unavailable · AJCE Events</title>';
    echo '<style>body{margin:0;font-family:Poppins,Segoe UI,sans-serif;background:#12141c;color:#f5f6fb}';
    echo 'main{max-width:640px;margin:8vh auto;padding:2rem;background:#fff;border-radius:20px;color:#12141c}</style>';
    echo '</head><body><main>';
    echo '<h1>AJCE Events cannot reach the database</h1>';
    echo '<p>Create database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code> in cPanel, then open <code>/database/install.php</code> once.</p>';
    echo '<p>' . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '</main></body></html>';
    exit;
}
