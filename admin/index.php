<?php
/**
 * Admin Dashboard Main Page
 * Fetches metrics from the database (users, orders, revenue, foods),
 * displays latest orders, and initializes Chart.js configurations for daily sales and categories.
 */

$pageTitle = "Dashboard";
$activePage = "dashboard";
require_once __DIR__ . '/header.php';

$db = getDBConnection();

// 1. Fetch Metrics
try {
    // Total Users (Customers)
    $usersStmt = $db->query("SELECT COUNT(*) FROM users");
    $totalUsers = $usersStmt->fetchColumn();

    // Total Orders
    $ordersStmt = $db->query("SELECT COUNT(*) FROM orders");
    $totalOrders = $ordersStmt->fetchColumn();

    // Total Revenue (Completed Payments)
    $revenueStmt = $db->query("SELECT COALESCE(SUM(amount), 0.00) FROM payments WHERE status = 'Completed'");
    $totalRevenue = $revenueStmt->fetchColumn();

    // Total Foods
    $foodsStmt = $db->query("SELECT COUNT(*) FROM foods");
    $totalFoods = $foodsStmt->fetchColumn();

    // 2. Fetch Latest Orders (Limit 5)
    $latestOrdersStmt = $db->query("
        SELECT o.id, o.total_amount, o.status, o.created_at, u.name as customer_name
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        ORDER BY o.created_at DESC
        LIMIT 5
    ");
    $latestOrders = $latestOrdersStmt->fetchAll();

    // 3. Chart Data: Last 7 Days Daily Sales
    // Initialize 7 days of labels and 0 sales
    $salesChartData = [];
    for ($i = 6; $i >= 0; $i--) {
        $dateKey = date('Y-m-d', strtotime("-$i days"));
        $salesChartData[$dateKey] = [
            'label' => date('M d', strtotime("-$i days")),
            'value' => 0.00
        ];
    }

    $salesQuery = $db->query("
        SELECT DATE(created_at) as order_date, SUM(total_amount) as daily_sales
        FROM orders
        WHERE status != 'Cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY DATE(created_at) ASC
    ");
    $salesRows = $salesQuery->fetchAll();

    foreach ($salesRows as $row) {
        $orderDate = $row['order_date'];
        if (isset($salesChartData[$orderDate])) {
            $salesChartData[$orderDate]['value'] = (float)$row['daily_sales'];
        }
    }

    $salesLabels = [];
    $salesValues = [];
    foreach ($salesChartData as $data) {
        $salesLabels[] = $data['label'];
        $salesValues[] = $data['value'];
    }

    // 4. Chart Data: Categories Distribution (Items per Category)
    $catQuery = $db->query("
        SELECT c.name as category_name, COUNT(f.id) as food_count
        FROM categories c
        LEFT JOIN foods f ON c.id = f.category_id
        GROUP BY c.id, c.name
    ");
    $catRows = $catQuery->fetchAll();

    $categoryLabels = [];
    $categoryCounts = [];
    foreach ($catRows as $row) {
        $categoryLabels[] = $row['category_name'];
        $categoryCounts[] = (int)$row['food_count'];
    }

} catch (PDOException $e) {
    // Graceful error display
    $dbError = "Failed to load dashboard data: " . $e->getMessage();
}
?>

<div class="admin-page-title">
    <h1>Dashboard</h1>
    <p>Real-time updates of business stats, sales reports, and customer orders.</p>
</div>

<?php if (isset($dbError)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div><?= htmlspecialchars($dbError) ?></div>
    </div>
<?php else: ?>
    <!-- 1. STATS METRICS GRID -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Total Users</span>
                <span class="stat-value"><?= number_format($totalUsers) ?></span>
            </div>
            <div class="stat-icon users">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Total Orders</span>
                <span class="stat-value"><?= number_format($totalOrders) ?></span>
            </div>
            <div class="stat-icon orders">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Total Revenue</span>
                <span class="stat-value"><?= formatPrice($totalRevenue) ?></span>
            </div>
            <div class="stat-icon revenue">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Menu Items</span>
                <span class="stat-value"><?= number_format($totalFoods) ?></span>
            </div>
            <div class="stat-icon foods">
                <i class="fa-solid fa-utensils"></i>
            </div>
        </div>
    </div>

    <!-- 2. ANALYTICS CHARTS GRID -->
    <div class="charts-grid">
        <!-- Sales Performance Chart (Line/Bar) -->
        <div class="chart-card">
            <div class="chart-header">
                <h3>Sales Analytics (Last 7 Days)</h3>
                <i class="fa-solid fa-chart-line" style="color: var(--primary);"></i>
            </div>
            <div class="chart-container">
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <!-- Categories Distribution Chart (Doughnut) -->
        <div class="chart-card">
            <div class="chart-header">
                <h3>Category Distribution</h3>
                <i class="fa-solid fa-chart-pie" style="color: var(--secondary);"></i>
            </div>
            <div class="chart-container">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>

    <!-- 3. LATEST ORDERS TABLE -->
    <div class="table-card">
        <div class="table-header">
            <h3>Recent Orders</h3>
            <a href="<?= BASE_URL ?>admin/orders.php" style="font-size: 0.85rem; font-weight: 600;"><i class="fa-solid fa-list"></i> View All Orders</a>
        </div>
        
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Date & Time</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($latestOrders)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted);">No orders placed yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($latestOrders as $order): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($order['id']) ?></strong></td>
                                <td><?= htmlspecialchars($order['customer_name'] ?? 'Guest/Deleted') ?></td>
                                <td><?= date('M d, Y - h:i A', strtotime($order['created_at'])) ?></td>
                                <td><strong><?= formatPrice($order['total_amount']) ?></strong></td>
                                <td>
                                    <?php 
                                    $statusClass = 'pending';
                                    $statusLower = strtolower($order['status']);
                                    if ($statusLower === 'preparing') $statusClass = 'preparing';
                                    elseif ($statusLower === 'dispatched') $statusClass = 'dispatched';
                                    elseif ($statusLower === 'delivered') $statusClass = 'delivered';
                                    elseif ($statusLower === 'cancelled') $statusClass = 'cancelled';
                                    ?>
                                    <span class="badge badge-<?= $statusClass ?>"><?= htmlspecialchars($order['status']) ?></span>
                                </td>
                                <td>
                                    <a href="<?= BASE_URL ?>admin/orders.php?id=<?= $order['id'] ?>" class="action-btn view" title="Manage Order">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Chart rendering configurations -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Check if Chart.js is loaded
    if (typeof Chart === 'undefined') return;

    // 1. Sales Chart Implementation
    const ctxSales = document.getElementById('salesChart').getContext('2d');
    new Chart(ctxSales, {
        type: 'line',
        data: {
            labels: <?= json_encode($salesLabels) ?>,
            datasets: [{
                label: 'Revenue ($)',
                data: <?= json_encode($salesValues) ?>,
                borderColor: '#ff4757',
                backgroundColor: 'rgba(255, 71, 87, 0.1)',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#ff4757',
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    grid: {
                        color: 'rgba(255, 255, 255, 0.05)'
                    },
                    ticks: {
                        color: '#8b8d99',
                        font: {
                            family: 'Outfit'
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#8b8d99',
                        font: {
                            family: 'Outfit'
                        }
                    }
                }
            }
        }
    });

    // 2. Category Distribution Chart Implementation
    const ctxCat = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctxCat, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($categoryLabels) ?>,
            datasets: [{
                data: <?= json_encode($categoryCounts) ?>,
                backgroundColor: [
                    '#ff4757',
                    '#ffa502',
                    '#70a1ff',
                    '#2ed573',
                    '#a55eeb',
                    '#ff6b81'
                ],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#8b8d99',
                        font: {
                            family: 'Outfit',
                            size: 11
                        },
                        padding: 15,
                        boxWidth: 12
                    }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
