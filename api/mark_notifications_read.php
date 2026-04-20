<?php
include '../includes/db.php';

include '../includes/auth_helper.php';

$auth = getActiveUID($pdo);
$uid = $auth['uid'];

if (!$uid) { exit(json_encode(['success' => false, 'message' => 'Auth required'])); }

$stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$stmt->execute([$uid]);
echo "OK";
?>
