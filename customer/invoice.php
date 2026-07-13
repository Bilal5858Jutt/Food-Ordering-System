<?php
/**
 * Invoice Generator (HTML)
 * Renders a printable invoice for a given order.
 */

$pageTitle = "Invoice";
require_once __DIR__ . '/../includes/header.php';
requireCustomer();

$db = getDBConnection();
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($orderId <= 0) {
    setFlash('error', 'Invalid order specified.');
    redirect('customer/dashboard.php');
}

$stmt = $db->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ? AND o.user_id = ?");
$stmt->execute([$orderId, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('error', 'Order not found or access denied.');
    redirect('customer/dashboard.php');
}

$itemsStmt = $db->prepare("SELECT oi.*, f.name FROM order_items oi LEFT JOIN foods f ON oi.food_id = f.id WHERE oi.order_id = ?");
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

?>

<div class="card" style="max-width:900px; margin: 0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <div>
            <h2>Invoice</h2>
            <div>Order #: <?= (int)$order['id'] ?></div>
            <div>Reference: <?= htmlspecialchars('ORD' . str_pad($order['id'],6,'0',STR_PAD_LEFT)) ?></div>
        </div>
        <div style="text-align:right;">
            <strong><?= SITE_NAME ?></strong>
            <div><?= date('Y-m-d', strtotime($order['created_at'])) ?></div>
        </div>
    </div>

    <div style="margin-bottom:14px;">
        <strong>Bill To:</strong>
        <div><?= htmlspecialchars($order['customer_name'] ?? '') ?></div>
        <div><?= htmlspecialchars($order['delivery_address'] ?? '') ?></div>
        <div><?= htmlspecialchars($order['delivery_phone'] ?? '') ?></div>
    </div>

    <table style="width:100%; border-collapse:collapse;">
        <thead>
            <tr style="text-align:left; border-bottom:1px solid var(--glass-border);">
                <th style="padding:8px;">Item</th>
                <th style="padding:8px;">Qty</th>
                <th style="padding:8px;">Price</th>
                <th style="padding:8px;">Line Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td style="padding:8px;"><?= htmlspecialchars($it['name'] ?? 'Item') ?></td>
                    <td style="padding:8px; width:80px; text-align:center;"><?= (int)$it['quantity'] ?></td>
                    <td style="padding:8px;"><?= formatPrice((float)$it['price']) ?></td>
                    <td style="padding:8px; text-align:right;"><?= formatPrice((float)$it['price'] * (int)$it['quantity']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top:12px; display:flex; justify-content:flex-end; gap:12px;">
        <div style="width:320px;">
            <div style="display:flex; justify-content:space-between;"><div>Subtotal</div><div><?= formatPrice((float)$order['total_amount'] - (float)($order['total_amount'] - $order['total_amount'])) ?></div></div>
            <div style="display:flex; justify-content:space-between;"><div>Status</div><div><?= htmlspecialchars($order['status']) ?></div></div>
            <div style="margin-top:14px; text-align:center;"><button class="btn" onclick="window.print()"><i class="fa-solid fa-print"></i> Print Invoice</button></div>
        </div>
    </div>

    <div style="margin-top:12px;"><a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a></div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
