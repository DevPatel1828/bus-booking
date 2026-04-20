<?php
header('Content-Type: application/json');
include '../includes/db.php';
include '../includes/auth_helper.php';

// Auth Check & Identity Mapping
$auth = getActiveUID($pdo);
$sender_id = $auth['uid'];
$role = $auth['role'];

if (!$sender_id) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get Input
$input = json_decode(file_get_contents('php://input'), true);
$booking_id = intval($input['booking_id'] ?? 0);
$message = trim($input['message'] ?? '');

if (!$booking_id || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

// Security: Verify user is part of this booking and find receiver
$stmt = $pdo->prepare("SELECT user_id, driver_id FROM bookings WHERE id = ?");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
    exit;
}

$receiver_id = null;
if ($sender_id == $booking['user_id']) {
    $receiver_id = $booking['driver_id'];
} elseif ($sender_id == $booking['driver_id']) {
    $receiver_id = $booking['user_id'];
}

if (!$receiver_id) {
    echo json_encode(['success' => false, 'message' => 'Not authorized for this chat']);
    exit;
}

// Insert Message
try {
    $stmt = $pdo->prepare("INSERT INTO messages (booking_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$booking_id, $sender_id, $receiver_id, $message]);
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
