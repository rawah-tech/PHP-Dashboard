<?php
declare(strict_types=1);

/** Supply DB_HOST, DB_NAME, DB_USER and DB_PASSWORD through the process environment. */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = getenv('DB_HOST') ?: 'localhost';
$name = getenv('DB_NAME') ?: 'bdmw';
$user = getenv('DB_USER');
$password = getenv('DB_PASSWORD');

if ($user === false || $user === '' || ($password === false || $password === '')) {
    error_log('PHP-Dashboard database credentials are not configured.');
    http_response_code(503);
    exit('Database configuration is unavailable.');
}

try {
    $connection = new mysqli($host, $user, $password, $name);
    $connection->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('PHP-Dashboard database connection failed: ' . $e->getCode());
    http_response_code(503);
    exit('Database is temporarily unavailable.');
}
