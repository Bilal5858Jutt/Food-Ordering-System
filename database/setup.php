<?php
/**
 * Database Setup Script
 * Automates the creation of the database and tables, and imports sample data.
 * Displays a premium UI wrapper when accessed via browser.
 */

require_once __DIR__ . '/../config.php';

$message = "";
$status = "";
$statements_executed = 0;

if (isset($_POST['install'])) {
    try {
        // 1. Connect to MySQL server (without specifying DB to ensure it is created if missing)
        $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        // 2. Create the Database if not exists
        $conn->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->exec("USE `" . DB_NAME . "`");
        
        // 3. Read the schema.sql file
        $schemaPath = __DIR__ . '/schema.sql';
        if (!file_exists($schemaPath)) {
            throw new Exception("schema.sql file not found at: " . $schemaPath);
        }
        
        $sqlContent = file_get_contents($schemaPath);
        
        // Remove comments
        $sqlContent = preg_replace('/--.*\n/', '', $sqlContent);
        
        // Split statements by semicolon followed by a newline boundary
        $statements = preg_split('/;\s*[\r\n]+/', $sqlContent);
        
        $conn->beginTransaction();
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                $conn->exec($statement);
                $statements_executed++;
            }
        }
        $conn->commit();
        
        $status = "success";
        $message = "Database and tables created successfully! Imported 8 tables and sample records.";
    } catch (Exception $e) {
        if (isset($conn) && $conn->inTransaction()) {
            $conn->rollBack();
        }
        $status = "error";
        $message = "Database setup failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - <?= SITE_NAME ?></title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #ff4757;
            --primary-hover: #e84118;
            --dark: #2f3542;
            --light: #f1f2f6;
            --success: #2ed573;
            --danger: #ff4757;
            --glass-bg: rgba(255, 255, 255, 0.08);
            --glass-border: rgba(255, 255, 255, 0.1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Outfit', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #1e1e2f 0%, #0f0f16 100%);
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .setup-container {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            text-align: center;
            backdrop-filter: blur(16px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            transition: all 0.3s ease;
        }

        .logo {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }

        .logo span {
            color: #ffffff;
        }

        .title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: #ffffff;
        }

        .description {
            font-size: 0.95rem;
            color: rgba(255, 255, 255, 0.7);
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .db-info {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 30px;
            text-align: left;
            border-left: 4px solid var(--primary);
        }

        .db-info p {
            margin: 8px 0;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.85);
        }

        .db-info strong {
            color: var(--primary);
        }

        .btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 14px 28px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 12px;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 8px 16px rgba(255, 71, 87, 0.25);
        }

        .btn:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 12px 20px rgba(255, 71, 87, 0.35);
        }

        .btn:active {
            transform: translateY(0);
        }

        .alert {
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 30px;
            text-align: left;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .alert-success {
            background: rgba(46, 213, 115, 0.15);
            border: 1px solid var(--success);
            color: #d2f8e1;
        }

        .alert-error {
            background: rgba(255, 71, 87, 0.15);
            border: 1px solid var(--danger);
            color: #ffd2d5;
        }

        .alert i {
            margin-top: 3px;
            font-size: 1.2rem;
        }

        .alert-success i {
            color: var(--success);
        }

        .alert-error i {
            color: var(--danger);
        }

        .action-links {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .action-links a {
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s ease;
        }

        .action-links a:hover {
            color: var(--primary);
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="logo"><i class="fa-solid fa-fire"></i> <?= SITE_NAME ?></div>
        <div class="title">Database Installer Wizard</div>
        <p class="description">
            Welcome to the configuration wizard. This tool will initialize your MySQL database, create tables, and populate the system with premium sample food items, categories, and test user profiles.
        </p>

        <?php if ($status === 'success'): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <div>
                    <strong>Success!</strong><br>
                    <?= htmlspecialchars($message) ?><br>
                    <small>Executed statements: <?= $statements_executed ?></small>
                </div>
            </div>
            <div class="action-links">
                <a href="../login.php"><i class="fa-solid fa-right-to-bracket"></i> Go to Login</a>
                <span>|</span>
                <a href="../index.php"><i class="fa-solid fa-house"></i> View Storefront</a>
            </div>
        <?php elseif ($status === 'error'): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div>
                    <strong>Installation Failed</strong><br>
                    <?= htmlspecialchars($message) ?>
                </div>
            </div>
            <form method="POST">
                <button type="submit" name="install" class="btn"><i class="fa-solid fa-rotate-right"></i> Try Again</button>
            </form>
        <?php else: ?>
            <div class="db-info">
                <p><i class="fa-solid fa-database"></i> Database: <strong><?= DB_NAME ?></strong></p>
                <p><i class="fa-solid fa-server"></i> Host: <strong><?= DB_HOST ?></strong></p>
                <p><i class="fa-solid fa-user"></i> DB User: <strong><?= DB_USER ?></strong></p>
            </div>
            <form method="POST">
                <button type="submit" name="install" class="btn"><i class="fa-solid fa-download"></i> Start Installation</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
