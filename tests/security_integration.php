<?php
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');

function verify(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException("FAILED: " . $message); }
    echo "PASS: " . $message . "\n";
}
function cliScript(string $path): array {
    $output = []; $status = 0;
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../' . $path) . ' 2>&1', $output, $status);
    return [$status, implode("\n", $output)];
}
function httpRequest(string $path, ?array $post, array &$cookies): array {
    $curl = curl_init('http://127.0.0.1:18765/' . $path);
    $cookieText = [];
    foreach ($cookies as $key => $value) { $cookieText[] = $key . '=' . $value; }
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 15, CURLOPT_COOKIE => implode('; ', $cookieText),
    ]);
    if ($post !== null) {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = curl_exec($curl);
    if ($raw === false) { throw new RuntimeException('HTTP request error: ' . curl_error($curl)); }
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    $headers = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);
    preg_match_all('/^Set-Cookie:\s*([^=;\s]+)=([^;\r\n]*)/mi', $headers, $matches, PREG_SET_ORDER);
    foreach ($matches as $match) { $cookies[$match[1]] = $match[2]; }
    curl_close($curl);
    return [$status, $body, $headers];
}
function token(string $body): string {
    if (!preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $body, $matches)) {
        throw new RuntimeException('CSRF token not present.');
    }
    return $matches[1];
}

$database = new mysqli(getenv('DB_HOST') ?: '127.0.0.1',
    getenv('DB_USER') ?: '', getenv('DB_PASSWORD') ?: '', getenv('DB_NAME') ?: 'bdmw_test');
$database->set_charset('utf8mb4');
$sql = file_get_contents(__DIR__ . '/../bdmw.sql');
verify($sql !== false && !preg_match('/^INSERT INTO /m', $sql), 'Public SQL schema contains no seeded records');
verify($database->multi_query($sql), 'SQL schema accepted by MySQL');
do {
    $result = $database->store_result();
    if ($result instanceof mysqli_result) { $result->free(); }
} while ($database->more_results() && $database->next_result());
verify($database->errno === 0, 'SQL schema imported without errors');

putenv('DASHBOARD_ADMIN_NAME=SecurityAdmin');
putenv('DASHBOARD_ADMIN_EMAIL=admin-ci@example.test');
putenv('DASHBOARD_ADMIN_PASSWORD=AdminPassword12345!');
[$status] = cliScript('scripts/create-admin.php');
verify($status === 0, 'Initial administrator bootstrap works');
[$status] = cliScript('scripts/create-admin.php');
verify($status !== 0, 'Bootstrap cannot create a second administrator');
putenv('DASHBOARD_ADMIN_NAME'); putenv('DASHBOARD_ADMIN_EMAIL'); putenv('DASHBOARD_ADMIN_PASSWORD');
$hash = $database->query("SELECT password_hash FROM users WHERE first_name='SecurityAdmin'")->fetch_assoc()['password_hash'];
verify(password_verify('AdminPassword12345!', $hash), 'Bootstrap password hashed');

$stmt = $database->prepare('INSERT INTO users (first_name, email, password_hash, usertype) VALUES (?, ?, ?, ?)');
$name = 'LegacyUser'; $email = 'legacy-ci@example.test'; $secret = 'LegacyTemporaryPass123!'; $role = 'User';
$stmt->bind_param('ssss', $name, $email, $secret, $role);
$stmt->execute();
$name = 'BlankUser'; $email = 'blank-ci@example.test'; $secret = '';
$stmt->execute();
$stmt->close();
[$status] = cliScript('scripts/migrate-passwords.php');
verify($status === 0, 'Legacy password migration runs');
$hash = $database->query("SELECT password_hash FROM users WHERE first_name='LegacyUser'")->fetch_assoc()['password_hash'];
verify(password_verify('LegacyTemporaryPass123!', $hash), 'Legacy plaintext password is hashed');
[$status] = cliScript('scripts/migrate-passwords.php');
verify($status === 0, 'Password migration is repeatable');

$stmt = $database->prepare('INSERT INTO users (first_name, email, password_hash, usertype) VALUES (?, ?, ?, ?)');
$name = 'UnmigratedUser'; $email = 'unmigrated-ci@example.test'; $secret = 'still-plaintext'; $role = 'User';
$stmt->bind_param('ssss', $name, $email, $secret, $role);
$stmt->execute();
$stmt->close();

