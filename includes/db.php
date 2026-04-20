<?php
// Secure & Persistent Session Configuration (30 Days)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', 2592000);
    session_set_cookie_params([
        'lifetime' => 2592000,
        'path' => '/',
        'secure' => false, // Set to true if using HTTPS
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Legacy connection file - now redirects to centralized connection.php
include_once __DIR__ . '/connection.php';
?>

