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
$events = [];
// Turn action results into messages without displaying arbitrary URL text.
$messages = [
    'booked' => 'Your booking is confirmed.',
    'already-booked' => 'You already have a booking for that event.',
    'full' => 'That event no longer has places available.',
    'not-found' => 'The selected event could not be found.',
    'invalid' => 'Select a valid event.',
    'cancelled' => 'Your booking has been cancelled.',
    'not-booked' => 'You do not have a booking for that event.',
];
$status = $_GET['status'] ?? '';
$message = is_string($status) ? ($messages[$status] ?? '') : '';

// Load events with places remaining, including whether this user has booked each one.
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
        'SELECT e.id, e.name, e.description, e.starts_at, e.capacity,
                e.capacity - (SELECT COUNT(*) FROM bookings taken WHERE taken.event_id = e.id) AS places_left,
                EXISTS (
                    SELECT 1 FROM bookings mine
                    WHERE mine.event_id = e.id AND mine.user_id = :user_id
                ) AS is_booked
         FROM events e
         WHERE e.capacity > (
             SELECT COUNT(*) FROM bookings taken WHERE taken.event_id = e.id
         )
         ORDER BY e.starts_at, e.id'
    );
    $statement->execute(['user_id' => $userId]);
    $events = $statement->fetchAll();
} catch (Throwable $exception) {
    // Keep database details in the server log and show visitors a simple message.
    error_log($exception->getMessage());
    http_response_code(503);
    $error = 'Events are temporarily unavailable. Please try again later.';
}

// Show the event list and the actions available for each event.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available events - Event Booking</title>
</head>
<body>
    <h1>Available events</h1>
    <nav>
        <a href="bookings.php">My bookings</a>
        <form method="post" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <button type="submit">Sign out</button>
        </form>
    </nav>

    <?php if ($message !== ''): ?>
        <p role="status"><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php elseif ($events === []): ?>
        <p>There are no events with places available.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($events as $event): ?>
                <li>
                    <h2><?= htmlspecialchars((string) $event['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars((string) $event['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p>Date and time: <?= htmlspecialchars((string) $event['starts_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p>Places remaining: <?= htmlspecialchars((string) $event['places_left'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <?php if ((bool) $event['is_booked']): ?>
                        <p>You are booked for this event.</p>
                    <?php else: ?>
                        <form method="post" action="book.php">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <input type="hidden" name="event_id" value="<?= htmlspecialchars((string) $event['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <button type="submit">Book this event</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</body>
</html>