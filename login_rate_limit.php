<?php
declare(strict_types=1);

/** Persistent per-username-and-IP login throttling using the database. */
function dashboard_login_bucket(string $username): string
{
    $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: 'unknown';
    return hash('sha256', strtolower($username) . '|' . $ip);
}

function dashboard_check_login_limit(mysqli $connection, string $username): void
{
    $bucket = dashboard_login_bucket($username);
    $stmt = $connection->prepare('SELECT failures, window_started_at FROM auth_login_attempts WHERE bucket = ?');
    $stmt->bind_param('s', $bucket);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) { return; }
    $elapsed = time() - (int) $row['window_started_at'];
    if ($elapsed >= 900) {
        dashboard_clear_login_failures($connection, $username);
        return;
    }
    if ((int) $row['failures'] >= 5) {
        header('Retry-After: ' . max(1, 900 - $elapsed));
        http_response_code(429);
        exit('Too many sign-in attempts. Try again later.');
    }
}

function dashboard_record_login_failure(mysqli $connection, string $username): void
{
    $bucket = dashboard_login_bucket($username);
    $now = time();
    $stmt = $connection->prepare(
        'INSERT INTO auth_login_attempts (bucket, failures, window_started_at) VALUES (?, 1, ?)
         ON DUPLICATE KEY UPDATE failures = failures + 1'
    );
    $stmt->bind_param('si', $bucket, $now);
    $stmt->execute();
    $stmt->close();
}

function dashboard_clear_login_failures(mysqli $connection, string $username): void
{
    $bucket = dashboard_login_bucket($username);
    $stmt = $connection->prepare('DELETE FROM auth_login_attempts WHERE bucket = ?');
    $stmt->bind_param('s', $bucket);
    $stmt->execute();
    $stmt->close();
}
