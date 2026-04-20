<?php
session_start();
include '../includes/db.php';
$vehicle_id = $_GET['vehicle_id'] ?? 0;
$status = 'pending';
include '../includes/auth_helper.php';

$auth = getActiveUID($pdo);
$uid = $auth['uid'];

if (!$uid) { exit(json_encode(['error' => 'Auth required'])); }

$stmt = $pdo->prepare("SELECT vehicle_id, status FROM bookings WHERE user_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$uid]);
if ($b = $stmt->fetch()) {
    if (!$vehicle_id) $vehicle_id = $b['vehicle_id'];
    $status = $b['status'];
}

$stmt = $pdo->prepare("SELECT last_lat as lat, last_lng as lng FROM vehicles WHERE id = ?");
$stmt->execute([$vehicle_id]);
$loc = $stmt->fetch();

$resp = ['lat' => 18.5204, 'lng' => 73.8567, 'status' => $status];
if ($loc && $loc['lat']) {
    $resp['lat'] = $loc['lat'];
    $resp['lng'] = $loc['lng'];
}
echo json_encode($resp);
?>
