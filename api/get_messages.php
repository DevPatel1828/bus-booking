<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/db.php';
include_once '../includes/auth_helper.php';

// Auth Check & Identity Mapping
$auth = getActiveUID($pdo);
$uid = $auth['uid'];

if (!$uid) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$booking_id = intval($_GET['booking_id'] ?? 0);
$last_id = intval($_GET['last_id'] ?? 0);

if (!$booking_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit;
}

// Security: Verify user is part of this booking
$stmt = $pdo->prepare("SELECT user_id, driver_id FROM bookings WHERE id = ?");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking || ($uid != $booking['user_id'] && $uid != $booking['driver_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized for this chat']);
    exit;
}

// Fetch Messages
try {
    $stmt = $pdo->prepare("
        SELECT m.*, u.name as sender_name 
        FROM messages m 
        JOIN users u ON m.sender_id = u.id 
        WHERE m.booking_id = ? AND m.id > ? 
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$booking_id, $last_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Mark as read if receiver is current user
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE booking_id = ? AND receiver_id = ? AND is_read = 0")
        ->execute([$booking_id, $uid]);
    
    echo json_encode([
        'success' => true, 
        'messages' => $messages,
        'current_uid' => $uid
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
