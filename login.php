<?php
// Use the same protected session settings throughout the site.
session_name('event_booking_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

// There is no need to show the sign-in form to someone already signed in.
if (isset($_SESSION['user_id']) && is_int($_SESSION['user_id']) && $_SESSION['user_id'] > 0) {
    header('Location: events.php');
    exit;
}

// The form token lets us reject sign-in requests from another site.
if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['csrf_token'];
$username = '';
$error = '';
$connection = null;
$databaseStatus = 'Database connection failed.';

// Check the database as soon as the sign-in page loads, so the status is visible.
try {
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $database = getenv('DB_NAME') ?: 'php_assignment';
    $databaseUser = getenv('DB_USER');
    $databasePassword = getenv('DB_PASSWORD');

    if ($databaseUser === false || $databaseUser === '' || $databasePassword === false) {
        throw new RuntimeException('Set DB_USER and DB_PASSWORD for the database connection.');
    }

    $connection = new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        $databaseUser,
        $databasePassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $databaseStatus = 'Database connection successful.';
} catch (Throwable $exception) {
    error_log($exception->getMessage());
}

// Check submitted credentials only after confirming the form came from this site.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = $_POST['username'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token'])
        || !hash_equals($token, $_POST['csrf_token'])) {
        http_response_code(403);
        $error = 'Your request could not be verified. Please reload the page and try again.';
    } elseif ($username === '' || $password === '' || strlen($username) > 50) {
        $error = 'Enter a valid username and password.';
    } elseif (!($connection instanceof PDO)) {
        http_response_code(503);
        $error = 'Sign-in is temporarily unavailable. Please try again later.';
    } else {
        // Look up the account, then verify the stored password hash below.
        try {
            $statement = $connection->prepare(
                'SELECT id, password_hash FROM users WHERE username = :username LIMIT 1'
            );
            $statement->execute(['username' => $username]);
            $user = $statement->fetch();
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            http_response_code(503);
            $error = 'Sign-in is temporarily unavailable. Please try again later.';
            $user = false;
        }

        // Start a fresh session after a successful sign-in.
        if ($user !== false && $user !== null && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            unset($_SESSION['csrf_token']);
            header('Location: events.php');
            exit;
        }

        if ($error === '') {
            $error = 'Username or password is incorrect.';
        }
    }
}
// The form below reappears with a helpful message if sign-in does not succeed.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in - Event Booking</title>
</head>
<body>
    <h1>Event Booking</h1>
    <h2>Sign in</h2>

    <p role="status"><?= htmlspecialchars($databaseStatus, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <p>
            <label for="username">Username</label>
            <input id="username" name="username" type="text" maxlength="50" required
                   autocomplete="username" value="<?= htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        </p>
        <p>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required
                   autocomplete="current-password">
        </p>
        <button type="submit">Sign in</button>
    </form>
</body>
</html>