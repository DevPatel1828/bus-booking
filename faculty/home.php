<?php
$root_prefix = '../';
include $root_prefix . 'includes/db.php';

// Parallel Session Check: Strictly Faculty Only
if (!isset($_SESSION['faculty_user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$active_user_id = $_SESSION['faculty_user_id'];
$active_name = $_SESSION['faculty_name'] ?? 'Faculty';
$active_id_no = $_SESSION['faculty_id_no'] ?? 'N/A';
$current_role = 'faculty';

// Find active booking for the user
$active_booking = null;
$stmt = $pdo->prepare("
    SELECT b.*, v.vehicle_number, u.name as driver_name
    FROM bookings b
    LEFT JOIN vehicles v ON b.vehicle_id = v.id
    LEFT JOIN users u ON v.driver_id = u.id
    WHERE b.user_id = ? AND b.status IN ('pending', 'assigned', 'on_way')
    ORDER BY b.id DESC LIMIT 1
");
$stmt->execute([$active_user_id]);
$active_booking = $stmt->fetch();

$page_class = '';
$show_nav = true;
$current_page = 'home';
include $root_prefix . 'includes/header.php';
?>

<div style="padding: 1.5rem; padding-bottom: 100px;">
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <div>
            <h3 style="font-weight: 800; font-size: 1.1rem;"><?php echo $active_name; ?></h3>
            <div style="font-size: 0.75rem; color: var(--text-secondary); display: flex; align-items: center; gap: 8px; margin-top: 4px;">
                <span style="background: <?php echo $current_role == 'faculty' ? '#fef3c7' : '#e0f2fe'; ?>; color: <?php echo $current_role == 'faculty' ? '#92400e' : '#075985'; ?>; padding: 2px 8px; border-radius: 12px; font-weight: 800; font-size: 0.65rem; text-transform: uppercase;">
                    <?php echo $current_role; ?>
                </span>
                <span><?php echo ($current_role == 'faculty' ? 'Staff ID: ' : 'Roll No: ') . ($active_id_no ?? 'N/A'); ?></span>
            </div>
        </div>
        <div id="bell-btn" style="position: relative; cursor: pointer;">
            <div class="glass" style="padding: 0.5rem; border-radius: 50%;">
                <i data-lucide="bell" style="width: 20px; color: var(--primary-color);"></i>
            </div>
            <div id="notif-badge" style="display: none; position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; font-size: 0.65rem; padding: 2px 6px; border-radius: 10px; border: 2px solid white; font-weight: 800;"></div>
        </div>
    </div>
    
    <!-- Active Ride Card (Dynamic Only Show if Ride Exists) -->
    <?php if ($active_booking): ?>
    <div class="glass animate-fade-in" style="border: 2px solid var(--secondary-color); padding: 1.5rem; border-radius: 1.5rem; margin-bottom: 2rem; background: rgba(16, 185, 129, 0.05); position: relative; overflow: hidden;">
        <div style="position: absolute; top: -10px; right: -10px; opacity: 0.1;">
            <i data-lucide="map" style="width: 100px; height: 100px;"></i>
        </div>
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 1rem;">
            <div style="background: var(--secondary-color); width: 10px; height: 10px; border-radius: 50%; animation: pulse 2s infinite;"></div>
            <span style="font-weight: 800; color: var(--secondary-color); font-size: 0.875rem; text-transform: uppercase; letter-spacing: 1px;">Live Trip Active</span>
        </div>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <div>
                <h3 style="font-weight: 800; font-size: 1.1rem; margin-bottom: 4px;"><?php echo htmlspecialchars($active_booking['driver_name'] ?? 'Assigning Driver...'); ?></h3>
                <p style="font-size: 0.75rem; color: var(--text-secondary);"><?php echo htmlspecialchars($active_booking['vehicle_number'] ?? 'ROUTING...'); ?> • En Route to Pickup</p>
            </div>
            <div style="background: white; padding: 6px 12px; border-radius: 10px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); font-weight: 800; color: var(--primary-color);">4.9 ★</div>
        </div>
        <a href="tracking.php" class="btn btn-primary" style="width: 100%; border-radius: 12px; font-weight: 800; background: var(--secondary-color); border: none;">
            <i data-lucide="navigation" style="width: 18px; margin-right: 8px;"></i> Track Your Buggy
        </a>
    </div>
    <?php endif; ?>

    <!-- Hero Booking Card -->
    <div class="glass animate-fade-in" style="background: linear-gradient(135deg, var(--primary-color) 0%, #1e40af 100%); color: white; padding: 1.5rem; border-radius: 1.5rem; margin-bottom: 2rem; box-shadow: 0 20px 25px -5px rgba(30, 58, 138, 0.2);">
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <h3 style="font-size: 1.25rem; font-weight: 700;">Book a SmartRide</h3>
            <p style="font-size: 0.875rem; opacity: 0.9;">Fast, safe and carbon-neutral campus buggies.</p>
            <a href="booking.php" class="btn" style="width: fit-content; background: white; color: var(--primary-color); text-decoration: none;">
                Book Now <i data-lucide="arrow-right" style="width: 18px; margin-left: 8px;"></i>
            </a>
        </div>
    </div>

    <!-- Quick Actions Grid -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
        <div class="glass" style="padding: 1rem; border-radius: 1rem; text-align: center;">
            <div style="background: #ecfdf5; width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.5rem;">
                <i data-lucide="clock" style="width: 20px; color: var(--secondary-color);"></i>
            </div>
            <span style="font-size: 0.75rem; font-weight: 600;">Scheduled</span>
        </div>
        <div class="glass" onclick="globalSOSDeployment()" style="padding: 1rem; border-radius: 1rem; text-align: center; cursor: pointer;">
            <div style="background: #eff6ff; width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin: 0 auto 0.5rem;">
                <i data-lucide="shield" style="width: 20px; color: var(--accent-color);"></i>
            </div>
            <span style="font-size: 0.75rem; font-weight: 600;">SOS Safety</span>
        </div>
    </div>

    <!-- Recent Trips -->
    <div style="margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center;">
        <h4 style="font-weight: 700;">Recent Trips</h4>
        <a href="history.php" style="font-size: 0.75rem; color: var(--primary-color); fontWeight: 600; textDecoration: none;">View All</a>
    </div>

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <div class="glass animate-fade-in" style="padding: 1rem; border-radius: 1rem; display: flex; align-items: center; gap: 1rem;">
            <div style="background: #f1f5f9; padding: 0.75rem; border-radius: 0.75rem;">
                <i data-lucide="map-pin" style="width: 20px; color: var(--text-secondary);"></i>
            </div>
            <div style="flex: 1;">
                <div style="display: flex; justify-content: space-between;">
                    <span style="font-weight: 600; font-size: 0.875rem;">Main Gate → Library</span>
                    <span style="font-size: 0.75rem; color: var(--secondary-color);">Completed</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-top: 0.25rem;">
                    <span style="font-size: 0.75rem; color: var(--text-secondary);">Today, 10:30 AM • Buggy</span>
                    <div style="display: flex; align-items: center; gap: 2px;">
                        <i data-lucide="star" style="width: 12px; fill: #fbbf24; color: #fbbf24;"></i>
                        <span style="font-size: 0.75rem; font-weight: bold;">5.0</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<?php include $root_prefix . 'includes/footer.php'; ?>
