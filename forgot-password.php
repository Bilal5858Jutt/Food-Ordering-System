<?php
/**
 * Forgot Password Page
 * Implements a secure local developer simulator for password recovery.
 * Step 1: Verify the email exists in the database.
 * Step 2: Prompt the user to enter a new password (simulated reset token loop).
 * Step 3: Update the password securely using bcrypt hashing.
 */

$pageTitle = "Reset Password";
require_once __DIR__ . '/includes/header.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/index.php' : 'index.php');
}

$email = '';
$error = '';
$success = '';
$step = 1; // Step 1: Input Email, Step 2: Input New Password, Step 3: Done

// Ensure session tracker for reset flow is active
if (!isset($_SESSION['reset_flow'])) {
    $_SESSION['reset_flow'] = [
        'email' => '',
        'role' => '',
        'verified' => false
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrfToken)) {
        $error = "Security token validation failed. Please refresh and try again.";
    } else {
        $db = getDBConnection();

        // Handle Step 1: Verify Email
        if (isset($_POST['verify_email'])) {
            $email = sanitizeInput($_POST['email'] ?? '');
            
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } else {
                // Check Admins
                $stmt = $db->prepare("SELECT id, name FROM admins WHERE email = ?");
                $stmt->execute([$email]);
                $admin = $stmt->fetch();
                
                if ($admin) {
                    $_SESSION['reset_flow'] = [
                        'email' => $email,
                        'role' => 'admin',
                        'verified' => true
                    ];
                } else {
                    // Check Customers
                    $stmt = $db->prepare("SELECT id, name FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    $user = $stmt->fetch();
                    
                    if ($user) {
                        $_SESSION['reset_flow'] = [
                            'email' => $email,
                            'role' => 'customer',
                            'verified' => true
                        ];
                    }
                }
                
                if ($_SESSION['reset_flow']['verified']) {
                    $success = "Email verified! Since SMTP is not configured in this local environment, we have simulated a reset token. Please enter your new password below.";
                    $step = 2;
                } else {
                    $error = "We couldn't find an account associated with that email address.";
                }
            }
        }
        
        // Handle Step 2: Reset Password
        elseif (isset($_POST['reset_password'])) {
            if (!$_SESSION['reset_flow']['verified']) {
                $error = "Session expired or invalid. Please start over.";
                $step = 1;
            } else {
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';
                
                if (strlen($newPassword) < 8) {
                    $error = "Password must be at least 8 characters long.";
                    $step = 2;
                } elseif ($newPassword !== $confirmPassword) {
                    $error = "Passwords do not match. Please verify.";
                    $step = 2;
                } else {
                    // Save new password
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $targetEmail = $_SESSION['reset_flow']['email'];
                    
                    if ($_SESSION['reset_flow']['role'] === 'admin') {
                        $updateStmt = $db->prepare("UPDATE admins SET password = ? WHERE email = ?");
                    } else {
                        $updateStmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
                    }
                    
                    if ($updateStmt->execute([$hashedPassword, $targetEmail])) {
                        $success = "Password updated successfully! You can now log in with your new credentials.";
                        $step = 3;
                        // Reset flow tracking variables
                        $_SESSION['reset_flow'] = [
                            'email' => '',
                            'role' => '',
                            'verified' => false
                        ];
                    } else {
                        $error = "Failed to update password. Please try again.";
                        $step = 2;
                    }
                }
            }
        }
    }
} else {
    // If accessing via GET, reset the flow to step 1
    $_SESSION['reset_flow'] = [
        'email' => '',
        'role' => '',
        'verified' => false
    ];
}

$csrfToken = generateCSRFToken();
?>

<div class="auth-wrapper">
    <div class="card auth-card">
        <div class="auth-header">
            <h2>Reset Password</h2>
            <?php if ($step == 1): ?>
                <p>Enter your email to locate your account and reset your credentials.</p>
            <?php elseif ($step == 2): ?>
                <p>Provide a new secure password for your account.</p>
            <?php else: ?>
                <p>Your password reset process is complete.</p>
            <?php endif; ?>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?= htmlspecialchars($error) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <div><?= htmlspecialchars($success) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($step == 1): ?>
            <!-- STEP 1 FORM: VERIFY EMAIL -->
            <form action="forgot-password.php" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <div class="form-group">
                    <label for="email">Account Email Address</label>
                    <div class="input-group">
                        <i class="fa-solid fa-envelope"></i>
                        <input 
                            type="email" 
                            name="email" 
                            id="email" 
                            class="form-control" 
                            placeholder="john@example.com" 
                            value="<?= htmlspecialchars($email) ?>" 
                            required
                            autofocus
                        >
                    </div>
                </div>
                <button type="submit" name="verify_email" class="btn">
                    <i class="fa-solid fa-magnifying-glass"></i> Find Account
                </button>
            </form>
            
        <?php elseif ($step == 2): ?>
            <!-- STEP 2 FORM: ENTER NEW PASSWORD -->
            <form action="forgot-password.php" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <div class="input-group">
                        <i class="fa-solid fa-lock"></i>
                        <input 
                            type="password" 
                            name="new_password" 
                            id="new_password" 
                            class="form-control" 
                            placeholder="Min. 8 characters" 
                            required
                            autofocus
                        >
                    </div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="input-group">
                        <i class="fa-solid fa-circle-check"></i>
                        <input 
                            type="password" 
                            name="confirm_password" 
                            id="confirm_password" 
                            class="form-control" 
                            placeholder="Re-enter password" 
                            required
                        >
                    </div>
                </div>
                <button type="submit" name="reset_password" class="btn">
                    <i class="fa-solid fa-key"></i> Update Password
                </button>
            </form>
            
        <?php else: ?>
            <!-- STEP 3 COMPLETE -->
            <div style="margin-top: 20px;">
                <a href="login.php" class="btn">
                    <i class="fa-solid fa-right-to-bracket"></i> Go to Login
                </a>
            </div>
        <?php endif; ?>

        <?php if ($step < 3): ?>
            <div style="margin-top: 25px; text-align: center; font-size: 0.9rem; color: var(--text-muted);">
                Remembered password? <a href="login.php" style="font-weight: 600;">Log in here</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
