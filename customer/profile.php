<?php
/**
 * Customer Profile Management Controller
 * Permits logged-in users to update their delivery details, phone coordinates,
 * email configurations, or set a new password.
 */

$pageTitle = "My Profile";
require_once __DIR__ . '/../includes/header.php';

// Route Guard: Require customer role
requireCustomer();

// Ensure profile upload directory exists
if (!is_dir(PROFILE_UPLOAD_DIR)) {
    mkdir(PROFILE_UPLOAD_DIR, 0777, true);
}

$db = getDBConnection();
$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch fresh details from DB
try {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    $user = null;
    $error = "Failed to load profile details.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitize input
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';
    $profileImageName = $user['profile_image'] ?? null;

    if (isset($_POST['delete_account'])) {
        if (!verifyCSRFToken($csrfToken)) {
            $error = "Security token mismatch. Please try again.";
        } else {
            try {
                if (!empty($user['profile_image']) && file_exists(PROFILE_UPLOAD_DIR . $user['profile_image'])) {
                    unlink(PROFILE_UPLOAD_DIR . $user['profile_image']);
                }

                $deleteStmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $deleteStmt->execute([$userId]);

                destroyAuthSession();
                setFlash('success', 'Your account has been deleted successfully.');
                redirect('index.php');
            } catch (PDOException $e) {
                $error = 'Unable to delete your account at this time.';
            }
        }
    } else {
        // 2. Validations
        if (!verifyCSRFToken($csrfToken)) {
            $error = "Security token mismatch. Please try again.";
        } elseif (empty($name) || empty($email)) {
            $error = "Name and Email fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (!empty($newPassword) && strlen($newPassword) < 8) {
            $error = "New password must be at least 8 characters long.";
        } elseif (!empty($newPassword) && $newPassword !== $confirmPassword) {
            $error = "New passwords do not match. Please verify.";
        } else {
            try {
                // Check if email belongs to someone else
                $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ? UNION SELECT id FROM admins WHERE email = ?");
                $checkStmt->execute([$email, $userId, $email]);
                
                if ($checkStmt->fetch()) {
                    $error = "This email address is already in use by another account.";
                } else {
                    // Handle profile image upload
                    if (!empty($_FILES['profile_image']['name'])) {
                        $file = $_FILES['profile_image'];
                        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                        if (!in_array($fileExt, $allowedExtensions)) {
                            $error = 'Invalid profile image format. Allowed: JPG, JPEG, PNG, GIF, WEBP.';
                        } elseif ($file['size'] > 2 * 1024 * 1024) {
                            $error = 'Profile image size must be under 2MB.';
                        } else {
                            $newImageName = uniqid('profile_', true) . '.' . $fileExt;
                            if (move_uploaded_file($file['tmp_name'], PROFILE_UPLOAD_DIR . $newImageName)) {
                                if (!empty($profileImageName) && file_exists(PROFILE_UPLOAD_DIR . $profileImageName)) {
                                    unlink(PROFILE_UPLOAD_DIR . $profileImageName);
                                }
                                $profileImageName = $newImageName;
                            } else {
                                $error = 'Unable to upload profile picture. Please try again.';
                            }
                        }
                    }

                    if (empty($error)) {
                        if (!empty($newPassword)) {
                            $hashedPass = password_hash($newPassword, PASSWORD_DEFAULT);
                            $updateStmt = $db->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, profile_image = ?, password = ? WHERE id = ?");
                            $updateParams = [$name, $email, $phone ?: null, $address ?: null, $profileImageName, $hashedPass, $userId];
                        } else {
                            $updateStmt = $db->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, profile_image = ? WHERE id = ?");
                            $updateParams = [$name, $email, $phone ?: null, $address ?: null, $profileImageName, $userId];
                        }

                        $updateStmt->execute($updateParams);
                        setFlash('success', 'Profile details updated successfully!');
                        redirect('customer/profile.php');
                    }
                }
            } catch (PDOException $e) {
                $error = "Database error during profile update: " . $e->getMessage();
            }
        }
    }
}

$csrfToken = generateCSRFToken();
?>

