<?php
// Start the protected session and make sure this request belongs to a signed-in user.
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

// Booking changes must come from the form, with a token tied to this session.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

if (!isset($_POST['csrf_token'], $_SESSION['csrf_token'])
    || !is_string($_POST['csrf_token'])
    || !is_string($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    http_response_code(403);
    exit('Request verification failed.');
}

// Treat the event ID as untrusted until it has been checked as a positive integer.
$eventId = filter_var($_POST['event_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($eventId === false) {
    header('Location: events.php?status=invalid');
    exit;
}

$connection = null;

// Lock the event while checking capacity so two requests cannot take the last place.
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

    $connection->beginTransaction();

    $eventStatement = $connection->prepare('SELECT capacity FROM events WHERE id = :event_id FOR UPDATE');
    $eventStatement->execute(['event_id' => $eventId]);
    $event = $eventStatement->fetch();

    if ($event === false) {
        $connection->rollBack();
        header('Location: events.php?status=not-found');
        exit;
    }

    $countStatement = $connection->prepare('SELECT COUNT(*) FROM bookings WHERE event_id = :event_id');
    $countStatement->execute(['event_id' => $eventId]);

    if ((int) $countStatement->fetchColumn() >= (int) $event['capacity']) {
        $connection->rollBack();
        header('Location: events.php?status=full');
        exit;
    }

    $bookingStatement = $connection->prepare(
        'INSERT INTO bookings (user_id, event_id) VALUES (:user_id, :event_id)'
    );
    $bookingStatement->execute(['user_id' => $userId, 'event_id' => $eventId]);
    $connection->commit();

    header('Location: events.php?status=booked');
    exit;
} catch (Throwable $exception) {
    // If anything went wrong partway through, undo the incomplete booking.
    if ($connection instanceof PDO && $connection->inTransaction()) {
        $connection->rollBack();
    }

    if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
        header('Location: events.php?status=already-booked');
        exit;
    }

    error_log($exception->getMessage());
    http_response_code(503);
    exit('The booking could not be processed. Please try again later.');
}