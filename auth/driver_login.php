<?php
session_start();
$root_prefix = '../';
if (isset($_SESSION['driver_user_id'])) { header('Location: ../driver/driver_dashboard.php'); exit; }

include $root_prefix . 'includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if ($email && $password) {
        if (!$pdo) {
            $error = 'Database connection failed. Please ensure you have imported db.sql into PHPMyAdmin and your credentials in includes/db.php are correct.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'driver'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['driver_user_id'] = $user['id'];
                $_SESSION['driver_name'] = $user['name'];
                $_SESSION['driver_role'] = $user['role'];

                header('Location: ../driver/driver_dashboard.php');
                exit;
            } else {
                $error = 'Invalid email or password for Driver role.';
            }
        }
    } else {
        $error = 'Please enter all fields.';
    }
}

include $root_prefix . 'includes/header.php';
?>

<div style="padding: 2rem; min-height: 100vh; display: flex; flex-direction: column; justify-content: center;">
    <div class="glass" style="padding: 2.5rem; border-radius: 1.5rem; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); max-width: 400px; margin: 0 auto; width: 100%; border: 1px solid rgba(255, 255, 255, 0.1); background: rgba(15, 23, 42, 0.8);">
        <div style="display: flex; justify-content: center; margin-bottom: 1.5rem;">
            <div style="width: 64px; height: 64px; border-radius: 16px; background: rgba(34, 197, 94, 0.2); display: flex; align-items: center; justify-content: center;">
                <i data-lucide="navigation" style="width: 32px; height: 32px; color: #4ade80;"></i>
            </div>
        </div>
        
        <h2 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 0.5rem; text-align: center; color: white;">Driver Portal</h2>
        <p style="color: #94a3b8; text-align: center; margin-bottom: 2rem; font-size: 0.875rem;">Access your routing dashboard</p>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.1); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.2); padding: 0.75rem; border-radius: 12px; margin-bottom: 1.5rem; font-size: 0.875rem; text-align: center;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div style="margin-bottom: 1.25rem;">
                <label style="display: block; font-size: 0.75rem; font-weight: 700; margin-bottom: 0.5rem; color: #cbd5e1; text-transform: uppercase; letter-spacing: 0.05em;">Email Address</label>
                <div style="position: relative;">
                    <i data-lucide="user" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 18px; color: #64748b;"></i>
                    <input type="text" name="email" placeholder="driver@mit.edu" required style="width: 100%; padding: 0.875rem 1rem 0.875rem 2.5rem; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; background: rgba(0,0,0,0.2); color: white; outline: none; transition: all 0.2s; font-size: 0.875rem;">
                </div>
            </div>

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; font-size: 0.75rem; font-weight: 700; margin-bottom: 0.5rem; color: #cbd5e1; text-transform: uppercase; letter-spacing: 0.05em;">Password</label>
                <div style="position: relative;">
                    <i data-lucide="lock" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 18px; color: #64748b;"></i>
                    <input type="password" name="password" placeholder="••••••••" required style="width: 100%; padding: 0.875rem 1rem 0.875rem 2.5rem; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; background: rgba(0,0,0,0.2); color: white; outline: none; transition: all 0.2s; font-size: 0.875rem;">
                </div>
            </div>

            <button type="submit" style="width: 100%; padding: 1rem; background: linear-gradient(135deg, #16a34a, #15803d); color: white; border: none; border-radius: 12px; font-weight: 700; font-size: 0.875rem; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 14px 0 rgba(22, 163, 74, 0.39);">
                Login to Drive
                <i data-lucide="arrow-right" style="width: 18px;"></i>
            </button>
        </form>

        <p style="text-align: center; margin-top: 1.5rem; font-size: 0.875rem;">
             <a href="login.php" style="color: #94a3b8; text-decoration: none; transition: color 0.2s;">← Back to Student Login</a>
        </p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const header = document.querySelector('header');
        if (header) header.style.display = 'none';
        
        const container = document.querySelector('.container');
        if (container) {
            container.style.background = 'transparent';
            container.style.backdropFilter = 'none';
            container.style.maxWidth = '100%';
        }
    });
</script>

<?php include $root_prefix . 'includes/footer.php'; ?>
