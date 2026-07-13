<?php
/**
 * Checkout Page
 * Collects shipping address and phone number, shows order summary,
 * creates an order and order_items in the database, and redirects to success.
 */

$pageTitle = "Checkout";
require_once __DIR__ . '/../includes/header.php';
requireCustomer();

$db = getDBConnection();
$user = getCurrentUser();
$error = '';

// Build cart summary
$cartItems = [];
$cartSubtotal = 0.0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $foodId => $qty) {
        if ($qty <= 0) continue;
        $stmt = $db->prepare("SELECT id, name, price, image_url FROM foods WHERE id = ? AND is_available = 1");
        $stmt->execute([$foodId]);
        $food = $stmt->fetch();
        if ($food) {
            $lineTotal = (float)$food['price'] * (int)$qty;
            $cartSubtotal += $lineTotal;
            $cartItems[] = [
                'id' => (int)$food['id'],
                'name' => $food['name'],
                'price' => (float)$food['price'],
                'quantity' => (int)$qty,
                'line_total' => $lineTotal,
            ];
        }
    }
}

$deliveryCharge = 0.0;
if ($cartSubtotal > 0) {
    if ($cartSubtotal >= FREE_DELIVERY_MIN) {
        $deliveryCharge = 0.0;
    } else {
        $deliveryCharge = DELIVERY_CHARGE;
    }
}

$totalAmount = $cartSubtotal + $deliveryCharge;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf)) {
        $error = 'Security token mismatch. Please try again.';
    } elseif (empty($cartItems)) {
        $error = 'Your cart is empty.';
    } else {
        $address = sanitizeInput($_POST['address'] ?? $user['address'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? $user['phone'] ?? '');

        if (empty($address) || empty($phone)) {
            $error = 'Shipping address and phone number are required.';
        } else {
            try {
                $db->beginTransaction();

                // Insert order
                $insertOrder = $db->prepare("INSERT INTO orders (user_id, total_amount, status, delivery_address, delivery_phone) VALUES (?, ?, 'Pending', ?, ?)");
                $insertOrder->execute([$_SESSION['user_id'], $totalAmount, $address, $phone]);
                $orderId = (int)$db->lastInsertId();

                // Insert order items
                $insertItem = $db->prepare("INSERT INTO order_items (order_id, food_id, quantity, price) VALUES (?, ?, ?, ?)");
                foreach ($cartItems as $ci) {
                    $insertItem->execute([$orderId, $ci['id'], $ci['quantity'], $ci['price']]);
                }

                // Create payment placeholder (Cash on Delivery)
                $orderRef = 'ORD' . str_pad($orderId, 6, '0', STR_PAD_LEFT);
                $insertPayment = $db->prepare("INSERT INTO payments (order_id, amount, payment_method, status, transaction_id) VALUES (?, ?, 'Cash on Delivery', 'Pending', ?)");
                $insertPayment->execute([$orderId, $totalAmount, $orderRef]);

                $db->commit();

                // Clear cart
                $_SESSION['cart'] = [];

                // Redirect to success
                redirect('customer/order-success.php?order_id=' . $orderId . '&ref=' . urlencode($orderRef));
            } catch (PDOException $e) {
                $db->rollBack();
                $error = 'Failed to create order: ' . $e->getMessage();
            }
        }
    }
}

$csrfToken = generateCSRFToken();
?>

<div class="card" style="max-width:900px; margin: 0 auto;">
    <div class="section-heading">
        <h1>Checkout</h1>
        <span>Complete your order</span>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <div><?= htmlspecialchars($error) ?></div></div>
    <?php endif; ?>

    <form action="checkout.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

        <div style="display:grid; grid-template-columns: 1fr 360px; gap: 20px;">
            <div>
                <div class="card">
                    <h3>Shipping Details</h3>
                    <label>Delivery Address</label>
                    <textarea name="address" class="form-control" rows="4"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>

                    <label style="margin-top:12px;">Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">

                    <p style="color:var(--text-muted); margin-top:12px;">We will contact you on this phone number regarding delivery updates.</p>
                </div>
            </div>

            <aside>
                <div class="card">
                    <h3>Order Summary</h3>
                    <?php if (empty($cartItems)): ?>
                        <p>Your cart is empty.</p>
                    <?php else: ?>
                        <?php foreach ($cartItems as $ci): ?>
                            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                                <div><?= htmlspecialchars($ci['name']) ?> x <?= (int)$ci['quantity'] ?></div>
                                <div><?= formatPrice($ci['line_total']) ?></div>
                            </div>
                        <?php endforeach; ?>

                        <hr style="border-color:var(--glass-border);">
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px;"><div>Subtotal</div><div><?= formatPrice($cartSubtotal) ?></div></div>
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px;"><div>Delivery</div><div><?= $deliveryCharge === 0.0 ? 'Free' : formatPrice($deliveryCharge) ?></div></div>
                        <div style="display:flex; justify-content:space-between; font-weight:800;"><div>Total</div><div><?= formatPrice($totalAmount) ?></div></div>
                    <?php endif; ?>

                    <div style="margin-top:14px;">
                        <button type="submit" class="btn" <?= empty($cartItems) ? 'disabled' : '' ?>><i class="fa-solid fa-credit-card"></i> Place Order</button>
                        <a href="dashboard.php" class="btn btn-secondary" style="margin-top:8px; display:inline-block; width:100%;">Back to Browse</a>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
