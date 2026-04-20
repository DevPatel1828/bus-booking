<?php
include '../includes/db.php';
include '../includes/auth_helper.php';
include '../includes/notification_helper.php';

$auth = getActiveUID($pdo);
$uid = $auth['uid'];

if (!$uid) { exit(json_encode(['error'=> 'auth'])); }

$data = json_decode(file_get_contents('php://input'), true);
$pickup = $data['pickup'];
$drop = $data['drop'];
$passengers = $data['passengers'];
$type_map = ['b5'=>'buggy_5s', 'b7'=>'buggy_7s', 'c1'=>'car_dzire', 'c2'=>'car_xylo', 'r3'=>'rickshaw_3s', 'e2'=>'e_scooter_2s'];
$mapped = $type_map[$data['type']] ?? 'buggy_5s';

$did = null;

// Find best available vehicle of the requested type
$stmt = $pdo->prepare("SELECT id, driver_id FROM vehicles WHERE type = ? AND capacity >= ? AND status = 'available' AND driver_id IS NOT NULL ORDER BY capacity ASC LIMIT 1");
$stmt->execute([$mapped, $passengers]);
$vehicle = $stmt->fetch();

if ($vehicle) {
    $vid = $vehicle['id'];
    $did = $vehicle['driver_id'];
    $status = 'assigned';
    // Mark vehicle as booked so it's not double-assigned
    $pdo->prepare("UPDATE vehicles SET status = 'booked' WHERE id = ?")->execute([$vid]);
    
    // NOTIFY USER
    addNotification($pdo, $uid, "Buggy Assigned!", "A vehicle ($vid) has been auto-assigned to your ride.", 'ride');
} else {
    // No specific vehicle available right now, put in queue
    $vid = null;
    $status = 'pending';
    addNotification($pdo, $uid, "Searching for Driver...", "Your request is in the queue. We'll notify you when a driver is assigned.", 'ride');
}

// Insert booking
$stmt = $pdo->prepare("INSERT INTO bookings (user_id, vehicle_id, driver_id, pickup_loc, drop_loc, passengers, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$uid, $vid, $did, $pickup, $drop, $passengers, $status]);

echo json_encode(['success' => true, 'booking_id' => $pdo->lastInsertId(), 'vehicle_id' => $vid]);
?>
