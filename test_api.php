<?php
$_SESSION = [];
$_SESSION['driver_user_id'] = 5;
$_SESSION['driver_role'] = 'driver';
ob_start();
require 'api/sync_driver.php';
$output = ob_get_clean();
file_put_contents('sync_output.txt', $output);
echo "Done";
?>
