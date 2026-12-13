<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
dashboard_start_session();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}
dashboard_verify_csrf();

// Sign-out is allowed even if the database has become unavailable.
if (isset($_POST['logout-btn'])) {
    dashboard_sign_out();
    header('Location: auth-signin.php', true, 303);
    exit;
}

require_once __DIR__ . '/dbconfig.php';

if (isset($_POST['login-btn'])) {
    $username = trim(is_string($_POST['first_name'] ?? null) ? $_POST['first_name'] : '');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($username === '' || $password === '') {
        dashboard_flash_redirect('auth-signin.php', 'Invalid username or password.');
    }

    require_once __DIR__ . '/login_rate_limit.php';
    dashboard_check_login_limit($connection, $username);

    $stmt = $connection->prepare('SELECT id, first_name, password_hash, usertype FROM users WHERE first_name = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $stmt->bind_result($userId, $storedName, $storedHash, $role);
    $found = $stmt->fetch();
    $stmt->close();

    // Reject legacy plaintext values; run scripts/migrate-passwords.php first.
    if (!$found || !is_string($storedHash) || !password_verify($password, $storedHash) ||
        !in_array($role, ['Admin', 'Supervisor', 'Merchant', 'User'], true)) {
        dashboard_record_login_failure($connection, $username);
        dashboard_flash_redirect('auth-signin.php', 'Invalid username or password.');
    }

    dashboard_clear_login_failures($connection, $username);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $userId;
    $_SESSION['username'] = $storedName;
    $_SESSION['usertype'] = $role; // Role comes from the database, never the form.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: index.php', true, 303);
    exit;
}

// The actions below may only be performed by an authenticated administrator.
require_once __DIR__ . '/security.php';
dashboard_require_admin();

function dashboard_field(string $name, int $maxLength = 255): string
{
    $value = $_POST[$name] ?? null;
    if (!is_string($value) || trim($value) === '' || strlen(trim($value)) > $maxLength) {
        throw new InvalidArgumentException('Invalid or missing field: ' . $name);
    }
    return trim($value);
}

function dashboard_id(string $name): int
{
    $value = filter_var($_POST[$name] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($value === false) {
        throw new InvalidArgumentException('Invalid record identifier.');
    }
    return $value;
}

function dashboard_password(string $password): string
{
    if (strlen($password) < 12 || strlen($password) > 72) {
        throw new InvalidArgumentException('Passwords must contain 12 to 72 bytes.');
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

function dashboard_role(): string
{
    $role = dashboard_field('usertype', 30);
    if (!in_array($role, ['Admin', 'Supervisor', 'Merchant', 'User'], true)) {
        throw new InvalidArgumentException('Invalid user role.');
    }
    return $role;
}

$page = 'users.php';
try {
    if (isset($_POST['registerbtn'])) {
        $firstName = dashboard_field('first_name');
        $email = dashboard_field('email');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address.');
        }
        $password = $_POST['password'] ?? null;
        if (!is_string($password)) { throw new InvalidArgumentException('Invalid password.'); }
        if ($password !== ($_POST['cpassword'] ?? null)) {
            throw new InvalidArgumentException('Passwords do not match.');
        }
        $hash = dashboard_password($password);
        $role = dashboard_role();
        $stmt = $connection->prepare('SELECT id FROM users WHERE email = ? OR first_name = ? LIMIT 1');
        $stmt->bind_param('ss', $email, $firstName);
        $stmt->execute();
        $stmt->store_result();
        $duplicate = $stmt->num_rows > 0;
        $stmt->close();
        if ($duplicate) {
            throw new InvalidArgumentException('Username or email is already registered.');
        }
        $stmt = $connection->prepare('INSERT INTO users (first_name, email, password_hash, usertype) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $firstName, $email, $hash, $role);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['DeleteBtn'])) {
        $id = dashboard_id('DeleteId');
        if ($id === (int) $_SESSION['user_id']) {
            throw new InvalidArgumentException('You cannot delete your own account.');
        }
        $stmt = $connection->prepare('DELETE FROM users WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['UpdateBtn'])) {
        $id = dashboard_id('id');
        $firstName = dashboard_field('edit-user');
        $email = dashboard_field('edit-email');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address.');
        }
        $newPassword = $_POST['edit-password'] ?? '';
        if (!is_string($newPassword)) {
            throw new InvalidArgumentException('Invalid password.');
        }
        if ($newPassword !== '') {
            $hash = dashboard_password($newPassword);
            $stmt = $connection->prepare('UPDATE users SET first_name = ?, email = ?, password_hash = ? WHERE id = ?');
            $stmt->bind_param('sssi', $firstName, $email, $hash, $id);
        } else {
            $stmt = $connection->prepare('UPDATE users SET first_name = ?, email = ? WHERE id = ?');
            $stmt->bind_param('ssi', $firstName, $email, $id);
        }
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['areabtn'])) {
        $page = 'area-manage.php';
        $area = dashboard_field('area');
        $stmt = $connection->prepare('INSERT INTO `area` (`area-name`) VALUES (?)');
        $stmt->bind_param('s', $area);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['DeleteBtnArea'])) {
        $page = 'area-manage.php';
        $id = dashboard_id('DeleteId');
        $stmt = $connection->prepare('DELETE FROM area WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['UpdateBtnArea'])) {
        $page = 'area-manage.php';
        $id = dashboard_id('id');
        $area = dashboard_field('area');
        $stmt = $connection->prepare('UPDATE area SET `area-name` = ? WHERE id = ?');
        $stmt->bind_param('si', $area, $id);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['registerbtnArea'])) {
        $page = 'manageTerminal.php';
        $terminal = dashboard_id('terminal');
        $areaId = dashboard_id('area');
        $active = filter_var($_POST['active'] ?? null, FILTER_VALIDATE_INT);
        if (!in_array($active, [0, 1], true)) {
            throw new InvalidArgumentException('Invalid terminal status.');
        }
        $stmt = $connection->prepare('INSERT INTO terminal (terminal_id, active, area) VALUES (?, ?, ?)');
        $stmt->bind_param('iii', $terminal, $active, $areaId);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['DeleteBtnTer'])) {
        $page = 'manageTerminal.php';
        $id = dashboard_id('DeleteId');
        $stmt = $connection->prepare('DELETE FROM terminal WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    } else {
        http_response_code(400);
        exit('Unknown action.');
    }

    dashboard_flash_redirect($page, 'Operation completed successfully.', 'success');
} catch (InvalidArgumentException $e) {
    dashboard_flash_redirect($page, $e->getMessage());
} catch (mysqli_sql_exception $e) {
    error_log('PHP-Dashboard query error: ' . $e->getCode());
    dashboard_flash_redirect($page, 'Database operation failed.');
}