$guest = [];
[$status] = httpRequest('users.php', null, $guest);
verify($status === 302, 'Unauthenticated user management redirects');
[$status] = httpRequest('exsl/trans.php', null, $guest);
verify($status === 302, 'Unauthenticated export redirects');
[$status] = httpRequest('terminal-search.php', null, $guest);
verify($status === 302, 'Unauthenticated report redirects');
[$status, $html] = httpRequest('auth-signin.php', null, $guest);
verify($status === 200, 'Login form loads');
$csrf = token($html);
verify(strpos($html, 'name="usertype"') === false, 'Login form does not trust submitted roles');
[$status] = httpRequest('manage.php', [
    'login-btn'=>'1', 'first_name'=>'SecurityAdmin',
    'password'=>'AdminPassword12345!', 'csrf_token'=>'wrong',
], $guest);
verify($status === 403, 'Forged login CSRF rejected');
[$status] = httpRequest('manage.php', [
    'login-btn'=>'1', 'first_name'=>'SecurityAdmin', 'password'=>'bad', 'csrf_token'=>$csrf,
], $guest);
verify($status === 303, 'Incorrect password rejected');
[$status] = httpRequest('manage.php', [
    'login-btn'=>'1', 'first_name'=>'UnmigratedUser', 'password'=>'still-plaintext', 'csrf_token'=>$csrf,
], $guest);
verify($status === 303, 'Unmigrated plaintext password rejected');

$attackSession = [];
[$status, $html] = httpRequest('auth-signin.php', null, $attackSession);
$attackCsrf = token($html);
for ($i = 0; $i < 5; $i++) {
    [$status] = httpRequest('manage.php', [
        'login-btn'=>'1','first_name'=>'NoSuchAccount','password'=>'not-the-password','csrf_token'=>$attackCsrf,
    ], $attackSession);
    verify($status === 303, 'Invalid login attempt recorded');
}
[$status] = httpRequest('manage.php', [
    'login-btn'=>'1','first_name'=>'NoSuchAccount','password'=>'not-the-password','csrf_token'=>$attackCsrf,
], $attackSession);
verify($status === 429, 'Repeated authentication attempts are rate-limited');

[$status] = httpRequest('manage.php', [
    'login-btn'=>'1', 'first_name'=>'SecurityAdmin', 'password'=>'AdminPassword12345!', 'csrf_token'=>$csrf,
], $guest);
verify($status === 303, 'Administrator authenticates with correct password');
$admin = $guest;
[$status, $html] = httpRequest('users.php', null, $admin);
verify($status === 200, 'Administrator can list users');
$adminCsrf = token($html);
[$status] = httpRequest('manage.php', ['areabtn'=>'1', 'area'=>'bad'], $admin);
verify($status === 403, 'Administrative writes reject absent CSRF tokens');

$payload = "Robert' OR 1=1 -- <script>alert(1)</script>";
[$status] = httpRequest('manage.php', [
    'registerbtn'=>'1', 'first_name'=>$payload, 'email'=>'sqli-ci@example.test',
    'password'=>'StrongPassword12345!', 'cpassword'=>'StrongPassword12345!',
    'usertype'=>'User', 'csrf_token'=>$adminCsrf,
], $admin);
verify($status === 303, 'Prepared user insertion accepts SQL metacharacters as data');
$stmt = $database->prepare('SELECT password_hash FROM users WHERE first_name = ?');
$stmt->bind_param('s', $payload); $stmt->execute();
$record = $stmt->get_result()->fetch_assoc(); $stmt->close();
verify($record !== null && password_verify('StrongPassword12345!', $record['password_hash']), 'Stored username literal and password hash');
[$status, $html] = httpRequest('users.php', null, $admin);
verify($status === 200 && strpos($html, '&lt;script&gt;') !== false &&
    strpos($html, '<script>alert(1)</script>') === false, 'Usernames escaped in management HTML');

