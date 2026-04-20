<?php
require 'includes/db.php';
$pdo->query("UPDATE bookings SET status='cancelled' WHERE status='assigned'");
$pdo->query("UPDATE vehicles SET status='available' WHERE status='booked'");
echo "All stuck bookings cancelled and vehicles freed.";
?>
