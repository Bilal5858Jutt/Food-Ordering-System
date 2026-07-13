<?php
/**
 * Admin Panel Header
 * Handles permissions check, starts layout tags, and outputs sidebar & topbar navigation.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Force Admin permission check
requireAdmin();

$adminUser = getCurrentUser();
$activePage = $activePage ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : '' ?>Admin Panel</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Core & Admin Styles -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css">

    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="admin-body">

    <!-- 1. SIDEBAR -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <i class="fa-solid fa-fire-flame-curved"></i> BiteRush <span>Admin</span>
        </div>
        <ul class="sidebar-menu">
            <li class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>admin/index.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
            </li>
            <li class="<?= $activePage === 'categories' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>admin/categories.php"><i class="fa-solid fa-tags"></i> Categories</a>
            </li>
            <li class="<?= $activePage === 'food_items' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>admin/food_items.php"><i class="fa-solid fa-utensils"></i> Menu Items</a>
            </li>
            <li class="<?= $activePage === 'orders' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>admin/orders.php"><i class="fa-solid fa-receipt"></i> Orders</a>
            </li>
            <li class="<?= $activePage === 'reports' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>admin/reports.php"><i class="fa-solid fa-file-chart-column"></i> Reports</a>
            </li>
            <li class="<?= $activePage === 'customers' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>admin/customers.php"><i class="fa-solid fa-users"></i> Customers</a>
            </li>
        </ul>
        <div class="sidebar-footer">
            <a href="<?= BASE_URL ?>logout.php" class="btn btn-secondary">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </div>
    </aside>

    <!-- 2. MAIN LAYOUT WRAPPER -->
    <div class="admin-layout">
        
        <!-- Top Navigation -->
        <header class="admin-topnav">
            <div class="topnav-toggle" id="sidebarToggle">
                <i class="fa-solid fa-bars-staggered"></i>
            </div>
            
            <div style="font-weight: 500; font-size: 0.95rem; color: var(--text-muted);">
                Welcome back, <strong style="color: var(--text-white);"><?= htmlspecialchars($adminUser['name']) ?></strong>!
            </div>
            
            <div class="topnav-user">
                <!-- Fallback to a placeholder letter-based avatar -->
                <div style="width: 38px; height: 38px; border-radius: 50%; background: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 800; border: 2px solid var(--primary);">
                    <?= strtoupper(substr($adminUser['name'], 0, 1)) ?>
                </div>
                <div class="topnav-user-info">
                    <span class="user-name"><?= htmlspecialchars($adminUser['name']) ?></span>
                    <span class="user-role">Administrator</span>
                </div>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="admin-content">
            
            <!-- System Messages inside Admin Panel -->
            <?php if ($successMsg = getFlash('success')): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <div><?= htmlspecialchars($successMsg) ?></div>
                </div>
            <?php endif; ?>

            <?php if ($errorMsg = getFlash('error')): ?>
                <div class="alert alert-danger">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div><?= htmlspecialchars($errorMsg) ?></div>
                </div>
            <?php endif; ?>
