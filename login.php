<?php
/**
 * Login Page
 * Supports auto-detection login for both Admins (via username or email) and Customers (via email).
 * Employs CSRF token protection, password hashing verification, and remember-me persistence.
 */

$pageTitle = "Login";
require_once __DIR__ . '/includes/header.php';

// Redirect to respective sections if already logged in
if (isAdmin()) {
    redirect('admin/index.php');
} elseif (isCustomer()) {
    redirect('index.php');
}

$emailOrUsername = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitize Inputs
    $emailOrUsername = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember_me']);
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    // 2. Validate Token & Fields
    if (!verifyCSRFToken($csrfToken)) {
        $error = "Security token validation failed. Please refresh and try again.";
    } elseif (empty($emailOrUsername) || empty($password)) {
        $error = "Please fill in all required credentials.";
    } else {
        $db = getDBConnection();
        
        // 3. Attempt Admin Login first (Check by username or email)
        $adminStmt = $db->prepare("SELECT id, password, name FROM admins WHERE username = ? OR email = ?");
        $adminStmt->execute([$emailOrUsername, $emailOrUsername]);
        $admin = $adminStmt->fetch();
        
        if ($admin && password_verify($password, $admin['password'])) {
            loginAdmin($admin['id'], $remember);
            setFlash('success', "Welcome back, Admin {$admin['name']}!");
            redirect('admin/index.php');
        }
        
        // 4. Attempt Customer Login (Check by email)
        $userStmt = $db->prepare("SELECT id, password, name FROM users WHERE email = ?");
        $userStmt->execute([$emailOrUsername]);
        $user = $userStmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            loginCustomer($user['id'], $remember);
            setFlash('success', "Welcome back, {$user['name']}!");
            redirect('index.php');
        }
        
        // 5. Authentication Failure
        $error = "Incorrect email/username or password. Please try again.";
    }
}

// Generate CSRF Token for the login form
$csrfToken = generateCSRFToken();
?>

<div class="auth-wrapper">
    <div class="card auth-card">
        <div class="auth-header">
            <h2>Welcome Back</h2>
            <p>Log in to manage orders, browse dishes, or check out.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?= htmlspecialchars($error) ?></div>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" novalidate>
            <!-- CSRF Hidden Input -->
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

            <!-- Email / Username Input -->
            <div class="form-group">
                <label for="email">Email or Username</label>
                <div class="input-group">
                    <i class="fa-solid fa-envelope"></i>
                    <input 
                        type="text" 
                        name="email" 
                        id="email" 
                        class="form-control" 
                        placeholder="Enter email or username" 
                        value="<?= htmlspecialchars($emailOrUsername) ?>" 
                        required
                        autofocus
                    >
                </div>
            </div>

            <!-- Password Input -->
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-group">
                    <i class="fa-solid fa-lock"></i>
                    <input 
                        type="password" 
                        name="password" 
                        id="password" 
                        class="form-control" 
                        placeholder="Enter password" 
                        required
                    >
                </div>
            </div>

            <!-- Options (Remember Me & Forgot Password) -->
            <div class="form-options">
                <label class="checkbox-container">
                    <input type="checkbox" name="remember_me" id="remember_me" <?= isset($_POST['remember_me']) ? 'checked' : '' ?>>
                    Remember Me
                </label>
                <a href="forgot-password.php">Forgot Password?</a>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn">
                <i class="fa-solid fa-right-to-bracket"></i> Log In
            </button>
        </form>

        <div style="margin-top: 25px; text-align: center; font-size: 0.9rem; color: var(--text-muted);">
            Don't have an account? <a href="register.php" style="font-weight: 600;">Join now</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
