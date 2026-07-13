<?php
/**
 * Admin Reports Page
 * Shows daily and monthly order summaries, revenue analytics, best-selling foods,
 * and top customers, with export options.
 */

$pageTitle = "Reports";
$activePage = 'reports';
require_once __DIR__ . '/header.php';

$db = getDBConnection();
$error = '';

try {
    // Daily orders for last 14 days
    $dailyOrders = [];
    for ($i = 13; $i >= 0; $i--) {
        $dateKey = date('Y-m-d', strtotime("-$i days"));
        $dailyOrders[$dateKey] = [
            'label' => date('M d', strtotime("-$i days")),
            'orders' => 0,
            'revenue' => 0.0,
        ];
    }

    $dailyStmt = $db->query("SELECT DATE(created_at) as order_date, COUNT(*) as order_count, SUM(total_amount) as daily_revenue FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND status != 'Cancelled' GROUP BY DATE(created_at) ORDER BY DATE(created_at) ASC");
    foreach ($dailyStmt->fetchAll() as $row) {
        if (isset($dailyOrders[$row['order_date']])) {
            $dailyOrders[$row['order_date']]['orders'] = (int)$row['order_count'];
            $dailyOrders[$row['order_date']]['revenue'] = (float)$row['daily_revenue'];
        }
    }

    // Monthly orders and revenue for last 12 months
    $monthlyOrders = [];
    for ($i = 11; $i >= 0; $i--) {
        $monthKey = date('Y-m', strtotime("-$i months"));
        $monthlyOrders[$monthKey] = [
            'label' => date('M Y', strtotime("-$i months")),
            'orders' => 0,
            'revenue' => 0.0,
        ];
    }

    $monthlyStmt = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month_key, COUNT(*) as order_count, SUM(total_amount) as revenue FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) AND status != 'Cancelled' GROUP BY month_key ORDER BY month_key ASC");
    foreach ($monthlyStmt->fetchAll() as $row) {
        if (isset($monthlyOrders[$row['month_key']])) {
            $monthlyOrders[$row['month_key']]['orders'] = (int)$row['order_count'];
            $monthlyOrders[$row['month_key']]['revenue'] = (float)$row['revenue'];
        }
    }

    // Best selling foods (top 5 by quantity)
    $topFoodsStmt = $db->query("SELECT f.id, f.name, SUM(oi.quantity) as total_sold, SUM(oi.quantity * oi.price) as total_revenue FROM order_items oi JOIN foods f ON oi.food_id = f.id JOIN orders o ON oi.order_id = o.id WHERE o.status != 'Cancelled' GROUP BY f.id, f.name ORDER BY total_sold DESC LIMIT 5");
    $topFoods = $topFoodsStmt->fetchAll();

    // Top customers
    $topCustomersStmt = $db->query("SELECT u.id, u.name, u.email, COUNT(o.id) as total_orders, COALESCE(SUM(o.total_amount), 0.0) as total_spent FROM users u LEFT JOIN orders o ON u.id = o.user_id AND o.status != 'Cancelled' GROUP BY u.id, u.name, u.email ORDER BY total_spent DESC LIMIT 5");
    $topCustomers = $topCustomersStmt->fetchAll();

    // Summary stats
    $totalDailyOrders = array_sum(array_column($dailyOrders, 'orders'));
    $totalMonthlyOrders = array_sum(array_column($monthlyOrders, 'orders'));
    $totalRevenue = array_sum(array_column($monthlyOrders, 'revenue'));

} catch (PDOException $e) {
    $error = 'Unable to load reports data: ' . $e->getMessage();
}

$dailyLabels = array_column($dailyOrders, 'label');
$dailyOrderValues = array_column($dailyOrders, 'orders');
$dailyRevenueValues = array_column($dailyOrders, 'revenue');

$monthlyLabels = array_column($monthlyOrders, 'label');
$monthlyOrderValues = array_column($monthlyOrders, 'orders');
$monthlyRevenueValues = array_column($monthlyOrders, 'revenue');
?>

<div class="admin-page-title">
    <h1>Reports</h1>
    <p>Generate business insights, export analytics, and track revenue performance.</p>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div><?= htmlspecialchars($error) ?></div>
    </div>
