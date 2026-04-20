<?php
session_start();
unset($_SESSION['driver_user_id']);
unset($_SESSION['driver_name']);
unset($_SESSION['driver_role']);
header('Location: driver_login.php');
exit;
?>
