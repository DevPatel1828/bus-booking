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
$current_page = 'profile'; // Keep profile tab highlighted
include $root_prefix . 'includes/header.php';
?>

<div style="padding: 1.5rem; padding-bottom: 100px;">
    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem;">
        <a href="profile.php" style="background: rgba(0,0,0,0.05); padding: 8px; border-radius: 50%; color: var(--text-primary); text-decoration: none;">
            <i data-lucide="arrow-left" style="width: 20px; height: 20px;"></i>
        </a>
        <h2 style="font-size: 1.5rem; font-weight: 800; margin: 0;">Help Center</h2>
    </div>

    <!-- AI Banner -->
    <div class="glass" style="padding: 1.5rem; border-radius: 1.5rem; margin-bottom: 2rem; background: linear-gradient(135deg, rgba(59,130,246,0.1) 0%, rgba(30,58,138,0.1) 100%); border: 1px solid rgba(59,130,246,0.2);">
        <div style="display: flex; align-items: flex-start; gap: 1rem;">
            <div style="background: #3b82f6; padding: 12px; border-radius: 1rem; color: white; box-shadow: 0 10px 25px rgba(59,130,246,0.3);">
                <i data-lucide="bot" style="width: 28px; height: 28px;"></i>
            </div>
            <div>
                <h3 style="font-weight: 800; font-size: 1.1rem; color: #1e3a8a; margin-bottom: 4px;">SmartRide AI Assistant</h3>
                <p style="font-size: 0.8rem; color: #475569; margin-bottom: 1rem;">Get instant answers to your campus transit questions. Available 24/7.</p>
                <button onclick="toggleChat()" class="btn btn-primary" style="padding: 10px 16px; font-size: 0.8rem; width: auto;"><i data-lucide="message-circle" style="width: 16px;"></i> Launch AI Chat</button>
            </div>
        </div>
    </div>

    <h3 style="font-size: 1.1rem; font-weight: 800; margin-bottom: 1rem;">Frequently Asked Questions</h3>

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <div class="glass" style="border-radius: 1rem; padding: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; font-weight: 700; color: #1e293b; margin-bottom: 8px;">
                How do I track my Buggy? <i data-lucide="chevron-down" style="width: 18px; color: var(--primary-color);"></i>
            </div>
            <div style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5;">
                Once you successfully book a ride and an engine is assigned to you, the system will automatically route you to the Live Tracking map where you can view GPS telemetry in real-time.
            </div>
        </div>

        <div class="glass" style="border-radius: 1rem; padding: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; font-weight: 700; color: #1e293b; margin-bottom: 8px;">
                What happens when I trigger SOS? <i data-lucide="chevron-down" style="width: 18px; color: var(--primary-color);"></i>
            </div>
            <div style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5;">
                Deploying Safety & SOS immediately overrides the system queue and injects your exact GPS coordinates into a high-priority red alert panel monitored 24/7 by Campus Security administrators.
            </div>
        </div>

        <div class="glass" style="border-radius: 1rem; padding: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; font-weight: 700; color: #1e293b; margin-bottom: 8px;">
                How much does a ride cost? <i data-lucide="chevron-down" style="width: 18px; color: var(--primary-color);"></i>
            </div>
            <div style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5;">
                MIT SmartRide is a 100% free initiative designed to aid mobility across the massive university campus for registered students and faculty alike!
            </div>
        </div>
        
        <div class="glass" style="border-radius: 1rem; padding: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; font-weight: 700; color: #1e293b; margin-bottom: 8px;">
                I left a personal item in the buggy. <i data-lucide="chevron-down" style="width: 18px; color: var(--primary-color);"></i>
            </div>
            <div style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5;">
                Navigate to your 'Trips' page, find the exact trip in your history, and you'll find options to trigger an automatic Lost & Found request directly to that specific driver.
            </div>
        </div>
    </div>

    <!-- Contact Support Line -->
    <div style="margin-top: 2rem; text-align: center;">
        <div style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 8px;">Still need physical assistance?</div>
        <a href="mailto:support@mit.edu" style="font-weight: 800; color: var(--primary-color); display: flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none;">
            <i data-lucide="mail"></i> support@mit.edu
        </a>
    </div>

</div>

<?php include $root_prefix . 'includes/footer.php'; ?>
