<?php
header('Content-Type: text/plain');
require 'includes/db.php';

echo "=== USERS (DRIVERS) ===\n";
$stmt = $pdo->query("SELECT id, name, role FROM users WHERE role='driver'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "\n=== VEHICLES ===\n";
$stmt = $pdo->query("SELECT id, type, capacity, status, driver_id FROM vehicles");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "\n=== BOOKINGS ===\n";
$stmt = $pdo->query("SELECT id, user_id, vehicle_id, driver_id, status, booking_time FROM bookings ORDER BY id DESC LIMIT 5");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
