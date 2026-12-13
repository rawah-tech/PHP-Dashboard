<?php
declare(strict_types=1);

// One-time CLI migration; secure database backup required.
// Blank legacy passwords remain disabled until reset.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/dbconfig.php';
$rows = $connection->query('SELECT id, password_hash FROM users');
$update = $connection->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND password_hash = ?');
$converted = 0;
$skipped = 0;
$connection->begin_transaction();
try {
    while ($row = $rows->fetch_assoc()) {
        $current = (string) ($row['password_hash'] ?? '');
        if ($current === '' || password_get_info($current)['algo'] !== null) {
            $skipped++;
            continue;
        }
        $newHash = password_hash($current, PASSWORD_DEFAULT);
        $id = (int) $row['id'];
        $update->bind_param('sis', $newHash, $id, $current);
        $update->execute();
        $converted += $update->affected_rows;
    }
    $connection->commit();
} catch (Throwable $e) {
    $connection->rollback();
    error_log('Password migration aborted: ' . $e->getMessage());
    fwrite(STDERR, "Password migration failed; transaction rolled back.\n");
    exit(1);
} finally {
    $update->close();
    $rows->free();
}
printf("Converted %d legacy password(s); skipped %d blank/already-hashed account(s).\n", $converted, $skipped);
echo "All users should set new unique passwords after this migration.\n";
