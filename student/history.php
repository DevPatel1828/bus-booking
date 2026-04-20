<?php
$root_prefix = '../';
include $root_prefix . 'includes/db.php';

// Parallel Session Check: Strictly Student Only
if (!isset($_SESSION['student_user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$active_user_id = $_SESSION['student_user_id'];
$active_name = $_SESSION['student_name'] ?? 'Student';
$active_id_no = $_SESSION['student_id_no'] ?? 'N/A';
$current_role = 'student';

// Handle Feedback Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_feedback'])) {
    $booking_id = intval($_POST['booking_id']);
    $feedback_text = $_POST['feedback_text'];
    
    // Safety check - ensure this booking belongs to the current user
    $check = $pdo->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $check->execute([$booking_id, $active_user_id]);
    if ($check->fetch()) {
        $update = $pdo->prepare("UPDATE bookings SET feedback = ? WHERE id = ?");
        $update->execute([$feedback_text, $booking_id]);
    }
}

// Fetch user's real trips
$trips = [];
if ($pdo) {
    $stmt = $pdo->prepare("
        SELECT b.*, v.type as vehicle_type 
        FROM bookings b 
        LEFT JOIN vehicles v ON b.vehicle_id = v.id 
        WHERE b.user_id = ? 
        ORDER BY b.booking_time DESC
    ");
    $stmt->execute([$active_user_id]);
    $trips = $stmt->fetchAll();
}

$page_class = '';
$show_nav = true;
$current_page = 'history';
include $root_prefix . 'includes/header.php';
?>

<div style="padding: 1.5rem; padding-bottom: 100px;">
    <h2 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 1.5rem;">Your Trips</h2>

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <!-- Real Database Trips -->
        <?php foreach($trips as $t): 
            $status_color = $t['status'] == 'completed' ? 'var(--secondary-color)' : 'var(--primary-color)';
            $status_bg = $t['status'] == 'completed' ? '#ecfdf5' : '#eff6ff';
            $vehicle_name = $t['vehicle_type'] ? str_replace('_', ' ', strtoupper($t['vehicle_type'])) : 'Unassigned';
        ?>
        <div class="glass animate-fade-in" style="padding: 1.25rem; border-radius: 1.25rem; margin-bottom: 1rem;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                <span style="font-size: 0.75rem; color: var(--text-secondary); font-weight: 600;"><?php echo date('d M • h:i A', strtotime($t['booking_time'])); ?></span>
                <span style="font-size: 0.7rem; font-weight: 700; color: <?php echo $status_color; ?>; background: <?php echo $status_bg; ?>; padding: 2px 8px; border-radius: 4px; text-transform: uppercase;">
                    <?php echo htmlspecialchars($t['status']); ?>
                </span>
            </div>
            <div style="display: flex; gap: 1rem;">
                <div style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
                    <div style="width: 8px; height: 8px; border-radius: 50%; background: var(--primary-color);"></div>
                    <div style="width: 2px; height: 16px; background: #e2e8f0;"></div>
                    <div style="width: 8px; height: 8px; border-radius: 50%; border: 2px solid var(--primary-color);"></div>
                </div>
                <div style="flex: 1;">
                    <div style="font-size: 0.875rem; font-weight: 600;"><?php echo htmlspecialchars($t['pickup_loc']); ?></div>
                    <div style="font-size: 0.875rem; font-weight: 600; margin-top: 8px;"><?php echo htmlspecialchars($t['drop_loc']); ?></div>
                </div>
                <div style="text-align: right;">
                    <div style="font-weight: 800;">Free</div>
                    <div style="font-size: 0.75rem; color: var(--text-secondary);"><?php echo htmlspecialchars($vehicle_name); ?></div>
                </div>
            </div>
            
            <?php if ($t['status'] == 'completed'): ?>
                <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #e2e8f0;">
                    <?php if (empty($t['feedback'])): ?>
                        <p style="font-size: 0.8rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--primary-color);">How was your ride?</p>
                        <form method="POST" style="display: flex; gap: 8px;">
                            <input type="hidden" name="submit_feedback" value="1">
                            <input type="hidden" name="booking_id" value="<?php echo $t['id']; ?>">
                            <input type="text" name="feedback_text" required placeholder="Write your feedback..." style="flex: 1; padding: 8px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.8rem; outline: none;">
                            <button type="submit" class="btn btn-primary" style="padding: 8px 12px; font-size: 0.8rem; height: auto;">Send</button>
                        </form>
                    <?php else: ?>
                        <div style="background: #f8fafc; padding: 10px; border-radius: 8px;">
                            <p style="font-size: 0.8rem; color: #475569;"><strong>You:</strong> <?php echo htmlspecialchars($t['feedback']); ?></p>
                            <?php if (!empty($t['admin_reply'])): ?>
                                <p style="font-size: 0.8rem; color: var(--primary-color); margin-top: 5px;"><strong>Admin Team:</strong> <?php echo htmlspecialchars($t['admin_reply']); ?></p>
                            <?php else: ?>
                                <p style="font-size: 0.75rem; color: #94a3b8; font-style: italic; margin-top: 5px;">Awaiting response...</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if(empty($trips)): ?>
            <div style="text-align:center; padding: 2rem; color: var(--text-secondary);">No trips found.</div>
        <?php endif; ?>
    </div>
</div>

<?php include $root_prefix . 'includes/footer.php'; ?>
