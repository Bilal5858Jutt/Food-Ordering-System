<?php
/**
 * Configuration File
 * Contains application constants, session initialization, and database settings.
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'food_ordering_db');
define('DB_CHARSET', 'utf8mb4');

// Site Config
define('SITE_NAME', 'BiteRush');
define('BASE_URL', '/Course_Management/');

// Upload Config
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('PROFILE_UPLOAD_DIR', UPLOAD_DIR . 'profiles/');

// Delivery Configuration
define('DELIVERY_CHARGE', 3.50); // Flat delivery fee
define('FREE_DELIVERY_MIN', 25.00); // Free delivery minimum subtotal

// Error Reporting (Turn ON for development)
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Set default timezone
date_default_timezone_set('Asia/Karachi'); // Adjusted to user's local timezone (UTC+5)