$attackArea = "District'); DROP TABLE users; --";
[$status] = httpRequest('manage.php', [
    'areabtn'=>'1', 'area'=>$attackArea, 'csrf_token'=>$adminCsrf,
], $admin);
verify($status === 303, 'Area insertion handles SQL metacharacters');
$area = $database->query('SELECT * FROM area LIMIT 1')->fetch_assoc();
verify($area !== null && $area['area-name'] === $attackArea, 'Area injection stored as data');
[$status] = httpRequest('manage.php', [
    'registerbtnArea'=>'1', 'terminal'=>'123', 'area'=>(string)$area['id'],
    'active'=>'1', 'csrf_token'=>$adminCsrf,
], $admin);
verify($status === 303, 'Terminal creation works');
verify((int) $database->query("SELECT COUNT(*) AS n FROM terminal WHERE terminal_id = '123'")->fetch_assoc()['n'] === 1, 'Terminal stored');
[$status] = httpRequest('manage.php', ['DeleteBtnTer'=>'1','DeleteId'=>'1 OR 1=1','csrf_token'=>$adminCsrf], $admin);
verify($status === 303 && (int)$database->query('SELECT COUNT(*) AS n FROM terminal')->fetch_assoc()['n'] === 1, 'Malicious deletion identifier rejected');

$database->query("INSERT INTO transaction (terminal_id, date, tran_amount, tran_fee, service_name) VALUES ('123', '2026-12-01', 125, 3, 'Test')");
[$status, $html] = httpRequest('performance-search.php', [
    'SearchBtn'=>'1', 'StartDate'=>'2026-12-01', 'EndDate'=>'2026-12-31', 'csrf_token'=>$adminCsrf,
], $admin);
verify($status === 200 && strpos($html, 'Terminals Performance Table') !== false, 'Bound date-range report executes');
[$status] = httpRequest('performance-search.php', [
    'SearchBtn'=>'1', 'StartDate'=>"2026-12-01' OR 1=1 --", 'EndDate'=>'2026-12-31', 'csrf_token'=>$adminCsrf,
], $admin);
verify($status === 400, 'Date SQL-injection input rejected');

$userSession = [];
[$status, $html] = httpRequest('auth-signin.php', null, $userSession);
$userCsrf = token($html);
[$status] = httpRequest('manage.php', [
    'login-btn'=>'1','first_name'=>$payload,'password'=>'StrongPassword12345!',
    'usertype'=>'Admin','csrf_token'=>$userCsrf,
], $userSession);
verify($status === 303, 'Regular user can sign in despite forged role field');
[$status, $html] = httpRequest('auth-signin.php', null, $userSession);
$userCsrf = token($html);
[$status] = httpRequest('manage.php', ['areabtn'=>'1','area'=>'forbidden','csrf_token'=>$userCsrf], $userSession);
verify($status === 403, 'Regular user cannot perform admin mutation');
[$status] = httpRequest('users.php', null, $userSession);
verify($status === 403, 'Regular user cannot view administrator users');
[$status] = httpRequest('export.php', null, $userSession);
verify($status === 403, 'Regular user cannot download sensitive export');

[$status] = httpRequest('transactions.php', null, $userSession);
verify($status === 403, 'Regular user cannot view full transaction records');
[$status] = httpRequest('transaction-search.php', null, $userSession);
verify($status === 403, 'Regular user cannot search full transaction records');
[$status] = httpRequest('exsl/ter.php', null, $userSession);
verify($status === 403, 'Regular user cannot download terminal exports');
[$status, $body, $headers] = httpRequest('exsl/excel.php', null, $admin);
verify($status === 200 && strpos($headers, 'text/csv') !== false, 'Admin can download safe CSV transaction export');
verify(strpos($body, 'working_key') === false && strpos($body, 'p_an') === false && strpos($body, 'to_account') === false, 'CSV excludes secret, card and account fields');
[$status, $body] = httpRequest('export.php', ['export'=>'1','csrf_token'=>$adminCsrf], $admin);
verify($status === 200 && strpos($body, 'terminal_id') !== false, 'Protected POST export accepts administrator CSRF token');
[$status] = httpRequest('export.php', ['export'=>'1'], $admin);
verify($status === 403, 'Protected POST export rejects missing CSRF token');
[$status] = httpRequest('manage.php', ['logout-btn'=>'1', 'csrf_token'=>$adminCsrf], $admin);
verify($status === 303, 'Administrator logout succeeds');
[$status] = httpRequest('users.php', null, $admin);
verify($status === 302, 'Logged-out admin is denied');
echo "\nDatabase-backed security suite passed.\n";
