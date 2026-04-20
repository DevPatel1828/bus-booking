<?php
include '../includes/db.php'; // handles session_start and persistence

$redirect = 'login.php';

// Targeted Unset: Only clear variables for the specific portal context
if (isset($_GET['scope']) && $_GET['scope'] === 'student') {
    unset($_SESSION['student_user_id']);
    unset($_SESSION['student_name']);
    unset($_SESSION['student_role']);
    unset($_SESSION['student_id_no']);
} else if (isset($_GET['scope']) && $_GET['scope'] === 'faculty') {
    unset($_SESSION['faculty_user_id']);
    unset($_SESSION['faculty_name']);
    unset($_SESSION['faculty_role']);
    unset($_SESSION['faculty_id_no']);
} else if (isset($_GET['scope']) && $_GET['scope'] === 'admin') {
    unset($_SESSION['admin_user_id']);
    unset($_SESSION['admin_name']);
    unset($_SESSION['admin_role']);
    $redirect = 'admin_login.php';
} else if (isset($_GET['scope']) && $_GET['scope'] === 'driver') {
    unset($_SESSION['driver_user_id']);
    unset($_SESSION['driver_name']);
    unset($_SESSION['driver_role']);
    $redirect = 'driver_login.php';
} else {
    // Comprehensive Logout: Clear all potential session keys to prevent auto-login
    unset($_SESSION['student_user_id']);
    unset($_SESSION['student_name']);
    unset($_SESSION['student_role']);
    unset($_SESSION['student_id_no']);
    
    unset($_SESSION['faculty_user_id']);
    unset($_SESSION['faculty_name']);
    unset($_SESSION['faculty_role']);
    unset($_SESSION['faculty_id_no']);
    
    unset($_SESSION['user_id']);
    unset($_SESSION['name']);
    unset($_SESSION['role']);
}

// Global cleanup: If no role-specific IDs exist, fully destroy
if (empty($_SESSION['student_user_id']) && empty($_SESSION['faculty_user_id']) && empty($_SESSION['admin_user_id']) && empty($_SESSION['driver_user_id'])) {
    session_destroy();
}

header("Location: $redirect");
exit;
?>
