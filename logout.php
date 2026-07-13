<?php
/**
 * Logout Page
 * Safely destroys auth credentials and returns the user to the login screen.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';

// Destroy cookies, DB tokens and session keys
destroyAuthSession();

// Start session again for the sole purpose of storing a logout notification message
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

setFlash('success', 'You have been successfully logged out.');
redirect('login.php');
