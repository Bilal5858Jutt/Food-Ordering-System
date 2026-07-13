<?php
/**
 * Utility Functions File
 * Houses standard utility helpers like input sanitization, CSRF tokens, and redirection.
 */

require_once __DIR__ . '/../config.php';

/**
 * Sanitize user input to prevent XSS attacks.
 * 
 * @param string $data
 * @return string
 */
function sanitizeInput(string $data): string {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate a CSRF token and store it in the session.
 * 
 * @return string
 */
function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify if the submitted token matches the session CSRF token.
 * 
 * @param string|null $token
 * @return bool
 */
function verifyCSRFToken(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Helper to perform secure redirects relative to the application base.
 * 
 * @param string $path
 * @return void
 */
function redirect(string $path): void {
    header("Location: " . BASE_URL . ltrim($path, '/'));
    exit();
}

/**
 * Set a session flash message.
 * 
 * @param string $type ('success', 'error', 'info', 'warning')
 * @param string $message
 * @return void
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'][$type] = $message;
}

/**
 * Retrieve and clear a session flash message.
 * 
 * @param string $type
 * @return string|null
 */
function getFlash(string $type): ?string {
    if (isset($_SESSION['flash'][$type])) {
        $msg = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $msg;
    }
    return null;
}

/**
 * Format decimal to currency representation.
 * 
 * @param float $amount
 * @return string
 */
function formatPrice(float $amount): string {
    return '$' . number_format($amount, 2);
}
