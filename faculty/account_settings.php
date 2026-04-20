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

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $department = $_POST['department'];
    $password = $_POST['password'];

    try {
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name=?, phone=?, department=?, password=? WHERE id=?");
            $stmt->execute([$name, $phone, $department, $hashed, $active_user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?, phone=?, department=? WHERE id=?");
            $stmt->execute([$name, $phone, $department, $active_user_id]);
        }
        
        // Update local session caches
        if ($is_student) {
            $_SESSION['student_name'] = $name;
        } else {
            $_SESSION['faculty_name'] = $name;
        }
        $_SESSION['name'] = $name; 
        
        $message = "Account details successfully updated!";
    } catch (PDOException $e) {
        $message = "Error updating details: " . $e->getMessage();
    }
}

// Fetch current details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$active_user_id]);
$user = $stmt->fetch();

$show_nav = true;
$current_page = 'profile'; // Keep profile tab highlighted
include $root_prefix . 'includes/header.php';
?>

<div style="padding: 1.5rem; padding-bottom: 100px;">
    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem;">
        <a href="profile.php" style="background: rgba(0,0,0,0.05); padding: 8px; border-radius: 50%; color: var(--text-primary); text-decoration: none;">
            <i data-lucide="arrow-left" style="width: 20px; height: 20px;"></i>
        </a>
        <h2 style="font-size: 1.5rem; font-weight: 800; margin: 0;">Account Settings</h2>
    </div>

    <?php if ($message): ?>
        <div style="padding: 1rem; background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; border-radius: 12px; margin-bottom: 1.5rem; font-size: 0.85rem; font-weight: 600;">
            <i data-lucide="check-circle" style="width:16px; display:inline-block; vertical-align:middle; margin-right:4px;"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div class="glass" style="padding: 1.5rem; border-radius: 1.5rem; margin-bottom: 2rem;">
        <form method="POST">
            <input type="hidden" name="update_profile" value="1">
            
            <div class="input-group">
                <label class="input-label" style="font-size: 0.8rem;">Full Name</label>
                <div style="position: relative;">
                    <i data-lucide="user" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-secondary); width: 18px;"></i>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" class="input-field" style="padding-left: 45px;" required>
                </div>
            </div>

            <div class="input-group">
                <label class="input-label" style="font-size: 0.8rem;">Email Address (Read Only)</label>
                <div style="position: relative;">
                    <i data-lucide="mail" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-secondary); width: 18px;"></i>
                    <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="input-field" style="padding-left: 45px; background: rgba(0,0,0,0.02); color: var(--text-secondary);" readonly>
                </div>
            </div>

            <div class="input-group">
                <label class="input-label" style="font-size: 0.8rem;">Mobile Number</label>
                <div style="position: relative;">
                    <i data-lucide="phone" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-secondary); width: 18px;"></i>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" class="input-field" style="padding-left: 45px;" required>
                </div>
            </div>

            <div class="input-group">
                <label class="input-label" style="font-size: 0.8rem;">Department / Major</label>
                <div style="position: relative;">
                    <i data-lucide="briefcase" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-secondary); width: 18px;"></i>
                    <input type="text" name="department" value="<?php echo htmlspecialchars($user['department'] ?? ''); ?>" placeholder="e.g. Computer Science" class="input-field" style="padding-left: 45px;">
                </div>
            </div>

            <div style="border-top: 1px solid #f1f5f9; margin: 1.5rem 0;"></div>

            <div class="input-group">
                <label class="input-label" style="font-size: 0.8rem;">Change Password</label>
                <div style="position: relative;">
                    <i data-lucide="lock" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-secondary); width: 18px;"></i>
                    <input type="password" name="password" placeholder="Leave blank to keep current password" class="input-field" style="padding-left: 45px;">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 1rem;"><i data-lucide="save" style="width:18px;"></i> Update Identity Profile</button>
        </form>
    </div>
</div>

<?php include $root_prefix . 'includes/footer.php'; ?>
