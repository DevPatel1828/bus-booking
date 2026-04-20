<?php
include '../includes/db.php';
if (!isset($_SESSION['driver_user_id']) || $_SESSION['driver_role'] != 'driver') { exit; }

$data = json_decode(file_get_contents('php://input'), true);
if (isset($data['lat']) && isset($data['lng'])) {
    // Also update a 'last_online' timestamp if you want to track driver activity
    $stmt = $pdo->prepare("UPDATE vehicles SET last_lat = ?, last_lng = ? WHERE driver_id = ?");
    $stmt->execute([$data['lat'], $data['lng'], $_SESSION['driver_user_id']]);
}
header('Content-Type: application/json');
echo json_encode(['status'=>'ok', 'sync_time' => date('H:i:s')]);
?>
