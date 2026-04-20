<?php
header('Content-Type: text/plain');
require 'includes/db.php';
$stmt = $pdo->query("SELECT * FROM bookings ORDER BY id DESC LIMIT 5");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
