<?php
// Start the same protected session used by the other pages.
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

// Guests need to sign in before they can use the booking pages.
if (!isset($_SESSION['user_id']) || !is_int($_SESSION['user_id']) || $_SESSION['user_id'] < 1) {
    header('Location: login.php');
    exit;
}

// Once signed in, the events page is the natural starting point.
header('Location: events.php');
exit;