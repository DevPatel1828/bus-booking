<?php
session_start();
include '../includes/db.php';
include '../includes/notification_helper.php';

if (!isset($_SESSION['driver_user_id']) || $_SESSION['driver_role'] != 'driver') { exit; }

$action = $_POST['action'] ?? '';
$booking_id = intval($_POST['booking_id'] ?? 0);

if ($action == 'accept') {
    // Find driver's vehicle first
    $stmt_v = $pdo->prepare("SELECT id, vehicle_number FROM vehicles WHERE driver_id = ?");
    $stmt_v->execute([$_SESSION['driver_user_id']]);
    $vehicle = $stmt_v->fetch();
    
    if ($vehicle) {
        $vid = $vehicle['id'];
        $vnum = $vehicle['vehicle_number'];
        
        // Fetch User ID
        $stmt_u = $pdo->prepare("SELECT user_id FROM bookings WHERE id = ?");
        $stmt_u->execute([$booking_id]);
        $uid = $stmt_u->fetchColumn();

        // Assign booking and update status
        $stmt = $pdo->prepare("UPDATE bookings SET vehicle_id = ?, driver_id = ?, status = 'assigned', pickup_time = NOW() WHERE id = ?");
        $stmt->execute([$vid, $_SESSION['driver_user_id'], $booking_id]);
        
        // Mark vehicle as booked
        $pdo->prepare("UPDATE vehicles SET status = 'booked' WHERE id = ?")->execute([$vid]);
        
        addNotification($pdo, $uid, "Driver Assigned!", "Driver has accepted your trip ($vnum). They are on their way!", 'ride');
        
        echo "OK";
    } else {
        echo "NO_VEHICLE";
    }
} elseif ($action == 'arrive') {
    // New action for "Driver Arrived"
    $stmt_u = $pdo->prepare("SELECT user_id FROM bookings WHERE id = ?");
    $stmt_u->execute([$booking_id]);
    $uid = $stmt_u->fetchColumn();
    
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'on_way' WHERE id = ?");
    $stmt->execute([$booking_id]);
    
    addNotification($pdo, $uid, "Driver Arrived!", "Your buggy has arrived at your location. Please board now!", 'ride');
    echo "OK";

} elseif ($action == 'complete') {
    // Resolve which vehicle was being used
    $stmt_v = $pdo->prepare("SELECT vehicle_id, user_id FROM bookings WHERE id = ?");
    $stmt_v->execute([$booking_id]);
    $booking = $stmt_v->fetch();
    
    // Complete booking
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'completed', completion_time = NOW() WHERE id = ?");
    $stmt->execute([$booking_id]);
    
    // Release vehicle back to available pool
    if ($booking && $booking['vehicle_id']) {
        $pdo->prepare("UPDATE vehicles SET status = 'available' WHERE id = ?")->execute([$booking['vehicle_id']]);
        addNotification($pdo, $booking['user_id'], "Trip Completed", "Hope you enjoyed your SmartRide! Please rate us in the history tab.", 'ride');
    }
    echo "OK";
}
?>
