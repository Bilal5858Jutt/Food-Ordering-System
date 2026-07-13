<?php
/**
 * Registration Page
 * Allows new customers to register.
 * Includes CSRF validation, server-side data sanity checks, email duplicate check,
 * secure password hashing, and auto-login upon successful sign-up.
 */

$pageTitle = "Sign Up";
require_once __DIR__ . '/includes/header.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/index.php' : 'index.php');
}

$name = '';
$email = '';
$phone = '';
$address = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitize Inputs
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    // 2. Validate Inputs
    if (!verifyCSRFToken($csrfToken)) {
        $error = "Security token validation failed. Please refresh and try again.";
    } elseif (empty($name) || empty($email) || empty($password) || empty($confirmPassword)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match. Please verify.";
    } else {
        $db = getDBConnection();
        
        // 3. Check if email already exists in users or admins tables
        $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ? UNION SELECT id FROM admins WHERE email = ?");
        $checkStmt->execute([$email, $email]);
        
        if ($checkStmt->fetch()) {
            $error = "This email address is already registered. Try logging in.";
        } else {
            // 4. Hash password and insert user
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $db->prepare("INSERT INTO users (name, email, password, phone, address) VALUES (?, ?, ?, ?, ?)");
            
            try {
                $insertStmt->execute([$name, $email, $hashedPassword, $phone ?: null, $address ?: null]);
                $newUserId = $db->lastInsertId();
                
                // 5. Automatically log the user in and redirect to homepage
                loginCustomer($newUserId, false);
                setFlash('success', "Registration successful! Welcome to " . SITE_NAME . ", " . htmlspecialchars($name) . "!");
                redirect('index.php');
            } catch (PDOException $e) {
                $error = "An error occurred while creating your account. Please try again later.";
            }
        }
    }
}

// Generate CSRF Token for registration form
$csrfToken = generateCSRFToken();
?>

<div class="auth-wrapper">
    <div class="card auth-card" style="max-width: 550px;">
        <div class="auth-header">
            <h2>Create Account</h2>
            <p>Join <?= SITE_NAME ?> to order the best food in town delivered straight to your door.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?= htmlspecialchars($error) ?></div>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST" novalidate>
            <!-- CSRF Hidden Input -->
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

            <!-- Full Name Input -->
            <div class="form-group">
                <label for="name">Full Name <span style="color: var(--primary);">*</span></label>
                <div class="input-group">
                    <i class="fa-solid fa-user"></i>
                    <input 
                        type="text" 
                        name="name" 
                        id="name" 
                        class="form-control" 
                        placeholder="John Doe" 
                        value="<?= htmlspecialchars($name) ?>" 
                        required
                    >
                </div>
            </div>

            <!-- Email Input -->
            <div class="form-group">
                <label for="email">Email Address <span style="color: var(--primary);">*</span></label>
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
                    >
                </div>
            </div>

            <!-- Phone & Address Row -->
            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <div class="input-group">
                        <i class="fa-solid fa-phone"></i>
                        <input 
                            type="tel" 
                            name="phone" 
                            id="phone" 
                            class="form-control" 
                            placeholder="+1234567890" 
                            value="<?= htmlspecialchars($phone) ?>"
                        >
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Delivery Address</label>
                    <div class="input-group">
                        <i class="fa-solid fa-location-dot"></i>
                        <input 
                            type="text" 
                            name="address" 
                            id="address" 
                            class="form-control" 
                            placeholder="123 Main St..." 
                            value="<?= htmlspecialchars($address) ?>"
                        >
                    </div>
                </div>
            </div>

            <!-- Password & Confirmation Row -->
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password <span style="color: var(--primary);">*</span></label>
                    <div class="input-group">
                        <i class="fa-solid fa-lock"></i>
                        <input 
                            type="password" 
                            name="password" 
                            id="password" 
                            class="form-control" 
                            placeholder="Min. 8 characters" 
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span style="color: var(--primary);">*</span></label>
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
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn" style="margin-top: 10px;">
                <i class="fa-solid fa-user-plus"></i> Register
            </button>
        </form>

        <div style="margin-top: 25px; text-align: center; font-size: 0.9rem; color: var(--text-muted);">
            Already have an account? <a href="login.php" style="font-weight: 600;">Log in</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
