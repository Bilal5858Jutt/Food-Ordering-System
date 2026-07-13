<?php
/**
 * Authentication Helper Functions
 * Handles session-based authentication, role check permissions, and secure "Remember Me" cookie logic.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Try to auto-login via remember-me cookie if not logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    checkRememberMe();
}

/**
 * Log in a customer.
 */
function loginCustomer(int $userId, bool $remember = false): void {
    $_SESSION['user_id'] = $userId;
    $_SESSION['role'] = 'customer';
    
    if ($remember) {
        setRememberMeCookie($userId, 'customer');
    }
}

/**
 * Log in an admin.
 */
function loginAdmin(int $adminId, bool $remember = false): void {
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['role'] = 'admin';
    
    if ($remember) {
        setRememberMeCookie($adminId, 'admin');
    }
}

/**
 * Check if any user (customer or admin) is logged in.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) || isset($_SESSION['admin_id']);
}

/**
 * Check if logged-in user is an admin.
 */
function isAdmin(): bool {
    return isset($_SESSION['admin_id']) && $_SESSION['role'] === 'admin';
}

/**
 * Check if logged-in user is a customer.
 */
function isCustomer(): bool {
    return isset($_SESSION['user_id']) && $_SESSION['role'] === 'customer';
}

/**
 * Require customer role; redirect to login if unauthorized.
 */
function requireCustomer(): void {
    if (!isCustomer()) {
        setFlash('error', 'Please log in to continue.');
        redirect('login.php');
    }
}

/**
 * Require admin role; redirect to login if unauthorized.
 */
function requireAdmin(): void {
    if (!isAdmin()) {
        setFlash('error', 'Access denied. Administrator privileges required.');
        redirect('login.php');
    }
}

/**
 * Get details of currently logged-in user (customer or admin).
 */
function getCurrentUser(): ?array {
    $db = getDBConnection();
    if (isCustomer()) {
        $stmt = $db->prepare("SELECT id, name, email, phone, address FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch() ?: null;
    } elseif (isAdmin()) {
        $stmt = $db->prepare("SELECT id, username, email, name FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        return $stmt->fetch() ?: null;
    }
    return null;
}

/**
 * Set remember-me cookie securely.
 */
function setRememberMeCookie(int $id, string $role): void {
    $token = bin2hex(random_bytes(32));
    $hashedToken = hash('sha256', $token);
    
    $db = getDBConnection();
    if ($role === 'admin') {
        $stmt = $db->prepare("UPDATE admins SET remember_token = ? WHERE id = ?");
    } else {
        $stmt = $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
    }
    $stmt->execute([$hashedToken, $id]);
    
    // Cookie format: id:token:role
    $cookieValue = "$id:$token:$role";
    // Set for 30 days
    setcookie(
        'remember_me',
        $cookieValue,
        time() + (86400 * 30),
        '/',
        '',
        false, // Set to true if running over HTTPS
        true   // HTTPOnly flag to block JS access
    );
}

/**
 * Process cookie check to automatically restore sessions.
 */
function checkRememberMe(): void {
    if (empty($_COOKIE['remember_me'])) {
        return;
    }
    
    $parts = explode(':', $_COOKIE['remember_me']);
    if (count($parts) !== 3) {
        return;
    }
    
    list($id, $token, $role) = $parts;
    $hashedToken = hash('sha256', $token);
    $db = getDBConnection();
    
    if ($role === 'admin') {
        $stmt = $db->prepare("SELECT id, remember_token FROM admins WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        
        if ($user && $user['remember_token'] && hash_equals($user['remember_token'], $hashedToken)) {
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['role'] = 'admin';
        }
    } else {
        $stmt = $db->prepare("SELECT id, remember_token FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        
        if ($user && $user['remember_token'] && hash_equals($user['remember_token'], $hashedToken)) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = 'customer';
        }
    }
}

/**
 * Securely clear remember-me cookies and clear session parameters.
 */
function destroyAuthSession(): void {
    $db = getDBConnection();
    
    if (isCustomer()) {
        $stmt = $db->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } elseif (isAdmin()) {
        $stmt = $db->prepare("UPDATE admins SET remember_token = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
    }
    
    // Clear cookie
    if (isset($_COOKIE['remember_me'])) {
        setcookie('remember_me', '', time() - 3600, '/');
    }
    
    // Unset sessions
    unset($_SESSION['user_id']);
    unset($_SESSION['admin_id']);
    unset($_SESSION['role']);
    
    // Destroy the entire session
    session_destroy();
}
