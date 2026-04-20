<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
include '../includes/db.php';
include '../includes/auth_helper.php';

if (!isset($_SESSION['driver_user_id']) || $_SESSION['driver_role'] != 'driver') { exit(json_encode([])); }

$uid = $_SESSION['driver_user_id'];

// Find driver's vehicle
$stmt = $pdo->prepare("SELECT id FROM vehicles WHERE driver_id = ?");
$stmt->execute([$uid]);
$vehicle = $stmt->fetch();
if (!$vehicle) exit(json_encode([]));

// Check for active assignments
$stmt = $pdo->prepare("SELECT b.*, u.name as user_name, u.phone, v.vehicle_number, v.type as v_type FROM bookings b LEFT JOIN vehicles v ON b.vehicle_id = v.id LEFT JOIN users u ON b.user_id = u.id WHERE b.vehicle_id = ? AND b.status IN ('assigned', 'on_way') ORDER BY b.id DESC");
$stmt->execute([$vehicle['id']]);
$assigned = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all global PENDING rides
$stmt_pending = $pdo->query("
    SELECT b.id, b.pickup_loc, b.drop_loc, b.passengers, b.status, u.name as user_name, u.phone 
    FROM bookings b JOIN users u ON b.user_id = u.id 
    WHERE b.status = 'pending'
    ORDER BY b.id ASC
");
$pending = $stmt_pending->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'assigned' => $assigned,
    'global_queue' => $pending
]);
?>
