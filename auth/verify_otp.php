<?php
session_start();
$root_prefix = '../';
include $root_prefix . 'includes/connection.php';

if (!isset($_SESSION['pending_user_id'])) {
    header('Location: register.php');
    exit;
}

$error = '';
$pending_id = $_SESSION['pending_user_id'];
$temp_otp = $_SESSION['temp_otp'] ?? ''; // For demo display

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $entered_otp = implode('', $_POST['otp']);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$pending_id]);
    $user = $stmt->fetch();

    if ($user && $user['otp_code'] === $entered_otp) {
        // Success: Mark as verified and log in
        $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, otp_code = NULL WHERE id = ?");
        $stmt->execute([$pending_id]);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];

        unset($_SESSION['pending_user_id']);
        unset($_SESSION['temp_otp']);

        header('Location: ../student/home.php');
        exit;
    } else {
        $error = 'Invalid verification code. Please try again.';
    }
}

include $root_prefix . 'includes/header.php';
?>

<div style="padding: 2rem; min-height: 100vh; display: flex; flex-direction: column; justify-content: center; align-items: center;">
    <div class="glass animate-fade-in" style="padding: 2.5rem; border-radius: 2rem; max-width: 450px; width: 100%; text-align: center;">
        <div style="background: rgba(99, 102, 241, 0.1); width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: var(--primary-color);">
            <i data-lucide="shield-check" style="width: 32px; height: 32px;"></i>
        </div>
        
        <h2 style="font-size: 1.75rem; font-weight: 800; margin-bottom: 0.5rem;">Verify Identity</h2>
        <p style="color: var(--text-secondary); margin-bottom: 2rem;">We've sent a 6-digit code to your registered device.</p>

        <?php if ($temp_otp): ?>
            <div style="background: rgba(16, 185, 129, 0.1); color: #059669; padding: 0.75rem; border-radius: 12px; margin-bottom: 2rem; font-size: 0.875rem; border: 1px dashed #10b981;">
                <strong>Demo OTP:</strong> <span style="letter-spacing: 4px; font-weight: 800; font-family: monospace;"><?php echo $temp_otp; ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="background: #fee2e2; color: #ef4444; padding: 0.75rem; border-radius: 12px; margin-bottom: 1.5rem; font-size: 0.875rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="otp-form">
            <div style="display: flex; gap: 10px; justify-content: center; margin-bottom: 2rem;">
                <?php for($i=0; $i<6; $i++): ?>
                    <input type="text" name="otp[]" maxlength="1" class="otp-input" 
                           style="width: 45px; height: 55px; text-align: center; font-size: 1.5rem; font-weight: 800; border-radius: 12px; border: 2px solid #e2e8f0; background: white; outline: none; transition: all 0.2s;" 
                           onkeyup="moveNext(this, <?php echo $i; ?>)" required>
                <?php endfor; ?>
            </div>

            <button type="submit" class="btn btn-primary" style="padding: 1rem; border-radius: 1rem;">
                Verify & Continue
            </button>
        </form>

        <p style="margin-top: 2rem; font-size: 0.875rem; color: var(--text-secondary);">
            Didn't receive the code? <a href="#" style="color: var(--primary-color); font-weight: 600; text-decoration: none;">Resend OTP</a>
        </p>
    </div>
</div>

<script>
    function moveNext(input, index) {
        if (input.value && index < 5) {
            document.querySelectorAll('.otp-input')[index + 1].focus();
        }
    }

    // Auto-focus first input
    window.onload = () => {
        document.querySelectorAll('.otp-input')[0].focus();
        
        // Add focus styling
        document.querySelectorAll('.otp-input').forEach(input => {
            input.onfocus = () => input.style.borderColor = 'var(--primary-color)';
            input.onblur = () => input.style.borderColor = '#e2e8f0';
        });
    };
</script>

<?php include $root_prefix . 'includes/footer.php'; ?>
