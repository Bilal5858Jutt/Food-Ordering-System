<?php
/**
 * Order Success Page
 * Shows order confirmation details after successful checkout.
 */

$pageTitle = "Order Confirmation";
require_once __DIR__ . '/../includes/header.php';
requireCustomer();

$db = getDBConnection();
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$orderRef = sanitizeInput($_GET['ref'] ?? '');
$order = null;
$items = [];

if ($orderId > 0) {
    try {
        $stmt = $db->prepare("SELECT o.*, u.name as customer_name FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if ($order) {
            $itemsStmt = $db->prepare("SELECT oi.*, f.name FROM order_items oi LEFT JOIN foods f ON oi.food_id = f.id WHERE oi.order_id = ?");
            $itemsStmt->execute([$orderId]);
            $items = $itemsStmt->fetchAll();
        }
    } catch (PDOException $e) {
        $order = null;
    }
}

?>

<div class="card" style="max-width:900px; margin: 0 auto; text-align: left;">
    <?php if (!$order): ?>
        <div class="empty-state">
            <i class="fa-solid fa-circle-exclamation"></i>
            <h3>Order not found</h3>
            <p>We couldn't locate this order. Please contact support if the issue persists.</p>
            <a href="dashboard.php" class="btn">Back to Dashboard</a>
        </div>
    <?php else: ?>
        <div style="text-align:center; margin-bottom:18px;">
            <i class="fa-solid fa-circle-check" style="font-size:48px; color:var(--success);"></i>
            <h1>Thank you! Your order is placed.</h1>
            <p>Order Reference: <strong><?= htmlspecialchars($orderRef ?: ('ORD' . str_pad($order['id'],6,'0',STR_PAD_LEFT))) ?></strong></p>
        </div>

        <div style="display:flex; gap:20px; flex-wrap:wrap;">
            <div style="flex:1; min-width:300px;">
                <div class="card">
                    <h3>Shipping Details</h3>
                    <p><strong>Recipient:</strong> <?= htmlspecialchars($order['customer_name'] ?? '') ?></p>
                    <p><strong>Address:</strong> <?= htmlspecialchars($order['delivery_address'] ?? '') ?></p>
                    <p><strong>Phone:</strong> <?= htmlspecialchars($order['delivery_phone'] ?? '') ?></p>
                    <p><strong>Status:</strong> <?= htmlspecialchars($order['status'] ?? '') ?></p>
                </div>
            </div>

            <div style="width:360px;">
                <div class="card">
                    <h3>Order Summary</h3>
                    <?php foreach ($items as $it): ?>
                        <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                            <div><?= htmlspecialchars($it['name'] ?? 'Item') ?> x <?= (int)$it['quantity'] ?></div>
                            <div><?= formatPrice((float)$it['price'] * (int)$it['quantity']) ?></div>
                        </div>
                    <?php endforeach; ?>
                    <hr style="border-color:var(--glass-border);">
                    <div style="display:flex; justify-content:space-between;"><div>Total</div><div><?= formatPrice((float)$order['total_amount']) ?></div></div>
                    <div style="margin-top:12px;"><a href="dashboard.php" class="btn">Back to Dashboard</a></div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
