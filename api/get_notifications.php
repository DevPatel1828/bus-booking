<?php
include '../includes/db.php';

include '../includes/auth_helper.php';

// Intelligent Identity Selection for Parallel Sessions
$auth = getActiveUID($pdo);
$uid = $auth['uid'];

if (!$uid) { exit(json_encode(['error'=> 'auth'])); }

// Fetch latest 10 notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$uid]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count unread
$stmt_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt_count->execute([$uid]);
$unread_count = $stmt_count->fetchColumn();

echo json_encode([
    'notifications' => $notifications,
    'unread_count' => $unread_count
]);
?>
