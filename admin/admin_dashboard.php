<?php
session_start();
$root_prefix = '../';
include $root_prefix . 'includes/db.php';

if (!isset($_SESSION['admin_user_id']) || $_SESSION['admin_role'] !== 'admin') {
    header('Location: ../auth/admin_login.php');
    exit;
}
$is_admin_panel = true;

$message = '';
$view = isset($_GET['view']) ? $_GET['view'] : 'overview';
$page_class = 'full-width-panel admin-page';

// Handle adding new driver
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_driver'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'driver')");
        $stmt->execute([$name, $email, $phone, $password]);
        $message = "Driver added successfully!";
    } catch (PDOException $e) {
        $message = "Error adding driver: " . $e->getMessage();
    }
}

// Handle adding new vehicle
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_vehicle'])) {
    $vehicle_number = $_POST['vehicle_number'];
    $brand = $_POST['brand'] ?? '';
    $model_year = intval($_POST['model_year'] ?? 0);
    $color = $_POST['color'] ?? '';
    $license_plate = $_POST['license_plate'] ?? '';
    $fuel_type = $_POST['fuel_type'] ?? 'electric';
    $type = $_POST['type'];
    $capacity = $_POST['capacity'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO vehicles (vehicle_number, brand, model_year, color, license_plate, fuel_type, type, capacity) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$vehicle_number, $brand, $model_year, $color, $license_plate, $fuel_type, $type, $capacity]);
        $message = "Vehicle added successfully!";
    } catch (PDOException $e) {
        $message = "Error adding vehicle: " . $e->getMessage();
    }
}

// Handle editing vehicle
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_vehicle'])) {
    $id = $_POST['vehicle_id'];
    $vehicle_number = $_POST['vehicle_number'];
    $brand = $_POST['brand'];
    $model_year = intval($_POST['model_year']);
    $color = $_POST['color'];
    $license_plate = $_POST['license_plate'];
    $fuel_type = $_POST['fuel_type'];
    $type = $_POST['type'];
    $capacity = $_POST['capacity'];
    
    try {
        $stmt = $pdo->prepare("UPDATE vehicles SET vehicle_number = ?, brand = ?, model_year = ?, color = ?, license_plate = ?, fuel_type = ?, type = ?, capacity = ? WHERE id = ?");
        $stmt->execute([$vehicle_number, $brand, $model_year, $color, $license_plate, $fuel_type, $type, $capacity, $id]);
        $message = "Vehicle updated successfully!";
    } catch (PDOException $e) {
        $message = "Error updating vehicle: " . $e->getMessage();
    }
}

// Handle deleting vehicle
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_vehicle'])) {
    $id = $_POST['vehicle_id'];
    
    try {
        // Check if there are active bookings for this vehicle
        $check = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE vehicle_id = ? AND status NOT IN ('completed', 'cancelled')");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            $message = "Error: Cannot delete vehicle with active/pending bookings!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Vehicle deleted successfully!";
        }
    } catch (PDOException $e) {
        $message = "Error deleting vehicle: " . $e->getMessage();
    }
}

// Handle vehicle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_vehicle_status'])) {
    $vehicle_id = $_POST['vehicle_id'];
    $status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE vehicles SET status = ? WHERE id = ?");
        $stmt->execute([$status, $vehicle_id]);
        $message = "Vehicle status updated to ".ucfirst($status)."!";
    } catch (PDOException $e) {
        $message = "Error updating status: " . $e->getMessage();
    }
}

// Handle Admin Feedback Reply
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reply_feedback'])) {
    $booking_id = intval($_POST['booking_id']);
    $reply_text = $_POST['reply_text'];
    
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET admin_reply = ? WHERE id = ?");
        $stmt->execute([$reply_text, $booking_id]);
        $message = "Feedback reply sent successfully!";
    } catch (PDOException $e) {
        $message = "Error sending reply: " . $e->getMessage();
    }
}

// Handle Driver Assignment to Vehicle
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_vehicle'])) {
    $driver_id = $_POST['driver_id'];
    $vehicle_id = $_POST['vehicle_id'];
    
    try {
        // Clear this driver from any other vehicle first
        $stmt_clear = $pdo->prepare("UPDATE vehicles SET driver_id = NULL WHERE driver_id = ?");
        $stmt_clear->execute([$driver_id]);
        
        // Assign to new vehicle if a vehicle was selected
        if (!empty($vehicle_id)) {
            $stmt_assign = $pdo->prepare("UPDATE vehicles SET driver_id = ? WHERE id = ?");
            $stmt_assign->execute([$driver_id, $vehicle_id]);
        }
        $message = "Driver assignment updated successfully!";
        
        // Refresh fetching drivers below with new state...
    } catch (PDOException $e) {
        $message = "Error assigning driver: " . $e->getMessage();
    }
}

// Fetch drivers and their vehicles
$drivers = [];
$all_vehicles = [];
if ($pdo) {
    $stmt = $pdo->query("SELECT u.id as user_id, u.name, u.email, u.phone, v.id as vehicle_id, v.vehicle_number, v.type as vehicle_type, v.capacity, v.status as v_status FROM users u LEFT JOIN vehicles v ON u.id = v.driver_id WHERE u.role = 'driver' ORDER BY u.created_at DESC");
    $drivers = $stmt->fetchAll();
    
    $all_vehicles = $pdo->query("SELECT * FROM vehicles")->fetchAll();
}

// Handle adding new student/faculty
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_campus_user'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, is_verified) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->execute([$name, $email, $phone, $password, $role]);
        $user_id = $pdo->lastInsertId();
        
        if ($role == 'student') {
            $sid = $_POST['student_id'];
            $dept = $_POST['department'];
            $course = $_POST['course'] ?? '';
            $batch = $_POST['batch_year'] ?? date('Y');
            $pdo->prepare("INSERT INTO student_details (user_id, roll_no, department, course, batch_year) VALUES (?, ?, ?, ?, ?)")
                ->execute([$user_id, $sid, $dept, $course, $batch]);
        } elseif ($role == 'faculty') {
            $sid = $_POST['staff_id'];
            $dept = $_POST['department'];
            $desig = $_POST['designation'] ?? '';
            $room = $_POST['office_room'] ?? '';
            $pdo->prepare("INSERT INTO faculty_details (user_id, staff_id, department, designation, office_room) VALUES (?, ?, ?, ?, ?)")
                ->execute([$user_id, $sid, $dept, $desig, $room]);
        }
        
        $pdo->commit();
        $message = "User added successfully!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = "Error adding user: " . $e->getMessage();
    }
}

// Handle deleting user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user'])) {
    $uid = $_POST['user_id'];
    try {
        // Cascade delete will handle the detail tables due to FOREIGN KEY ... ON DELETE CASCADE
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role IN ('student', 'faculty')")->execute([$uid]);
        $message = "User account removed.";
    } catch (PDOException $e) {
        $message = "Error removing user.";
    }
}

