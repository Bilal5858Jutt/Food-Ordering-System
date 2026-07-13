<?php
/**
 * Customer Cart Page
 * Displays the current cart contents and allows quantity updates/removals.
 */

$pageTitle = "Shopping Cart";
require_once __DIR__ . '/../includes/header.php';
requireCustomer();

$db = getDBConnection();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($csrfToken)) {
        $error = 'Security token mismatch. Please try again.';
    } else {
        if (isset($_POST['update_cart'])) {
            $updatedCart = [];
            foreach ($_POST['quantities'] ?? [] as $foodId => $qty) {
                $foodId = (int)$foodId;
                $qty = max(0, (int)$qty);
                if ($foodId > 0 && $qty > 0) {
                    $updatedCart[$foodId] = $qty;
                }
            }
            $_SESSION['cart'] = $updatedCart;
            setFlash('success', 'Your cart has been updated.');
        } elseif (isset($_POST['remove_item'])) {
            $foodId = (int)($_POST['food_id'] ?? 0);
            if ($foodId > 0 && isset($_SESSION['cart'][$foodId])) {
                unset($_SESSION['cart'][$foodId]);
                setFlash('success', 'Item removed from your cart.');
            }
        } elseif (isset($_POST['clear_cart'])) {
            $_SESSION['cart'] = [];
            setFlash('success', 'Your cart has been cleared.');
        }
    }
}

$cartItems = [];
$cartSubtotal = 0.0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $foodId => $qty) {
        if ($qty <= 0) {
            continue;
        }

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
                'image_url' => $food['image_url'],
            ];
        }
    }
}

$csrfToken = generateCSRFToken();
?>

<div class="cart-page">
    <div class="card cart-wrapper">
        <div class="page-heading">
            <div>
                <p class="section-tag"><i class="fa-solid fa-basket-shopping"></i> Shopping Cart</p>
                <h1>Your current order basket</h1>
                <p>Review your selections, adjust quantities, and keep moving toward checkout.</p>
            </div>
            <a href="dashboard.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i><div><?= htmlspecialchars($error) ?></div></div>
        <?php endif; ?>

        <?php if (empty($cartItems)): ?>
            <div class="empty-state">
                <i class="fa-solid fa-cart-shopping"></i>
                <h3>Your cart is currently empty.</h3>
                <p>Visit the dashboard to add your favorite dishes.</p>
                <a href="dashboard.php" class="btn" style="max-width: 220px; margin: 16px auto 0;"><i class="fa-solid fa-utensils"></i> Browse Foods</a>
            </div>
        <?php else: ?>
            <form action="cart.php" method="POST" class="cart-form">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <?php foreach ($cartItems as $item): ?>
                    <div class="cart-row">
                        <div class="cart-row-info">
                            <div class="cart-thumb">
                                <?php if (!empty($item['image_url']) && file_exists(UPLOAD_DIR . $item['image_url'])): ?>
                                    <img src="<?= BASE_URL ?>uploads/<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                <?php else: ?>
                                    <div class="food-placeholder"><i class="fa-solid fa-bowl-food"></i></div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h3><?= htmlspecialchars($item['name']) ?></h3>
                                <p><?= formatPrice((float)$item['price']) ?> each</p>
                            </div>
                        </div>
                        <div class="cart-row-actions">
                            <input type="hidden" name="food_id" value="<?= (int)$item['id'] ?>">
                            <input type="number" name="quantities[<?= (int)$item['id'] ?>]" value="<?= (int)$item['quantity'] ?>" min="0" max="20" class="quantity-field">
                            <button type="submit" name="remove_item" value="1" class="icon-btn" title="Remove item"><i class="fa-solid fa-trash"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="cart-action-bar">
                    <button type="submit" name="update_cart" class="btn btn-secondary"><i class="fa-solid fa-pen-to-square"></i> Update Quantities</button>
                    <button type="submit" name="clear_cart" class="btn btn-secondary"><i class="fa-solid fa-broom"></i> Clear Cart</button>
                </div>
            </form>

                <div class="summary-card">
                <?php
                    $deliveryCharge = 0.0;
                    if ($cartSubtotal > 0) {
                        if ($cartSubtotal >= FREE_DELIVERY_MIN) {
                            $deliveryCharge = 0.0;
                        } else {
                            $deliveryCharge = DELIVERY_CHARGE;
                        }
                    }
                    $totalAmount = $cartSubtotal + $deliveryCharge;
                ?>

                <h3>Order Summary</h3>
                <div class="summary-line"><span>Subtotal</span><strong><?= formatPrice($cartSubtotal) ?></strong></div>
                <div class="summary-line"><span>Delivery</span><strong><?= $deliveryCharge === 0.0 ? 'Free' : formatPrice($deliveryCharge) ?></strong></div>
                <div class="summary-line total"><span>Total</span><strong><?= formatPrice($totalAmount) ?></strong></div>
                <?php if (empty($cartItems)): ?>
                    <button type="button" class="btn" disabled><i class="fa-solid fa-credit-card"></i> Checkout</button>
                <?php else: ?>
                    <a href="checkout.php" class="btn"><i class="fa-solid fa-credit-card"></i> Proceed to Checkout</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.cart-page {
    max-width: 900px;
    margin: 0 auto;
}

.cart-wrapper {
    display: grid;
    gap: 24px;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.cart-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 16px 0;
    border-bottom: 1px solid var(--glass-border);
}

.cart-row-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.cart-thumb {
    width: 70px;
    height: 70px;
    border-radius: 12px;
    overflow: hidden;
    background: rgba(255,255,255,0.04);
}

.cart-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.cart-row-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.cart-action-bar {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 16px;
}

.summary-card {
    background: rgba(255,255,255,0.04);
    border: 1px solid var(--glass-border);
    border-radius: var(--border-radius-lg);
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.summary-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: var(--text-muted);
}

.summary-line.total {
    color: var(--text-white);
    font-size: 1.05rem;
    padding-top: 8px;
    border-top: 1px solid var(--glass-border);
}

@media (max-width: 768px) {
    .cart-row {
        flex-direction: column;
        align-items: flex-start;
    }

    .cart-row-actions {
        width: 100%;
        justify-content: space-between;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
