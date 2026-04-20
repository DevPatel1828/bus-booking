<?php
/**
 * MIT SmartRide - Secure Identity Helper
 * Resolves the correct User ID for parallel sessions (Student/Faculty/Driver)
 */

function getActiveUID($pdo) {
    // 1. Priority: Explicit Role Parameter (passed from frontend JS)
    $input = json_decode(file_get_contents('php://input'), true);
    $requested_role = $_GET['role'] ?? $_POST['role'] ?? ($input['role'] ?? null);
    
    // 2. Fallback: Role stored in session (whichever was logged in last)
    $current_role = $requested_role ?? $_SESSION['role'] ?? $_SESSION['driver_role'] ?? $_SESSION['admin_role'] ?? 'unknown';
    
    $uid = null;
    
    if ($current_role === 'student' && isset($_SESSION['student_user_id'])) {
        $uid = $_SESSION['student_user_id'];
    } elseif ($current_role === 'faculty' && isset($_SESSION['faculty_user_id'])) {
        $uid = $_SESSION['faculty_user_id'];
    } elseif ($current_role === 'driver' && isset($_SESSION['driver_user_id'])) {
        $uid = $_SESSION['driver_user_id'];
    } elseif ($current_role === 'admin' && isset($_SESSION['admin_user_id'])) {
        $uid = $_SESSION['admin_user_id'];
    } else {
        // Absolute fallback for simple pages
        $uid = $_SESSION['user_id'] ?? null;
    }
    
    return [
        'uid' => $uid,
        'role' => $current_role
    ];
}

function resolveUserRole($userId) {
    // Helper to verify role from DB if needed
}
?>
