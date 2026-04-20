<?php
$root_prefix = '../';
include $root_prefix . 'includes/db.php';
if (isset($_SESSION['admin_user_id'])) { header('Location: ../admin/admin_dashboard.php'); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role = 'admin';

    if ($email && $password) {
        if (!$pdo) {
            $error = 'Database connection failed. Please ensure you have imported db.sql into PHPMyAdmin and your credentials in includes/db.php are correct.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
            $stmt->execute([$email, $role]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['admin_user_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['admin_role'] = $user['role'];

                header('Location: ../admin/admin_dashboard.php');
                exit;
            } else {
                $error = 'Invalid admin email or password.';
            }
        }
    } else {
        $error = 'Please enter all fields.';
    }
}

include $root_prefix . 'includes/header.php';
?>

<div style="padding: 2rem; min-height: 100vh; display: flex; flex-direction: column; justify-content: center; background: transparent;">
    <div class="glass" style="padding: 2.5rem; border-radius: 1.5rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); max-width: 400px; margin: 0 auto; width: 100%; border: 1px solid rgba(255, 255, 255, 0.1); background: rgba(30, 41, 59, 0.7);">
        <div style="display: flex; justify-content: center; margin-bottom: 1.5rem;">
            <div style="width: 64px; height: 64px; border-radius: 16px; background: rgba(59, 130, 246, 0.2); display: flex; align-items: center; justify-content: center;">
                <i data-lucide="shield-check" style="color: #60a5fa; width: 32px; height: 32px;"></i>
            </div>
        </div>
        
        <h2 style="font-size: 1.75rem; font-weight: bold; margin-bottom: 0.5rem; text-align: center; color: white;">Admin Security Login</h2>
        <p style="color: #94a3b8; text-align: center; margin-bottom: 2rem; font-size: 0.875rem;">Authorized personnel only</p>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.1); color: #fca5a5; padding: 0.75rem; border-radius: var(--radius-md); margin-bottom: 1rem; font-size: 0.875rem; text-align: center; border: 1px solid rgba(239, 68, 68, 0.3);">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label class="input-label" style="color: #cbd5e1;">Admin Email Address</label>
                <input type="email" name="email" class="input-field" placeholder="admin@mit.edu" required style="background: rgba(15, 23, 42, 0.6); color: white; border-color: rgba(255,255,255,0.1);">
            </div>

            <div class="input-group">
                <label class="input-label" style="color: #cbd5e1;">Master Password</label>
                <input type="password" name="password" class="input-field" placeholder="••••••••" required style="background: rgba(15, 23, 42, 0.6); color: white; border-color: rgba(255,255,255,0.1);">
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 1rem; width: 100%; background: #2563eb; padding: 0.875rem;">
                <i data-lucide="lock" style="width: 18px; margin-right: 8px;"></i> Access Mainframe
            </button>
        </form>

        <p style="text-align: center; margin-top: 2rem; font-size: 0.875rem;">
             <a href="login.php" style="color: #64748b; text-decoration: underline;">Return to Standard Login</a>
        </p>
    </div>
</div>

<?php 
// Disable standard header nav here by adding JS to hide it, since it's a security portal
?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const header = document.querySelector('header');
        if (header) header.style.display = 'none';
        
        // Remove solid container forces to allow Unsplash template
        const container = document.querySelector('.container');
        if (container) {
            container.style.background = 'transparent';
            container.style.backdropFilter = 'none';
            container.style.maxWidth = '100%';
        }
    });
</script>

<?php include $root_prefix . 'includes/footer.php'; ?>
