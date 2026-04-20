<?php
session_start();
header('Content-Type: application/json');
include '../includes/db.php';

include '../includes/auth_helper.php';

$auth = getActiveUID($pdo);
$uid = $auth['uid'];

if (!$uid) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Coordinate Mapper for Campus Locations
$locations = [
    'Main Gate' => ['lat' => 18.5204, 'lng' => 73.8567],
    'Library' => ['lat' => 18.5220, 'lng' => 73.8585],
    'Hostel Block A' => ['lat' => 18.5240, 'lng' => 73.8550],
    'Academic Block' => ['lat' => 18.5230, 'lng' => 73.8570],
    'Sports Complex' => ['lat' => 18.5190, 'lng' => 73.8590],
    'Hostel Block C' => ['lat' => 18.5255, 'lng' => 73.8545]
];

// Fetch active booking
$stmt = $pdo->prepare("
    SELECT b.id, b.status, b.pickup_loc, b.drop_loc, v.last_lat, v.last_lng, 
           v.vehicle_number, v.type as v_type, u.name as driver_name, u.phone as driver_phone
    FROM bookings b
    LEFT JOIN vehicles v ON b.vehicle_id = v.id
    LEFT JOIN users u ON v.driver_id = u.id
    WHERE b.user_id = ? AND b.status IN ('assigned', 'on_way')
    ORDER BY b.id DESC LIMIT 1
");
$stmt->execute([$uid]);
$ride = $stmt->fetch();

if (!$ride) {
    // Check if it was recently completed
    $stmt = $pdo->prepare("SELECT status FROM bookings WHERE user_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$uid]);
    $last = $stmt->fetch();
    echo json_encode(['status' => $last['status'] ?? 'no_active_ride']);
    exit;
}

// Prepare response
$response = [
    'booking_id' => $ride['id'],
    'status' => $ride['status'],
    'driver' => [
        'name' => $ride['driver_name'],
        'phone' => $ride['driver_phone'],
        'lat' => floatval($ride['last_lat'] ?? 18.5204),
        'lng' => floatval($ride['last_lng'] ?? 73.8567)
    ],
    'vehicle' => [
        'number' => $ride['vehicle_number'],
        'type' => $ride['v_type']
    ],
    'pickup' => $locations[$ride['pickup_loc']] ?? ['lat' => 18.5204, 'lng' => 73.8567],
    'drop' => $locations[$ride['drop_loc']] ?? ['lat' => 18.5220, 'lng' => 73.8585]
];

echo json_encode($response);
?>
