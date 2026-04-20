<?php
function addNotification($pdo, $user_id, $title, $message, $type = 'ride') {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $title, $message, $type]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}
?>
