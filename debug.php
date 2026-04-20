<?php
include 'includes/db.php';
$res = [];
$res['users'] = $pdo->query("SELECT id, email, role FROM users")->fetchAll(PDO::FETCH_ASSOC);
$res['vehicles'] = $pdo->query("SELECT id, driver_id, type FROM vehicles")->fetchAll(PDO::FETCH_ASSOC);
$res['bookings'] = $pdo->query("SELECT id, user_id, vehicle_id, status FROM bookings")->fetchAll(PDO::FETCH_ASSOC);
file_put_contents('debug.json', json_encode($res, JSON_PRETTY_PRINT));
echo "OK";
?>
