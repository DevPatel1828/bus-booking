<?php
session_start();
include '../includes/db.php';

include '../includes/auth_helper.php';

$auth = getActiveUID($pdo);
$uid = $auth['uid'];

if (!$uid) {
    exit(json_encode(['success' => false, 'error' => 'auth']));
}

header('Content-Type: application/json');
$raw_data = file_get_contents('php://input');
$data = json_decode($raw_data, true);

// Debug logging
$log = "[" . date('Y-m-d H:i:s') . "] User: " . ($_SESSION['user_id'] ?? 'NONE') . " Payload: " . $raw_data . "\n";
file_put_contents('sos_debug.log', $log, FILE_APPEND);

include '../includes/auth_helper.php';

$auth = getActiveUID($pdo);
$uid = $auth['uid'];

if (!$uid) { exit(json_encode(['success' => false, 'message' => 'Auth required'])); }

$lat = (isset($data['lat']) && $data['lat'] !== '') ? $data['lat'] : null;
$lng = (isset($data['lng']) && $data['lng'] !== '') ? $data['lng'] : null;

try {
    // Find active booking for the user to attach to the SOS
    $stmt = $pdo->prepare("SELECT id FROM bookings WHERE user_id = ? AND status IN ('pending', 'assigned', 'on_way') ORDER BY id DESC LIMIT 1");
    $stmt->execute([$uid]);
    $booking = $stmt->fetch();
    $booking_id = $booking ? $booking['id'] : null;

    // Insert alert
    $ins = $pdo->prepare("INSERT INTO sos_alerts (user_id, booking_id, latitude, longitude) VALUES (?, ?, ?, ?)");
    $success = $ins->execute([$_SESSION['user_id'], $booking_id, $lat, $lng]);

    if (!$success) {
        file_put_contents('sos_debug.log', "SQL Error: " . print_r($ins->errorInfo(), true), FILE_APPEND);
    }

    echo json_encode(['success' => $success]);
} catch (Exception $e) {
    file_put_contents('sos_debug.log', "Exception: " . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
