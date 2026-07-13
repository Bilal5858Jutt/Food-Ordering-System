<?php
/**
 * Database Connection Helper
 * Returns a configured PDO instance with prepared statements enabled by default.
 */

require_once __DIR__ . '/../config.php';

/**
 * Establish and return a database connection using PDO.
 * Uses a static variable to implement the Singleton pattern for the connection lifetime.
 * 
 * @return PDO
 */
function getDBConnection(): PDO {
    static $conn = null;

    if ($conn === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // Use true prepared statements
            ];
            $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // In development, output the raw error. In production, we would log this.
            die("Database Connection Error: " . htmlspecialchars($e->getMessage()));
        }
    }

    return $conn;
}
