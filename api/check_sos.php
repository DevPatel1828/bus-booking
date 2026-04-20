<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_role'] != 'admin') { 
    exit(json_encode([])); 
}

$sos_stmt = $pdo->query("SELECT s.*, u.name as user_name, u.phone FROM sos_alerts s JOIN users u ON s.user_id = u.id WHERE s.status = 'active' ORDER BY s.created_at DESC");
echo json_encode($sos_stmt->fetchAll(PDO::FETCH_ASSOC));
?>
