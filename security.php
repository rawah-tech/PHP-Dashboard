<?php
require_once __DIR__ . '/auth.php';
dashboard_require_login();
require_once __DIR__ . '/dbconfig.php';
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// Revalidate the account and role on each request, so deleted or demoted
// accounts cannot continue using old authenticated sessions.
$stmt = $connection->prepare('SELECT first_name, usertype FROM users WHERE id = ? LIMIT 1');
$id = (int) $_SESSION['user_id'];
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->bind_result($name, $role);
$exists = $stmt->fetch();
$stmt->close();
if (!$exists || !in_array($role, ['Admin', 'Supervisor', 'Merchant', 'User'], true)) {
    dashboard_sign_out();
    header('Location: auth-signin.php', true, 302);
    exit;
}
$_SESSION['username'] = $name;
$_SESSION['usertype'] = $role;
