<?php
declare(strict_types=1);

// One-time CLI-only bootstrap for a fresh database; do not expose through HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/dbconfig.php';
$name = trim((string) (getenv('DASHBOARD_ADMIN_NAME') ?: ''));
$email = trim((string) (getenv('DASHBOARD_ADMIN_EMAIL') ?: ''));
$password = (string) (getenv('DASHBOARD_ADMIN_PASSWORD') ?: '');
if ($name === '' || strlen($name) > 255 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($password) < 12 || strlen($password) > 72) {
    fwrite(STDERR, "Provide a name, valid email, and unique 12–72-byte password through the environment.\n");
    exit(1);
}
$existingAdmins = (int) $connection->query("SELECT COUNT(*) AS n FROM users WHERE usertype = 'Admin'")->fetch_assoc()['n'];
if ($existingAdmins > 0) {
    fwrite(STDERR, "An administrator already exists. Use the authenticated Users interface.\n");
    exit(1);
}
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $connection->prepare("INSERT INTO users (first_name, email, password_hash, usertype) VALUES (?, ?, ?, 'Admin')");
$stmt->bind_param('sss', $name, $email, $hash);
try {
    $stmt->execute();
    fwrite(STDOUT, "Initial administrator created. Clear all bootstrap environment variables.\n");
} catch (mysqli_sql_exception $e) {
    error_log('Administrator bootstrap failed: ' . $e->getCode());
    fwrite(STDERR, "Could not create the administrator.\n");
    exit(1);
} finally {
    $stmt->close();
}
