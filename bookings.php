<?php
// Start the protected session and make sure this page belongs to a signed-in user.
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

if (!isset($_SESSION['user_id']) || !is_int($_SESSION['user_id']) || $_SESSION['user_id'] < 1) {
    header('Location: login.php');
    exit;
}
$userId = (int) $_SESSION['user_id'];

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['csrf_token'];
$error = '';
$bookings = [];

// Only fetch bookings that belong to the person viewing this page.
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

    $statement = $connection->prepare(
        'SELECT b.event_id, b.booked_at, e.name, e.description, e.starts_at
         FROM bookings b
         INNER JOIN events e ON e.id = b.event_id
         WHERE b.user_id = :user_id
         ORDER BY e.starts_at, e.id'
    );
    $statement->execute(['user_id' => $userId]);
    $bookings = $statement->fetchAll();
} catch (Throwable $exception) {
    // Keep database details in the server log and show visitors a simple message.
    error_log($exception->getMessage());
    http_response_code(503);
    $error = 'Your bookings are temporarily unavailable. Please try again later.';
}
// The page below displays each booking with an option to cancel it.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My bookings - Event Booking</title>
</head>
<body>
    <h1>My bookings</h1>
    <nav>
        <a href="events.php">Available events</a>
        <form method="post" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <button type="submit">Sign out</button>
        </form>
    </nav>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php elseif ($bookings === []): ?>
        <p>You have no event bookings.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($bookings as $booking): ?>
                <li>
                    <h2><?= htmlspecialchars((string) $booking['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars((string) $booking['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p>Date and time: <?= htmlspecialchars((string) $booking['starts_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p>Booked at: <?= htmlspecialchars((string) $booking['booked_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <form method="post" action="cancel.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <input type="hidden" name="event_id" value="<?= htmlspecialchars((string) $booking['event_id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <button type="submit">Cancel booking</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</body>
</html>