<?php
/**
 * Global Header Component
 * Contains the standard HTML5 head, CSS libraries, and a dynamic navigation bar
 * that adjusts layout links according to the active session role.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

// Calculate cart count if customer is logged in
$cartCount = 0;
if (isCustomer()) {
    // If we use session-based cart
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $qty) {
            $cartCount += $qty;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : '' ?><?= SITE_NAME ?></title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Core Stylesheet -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    
    <?php if (isAdmin()): ?>
    <!-- Admin-Specific Stylesheet -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css">
    <?php endif; ?>
</head>
<body>

<header>
    <div class="container">
        <nav class="navbar">
            <a href="<?= BASE_URL ?><?= isAdmin() ? 'admin/index.php' : 'index.php' ?>" class="logo">
                <i class="fa-solid fa-fire-flame-curved"></i> <?= SITE_NAME ?><?= isAdmin() ? ' <span>Admin</span>' : '' ?>
            </a>
            
            <div class="menu-toggle" id="mobile-menu-btn">
                <i class="fa-solid fa-bars"></i>
            </div>
            
            <ul class="nav-links" id="nav-links-list">
                <?php if (isAdmin()): ?>
                    <!-- Admin Navigation -->
                    <li><a href="<?= BASE_URL ?>admin/index.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a></li>
                    <li><a href="<?= BASE_URL ?>admin/categories.php"><i class="fa-solid fa-tags"></i> Categories</a></li>
                    <li><a href="<?= BASE_URL ?>admin/food_items.php"><i class="fa-solid fa-utensils"></i> Menu Items</a></li>
                    <li><a href="<?= BASE_URL ?>admin/orders.php"><i class="fa-solid fa-receipt"></i> Orders</a></li>
                    <li><a href="<?= BASE_URL ?>admin/customers.php"><i class="fa-solid fa-users"></i> Customers</a></li>
                    <li><a href="<?= BASE_URL ?>logout.php" class="nav-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
                
                <?php elseif (isCustomer()): ?>
                    <!-- Customer Navigation -->
                    <li><a href="<?= BASE_URL ?>index.php"><i class="fa-solid fa-house"></i> Home</a></li>
                    <li><a href="<?= BASE_URL ?>customer/dashboard.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a></li>
                    <li><a href="<?= BASE_URL ?>customer/orders.php"><i class="fa-solid fa-history"></i> My Orders</a></li>
                    <li><a href="<?= BASE_URL ?>customer/profile.php"><i class="fa-solid fa-user-gear"></i> Profile</a></li>
                    <li class="nav-badge-container">
                        <a href="<?= BASE_URL ?>customer/cart.php" class="nav-btn">
                            <i class="fa-solid fa-basket-shopping"></i> Cart
                            <?php if ($cartCount > 0): ?>
                                <span class="nav-badge"><?= $cartCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li><a href="<?= BASE_URL ?>logout.php" class="nav-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
                
                <?php else: ?>
                    <!-- Guest Navigation -->
                    <li><a href="<?= BASE_URL ?>index.php"><i class="fa-solid fa-house"></i> Menu</a></li>
                    <li><a href="<?= BASE_URL ?>login.php"><i class="fa-solid fa-right-to-bracket"></i> Login</a></li>
                    <li><a href="<?= BASE_URL ?>register.php" class="nav-btn"><i class="fa-solid fa-user-plus"></i> Join Now</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main class="container" style="flex: 1; padding: 40px 20px;">
    
    <!-- Render Global Alert Messages -->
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
