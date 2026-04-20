<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_role'] != 'admin') {
    exit('Unauthorized access');
}

// Ensure proper headers for Excel/CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Driver_Work_Analytics.csv');

$output = fopen('php://output', 'w');

// Title Row for CSV
fputcsv($output, ['Driver Name', 'Vehicle Number', 'Total Rides Executed', 'Total Work Time (Minutes)', 'Formatted Duration']);

if ($pdo) {
    $stmt = $pdo->query("
        SELECT 
            u.name as driver_name,
            v.vehicle_number,
            COUNT(b.id) as total_rides,
            SUM(TIMESTAMPDIFF(MINUTE, b.booking_time, b.completion_time)) as total_minutes
        FROM bookings b
        JOIN vehicles v ON b.vehicle_id = v.id
        JOIN users u ON v.driver_id = u.id
        WHERE b.status = 'completed' AND b.completion_time IS NOT NULL
        GROUP BY u.id, v.id
        ORDER BY total_rides DESC
    ");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $mins = (int)$row['total_minutes'];
        $hours = floor($mins / 60);
        $rem_mins = $mins % 60;
        $formatted_duration = "{$hours}h {$rem_mins}m";
        
        fputcsv($output, [
            $row['driver_name'],
            $row['vehicle_number'],
            $row['total_rides'],
            $row['total_minutes'],
            $formatted_duration
        ]);
    }
}
fclose($output);
exit;
?>