<div style="max-width: 700px; margin: 40px auto 0 auto; animation: fadeIn 0.4s ease;">
    <div class="auth-header" style="text-align: left; margin-bottom: 25px;">
        <h2 style="font-size: 2rem;"><i class="fa-solid fa-user-gear" style="color: var(--primary); margin-right: 10px;"></i> My Profile Settings</h2>
        <p>Edit your delivery coordinates, contact parameters, and password security.</p>
    </div>

    <div class="card">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><?= htmlspecialchars($error) ?></div>
            </div>
        <?php endif; ?>

        <form action="profile.php" method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

            <!-- Name and Email Row -->
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Full Name <span style="color: var(--primary);">*</span></label>
                    <div class="input-group">
                        <i class="fa-solid fa-user"></i>
                        <input 
                            type="text" 
                            name="name" 
                            id="name" 
                            class="form-control" 
                            value="<?= htmlspecialchars($user['name'] ?? '') ?>" 
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address <span style="color: var(--primary);">*</span></label>
                    <div class="input-group">
                        <i class="fa-solid fa-envelope"></i>
                        <input 
                            type="email" 
                            name="email" 
                            id="email" 
                            class="form-control" 
                            value="<?= htmlspecialchars($user['email'] ?? '') ?>" 
                            required
                        >
                    </div>
                </div>
            </div>

            <!-- Phone and Address Row -->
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
                            placeholder="Enter phone number"
                            value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="address">Default Delivery Address</label>
                    <div class="input-group">
                        <i class="fa-solid fa-location-dot"></i>
                        <input 
                            type="text" 
                            name="address" 
                            id="address" 
                            class="form-control" 
                            placeholder="Enter house, street, city details"
                            value="<?= htmlspecialchars($user['address'] ?? '') ?>"
                        >
                    </div>
                </div>
            </div>

            <div class="form-row" style="align-items: flex-end; gap: 18px;">
                <div class="form-group" style="flex: 1;">
                    <label for="profile_image">Profile Picture</label>
                    <div class="input-group">
                        <i class="fa-solid fa-image"></i>
                        <input
                            type="file"
                            name="profile_image"
                            id="profile_image"
                            class="form-control"
                            accept="image/jpeg,image/png,image/gif,image/webp"
                        >
                    </div>
                    <small style="color: var(--text-muted); display: block; margin-top: 6px;">Max size 2MB. JPG, PNG, GIF, WEBP.</small>
                </div>
                <div class="form-group" style="max-width: 180px; text-align: center;">
                    <label>Current Image</label>
                    <div style="border-radius: 14px; overflow: hidden; border: 1px solid var(--glass-border); background: #fff; padding: 6px;">
                        <?php if (!empty($user['profile_image']) && file_exists(PROFILE_UPLOAD_DIR . $user['profile_image'])): ?>
                            <img src="<?= BASE_URL . 'uploads/' . htmlspecialchars($user['profile_image']) ?>" alt="Profile Image" style="width:100%; height:auto; display:block;">
                        <?php else: ?>
                            <div style="min-height: 98px; display:flex; align-items:center; justify-content:center; color: var(--text-muted); font-size: 0.9rem;">No photo yet</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <hr style="border: 0; height: 1px; background: var(--glass-border); margin: 30px 0;">
            
            <h3 style="font-size: 1.15rem; margin-bottom: 20px; font-weight: 600;"><i class="fa-solid fa-shield-halved" style="color: var(--secondary); margin-right: 8px;"></i> Change Password (Optional)</h3>
            <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 20px; margin-top: -15px;">Leave fields blank if you do not want to alter your password.</p>

            <!-- Password Fields -->
            <div class="form-row">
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
                        >
                    </div>
                </div>
            </div>

            <button type="submit" class="btn" style="margin-top: 15px; background: var(--primary);">
                <i class="fa-solid fa-floppy-disk"></i> Save Profile Modifications
            </button>
        </form>

        <form action="profile.php" method="POST" style="margin-top: 16px;" onsubmit="return confirm('Are you sure you want to delete your account? This action cannot be undone.');">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <button type="submit" name="delete_account" class="btn btn-secondary" style="background:#ff4757; border-color: rgba(255,71,87,0.4);">
                <i class="fa-solid fa-user-xmark"></i> Delete My Account
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
