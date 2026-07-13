<?php
/**
 * Admin Reports Export
 * Exports the same report data in Excel-friendly CSV or print-ready PDF view.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = getDBConnection();
$format = strtolower($_GET['format'] ?? 'excel');

// Load report data
try {
    $topFoodsStmt = $db->query("SELECT f.name, SUM(oi.quantity) as total_sold, SUM(oi.quantity * oi.price) as total_revenue FROM order_items oi JOIN foods f ON oi.food_id = f.id JOIN orders o ON oi.order_id = o.id WHERE o.status != 'Cancelled' GROUP BY f.id, f.name ORDER BY total_sold DESC LIMIT 10");
    $topFoods = $topFoodsStmt->fetchAll();

    $topCustomersStmt = $db->query("SELECT u.name, u.email, COUNT(o.id) as total_orders, COALESCE(SUM(o.total_amount), 0.0) as total_spent FROM users u LEFT JOIN orders o ON u.id = o.user_id AND o.status != 'Cancelled' GROUP BY u.id, u.name, u.email ORDER BY total_spent DESC LIMIT 10");
    $topCustomers = $topCustomersStmt->fetchAll();

    $dailyOrdersStmt = $db->query("SELECT DATE(created_at) as order_date, COUNT(*) as order_count, SUM(total_amount) as revenue FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND status != 'Cancelled' GROUP BY DATE(created_at) ORDER BY DATE(created_at) ASC");
    $dailyOrders = $dailyOrdersStmt->fetchAll();

    $monthlyOrdersStmt = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month_key, COUNT(*) as order_count, SUM(total_amount) as revenue FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) AND status != 'Cancelled' GROUP BY month_key ORDER BY month_key ASC");
    $monthlyOrders = $monthlyOrdersStmt->fetchAll();
} catch (PDOException $e) {
    die('Report export failed: ' . htmlspecialchars($e->getMessage()));
}

if ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="reports.xls"');
    echo "Daily Orders\tDate\tOrders\tRevenue\n";
    foreach ($dailyOrders as $row) {
        echo "\t" . htmlspecialchars($row['order_date']) . "\t" . (int)$row['order_count'] . "\t" . formatPrice((float)$row['revenue']) . "\n";
    }
    echo "\nMonthly Orders\tMonth\tOrders\tRevenue\n";
    foreach ($monthlyOrders as $row) {
        echo "\t" . htmlspecialchars($row['month_key']) . "\t" . (int)$row['order_count'] . "\t" . formatPrice((float)$row['revenue']) . "\n";
    }
    echo "\nBest Selling Foods\tFood\tSold\tRevenue\n";
    foreach ($topFoods as $row) {
        echo "\t" . htmlspecialchars($row['name']) . "\t" . (int)$row['total_sold'] . "\t" . formatPrice((float)$row['total_revenue']) . "\n";
    }
    echo "\nTop Customers\tCustomer\tEmail\tOrders\tSpent\n";
    foreach ($topCustomers as $row) {
        echo "\t" . htmlspecialchars($row['name']) . "\t" . htmlspecialchars($row['email']) . "\t" . (int)$row['total_orders'] . "\t" . formatPrice((float)$row['total_spent']) . "\n";
    }
    exit;
}

// PDF-like export: print-friendly HTML
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports Print View</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111; padding: 20px; background: #f4f4f4; }
        .container { max-width: 1000px; margin: 0 auto; background:#fff; padding:20px; border:1px solid #ddd; }
        h1, h2, h3 { margin-bottom: 12px; }
        table { width:100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align:left; }
        th { background: #f0f0f0; }
        .top-actions { margin-bottom:20px; }
        .btn { display:inline-block; padding:10px 16px; background:#ff4757; color:#fff; text-decoration:none; border-radius:6px; }
        .btn-secondary { background:#444; }
        @media print { .top-actions { display:none; } body { background:#fff; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="top-actions">
            <a href="javascript:window.print()" class="btn">Print to PDF</a>
            <a href="reports.php" class="btn btn-secondary">Back to Reports</a>
        </div>
        <h1>Business Reports</h1>
        <h2>Daily Orders</h2>
        <table><thead><tr><th>Date</th><th>Orders</th><th>Revenue</th></tr></thead><tbody>
            <?php foreach ($dailyOrders as $row): ?>
                <tr><td><?= htmlspecialchars($row['order_date']) ?></td><td><?= (int)$row['order_count'] ?></td><td><?= formatPrice((float)$row['revenue']) ?></td></tr>
            <?php endforeach; ?>
        </tbody></table>

        <h2>Monthly Orders</h2>
        <table><thead><tr><th>Month</th><th>Orders</th><th>Revenue</th></tr></thead><tbody>
            <?php foreach ($monthlyOrders as $row): ?>
                <tr><td><?= htmlspecialchars($row['month_key']) ?></td><td><?= (int)$row['order_count'] ?></td><td><?= formatPrice((float)$row['revenue']) ?></td></tr>
            <?php endforeach; ?>
        </tbody></table>

        <h2>Best Selling Foods</h2>
        <table><thead><tr><th>Food</th><th>Sold</th><th>Revenue</th></tr></thead><tbody>
            <?php foreach ($topFoods as $row): ?>
                <tr><td><?= htmlspecialchars($row['name']) ?></td><td><?= (int)$row['total_sold'] ?></td><td><?= formatPrice((float)$row['total_revenue']) ?></td></tr>
            <?php endforeach; ?>
        </tbody></table>

        <h2>Top Customers</h2>
        <table><thead><tr><th>Customer</th><th>Email</th><th>Orders</th><th>Spent</th></tr></thead><tbody>
            <?php foreach ($topCustomers as $row): ?>
                <tr><td><?= htmlspecialchars($row['name']) ?></td><td><?= htmlspecialchars($row['email']) ?></td><td><?= (int)$row['total_orders'] ?></td><td><?= formatPrice((float)$row['total_spent']) ?></td></tr>
            <?php endforeach; ?>
        </tbody></table>
    </div>
</body>
</html>