$campus_users = [];
if ($view == 'users' && $pdo) {
    $campus_users = $pdo->query("
        SELECT u.*, 
               s.roll_no, s.course, s.batch_year, s.department as s_dept,
               f.staff_id, f.designation, f.office_room, f.department as f_dept
        FROM users u
        LEFT JOIN student_details s ON u.id = s.user_id
        LEFT JOIN faculty_details f ON u.id = f.user_id
        WHERE u.role IN ('student', 'faculty')
        ORDER BY u.role, u.name ASC
    ")->fetchAll();
}

$live_bookings = [];
$metrics = ['total_rides' => 0, 'active_drivers' => count($drivers)];
if ($view == 'overview' && $pdo) {
    $stmt = $pdo->query("
        SELECT b.id, b.status, b.pickup_loc, b.drop_loc, b.booking_time, u.name as user_name, v.vehicle_number, d.name as driver_name,
               TIMESTAMPDIFF(MINUTE, b.booking_time, NOW()) as minutes_elapsed
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        LEFT JOIN vehicles v ON b.vehicle_id = v.id
        LEFT JOIN users d ON v.driver_id = d.id
        WHERE b.status IN ('pending', 'assigned', 'on_way')
        ORDER BY b.booking_time DESC
    ");
    $live_bookings = $stmt->fetchAll();
    
$m_stmt = $pdo->query("SELECT (SELECT COUNT(*) FROM bookings) as total, (SELECT SUM(capacity) FROM vehicles WHERE status='available') as utils");
    $raw_m = $m_stmt->fetch();
    $metrics['total_rides'] = $raw_m['total'] ?? 0;
}

// Fetch Active SOS Alerts globally for the admin
$sos_alerts = [];
if ($pdo) {
    if (isset($_POST['resolve_sos'])) {
        $sid = intval($_POST['sos_id']);
        $pdo->prepare("UPDATE sos_alerts SET status='resolved' WHERE id=?")->execute([$sid]);
        $message = "Emergency Protocol Deactivated and Resolved for SOS #$sid.";
    }

    $sos_stmt = $pdo->query("SELECT s.*, u.name as user_name, u.phone FROM sos_alerts s JOIN users u ON s.user_id = u.id WHERE s.status = 'active' ORDER BY s.created_at DESC");
    $sos_alerts = $sos_stmt->fetchAll();
}

$analytics = [];
if ($view == 'analytics' && $pdo) {
    $stmt_analytics = $pdo->query("
        SELECT 
            v.vehicle_number,
            u.name as driver_name,
            COUNT(b.id) as total_rides,
            SUM(TIMESTAMPDIFF(MINUTE, COALESCE(b.pickup_time, b.booking_time), b.completion_time)) as total_minutes
        FROM bookings b
        JOIN vehicles v ON b.vehicle_id = v.id
        LEFT JOIN users u ON v.driver_id = u.id
        WHERE b.status = 'completed' AND b.completion_time IS NOT NULL
        GROUP BY v.id
        ORDER BY total_minutes DESC
    ");
    $analytics = $stmt_analytics->fetchAll();
}

$ride_history = [];
if ($view == 'ride_history' && $pdo) {
    $stmt = $pdo->query("
        SELECT b.id, b.status, b.pickup_loc, b.drop_loc, b.booking_time, b.completion_time, 
               u.name as user_name, v.vehicle_number, d.name as driver_name,
               TIMESTAMPDIFF(MINUTE, b.booking_time, b.completion_time) as duration
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        LEFT JOIN vehicles v ON b.vehicle_id = v.id
        LEFT JOIN users d ON b.driver_id = d.id
        WHERE b.status = 'completed'
        ORDER BY b.completion_time DESC
    ");
    $ride_history = $stmt->fetchAll();
}

$feedbacks = [];
if ($view == 'feedback' && $pdo) {
    $stmt = $pdo->query("
        SELECT b.id as booking_id, b.feedback, b.admin_reply, b.booking_time, u.name as user_name
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE b.feedback IS NOT NULL AND b.feedback != ''
        ORDER BY b.booking_time DESC
    ");
    $feedbacks = $stmt->fetchAll();
}

$historical_sos = [];
if ($view == 'sos_history' && $pdo) {
    $stmt = $pdo->query("SELECT s.*, u.name as user_name, u.phone FROM sos_alerts s JOIN users u ON s.user_id = u.id ORDER BY s.created_at DESC");
    $historical_sos = $stmt->fetchAll();
}

$monthly_report = [];
$report_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
if ($view == 'reports' && $pdo) {
    $stmt_reports = $pdo->prepare("
        SELECT 
            v.vehicle_number,
            v.type as vehicle_type,
            u.name as driver_name,
            COUNT(b.id) as total_rides,
            SUM(TIMESTAMPDIFF(MINUTE, b.booking_time, b.completion_time)) as total_minutes,
            AVG(TIMESTAMPDIFF(MINUTE, b.booking_time, b.completion_time)) as avg_duration,
            COUNT(DISTINCT DATE(b.completion_time)) as active_days
        FROM vehicles v
        LEFT JOIN bookings b ON v.id = b.vehicle_id 
             AND b.status = 'completed' 
             AND DATE_FORMAT(b.completion_time, '%Y-%m') = ?
        LEFT JOIN users u ON v.driver_id = u.id
        GROUP BY v.id
        ORDER BY total_rides DESC
    ");
    $stmt_reports->execute([$report_month]);
    $monthly_report = $stmt_reports->fetchAll();

    // Summary KPIs
    $kpi_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_rides,
            COUNT(DISTINCT vehicle_id) as vehicles_active
        FROM bookings 
        WHERE status = 'completed' AND DATE_FORMAT(completion_time, '%Y-%m') = ?
    ");
    $kpi_stmt->execute([$report_month]);
    $report_kpis = $kpi_stmt->fetch();
}

include $root_prefix . 'includes/header.php';
?>

<div class="admin-layout-wrapper" style="display: flex; height: 100vh; width: 100vw; overflow: hidden; position: fixed; top: 0; left: 0; z-index: 100;">
    <!-- Responsive Sidebar -->
    <div class="admin-sidebar" style="width: 280px; flex-shrink: 0; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px); border-right: 1px solid rgba(255,255,255,0.1); color: white; display: flex; flex-direction: column; padding: 2rem 1.5rem;">
        <div style="display: flex; gap: 12px; align-items: center; padding-bottom: 2rem; border-bottom: 1px solid rgba(255,255,255,0.1);">
            <div style="background: rgba(99, 102, 241, 0.2); padding: 10px; border-radius: 12px;"><i data-lucide="shield-check" style="width: 24px; height: 24px; color: #818cf8;"></i></div>
            <div>
                <h2 style="font-size: 1.25rem; font-weight: 800; letter-spacing: -0.025em; margin: 0;">Admin Hub</h2>
                <div style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;">Control Panel</div>
            </div>
        </div>
        
        <nav style="display: flex; flex-direction: column; gap: 8px; margin-top: 2rem; flex: 1;">
            <a href="admin_dashboard.php?view=overview" style="padding: 12px 16px; <?php echo $view == 'overview' ? 'background: rgba(99, 102, 241, 0.4); color: #c7d2fe;' : 'color: #cbd5e1;'; ?> border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.2s;"><i data-lucide="layout-dashboard" style="width: 18px; height: 18px;"></i> Analytics Overview</a>
            <a href="admin_dashboard.php?view=drivers" style="padding: 12px 16px; <?php echo $view == 'drivers' ? 'background: rgba(99, 102, 241, 0.4); color: #c7d2fe;' : 'color: #cbd5e1;'; ?> border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.2s;"><i data-lucide="users" style="width: 18px; height: 18px;"></i> Manage Drivers</a>
            <a href="admin_dashboard.php?view=users" style="padding: 12px 16px; <?php echo $view == 'users' ? 'background: rgba(99, 102, 241, 0.4); color: #c7d2fe;' : 'color: #cbd5e1;'; ?> border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.2s;"><i data-lucide="graduation-cap" style="width: 18px; height: 18px;"></i> Manage Students/Faculty</a>
            <a href="admin_dashboard.php?view=vehicles" style="padding: 12px 16px; <?php echo $view == 'vehicles' ? 'background: rgba(99, 102, 241, 0.4); color: #c7d2fe;' : 'color: #cbd5e1;'; ?> border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.2s;"><i data-lucide="truck" style="width: 18px; height: 18px;"></i> Manage Vehicles</a>
            <a href="admin_dashboard.php?view=analytics" style="padding: 12px 16px; <?php echo $view == 'analytics' ? 'background: rgba(99, 102, 241, 0.4); color: #c7d2fe;' : 'color: #cbd5e1;'; ?> border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.2s;"><i data-lucide="pie-chart" style="width: 18px; height: 18px;"></i> Working Time Analytics</a>
            <a href="admin_dashboard.php?view=reports" style="padding: 12px 16px; <?php echo $view == 'reports' ? 'background: rgba(99, 102, 241, 0.4); color: #c7d2fe;' : 'color: #cbd5e1;'; ?> border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.2s;"><i data-lucide="file-spreadsheet" style="width: 18px; height: 18px;"></i> Monthly Reports</a>
            <a href="admin_dashboard.php?view=ride_history" style="padding: 12px 16px; <?php echo $view == 'ride_history' ? 'background: rgba(99, 102, 241, 0.4); color: #c7d2fe;' : 'color: #cbd5e1;'; ?> border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.2s;"><i data-lucide="history" style="width: 18px; height: 18px;"></i> Ride History Logs</a>
            <a href="admin_dashboard.php?view=sos_history" style="padding: 12px 16px; <?php echo $view == 'sos_history' ? 'background: rgba(239, 68, 68, 0.4); color: #fca5a5;' : 'color: #cbd5e1;'; ?> border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.2s;"><i data-lucide="shield-alert" style="width: 18px; height: 18px;"></i> Emergency SOS Logs</a>
            <a href="admin_dashboard.php?view=feedback" style="padding: 12px 16px; <?php echo $view == 'feedback' ? 'background: rgba(99, 102, 241, 0.4); color: #c7d2fe;' : 'color: #cbd5e1;'; ?> border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.2s;"><i data-lucide="message-square" style="width: 18px; height: 18px;"></i> Customer Feedback</a>
            
            <div style="margin-top: auto;"></div>
            <a href="../auth/admin_logout.php" style="padding: 12px 16px; background: rgba(239, 68, 68, 0.2); color: #fca5a5; border-radius: 12px; text-decoration: none; display: flex; align-items: center; gap: 12px; font-size: 0.875rem; font-weight: 600; transition: all 0.2s;"><i data-lucide="log-out" style="width: 18px; height: 18px;"></i> Logout securely</a>
        </nav>
    </div>

    <!-- Main Content Area -->
    <main class="admin-main-content" style="flex: 1; padding: 3rem 4rem; overflow-y: auto; background: rgba(248, 250, 252, 0.35); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px);">
        <?php if (!empty($sos_alerts)): ?>
            <div style="background: rgba(239, 68, 68, 0.1); border: 2px solid #ef4444; border-radius: 1.25rem; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 10px 25px rgba(239, 68, 68, 0.2); animation: sosPulseCard 2s infinite;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 1rem;">
                    <div style="background: #ef4444; color: white; padding: 8px; border-radius: 50%;"><i data-lucide="shield-alert"></i></div>
                    <h3 style="color: #991b1b; font-weight: 800; font-size: 1.25rem; margin: 0;">ACTIVE EMERGENCY BEACONS DETECTED</h3>
                </div>
                <?php foreach($sos_alerts as $sos): ?>
                    <div style="background: white; border-radius: 12px; padding: 1rem; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong style="color: #b91c1c; font-size: 1.1rem;"><?php echo htmlspecialchars($sos['user_name']); ?></strong> (<?php echo htmlspecialchars($sos['phone']); ?>)
                            <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 4px;">Time: <?php echo date('h:i:s A', strtotime($sos['created_at'])); ?> | Coordinates: <?php echo $sos['latitude'] ? $sos['latitude'].', '.$sos['longitude'] : 'GPS OFFLINE - Refer to active booking.'; ?></div>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="sos_id" value="<?php echo $sos['id']; ?>">
                            <button name="resolve_sos" type="submit" class="btn btn-outline" style="border-color: #ef4444; color: #ef4444; font-weight: 800; padding: 8px 16px; border-radius: 20px;">MARK RESOLVED</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            <style>@keyframes sosPulseCard { 0% { box-shadow: 0 0 0 0 rgba(239,68,68,0.4); } 70% { box-shadow: 0 0 0 20px rgba(239,68,68,0); } 100% { box-shadow: 0 0 0 0 rgba(239,68,68,0); } }</style>
        <?php endif; ?>

        <?php if ($message): ?>
            <div style="padding: 1rem; background: #ecfdf5; color: #059669; border-radius: 12px; margin-bottom: 1.5rem;">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($view == 'overview'): ?>
            <h2 style="font-size: 1.75rem; margin-bottom: 2rem;">Fleet Overview</h2>

            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2.5rem;">
                <div class="glass" style="padding: 1.5rem; border-radius: 1.25rem;">
                    <span style="font-size: 0.875rem; color: var(--text-secondary);">Total Rides System-Wide</span>
                    <div style="font-size: 1.5rem; font-weight: 800; margin-top: 4px;"><?php echo number_format($metrics['total_rides']); ?></div>
                </div>
                <div class="glass" style="padding: 1.5rem; border-radius: 1.25rem;">
                    <span style="font-size: 0.875rem; color: var(--text-secondary);">Active Drivers</span>
                    <div style="font-size: 1.5rem; font-weight: 800; margin-top: 4px;"><?php echo $metrics['active_drivers']; ?></div>
                </div>
                <div class="glass" style="padding: 1.5rem; border-radius: 1.25rem;">
                    <span style="font-size: 0.875rem; color: var(--text-secondary);">Live Vehicles En Route</span>
                    <div style="font-size: 1.5rem; font-weight: 800; margin-top: 4px;"><?php echo count($live_bookings); ?></div>
                </div>
                <div class="glass" style="padding: 1.5rem; border-radius: 1.25rem;">
                    <span style="font-size: 0.875rem; color: var(--text-secondary);">Average Fleet Time</span>
                    <div style="font-size: 1.5rem; font-weight: 800; margin-top: 4px;">~14m</div>
                </div>
            </div>

            <div class="glass" style="border-radius: 1.25rem; overflow: hidden;">
                <div style="padding: 1.5rem; border-bottom: 1px solid #f1f5f9; font-weight: 800;">Live Bookings</div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">USER</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">ROUTE</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($live_bookings) > 0): foreach($live_bookings as $lb): ?>
                        <tr style="border-bottom: 1px solid rgba(0,0,0,0.05);">
                            <td style="padding: 1rem; font-size: 0.875rem;">
                                <div style="font-weight: 700; color: var(--primary-color);"><?php echo htmlspecialchars($lb['driver_name'] ?? 'Unassigned Engine'); ?></div>
                                <div style="font-size: 0.7rem; color: var(--text-secondary);"><?php echo htmlspecialchars($lb['vehicle_number'] ?? 'Auto-Routing'); ?></div>
                            </td>
                            <td style="padding: 1rem; font-size: 0.875rem; color: #475569;">
                                <b>Route:</b> <?php echo htmlspecialchars($lb['pickup_loc']); ?> → <?php echo htmlspecialchars($lb['drop_loc']); ?>
                                <div style="font-size: 0.75rem; margin-top: 2px;">Pass: <?php echo htmlspecialchars($lb['user_name']); ?></div>
                            </td>
                            <td style="padding: 1rem;">
                                <span style="display: inline-block; padding: 6px 10px; background: #eff6ff; color: #2563eb; border-radius: 8px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase;">
                                    <?php echo htmlspecialchars($lb['status']); ?> <span style="color: #60a5fa; margin-left: 4px;">(<?php echo $lb['minutes_elapsed']; ?>m elapsed)</span>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="3" style="padding: 2rem; text-align: center; color: var(--text-secondary);">No vehicles are actively tracking rides currently.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($view == 'drivers'): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="font-size: 1.75rem;">Manage Drivers & Assignment</h2>
                <button onclick="document.getElementById('add-driver-modal').style.display='flex'" class="btn btn-primary" style="width: auto;">+ Add Driver</button>
            </div>

            <div class="glass" style="border-radius: 1.25rem; overflow: hidden;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">DRIVER DETAILS</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">ASSIGNED VEHICLE</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($drivers as $row): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 1rem; font-size: 0.875rem;">
                                <div style="font-weight: 600;"><?php echo htmlspecialchars($row['name']); ?></div>
                                <div style="color: var(--text-secondary);"><?php echo htmlspecialchars($row['phone']); ?></div>
                            </td>
                            <td style="padding: 1rem; font-size: 0.875rem;">
                                <form method="POST" style="display:flex; align-items:center; gap: 8px;">
                                    <input type="hidden" name="assign_vehicle" value="1">
                                    <input type="hidden" name="driver_id" value="<?php echo $row['user_id']; ?>">
                                    <select name="vehicle_id" class="input-field" style="padding: 6px; font-size: 0.75rem; width: auto; min-width: 150px;">
                                        <option value="">-- No Vehicle Assigned --</option>
                                        <?php foreach($all_vehicles as $v): ?>
                                            <option value="<?php echo $v['id']; ?>" <?php echo ($row['vehicle_id'] == $v['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($v['vehicle_number'] . ' (' . $v['capacity'] . ' seats)'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-outline" style="padding: 4px 8px; font-size: 0.7rem; width: auto;">Save</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Modal for Adding Driver -->
            <div id="add-driver-modal" style="display:none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                <div class="glass" style="padding: 2rem; border-radius: 1.5rem; width: 400px; background: white;">
                    <h3 style="margin-bottom: 1.5rem; font-weight: 800;">Add New Driver</h3>
                    <form method="POST">
                        <input type="hidden" name="add_driver" value="1">
                        <div class="input-group">
                            <label class="input-label">Full Name</label>
                            <input type="text" name="name" class="input-field" required>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Email</label>
                            <input type="email" name="email" class="input-field" required>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Phone</label>
                            <input type="text" name="phone" class="input-field" required>
                        </div>
                        <div class="input-group">
                            <label class="input-label">Temporary Password</label>
                            <input type="password" name="password" class="input-field" required>
                        </div>

                        <div style="display: flex; gap: 10px; margin-top: 2rem; justify-content: flex-end;">
                            <button type="button" onclick="document.getElementById('add-driver-modal').style.display='none'" class="btn btn-outline" style="width: auto;">Cancel</button>
                            <button type="submit" class="btn btn-primary" style="width: auto;">Save Driver</button>
                        </div>
                    </form>
                </div>
            </div>

        <?php elseif ($view == 'users'): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="font-size: 1.75rem;">Manage Campus Personnel</h2>
                <button onclick="document.getElementById('add-user-modal').style.display='flex'" class="btn btn-primary" style="width: auto;">+ Authorized User</button>
            </div>

            <div class="glass" style="border-radius: 1.25rem; overflow: hidden;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">PERSONNEL</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">CAMPUS ID / DEPT</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">ROLE</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($campus_users) > 0): foreach($campus_users as $u): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 1rem;">
                                <div style="font-weight: 800; color: #1e293b;"><?php echo htmlspecialchars($u['name']); ?></div>
                                <div style="font-size: 0.75rem; color: #64748b;"><?php echo htmlspecialchars($u['email']); ?> | <?php echo htmlspecialchars($u['phone']); ?></div>
                            </td>
                            <td style="padding: 1rem; font-size: 0.875rem;">
                                <?php if ($u['role'] == 'student'): ?>
                                    <div style="font-weight: 700; color: var(--primary-color);">ID: <?php echo htmlspecialchars($u['roll_no'] ?: 'N/A'); ?></div>
                                    <div style="font-size: 0.75rem; color: #64748b;"><?php echo htmlspecialchars($u['s_dept'] ?: 'No Dept'); ?> | <?php echo htmlspecialchars($u['course'] ?: 'No Course'); ?></div>
                                <?php else: ?>
                                    <div style="font-weight: 700; color: #92400e;">Staff ID: <?php echo htmlspecialchars($u['staff_id'] ?: 'N/A'); ?></div>
                                    <div style="font-size: 0.75rem; color: #64748b;"><?php echo htmlspecialchars($u['f_dept'] ?: 'No Dept'); ?> | <?php echo htmlspecialchars($u['designation'] ?: 'No Desig'); ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 1rem;">
                                <span style="padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; <?php 
                                    echo $u['role'] == 'faculty' ? 'background: #fef3c7; color: #92400e;' : 'background: #e0f2fe; color: #075985;';
                                ?>">
                                    <?php echo htmlspecialchars($u['role']); ?>
                                </span>
                            </td>
                            <td style="padding: 1rem;">
                                <form method="POST" onsubmit="return confirm('Revoke access for this user?')">
                                    <input type="hidden" name="delete_user" value="1">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button type="submit" style="background: none; border: none; color: #ef4444; cursor: pointer;"><i data-lucide="user-minus" style="width: 18px;"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr><td colspan="4" style="padding: 3rem; text-align: center; color: var(--text-secondary);">No authorized Students or Faculty found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Modal for Adding Campus User -->
            <div id="add-user-modal" style="display:none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center;">
                <div class="glass" style="padding: 2.5rem; border-radius: 2rem; width: 600px; background: white; max-height: 90vh; overflow-y: auto;">
                    <h3 style="margin-bottom: 2rem; font-weight: 800; font-size: 1.5rem;">Authorize Campus Personnel</h3>
                    <form method="POST">
                        <input type="hidden" name="add_campus_user" value="1">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                            <div class="input-group">
                                <label class="input-label">Full Name</label>
                                <input type="text" name="name" class="input-field" required>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Role</label>
                                <select name="role" id="user_role_select" class="input-field" onchange="toggleUserFields()">
                                    <option value="student">Student</option>
                                    <option value="faculty">Faculty Member</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Email Address</label>
                                <input type="email" name="email" class="input-field" required>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Phone Number</label>
                                <input type="text" name="phone" class="input-field" required>
                            </div>
                        </div>

                        <!-- Dynamic Student Fields -->
                        <div id="student_extra_fields" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                            <div class="input-group">
                                <label class="input-label">Student ID (Roll No)</label>
                                <input type="text" name="student_id" class="input-field">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Department</label>
                                <input type="text" name="department" class="input-field" placeholder="e.g. Mechanical">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Course</label>
                                <input type="text" name="course" class="input-field" placeholder="e.g. B.Tech">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Batch Year</label>
                                <input type="number" name="batch_year" class="input-field" value="<?php echo date('Y'); ?>">
                            </div>
                        </div>

                        <!-- Dynamic Faculty Fields -->
                        <div id="faculty_extra_fields" style="display: none; grid-template-columns: 1fr 1fr; gap: 1rem; margin-top: 1rem;">
                            <div class="input-group">
                                <label class="input-label">Staff ID</label>
                                <input type="text" name="staff_id" class="input-field">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Department</label>
                                <input type="text" name="department" class="input-field" placeholder="e.g. Computer Science">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Designation</label>
                                <input type="text" name="designation" class="input-field" placeholder="e.g. Professor">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Office Room</label>
                                <input type="text" name="office_room" class="input-field" placeholder="e.g. CS-102">
                            </div>
                        </div>

                        <div class="input-group" style="margin-top: 1rem;">
                            <label class="input-label">Initial Password</label>
                            <input type="password" name="password" class="input-field" required>
                        </div>

                        <div style="display: flex; gap: 12px; margin-top: 2rem; justify-content: flex-end;">
                            <button type="button" onclick="document.getElementById('add-user-modal').style.display='none'" class="btn btn-outline" style="width: auto;">Cancel</button>
                            <button type="submit" class="btn btn-primary" style="width: auto;">Grant Access</button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                function toggleUserFields() {
                    const role = document.getElementById('user_role_select').value;
                    const studentFields = document.getElementById('student_extra_fields');
                    const facultyFields = document.getElementById('faculty_extra_fields');
                    
                    if (role === 'student') {
                        studentFields.style.display = 'grid';
                        facultyFields.style.display = 'none';
                    } else {
                        studentFields.style.display = 'none';
                        facultyFields.style.display = 'grid';
                    }
                }
            </script>

        <?php elseif ($view == 'vehicles'): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="font-size: 1.75rem;">Manage Vehicles</h2>
                <button onclick="document.getElementById('add-vehicle-modal').style.display='flex'" class="btn btn-primary" style="width: auto;">+ Add Vehicle</button>
            </div>

            <div class="glass" style="border-radius: 1.25rem; overflow: hidden;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">VEHICLE INFO</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">DETAILS</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">CAPACITY</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">STATUS</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($all_vehicles as $v): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 1rem; font-size: 0.875rem;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 40px; height: 40px; background: rgba(99, 102, 241, 0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #6366f1;">
                                        <i data-lucide="truck" style="width: 20px; height: 20px;"></i>
                                    </div>
                                    <div>
                                        <span style="font-weight: 700; font-size: 1rem; color: #1e293b;"><?php echo htmlspecialchars($v['vehicle_number']); ?></span><br>
                                        <span style="color: #64748b; font-size: 0.75rem; font-weight: 600;"><?php echo htmlspecialchars(str_replace('_', ' ', strtoupper($v['type']))); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td style="padding: 1rem; font-size: 0.875rem;">
                                <div style="font-weight: 600; color: #334155;"><?php echo htmlspecialchars($v['brand'] ?: 'N/A'); ?> <?php echo $v['model_year'] ? '('.$v['model_year'].')' : ''; ?></div>
                                <div style="font-size: 0.75rem; color: #64748b;">Plate: <?php echo htmlspecialchars($v['license_plate'] ?: 'N/A'); ?> | Fuel: <?php echo ucfirst($v['fuel_type']); ?></div>
                            </td>
                            <td style="padding: 1rem; font-size: 0.875rem;">
                                <span style="background: rgba(14, 165, 233, 0.1); color: #0ea5e9; padding: 4px 10px; border-radius: 20px; font-weight: 700;">
                                    <?php echo htmlspecialchars($v['capacity'] ?? '-'); ?> Seats
                                </span>
                            </td>
                            <td style="padding: 1rem;">
                                <form method="POST" style="display: flex; gap: 8px; align-items: center;">
                                    <input type="hidden" name="update_vehicle_status" value="1">
                                    <input type="hidden" name="vehicle_id" value="<?php echo $v['id']; ?>">
                                    <select name="status" onchange="this.form.submit()" style="padding: 6px 12px; font-size: 0.75rem; border-radius: 30px; border: none; background: <?php 
                                        if($v['status'] == 'available') echo '#ecfdf5; color: #10b981;';
                                        elseif($v['status'] == 'maintenance') echo '#fef2f2; color: #ef4444;';
                                        else echo '#eff6ff; color: #3b82f6;';
                                    ?> outline: none; cursor: pointer; font-weight: 800; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                                        <option value="available" <?php echo $v['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                        <option value="booked" <?php echo $v['status'] == 'booked' ? 'selected' : ''; ?>>Booked</option>
                                        <option value="maintenance" <?php echo $v['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                    </select>
                                </form>
                            </td>
                            <td style="padding: 1rem;">
                                <div style="display: flex; gap: 8px;">
                                    <button onclick='editVehicle(<?php echo json_encode($v); ?>)' class="btn btn-outline" style="padding: 6px; width: 32px; height: 32px; border-radius: 8px; color: #6366f1; border-color: rgba(99, 102, 241, 0.2);"><i data-lucide="edit-3" style="width: 16px;"></i></button>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this vehicle? This cannot be undone.')">
                                        <input type="hidden" name="delete_vehicle" value="1">
                                        <input type="hidden" name="vehicle_id" value="<?php echo $v['id']; ?>">
                                        <button type="submit" class="btn btn-outline" style="padding: 6px; width: 32px; height: 32px; border-radius: 8px; color: #ef4444; border-color: rgba(239, 68, 68, 0.2);"><i data-lucide="trash-2" style="width: 16px;"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($all_vehicles)): ?>
                            <tr><td colspan="5" style="padding: 3rem; text-align: center; color: #64748b;">No vehicles found in the database. Start by adding one!</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Modal for Adding Vehicle -->
            <div id="add-vehicle-modal" style="display:none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center;">
                <div class="glass" style="padding: 2.5rem; border-radius: 2rem; width: 600px; background: white; max-height: 90vh; overflow-y: auto;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                        <h3 style="font-weight: 800; font-size: 1.5rem; color: #1e293b;">Register New Vehicle</h3>
                        <button onclick="document.getElementById('add-vehicle-modal').style.display='none'" style="background: none; border: none; color: #64748b; cursor: pointer;"><i data-lucide="x"></i></button>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="add_vehicle" value="1">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                            <div class="input-group">
                                <label class="input-label">Vehicle Identifier</label>
                                <input type="text" name="vehicle_number" class="input-field" placeholder="e.g. MIT-BG-05" required>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Vehicle Type</label>
                                <select name="type" class="input-field" required>
                                    <option value="buggy_5s">Buggy (5 Seater)</option>
                                    <option value="buggy_7s">Buggy (7 Seater)</option>
                                    <option value="car_dzire">Car (Swift Dzire)</option>
                                    <option value="car_xylo">Car (Mahindra Xylo)</option>
                                    <option value="rickshaw_3s">Rickshaw (3 Seater)</option>
                                    <option value="e_scooter_2s">E-Scooter (2 Seater)</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Brand / Make</label>
                                <input type="text" name="brand" class="input-field" placeholder="e.g. Suzuki / Mahindra">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Model Year</label>
                                <input type="number" name="model_year" class="input-field" placeholder="e.g. 2024">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Color</label>
                                <input type="text" name="color" class="input-field" placeholder="e.g. White / Silver">
                            </div>
                            <div class="input-group">
                                <label class="input-label">License Plate (Reg No)</label>
                                <input type="text" name="license_plate" class="input-field" placeholder="e.g. MH12AB1234">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Fuel Type</label>
                                <select name="fuel_type" class="input-field">
                                    <option value="electric">Electric</option>
                                    <option value="petrol">Petrol</option>
                                    <option value="diesel">Diesel</option>
                                    <option value="cng">CNG</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Seating Capacity</label>
                                <input type="number" name="capacity" class="input-field" value="5" required>
                            </div>
                        </div>

                        <div style="display: flex; gap: 12px; margin-top: 2.5rem; justify-content: flex-end;">
                            <button type="button" onclick="document.getElementById('add-vehicle-modal').style.display='none'" class="btn btn-outline" style="width: auto; padding: 0.75rem 1.5rem;">Dismiss</button>
                            <button type="submit" class="btn btn-primary" style="width: auto; padding: 0.75rem 2rem;">Save Vehicle</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal for Editing Vehicle -->
            <div id="edit-vehicle-modal" style="display:none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center;">
                <div class="glass" style="padding: 2.5rem; border-radius: 2rem; width: 600px; background: white; max-height: 90vh; overflow-y: auto;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                        <h3 style="font-weight: 800; font-size: 1.5rem; color: #1e293b;">Edit Vehicle Details</h3>
                        <button onclick="document.getElementById('edit-vehicle-modal').style.display='none'" style="background: none; border: none; color: #64748b; cursor: pointer;"><i data-lucide="x"></i></button>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="edit_vehicle" value="1">
                        <input type="hidden" name="vehicle_id" id="edit_id">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                            <div class="input-group">
                                <label class="input-label">Vehicle Identifier</label>
                                <input type="text" name="vehicle_number" id="edit_number" class="input-field" required>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Vehicle Type</label>
                                <select name="type" id="edit_type" class="input-field" required>
                                    <option value="buggy_5s">Buggy (5 Seater)</option>
                                    <option value="buggy_7s">Buggy (7 Seater)</option>
                                    <option value="car_dzire">Car (Swift Dzire)</option>
                                    <option value="car_xylo">Car (Mahindra Xylo)</option>
                                    <option value="rickshaw_3s">Rickshaw (3 Seater)</option>
                                    <option value="e_scooter_2s">E-Scooter (2 Seater)</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Brand / Make</label>
                                <input type="text" name="brand" id="edit_brand" class="input-field">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Model Year</label>
                                <input type="number" name="model_year" id="edit_year" class="input-field">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Color</label>
                                <input type="text" name="color" id="edit_color" class="input-field">
                            </div>
                            <div class="input-group">
                                <label class="input-label">License Plate (Reg No)</label>
                                <input type="text" name="license_plate" id="edit_plate" class="input-field">
                            </div>
                            <div class="input-group">
                                <label class="input-label">Fuel Type</label>
                                <select name="fuel_type" id="edit_fuel" class="input-field">
                                    <option value="electric">Electric</option>
                                    <option value="petrol">Petrol</option>
                                    <option value="diesel">Diesel</option>
                                    <option value="cng">CNG</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label class="input-label">Seating Capacity</label>
                                <input type="number" name="capacity" id="edit_capacity" class="input-field" required>
                            </div>
                        </div>

                        <div style="display: flex; gap: 12px; margin-top: 2.5rem; justify-content: flex-end;">
                            <button type="button" onclick="document.getElementById('edit-vehicle-modal').style.display='none'" class="btn btn-outline" style="width: auto; padding: 0.75rem 1.5rem;">Cancel Changes</button>
                            <button type="submit" class="btn btn-primary" style="width: auto; padding: 0.75rem 2rem;">Update Details</button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                function editVehicle(v) {
                    document.getElementById('edit_id').value = v.id;
                    document.getElementById('edit_number').value = v.vehicle_number;
                    document.getElementById('edit_type').value = v.type;
                    document.getElementById('edit_brand').value = v.brand || '';
                    document.getElementById('edit_year').value = v.model_year || '';
                    document.getElementById('edit_color').value = v.color || '';
                    document.getElementById('edit_plate').value = v.license_plate || '';
                    document.getElementById('edit_fuel').value = v.fuel_type || 'electric';
                    document.getElementById('edit_capacity').value = v.capacity;
                    
                    document.getElementById('edit-vehicle-modal').style.display = 'flex';
                    lucide.createIcons();
                }
            </script>
            
        <?php elseif ($view == 'reports'): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;" class="no-print">
                <h2 style="font-size: 1.75rem;">Vehicle Utilization Reports</h2>
                <div style="display: flex; gap: 12px;">
                    <form method="GET" style="display: flex; gap: 8px; align-items: center;">
                        <input type="hidden" name="view" value="reports">
                        <input type="month" name="month" value="<?php echo $report_month; ?>" class="input-field" style="margin-bottom: 0; width: auto;" onchange="this.form.submit()">
                    </form>
                    <button onclick="window.print()" class="btn btn-primary" style="width: auto; text-decoration: none; display: flex; align-items: center; gap: 8px;">
                        <i data-lucide="printer"></i> Print Report
                    </button>
                </div>
            </div>

            <div class="report-header" style="display: none; text-align: center; margin-bottom: 2rem;">
                <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">MIT SmartRide - Monthly Utilization Report</h1>
                <p style="font-size: 1.25rem; color: #64748b;">Period: <?php echo date('F Y', strtotime($report_month)); ?></p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; margin-bottom: 2rem;">
                <div class="glass" style="padding: 1.5rem; border-radius: 1.25rem; text-align: center;">
                    <div style="color: var(--text-secondary); font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Total Completed Rides</div>
                    <div style="font-size: 2rem; font-weight: 800; color: var(--primary-color);"><?php echo $report_kpis['total_rides']; ?></div>
                </div>
                <div class="glass" style="padding: 1.5rem; border-radius: 1.25rem; text-align: center;">
                    <div style="color: var(--text-secondary); font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Active Fleet Size</div>
                    <div style="font-size: 2rem; font-weight: 800; color: #10b981;"><?php echo $report_kpis['vehicles_active']; ?> Vehicles</div>
                </div>
                <div class="glass" style="padding: 1.5rem; border-radius: 1.25rem; text-align: center;">
                    <div style="color: var(--text-secondary); font-size: 0.875rem; font-weight: 600; margin-bottom: 0.5rem;">Avg. Rides / Vehicle</div>
                    <?php 
                        $avg = $report_kpis['vehicles_active'] > 0 ? round($report_kpis['total_rides'] / $report_kpis['vehicles_active'], 1) : 0;
                    ?>
                    <div style="font-size: 2rem; font-weight: 800; color: #6366f1;"><?php echo $avg; ?></div>
                </div>
            </div>

            <div class="glass" style="border-radius: 1.25rem; overflow: hidden; margin-bottom: 2rem;">
                <div style="padding: 1.5rem; border-bottom: 1px solid #f1f5f9; font-weight: 800; display: flex; justify-content: space-between;">
                    <span>Fleet Performance Breakdown</span>
                    <span style="color: var(--text-secondary); font-weight: 500; font-size: 0.875rem;">Month: <?php echo date('F Y', strtotime($report_month)); ?></span>
                </div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">VEHICLE</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">TYPE</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">TRIPS</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">TOTAL TIME</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">AVG DURATION</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">UTILIZATION</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($monthly_report) > 0): ?>
                            <?php foreach($monthly_report as $row): 
                                $h = floor($row['total_minutes'] / 60);
                                $m = $row['total_minutes'] % 60;
                            ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 1rem;">
                                    <div style="font-weight: 800; color: var(--primary-color);"><?php echo htmlspecialchars($row['vehicle_number']); ?></div>
                                    <div style="font-size: 0.7rem; color: var(--text-secondary);">Driver: <?php echo htmlspecialchars($row['driver_name'] ?? 'Not Assigned'); ?></div>
                                </td>
                                <td style="padding: 1rem; font-size: 0.875rem; text-transform: capitalize;"><?php echo str_replace('_', ' ', $row['vehicle_type']); ?></td>
                                <td style="padding: 1rem; font-size: 0.875rem; font-weight: 600;"><?php echo $row['total_rides']; ?></td>
                                <td style="padding: 1rem; font-size: 0.875rem;"><?php echo $h; ?>h <?php echo $m; ?>m</td>
                                <td style="padding: 1rem; font-size: 0.875rem;"><?php echo round($row['avg_duration'], 1); ?> mins</td>
                                <td style="padding: 1rem;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div style="flex: 1; height: 6px; background: #e2e8f0; border-radius: 10px; width: 60px; overflow: hidden;">
                                            <div style="width: <?php echo min(100, $row['total_rides'] * 5); ?>%; height: 100%; background: var(--primary-color);"></div>
                                        </div>
                                        <span style="font-size: 0.7rem; font-weight: 800;"><?php echo $row['active_days']; ?> active days</span>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="padding: 3rem; text-align: center; color: var(--text-secondary);">No data found for the selected month.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <style>
                @media print {
                    .no-print, .admin-sidebar, .sidebar-link, header { display: none !important; }
                    .admin-layout-wrapper { display: block !important; position: static !important; height: auto !important; width: auto !important; overflow: visible !important; }
                    main { margin-left: 0 !important; padding: 0 !important; width: 100% !important; background: white !important; }
                    .report-header { display: block !important; }
                    .glass { border: 1px solid #cbd5e1 !important; box-shadow: none !important; backdrop-filter: none !important; background: white !important; }
                    .admin-sidebar { display: none !important; }
                }
            </style>

        <?php elseif ($view == 'analytics'): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="font-size: 1.75rem;">Ride History & Work Analytics</h2>
                <a href="export_analytics.php" class="btn btn-primary" style="width: auto; text-decoration: none; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="download"></i> Download Excel
                </a>
            </div>

            <div class="glass" style="border-radius: 1.25rem; overflow: hidden; margin-bottom: 2rem;">
                <div style="padding: 1.5rem; border-bottom: 1px solid #f1f5f9; font-weight: 800;">Vehicle Work Efficiency Summary</div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">VEHICLE NUMBER</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">CURRENT DRIVER</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">TOTAL RIDES COMPLETED</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">TOTAL WORKING TIME</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($analytics) > 0): ?>
                            <?php foreach($analytics as $row): 
                                $hours = floor($row['total_minutes'] / 60);
                                $minutes = $row['total_minutes'] % 60;
                            ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 1rem; font-size: 0.875rem; font-weight: 800; color: var(--primary-color);"><?php echo htmlspecialchars($row['vehicle_number']); ?></td>
                                <td style="padding: 1rem; font-size: 0.875rem; color: var(--text-secondary);"><?php echo htmlspecialchars($row['driver_name'] ?? 'Universal Account'); ?></td>
                                <td style="padding: 1rem; font-size: 0.875rem; font-weight: 600;"><?php echo htmlspecialchars($row['total_rides']); ?> trips</td>
                                <td style="padding: 1rem;">
                                    <span style="padding: 6px 12px; background: #ecfdf5; color: #10b981; border-radius: 12px; font-size: 0.75rem; font-weight: 800;">
                                        🕒 <?php echo $hours; ?>h <?php echo $minutes; ?>m
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="padding: 2rem; text-align: center; color: var(--text-secondary);">No working time data available for the selected vehicles.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($view == 'ride_history'): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="font-size: 1.75rem;">Ride History Logs</h2>
            </div>

            <div class="glass" style="border-radius: 1.25rem; overflow: hidden; margin-bottom: 2rem;">
                <div style="padding: 1.5rem; border-bottom: 1px solid #f1f5f9; font-weight: 800;">Saved Trip Details</div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8fafc;">
                        <tr>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">DATE/TIME</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">STUDENT</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">ROUTE / DURATION</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">VEHICLE / DRIVER</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($ride_history) > 0): ?>
                            <?php foreach($ride_history as $row): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; font-size: 0.875rem;">
                                <td style="padding: 1rem;">
                                    <div style="font-weight:700;"><?php echo date('d M Y', strtotime($row['booking_time'])); ?></div>
                                    <div style="font-size: 0.7rem; color: var(--text-secondary);"><?php echo date('h:i A', strtotime($row['booking_time'])); ?></div>
                                </td>
                                <td style="padding: 1rem;">
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($row['user_name']); ?></div>
                                    <div style="font-size: 0.75rem; color: var(--text-secondary);">Trip Completed</div>
                                </td>
                                <td style="padding: 1rem;">
                                    <div style="color: #475569;"><b>From:</b> <?php echo htmlspecialchars($row['pickup_loc']); ?></div>
                                    <div style="color: #475569;"><b>To:</b> <?php echo htmlspecialchars($row['drop_loc']); ?></div>
                                    <div style="font-size: 0.75rem; color: #10b981; font-weight: 800; margin-top: 4px;">Duration: <?php echo $row['duration']; ?> mins</div>
                                </td>
                                <td style="padding: 1rem;">
                                    <div style="background: #f1f5f9; padding: 4px 8px; border-radius: 6px; display: inline-block; font-weight: 800;"><?php echo htmlspecialchars($row['vehicle_number'] ?? 'NA'); ?></div>
                                    <div style="font-size: 0.75rem; color: var(--primary-color); font-weight: 700; margin-top: 4px;"><i data-lucide="user" style="width: 12px; margin-right: 4px;"></i><?php echo htmlspecialchars($row['driver_name'] ?? 'Shared'); ?></div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="padding: 2rem; text-align: center; color: var(--text-secondary);">No historical records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
        <?php elseif ($view == 'feedback'): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="font-size: 1.75rem;">User Feedback</h2>
            </div>
            
            <div style="display: grid; gap: 1.5rem;">
                <?php foreach($feedbacks as $fb): ?>
                <div class="glass" style="padding: 1.5rem; border-radius: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <div style="font-weight: 800; color: var(--primary-color);"><?php echo htmlspecialchars($fb['user_name']); ?></div>
                        <div style="font-size: 0.75rem; color: var(--text-secondary);"><?php echo date('d M Y, h:i A', strtotime($fb['booking_time'])); ?></div>
                    </div>
                    <p style="margin-bottom: 1rem; color: #475569; font-size: 0.95rem;">"<?php echo nl2br(htmlspecialchars($fb['feedback'])); ?>"</p>
                    
                    <?php if (empty($fb['admin_reply'])): ?>
                        <form method="POST" style="display: flex; gap: 10px; align-items: stretch;">
                            <input type="hidden" name="reply_feedback" value="1">
                            <input type="hidden" name="booking_id" value="<?php echo $fb['booking_id']; ?>">
                            <input type="text" name="reply_text" required placeholder="Type your reply here..." class="input-field" style="margin-bottom: 0;">
                            <button type="submit" class="btn btn-primary" style="width: auto; height: auto;">Reply Response</button>
                        </form>
                    <?php else: ?>
                        <div style="background: rgba(30, 58, 138, 0.05); border-left: 3px solid var(--primary-color); padding: 10px 15px; border-radius: 0 8px 8px 0;">
                            <div style="font-size: 0.75rem; font-weight: 800; color: var(--primary-color); margin-bottom: 4px;">REPLY SENT</div>
                            <div style="font-size: 0.875rem; color: #334155;"><?php echo nl2br(htmlspecialchars($fb['admin_reply'])); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                
                <?php if(empty($feedbacks)): ?>
                    <div style="text-align: center; padding: 3rem; color: var(--text-secondary);">No feedback received yet.</div>
                <?php endif; ?>
            </div>
            
        <?php elseif ($view == 'sos_history'): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="font-size: 1.75rem; color: #dc2626; display: flex; align-items: center; gap: 12px;"><i data-lucide="shield-alert"></i> Global Emergency SOS Action Logs</h2>
            </div>

            <div class="glass" style="border-radius: 1.25rem; overflow: hidden; margin-bottom: 2rem; border: 1px solid rgba(239, 68, 68, 0.2);">
                <div style="padding: 1.5rem; background: rgba(239, 68, 68, 0.05); border-bottom: 1px solid rgba(239, 68, 68, 0.1); font-weight: 800; color: #991b1b;">Recorded Crisis Triggers</div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead style="background: rgba(255, 255, 255, 0.5);">
                        <tr>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">TIMESTAMP</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">STUDENT PROFILE</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">GPS TRIANGULATION</th>
                            <th style="padding: 1rem; text-align: left; font-size: 0.75rem; color: var(--text-secondary);">SYSTEM STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($historical_sos) > 0): ?>
                            <?php foreach($historical_sos as $row): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 1rem; font-size: 0.875rem; font-weight: 600; color: #475569;">
                                    <?php echo date('Y-m-d', strtotime($row['created_at'])); ?><br>
                                    <span style="font-size: 0.75rem; color: var(--text-secondary);"><?php echo date('h:i:s A', strtotime($row['created_at'])); ?></span>
                                </td>
                                <td style="padding: 1rem; font-size: 0.875rem;">
                                    <b style="color: #b91c1c;"><?php echo htmlspecialchars($row['user_name']); ?></b><br>
                                    <span style="color: var(--text-secondary); font-size: 0.8rem;"><?php echo htmlspecialchars($row['phone']); ?></span>
                                    <?php if($row['booking_id']): ?>
                                      <div style="font-size: 0.7rem; color: #3b82f6; margin-top: 2px;">Linked to Booking #<?php echo $row['booking_id']; ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 1rem; font-size: 0.8rem; font-family: monospace; color: #334155;">
                                    <?php if ($row['latitude']): ?>
                                        LAT: <?php echo $row['latitude']; ?><br>LNG: <?php echo $row['longitude']; ?>
                                    <?php else: ?>
                                        <span style="color: #ef4444;">GPS DATA OFFLINE</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 1rem;">
                                    <?php if ($row['status'] == 'active'): ?>
                                        <span style="padding: 4px 8px; background: #fee2e2; color: #ef4444; border-radius: 12px; font-size: 0.75rem; font-weight: 800; animation: pulse 2s infinite;">UNRESOLVED</span>
                                    <?php else: ?>
                                        <span style="padding: 4px 8px; background: #ecfdf5; color: #10b981; border-radius: 12px; font-size: 0.75rem; font-weight: 800;">RESOLVED / SAFE</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="padding: 2rem; text-align: center; color: var(--text-secondary);">No SOS actions have been recorded yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </main>
</div>

<!-- LOUD SYSTEM OVERRIDE ALERT MODAL -->
<div id="sos-mega-alert" style="display:none; position:fixed; inset:0; background:rgba(220,38,38,0.95); z-index:99999; flex-direction:column; align-items:center; justify-content:center; color:white; text-align:center;">
    <div style="background: white; padding: 2rem; border-radius: 50%; border: 15px solid rgba(255,255,255,0.4); margin-bottom: 2rem;">
        <i data-lucide="shield-alert" style="width:120px; height:120px; color: #dc2626;"></i>
    </div>
    <h1 style="font-size: 5rem; font-weight: 900; margin: 0; text-shadow: 0 10px 20px rgba(0,0,0,0.5);">CRITICAL EMERGENCY</h1>
    <h2 id="sos-mega-text" style="font-size: 2rem; margin-top: 1rem; margin-bottom: 3rem; font-weight: 700;">A student has triggered the Panic Beacon.</h2>
    <div style="display: flex; gap: 20px;">
        <button onclick="window.location.reload()" style="padding: 1.5rem 4rem; font-size: 1.5rem; font-weight: 800; background: white; color: #dc2626; border: none; border-radius: 50px; cursor: pointer; box-shadow: 0 10px 25px rgba(0,0,0,0.3); transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">ACCESS EMERGENCY PROTOCOL</button>
        <button onclick="muteSiren()" style="padding: 1.5rem 4rem; font-size: 1.5rem; font-weight: 800; background: transparent; color: white; border: 4px solid white; border-radius: 50px; cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'">SILENCE ALARM</button>
    </div>
</div>

<script>
    // Live SOS Polling Engine
    let lastSOSCount = <?php echo count($sos_alerts); ?>;
    let isSirenPlaying = false;
    let audioCtx = null, osc = null, gain = null, sirenInt = null;

    function playLoudSiren() {
        if (isSirenPlaying) return;
        try {
            // Web Audio API synthesizes a mathematically flawless, ear-piercing alarm. 100% reliable.
            audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            osc = audioCtx.createOscillator();
            osc.type = 'sawtooth';
            
            gain = audioCtx.createGain();
            gain.gain.value = 1.0; 
            
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start();
            
            let high = true;
            sirenInt = setInterval(() => {
                osc.frequency.value = high ? 1500 : 800; // Extremely high piercing frequency
                high = !high;
            }, 350); 
            
            isSirenPlaying = true;
        } catch(e) { console.error('Browser blocked Audio', e); }
    }

    function muteSiren() {
        document.getElementById('sos-mega-alert').style.display='none'; 
        if(audioCtx) { 
            clearInterval(sirenInt); 
            osc.stop(); 
            isSirenPlaying = false; 
        }
    }

    // Attempt to trigger alarm ON LOAD if there are unresolved SOS elements
    if (lastSOSCount > 0) {
        document.getElementById('sos-mega-alert').style.display = 'flex';
        // Browsers strictly block autoplay. We bind the siren injection to any physical interaction.
        document.addEventListener('click', playLoudSiren, { once: true });
        // Attempt to play immediately anyway (may work depending on browser security flags)
        playLoudSiren();
    }

    function checkLiveSOS() {
        fetch('../api/check_sos.php')
        .then(response => response.json())
        .then(data => {
            if (data.length > lastSOSCount) {
                // NEW ACTIVE SOS BEACON DETECTED IN BACKGROUND
                document.getElementById('sos-mega-alert').style.display = 'flex';
                document.getElementById('sos-mega-text').innerText = "LOCATION DETECTED: Student " + data[0].user_name.toUpperCase();
                playLoudSiren();
                lastSOSCount = data.length;
            } else if (data.length < lastSOSCount) {
                lastSOSCount = data.length;
            }
        }).catch(err => console.log('API Poll issue'));
    }

    setInterval(checkLiveSOS, 2000);
</script>

    </main>
</div>
<?php include $root_prefix . 'includes/footer.php'; ?>
