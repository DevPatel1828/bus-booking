<?php
session_start();
$_SESSION['driver_role'] = 'driver';
$_SESSION['driver_user_id'] = 5; // using driver_id 5 who drives vehicle 1 or 4? Wait.
require 'includes/db.php';
// Let's print out what sync_driver would return.

// Find vehicle
$stmt = $pdo->prepare("SELECT id FROM vehicles WHERE driver_id = ?");
$stmt->execute([5]);
$vehicle = $stmt->fetch();
echo "Vehicle for driver 5: "; print_r($vehicle);

$stmt = $pdo->prepare("SELECT b.*, u.name as user_name, u.phone, v.vehicle_number, v.type as v_type FROM bookings b LEFT JOIN vehicles v ON b.vehicle_id = v.id LEFT JOIN users u ON b.user_id = u.id WHERE b.vehicle_id = ? AND b.status IN ('assigned', 'on_way') ORDER BY b.id DESC");
$stmt->execute([$vehicle['id']]);
$assigned = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Assignments: "; print_r($assigned);

$stmt_pending = $pdo->query("
    SELECT b.id, b.pickup_loc, b.drop_loc, b.passengers, b.status, u.name as user_name, u.phone 
    FROM bookings b JOIN users u ON b.user_id = u.id 
    WHERE b.status = 'pending'
    ORDER BY b.id ASC
");
$pending = $stmt_pending->fetchAll(PDO::FETCH_ASSOC);
echo "Queue: "; print_r($pending);
?>
