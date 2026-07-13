<?php
/**
 * Payment Simulation Page
 * Allows customers to simulate payment actions: Pay Now, Cancel, or choose Cash on Delivery.
 */

$pageTitle = "Payment";
require_once __DIR__ . '/../includes/header.php';
requireCustomer();

$db = getDBConnection();
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$msg = '';

if ($orderId <= 0) {
    setFlash('error', 'Invalid order specified.');
    redirect('customer/dashboard.php');
}

// Fetch order
$stmt = $db->prepare("SELECT o.*, u.name as customer_name FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id = ? AND o.user_id = ?");
$stmt->execute([$orderId, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('error', 'Order not found or access denied.');
    redirect('customer/dashboard.php');
}

// Fetch or create payment record
$payStmt = $db->prepare("SELECT * FROM payments WHERE order_id = ?");
$payStmt->execute([$orderId]);
$payment = $payStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf)) {
        setFlash('error', 'Invalid CSRF token.');
        redirect("customer/payment.php?order_id={$orderId}");
    }

    $action = $_POST['action'] ?? '';

    try {
        if (!$payment) {
            // create placeholder payment
            $insert = $db->prepare("INSERT INTO payments (order_id, amount, payment_method, status, transaction_id) VALUES (?, ?, ?, 'Pending', NULL)");
            $insert->execute([$orderId, $order['total_amount'], 'Online']);
            $payId = $db->lastInsertId();
            $payStmt->execute([$orderId]);
            $payment = $payStmt->fetch();
        }

        if ($action === 'pay_now') {
            // simulate success
            $txn = 'SIM' . time();
            $upd = $db->prepare("UPDATE payments SET status = 'Completed', transaction_id = ? WHERE order_id = ?");
            $upd->execute([$txn, $orderId]);

            $updOrder = $db->prepare("UPDATE orders SET status = 'Preparing' WHERE id = ?");
            $updOrder->execute([$orderId]);

            setFlash('success', 'Payment simulated successfully. Order is now Preparing.');
        } elseif ($action === 'cancel') {
            $upd = $db->prepare("UPDATE payments SET status = 'Failed' WHERE order_id = ?");
            $upd->execute([$orderId]);

            $updOrder = $db->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?");
            $updOrder->execute([$orderId]);

            setFlash('success', 'Payment cancelled and order marked as Cancelled.');
        } elseif ($action === 'cod') {
            $upd = $db->prepare("UPDATE payments SET payment_method = 'Cash on Delivery', status = 'Pending' WHERE order_id = ?");
            $upd->execute([$orderId]);

            $updOrder = $db->prepare("UPDATE orders SET status = 'Pending' WHERE id = ?");
            $updOrder->execute([$orderId]);

            setFlash('success', 'Order set to Cash on Delivery.');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Payment action failed: ' . $e->getMessage());
    }

    redirect("customer/payment.php?order_id={$orderId}");
}

// refresh payment data
$payStmt->execute([$orderId]);
$payment = $payStmt->fetch();

// Map internal payment.status to user-facing status
function humanPaymentStatus($status, $method) {
    if ($method === 'Cash on Delivery') return 'Cash on Delivery';
    if ($status === 'Pending') return 'Pending';
    if ($status === 'Completed') return 'Paid';
    if ($status === 'Failed') return 'Cancelled';
    return $status;
}

$csrfToken = generateCSRFToken();
?>

<div class="card" style="max-width:800px; margin: 0 auto;">
    <div class="section-heading">
        <h1>Payment for Order #<?= (int)$order['id'] ?></h1>
        <span>Amount: <?= formatPrice((float)$order['total_amount']) ?></span>
    </div>

    <div style="margin-bottom:12px;">
        <strong>Current Payment Status:</strong>
        <span style="color: var(--primary); font-weight:700; margin-left:8px;">
            <?= htmlspecialchars(humanPaymentStatus($payment['status'] ?? 'Pending', $payment['payment_method'] ?? '')) ?>
        </span>
    </div>

    <div style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:16px;">
        <?php if (empty($payment) || ($payment && $payment['status'] === 'Pending')): ?>
            <form action="payment.php?order_id=<?= (int)$order['id'] ?>" method="POST" style="display:inline-block;">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="pay_now">
                <button type="submit" class="btn"><i class="fa-solid fa-credit-card"></i> Simulate Pay Now</button>
            </form>
            <form action="payment.php?order_id=<?= (int)$order['id'] ?>" method="POST" style="display:inline-block;">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="cod">
                <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-money-bill"></i> Mark as Cash on Delivery</button>
            </form>
            <form action="payment.php?order_id=<?= (int)$order['id'] ?>" method="POST" style="display:inline-block;">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="cancel">
                <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-ban"></i> Cancel Payment</button>
            </form>
        <?php else: ?>
            <p>No actions available for this payment status.</p>
        <?php endif; ?>
    </div>

    <div style="margin-top:16px;">
        <a href="order-success.php?order_id=<?= (int)$order['id'] ?>&ref=<?= urlencode($payment['transaction_id'] ?? '') ?>" class="text-link">Return to Order Confirmation</a>
        &nbsp;•&nbsp;
        <a href="invoice.php?order_id=<?= (int)$order['id'] ?>" class="text-link">Download Invoice</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
