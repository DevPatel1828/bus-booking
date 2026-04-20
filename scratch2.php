<?php
header('Content-Type: text/plain');
require 'includes/db.php';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [];
// Simulate JSON body
$json = '{"pickup":"Test","drop":"Test","passengers":"1","type":"c1","role":"student"}';
file_put_contents('fake_input.json', $json);
// but we cant mock php://input easily without overriding the stream wrapper or file_get_contents.

// Let's just create a test insert and see if it fails.
try {
    $stmt = $pdo->prepare("INSERT INTO bookings (user_id, vehicle_id, driver_id, pickup_loc, drop_loc, passengers, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([7, null, null, 'TestA', 'TestB', 1, 'pending']);
    echo "Insert ID: " . $pdo->lastInsertId();
} catch (PDOException $e) {
    echo "PDO Error: " . $e->getMessage();
}
?>
