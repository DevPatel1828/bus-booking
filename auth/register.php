<?php
session_start();
$root_prefix = '../';
include $root_prefix . 'includes/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $student_id = !empty($_POST['student_id']) ? $_POST['student_id'] : NULL;
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    
    // Generate 6-digit OTP
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

    if (!$pdo) {
        $error = 'Database connection failed.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Insert user as unverified
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, otp_code, is_verified) VALUES (?, ?, ?, ?, ?, ?, 0)");
            $stmt->execute([$name, $email, $phone, $password, $role, $otp]);
            $new_user_id = $pdo->lastInsertId();
            
            // Insert role-specific details
            if ($role == 'student') {
                $stmt_det = $pdo->prepare("INSERT INTO student_details (user_id, roll_no) VALUES (?, ?)");
                $stmt_det->execute([$new_user_id, $student_id]);
            } elseif ($role == 'faculty') {
                $stmt_det = $pdo->prepare("INSERT INTO faculty_details (user_id, staff_id) VALUES (?, ?)");
                $stmt_det->execute([$new_user_id, $student_id]);
            }
            
            $pdo->commit();
            
            $_SESSION['pending_user_id'] = $new_user_id;
            $_SESSION['temp_otp'] = $otp; // For demo display

            header('Location: verify_otp.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() == 23000) {
                $error = "Email or ID Number already exists.";
            } else {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}

include $root_prefix . 'includes/header.php';
?>

<div style="padding: 2rem; min-height: 100vh; display: flex; flex-direction: column; justify-content: center;">
    <div class="glass animate-fade-in" style="padding: 2.25rem; border-radius: 1.5rem;">
        <h2 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 0.5rem; text-align: center;">Join SmartRide</h2>
        <p style="color: var(--text-secondary); text-align: center; margin-bottom: 2rem;">Create your unified campus account</p>

        <?php if ($error): ?>
            <div style="background: #fee2e2; color: #ef4444; padding: 0.75rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.875rem; text-align: center;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="background: #ecfdf5; color: #10b981; padding: 0.75rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.875rem; text-align: center;">
                <?php echo $success; ?>
                <br><a href="login.php" style="font-weight: bold; color: inherit;">Login here</a>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label class="input-label">Full Name</label>
                <input type="text" name="name" class="input-field" placeholder="John Doe" required>
            </div>

            <div class="input-group">
                <label class="input-label">Email Address</label>
                <input type="email" name="email" class="input-field" placeholder="student@mit.edu" required>
            </div>

            <div class="input-group">
                <label class="input-label" for="phone">Phone Number</label>
                <input type="text" name="phone" id="phone" class="input-field" placeholder="Enter phone number" required>
            </div>

            <div class="input-group">
                <label class="input-label" for="student_id">Student / Staff ID</label>
                <input type="text" name="student_id" id="student_id" class="input-field" placeholder="e.g. MIT12345" required>
            </div>

            <div class="input-group">
                <label class="input-label" for="password">Create Password</label>
                <input type="password" name="password" class="input-field" placeholder="••••••••" required>
            </div>

            <div class="input-group">
                <label class="input-label">Join As</label>
                <select name="role" class="input-field">
                    <option value="student">Student</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>

            <div class="input-group">
                <label class="input-label">Password</label>
                <input type="password" name="password" class="input-field" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">
                <i data-lucide="user-plus" style="width: 18px; margin-right: 8px;"></i> Sign Up
            </button>
        </form>

        <p style="text-align: center; margin-top: 1.5rem; font-size: 0.875rem; color: var(--text-secondary);">
            Have an account? <a href="login.php" style="color: var(--primary-color); font-weight: 600; text-decoration: none;">Login</a>
        </p>
    </div>
</div>

<?php include $root_prefix . 'includes/footer.php'; ?>
