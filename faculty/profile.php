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

$show_nav = true;
$current_page = 'profile';
include $root_prefix . 'includes/header.php';
?>

<div style="padding: 1.5rem; padding-bottom: 100px;">
    <h2 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 2rem;">Profile</h2>

    <div class="glass" style="padding: 1.5rem; border-radius: 1.5rem; display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem;">
        <div style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(45deg, var(--primary-color), var(--accent-color)); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.25rem;">
            <?php echo substr($active_name, 0, 1); ?>
        </div>
        <div style="flex: 1;">
            <h3 style="font-weight: 800; font-size: 1.1rem;"><?php echo $active_name; ?></h3>
            <div style="font-size: 0.75rem; color: var(--text-secondary); display: flex; align-items: center; gap: 8px; margin-top: 4px;">
                <span style="background: <?php echo $current_role == 'faculty' ? '#fef3c7' : '#e0f2fe'; ?>; color: <?php echo $current_role == 'faculty' ? '#92400e' : '#075985'; ?>; padding: 2px 8px; border-radius: 12px; font-weight: 800; font-size: 0.65rem; text-transform: uppercase;">
                    <?php echo $current_role; ?>
                </span>
                <span><?php echo ($current_role == 'faculty' ? 'Staff ID: ' : 'Roll No: ') . ($active_id_no ?? 'N/A'); ?></span>
            </div>
        </div>
    </div>

    <div class="glass" style="border-radius: 1.25rem; overflow: hidden; margin-bottom: 2rem; cursor: pointer;">
        <div onclick="window.location.href='account_settings.php'" style="padding: 1.25rem; border-bottom: 1px solid rgba(0,0,0,0.05); display: flex; align-items: center; gap: 1rem; transition: background 0.2s;" onmouseover="this.style.background='rgba(0,0,0,0.02)'" onmouseout="this.style.background='transparent'">
            <i data-lucide="mail" style="width: 18px; color: var(--text-secondary);"></i>
            <span style="font-size: 0.9rem; font-weight: 600; flex: 1;">Account Settings</span>
            <i data-lucide="chevron-right" style="width: 16px; color: var(--text-secondary);"></i>
        </div>
        <div onclick="triggerSOSProfile()" style="padding: 1.25rem; border-bottom: 1px solid rgba(0,0,0,0.05); display: flex; align-items: center; gap: 1rem; transition: background 0.2s;" onmouseover="this.style.background='rgba(239,68,68,0.05)'" onmouseout="this.style.background='transparent'">
            <i data-lucide="shield" style="width: 18px; color: #ef4444;"></i>
            <span style="font-size: 0.9rem; font-weight: 600; flex: 1; color: #ef4444;">Deploy Safety & SOS</span>
            <i data-lucide="chevron-right" style="width: 16px; color: var(--text-secondary);"></i>
        </div>
        <div onclick="window.location.href='help_center.php'" style="padding: 1.25rem; display: flex; align-items: center; gap: 1rem; transition: background 0.2s;" onmouseover="this.style.background='rgba(0,0,0,0.02)'" onmouseout="this.style.background='transparent'">
            <i data-lucide="help-circle" style="width: 18px; color: var(--text-secondary);"></i>
            <span style="font-size: 0.9rem; font-weight: 600; flex: 1;">Help Center</span>
            <i data-lucide="chevron-right" style="width: 16px; color: var(--text-secondary);"></i>
        </div>
    </div>

    <!-- Hidden alert payload for profile triggering -->
    <script>
    function triggerSOSProfile() {
        if(confirm("EMERGENCY PROTOCOL:\nAre you sure you want to trigger the Campus SOS System? Security will be dispatched instantly.")) {
            if(navigator.geolocation) {
                navigator.geolocation.getCurrentPosition((pos) => {
                    fetch('../api/sos.php?role=faculty', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({lat: pos.coords.latitude, lng: pos.coords.longitude})
                    }).then(res => res.json()).then(data => {
                        if(data.success) alert("SOS DEPLOYED SUCCESSFULLY. Remain calm, help is tracking your location.");
                    });
                }, err => {
                    fetch('../api/sos.php?role=faculty', { 
                        method: 'POST', 
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({}) 
                    });
                    alert("SOS LOCATOR DEPLOYED (GPS OFF). Security has been alerted to your last known vehicle!");
                });
            }
        }
    }
    </script>

    <a href="../auth/logout.php?scope=faculty" class="btn btn-outline" style="color: #ef4444; border-color: #fee2e2; background: #fef2f2; text-decoration: none;">
        <i data-lucide="log-out" style="width: 18px;"></i> Logout
    </a>
</div>

<?php include $root_prefix . 'includes/footer.php'; ?>