<?php else: ?>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Orders (14 days)</span>
                <span class="stat-value"><?= number_format($totalDailyOrders) ?></span>
            </div>
            <div class="stat-icon orders"><i class="fa-solid fa-calendar-day"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Orders (12 months)</span>
                <span class="stat-value"><?= number_format($totalMonthlyOrders) ?></span>
            </div>
            <div class="stat-icon revenue"><i class="fa-solid fa-calendar-alt"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Revenue</span>
                <span class="stat-value"><?= formatPrice($totalRevenue) ?></span>
            </div>
            <div class="stat-icon revenue"><i class="fa-solid fa-wallet"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Best Seller</span>
                <span class="stat-value"><?= htmlspecialchars($topFoods[0]['name'] ?? 'N/A') ?></span>
            </div>
            <div class="stat-icon foods"><i class="fa-solid fa-star"></i></div>
        </div>
    </div>

    <div class="reports-action-bar">
        <a href="reports-export.php?format=excel" class="btn"><i class="fa-solid fa-file-excel"></i> Export to Excel</a>
        <a href="reports-export.php?format=pdf" class="btn btn-secondary"><i class="fa-solid fa-file-pdf"></i> Export to PDF</a>
    </div>

    <div class="charts-grid">
        <div class="chart-card">
            <div class="chart-header">
                <h3>Daily Orders (Last 14 Days)</h3>
            </div>
            <div class="chart-container"><canvas id="dailyOrdersChart"></canvas></div>
        </div>

        <div class="chart-card">
            <div class="chart-header">
                <h3>Monthly Revenue (Last 12 Months)</h3>
            </div>
            <div class="chart-container"><canvas id="monthlyRevenueChart"></canvas></div>
        </div>
    </div>

    <div class="reports-grid">
        <div class="table-card">
            <div class="table-header"><h3>Best Selling Foods</h3></div>
            <div class="table-responsive"><table class="admin-table"><thead><tr><th>Food</th><th>Sold</th><th>Revenue</th></tr></thead><tbody>
                <?php if (empty($topFoods)): ?>
                    <tr><td colspan="3" style="text-align:center; color: var(--text-muted);">No sales data yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($topFoods as $food): ?>
                        <tr>
                            <td><?= htmlspecialchars($food['name']) ?></td>
                            <td><?= number_format($food['total_sold']) ?></td>
                            <td><?= formatPrice($food['total_revenue']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody></table></div>
        </div>

        <div class="table-card">
            <div class="table-header"><h3>Top Customers</h3></div>
            <div class="table-responsive"><table class="admin-table"><thead><tr><th>Customer</th><th>Email</th><th>Orders</th><th>Spent</th></tr></thead><tbody>
                <?php if (empty($topCustomers)): ?>
                    <tr><td colspan="4" style="text-align:center; color: var(--text-muted);">No customer orders yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($topCustomers as $customer): ?>
                        <tr>
                            <td><?= htmlspecialchars($customer['name']) ?></td>
                            <td><?= htmlspecialchars($customer['email']) ?></td>
                            <td><?= number_format($customer['total_orders']) ?></td>
                            <td><?= formatPrice($customer['total_spent']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody></table></div>
        </div>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const dailyCtx = document.getElementById('dailyOrdersChart').getContext('2d');
    new Chart(dailyCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($dailyLabels) ?>,
            datasets: [{
                label: 'Orders',
                data: <?= json_encode($dailyOrderValues) ?>,
                backgroundColor: 'rgba(112, 161, 255, 0.65)',
                borderColor: '#70a1ff',
                borderWidth: 1
            }, {
                label: 'Revenue',
                data: <?= json_encode($dailyRevenueValues) ?>,
                type: 'line',
                borderColor: '#ff4757',
                backgroundColor: 'rgba(255, 71, 87, 0.2)',
                tension: 0.35,
                fill: false,
                yAxisID: 'y2'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: { beginAtZero: true, title: { display: true, text: 'Orders' } },
                y2: { position: 'right', beginAtZero: true, title: { display: true, text: 'Revenue' }, grid: { drawOnChartArea: false } }
            }
        }
    });

    const monthlyCtx = document.getElementById('monthlyRevenueChart').getContext('2d');
    new Chart(monthlyCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($monthlyLabels) ?>,
            datasets: [{
                label: 'Revenue',
                data: <?= json_encode($monthlyRevenueValues) ?>,
                borderColor: '#2ed573',
                backgroundColor: 'rgba(46, 213, 115, 0.2)',
                fill: true,
                tension: 0.35,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, title: { display: true, text: 'Revenue' } } }
        }
    });
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
