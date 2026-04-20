<?php
session_start();

// Smart Redirect based on role-specific session keys (Supports Parallel Sessions)
if (isset($_SESSION['admin_user_id'])) { header('Location: admin/admin_dashboard.php'); exit; }
if (isset($_SESSION['driver_user_id'])) { header('Location: driver/driver_dashboard.php'); exit; }
if (isset($_SESSION['faculty_user_id'])) { header('Location: faculty/home.php'); exit; }
if (isset($_SESSION['student_user_id'])) { header('Location: student/home.php'); exit; }

// Bypass splash screen completely and prioritize the login portal
header('Location: auth/login.php');
exit;
?>
