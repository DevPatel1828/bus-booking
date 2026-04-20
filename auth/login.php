<?php
$root_prefix = '../';
include $root_prefix . 'includes/db.php';

// Parallel Session Check: Don't block the login page if other roles are logged in
// Only redirect if EVERY possible user-side role is already active (rare)
if (isset($_SESSION['student_user_id']) && isset($_SESSION['faculty_user_id'])) {
    header('Location: ../student/home.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    if ($email && $password) {
        if (!$pdo) {
            $error = 'Database connection failed.';
        } else {
            $stmt = $pdo->prepare("
                SELECT u.*, s.roll_no, f.staff_id 
                FROM users u 
                LEFT JOIN student_details s ON u.id = s.user_id 
                LEFT JOIN faculty_details f ON u.id = f.user_id 
                WHERE u.email = ? AND u.role IN ('student', 'faculty')
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['role'] == 'student' && !$user['roll_no']) {
                    $error = 'Student account not authorized.';
                } elseif ($user['role'] == 'faculty' && !$user['staff_id']) {
                    $error = 'Faculty credentials not verified.';
                } else {
                    if ($user['is_verified'] == 0) {
                        $_SESSION['pending_user_id'] = $user['id'];
                        header('Location: verify_otp.php');
                        exit;
                    }
                    
                    // DECOUPLED STORAGE: The core fix for parallel user sessions
                    if ($user['role'] == 'student') {
                        $_SESSION['student_user_id'] = $user['id'];
                        $_SESSION['student_name'] = $user['name'];
                        $_SESSION['student_role'] = 'student';
                        $_SESSION['student_id_no'] = $user['roll_no'];
                        // Set standard role to student for immediate redirection context
                        $_SESSION['role'] = 'student'; 
                    } else {
                        $_SESSION['faculty_user_id'] = $user['id'];
                        $_SESSION['faculty_name'] = $user['name'];
                        $_SESSION['faculty_role'] = 'faculty';
                        $_SESSION['faculty_id_no'] = $user['staff_id'];
                        // Set standard role to faculty for immediate redirection context
                        $_SESSION['role'] = 'faculty';
                    }

                    // Global session ID still tracks whichever was logged in LAST
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['name'] = $user['name'];

                    // SECURITY: Regenerate session ID to prevent fixation attacks
                    session_regenerate_id(true);

                    $target_dir = ($user['role'] == 'student') ? 'student' : 'faculty';
                    header("Location: ../$target_dir/home.php");
                    exit;
                }
            } else {
                $error = 'Invalid email or password.';
            }
        }
    } else {
        $error = 'Please enter all fields.';
    }
}

include $root_prefix . 'includes/header.php';
?>

<div style="padding: 2rem; min-height: 100vh; display: flex; flex-direction: column; justify-content: center;">
    <div class="glass" style="padding: 2rem; border-radius: 1.5rem; box-shadow: var(--shadow-lg); background: rgba(255,255,255,0.85);">
        <h2 style="font-size: 1.5rem; font-weight: bold; margin-bottom: 0.5rem; text-align: center;">Welcome Back</h2>
        <p style="color: var(--text-secondary); text-align: center; margin-bottom: 2rem;">Login to MIT SmartRide</p>

        <?php if ($error): ?>
            <div style="background: #fee2e2; color: #ef4444; padding: 0.75rem; border-radius: var(--radius-md); margin-bottom: 1rem; font-size: 0.875rem; text-align: center;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="input-group">
                <label class="input-label">Email / Student ID</label>
                <input type="text" name="email" class="input-field" placeholder="Enter your email" required>
            </div>

            <div class="input-group">
                <label class="input-label">Password</label>
                <input type="password" name="password" class="input-field" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">
                <i data-lucide="log-in" style="width: 18px; margin-right: 8px;"></i> Login
            </button>
        </form>

        <p style="text-align: center; margin-top: 1.5rem; font-size: 0.875rem; color: var(--text-secondary);">
            Don't have an account? <a href="register.php" style="color: var(--primary-color); font-weight: 600; text-decoration: none;">Sign Up</a>
        </p>
        
        <p style="text-align: center; margin-top: 1rem; font-size: 0.875rem; display: flex; justify-content: center; gap: 1rem;">
             <a href="driver_login.php" style="color: var(--text-secondary); text-decoration: underline;">Driver Portal</a>
             <span style="color: var(--text-secondary);">|</span>
             <a href="admin_login.php" style="color: var(--text-secondary); text-decoration: underline;">Admin Portal</a>
        </p>
    </div>
</div>

<?php include $root_prefix . 'includes/footer.php'; ?>
