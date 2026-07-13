<?php
/**
 * Customer Dashboard
 * Combines profile summary, food browsing, search, category filters,
 * item details, and cart management in one responsive workspace.
 */

$pageTitle = "Customer Dashboard";
require_once __DIR__ . '/../includes/header.php';
requireCustomer();

$db = getDBConnection();
$user = getCurrentUser();
$error = '';

// Handle cart and review actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($csrfToken)) {
        $error = 'Security token mismatch. Please try again.';
    } else {
        if (isset($_POST['submit_review'])) {
            $foodId = (int)($_POST['food_id'] ?? 0);
            $rating = max(1, min(5, (int)($_POST['rating'] ?? 0)));
            $comment = sanitizeInput($_POST['comment'] ?? '');
            $reviewId = (int)($_POST['review_id'] ?? 0);

            if ($foodId <= 0) {
                $error = 'Invalid food item.';
            } elseif (empty($comment)) {
                $error = 'Please write a review comment.';
            } else {
                try {
                    if ($reviewId > 0) {
                        $stmt = $db->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ? AND user_id = ?");
                        $stmt->execute([$rating, $comment, $reviewId, $_SESSION['user_id']]);
                        setFlash('success', 'Your review has been updated.');
                    } else {
                        $stmt = $db->prepare("INSERT INTO reviews (user_id, food_id, rating, comment) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$_SESSION['user_id'], $foodId, $rating, $comment]);
                        setFlash('success', 'Thank you for your review.');
                    }
                } catch (PDOException $e) {
                    $error = 'Failed to save review.';
                }
            }
        } elseif (isset($_POST['delete_review'])) {
            $reviewId = (int)($_POST['review_id'] ?? 0);
            if ($reviewId > 0) {
                try {
                    $stmt = $db->prepare("DELETE FROM reviews WHERE id = ? AND user_id = ?");
                    $stmt->execute([$reviewId, $_SESSION['user_id']]);
                    setFlash('success', 'Review deleted.');
                } catch (PDOException $e) {
                    $error = 'Failed to delete review.';
                }
            }
        } elseif (isset($_POST['add_to_cart'])) {
            $foodId = (int)($_POST['food_id'] ?? 0);
            $qty = max(1, (int)($_POST['quantity'] ?? 1));

            if ($foodId <= 0 || $qty <= 0) {
                $error = 'Invalid food item.';
            } else {
                $stmt = $db->prepare("SELECT name, is_available FROM foods WHERE id = ?");
                $stmt->execute([$foodId]);
                $foodItem = $stmt->fetch();

                if ($foodItem && $foodItem['is_available']) {
                    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
                        $_SESSION['cart'] = [];
                    }

                    if (isset($_SESSION['cart'][$foodId])) {
                        $_SESSION['cart'][$foodId] += $qty;
                    } else {
                        $_SESSION['cart'][$foodId] = $qty;
                    }

                    setFlash('success', $foodItem['name'] . ' added to your cart.');
                } else {
                    $error = 'This food item is currently unavailable.';
                }
            }
        } elseif (isset($_POST['update_cart'])) {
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

    $redirectQuery = [];
    $search = sanitizeInput($_POST['search'] ?? '');
    $activeCat = (int)($_POST['category'] ?? 0);
    $selectedFoodId = (int)($_POST['food_id'] ?? 0);

    if ($search !== '') {
        $redirectQuery[] = 'search=' . urlencode($search);
    }
    if ($activeCat > 0) {
        $redirectQuery[] = 'category=' . $activeCat;
    }
    if ($selectedFoodId > 0) {
        $redirectQuery[] = 'food_id=' . $selectedFoodId;
    }

    if (!empty($redirectQuery)) {
        redirect('customer/dashboard.php?' . implode('&', $redirectQuery));
    }
    redirect('customer/dashboard.php');
}

// Query params
$search = sanitizeInput($_GET['search'] ?? '');
$activeCat = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$selectedFoodId = isset($_GET['food_id']) ? (int)$_GET['food_id'] : 0;

// Fetch categories
try {
    $catQuery = $db->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categories = $catQuery->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Build food list query
$sql = "SELECT f.*, c.name AS category_name FROM foods f LEFT JOIN categories c ON f.category_id = c.id WHERE f.is_available = 1";
$params = [];
$conditions = [];

if ($search !== '') {
    $conditions[] = '(f.name LIKE ? OR f.description LIKE ?)';
    $searchWildcard = "%$search%";
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
}

if ($activeCat > 0) {
    $conditions[] = 'f.category_id = ?';
    $params[] = $activeCat;
}

if (!empty($conditions)) {
    $sql .= ' AND ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY f.name ASC';

try {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $foodItems = $stmt->fetchAll();
} catch (PDOException $e) {
    $foodItems = [];
}

// Load selected food detail if requested
$selectedFood = null;
$foodReviews = [];
$currentUserReview = null;
$averageRating = 0;
$reviewCount = 0;
if ($selectedFoodId > 0) {
    try {
        $detailStmt = $db->prepare("SELECT f.*, c.name AS category_name FROM foods f LEFT JOIN categories c ON f.category_id = c.id WHERE f.id = ? AND f.is_available = 1");
        $detailStmt->execute([$selectedFoodId]);
        $selectedFood = $detailStmt->fetch();

        if ($selectedFood) {
            $reviewStmt = $db->prepare("SELECT r.*, u.name AS user_name FROM reviews r LEFT JOIN users u ON r.user_id = u.id WHERE r.food_id = ? ORDER BY r.created_at DESC");
            $reviewStmt->execute([$selectedFoodId]);
            $foodReviews = $reviewStmt->fetchAll();

            $ratingStmt = $db->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS review_count FROM reviews WHERE food_id = ?");
            $ratingStmt->execute([$selectedFoodId]);
            $ratingData = $ratingStmt->fetch();
            $averageRating = $ratingData['avg_rating'] ? round((float)$ratingData['avg_rating'], 1) : 0;
            $reviewCount = (int)($ratingData['review_count'] ?? 0);

            $userReviewStmt = $db->prepare("SELECT * FROM reviews WHERE food_id = ? AND user_id = ?");
            $userReviewStmt->execute([$selectedFoodId, $_SESSION['user_id']]);
            $currentUserReview = $userReviewStmt->fetch();
        }
    } catch (PDOException $e) {
        $selectedFood = null;
        $foodReviews = [];
        $currentUserReview = null;
    }
}

// Build cart summary
$cartItems = [];
$cartSubtotal = 0.0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $foodId => $qty) {
        if ($qty <= 0) {
            continue;
        }

        $cartStmt = $db->prepare("SELECT id, name, price, image_url FROM foods WHERE id = ? AND is_available = 1");
        $cartStmt->execute([$foodId]);
        $food = $cartStmt->fetch();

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

<div class="dashboard-shell">
    <section class="card dashboard-hero">
        <div>
            <p class="section-tag"><i class="fa-solid fa-chart-line"></i> Customer Dashboard</p>
            <h1>Welcome back, <?= htmlspecialchars($user['name'] ?? 'there') ?>.</h1>
            <p>Browse delicious dishes, narrow them down with smart filters, and keep your order basket ready for checkout.</p>
        </div>
        <div class="hero-actions">
            <a href="customer/profile.php" class="btn btn-secondary"><i class="fa-solid fa-user"></i> My Profile</a>
            <a href="customer/cart.php" class="btn"><i class="fa-solid fa-basket-shopping"></i> View Cart</a>
        </div>
    </section>

    <section class="dashboard-grid">
        <div class="dashboard-main">
            <div class="card profile-card">
                <div class="section-heading">
                    <h2><i class="fa-solid fa-id-card"></i> Profile Snapshot</h2>
                    <span>Quick access</span>
                </div>
                <div class="profile-details">
                    <div>
                        <strong><?= htmlspecialchars($user['name'] ?? 'Customer') ?></strong>
                        <p><?= htmlspecialchars($user['email'] ?? '') ?></p>
                    </div>
                    <div>
                        <strong>Delivery Info</strong>
                        <p><?= htmlspecialchars($user['address'] ?? 'Add your address in profile settings.') ?></p>
                    </div>
                    <div>
                        <strong>Phone</strong>
                        <p><?= htmlspecialchars($user['phone'] ?? 'Add your phone number.') ?></p>
                    </div>
                </div>
            </div>

            <div class="card filters-card">
                <div class="section-heading">
                    <h2><i class="fa-solid fa-magnifying-glass"></i> Search & Filter Foods</h2>
                    <span>Fast find</span>
                </div>
                <form action="dashboard.php" method="GET" class="dashboard-form">
                    <div class="input-group dashboard-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="search" class="form-control" placeholder="Search burgers, pizza, pasta..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <select name="category" class="form-control dashboard-select">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" <?= $activeCat === (int)$cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn dashboard-btn"><i class="fa-solid fa-filter"></i> Apply</button>
                </form>

                <div class="category-pills">
                    <a href="dashboard.php" class="pill <?= $activeCat === 0 ? 'active' : '' ?>">All Foods</a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="dashboard.php?category=<?= (int)$cat['id'] ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="pill <?= $activeCat === (int)$cat['id'] ? 'active' : '' ?>">
                            <?= htmlspecialchars($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($selectedFood): ?>
                <div class="card detail-card">
                    <div class="section-heading">
                        <h2><i class="fa-solid fa-circle-info"></i> Food Details</h2>
                        <a href="dashboard.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?><?= $activeCat > 0 ? ($search !== '' ? '&' : '?') . 'category=' . $activeCat : '' ?>" class="text-link">Close</a>
                    </div>
                    <div class="detail-layout">
                        <div class="detail-image">
                            <?php if (!empty($selectedFood['image_url']) && file_exists(UPLOAD_DIR . $selectedFood['image_url'])): ?>
                                <img src="<?= BASE_URL ?>uploads/<?= htmlspecialchars($selectedFood['image_url']) ?>" alt="<?= htmlspecialchars($selectedFood['name']) ?>">
                            <?php else: ?>
                                <div class="food-placeholder"><i class="fa-solid fa-bowl-food"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="detail-content">
                            <span class="food-card-cat"><?= htmlspecialchars($selectedFood['category_name'] ?: 'Uncategorized') ?></span>
                            <h3><?= htmlspecialchars($selectedFood['name']) ?></h3>
                            <p><?= htmlspecialchars($selectedFood['description'] ?: 'Freshly prepared and served with care.') ?></p>
                            <div class="detail-footer">
                                <span class="price-highlight"><?= formatPrice((float)$selectedFood['price']) ?></span>
                                <form action="dashboard.php" method="POST" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                    <input type="hidden" name="food_id" value="<?= (int)$selectedFood['id'] ?>">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                    <input type="hidden" name="category" value="<?= $activeCat ?>">
                                    <input type="number" name="quantity" min="1" max="10" value="1" class="quantity-field">
                                    <button type="submit" name="add_to_cart" class="btn"><i class="fa-solid fa-cart-plus"></i> Add</button>
                                </form>
                            </div>

                            <div class="review-summary">
                                <div class="stars"><?= str_repeat('★', (int)$averageRating) ?><?= str_repeat('☆', 5 - (int)$averageRating) ?></div>
                                <span><?= $averageRating ?> / 5 · <?= $reviewCount ?> review<?= $reviewCount === 1 ? '' : 's' ?></span>
                            </div>

                            <div class="review-box">
                                <h4>Your Review</h4>
                                <form action="dashboard.php" method="POST" class="review-form">
                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                    <input type="hidden" name="food_id" value="<?= (int)$selectedFood['id'] ?>">
                                    <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                    <input type="hidden" name="category" value="<?= $activeCat ?>">
                                    <?php if ($currentUserReview): ?>
                                        <input type="hidden" name="review_id" value="<?= (int)$currentUserReview['id'] ?>">
                                    <?php endif; ?>
                                    <select name="rating" class="form-control" required>
                                        <option value="5" <?= ($currentUserReview['rating'] ?? 5) == 5 ? 'selected' : '' ?>>5 ★</option>
                                        <option value="4" <?= ($currentUserReview['rating'] ?? 5) == 4 ? 'selected' : '' ?>>4 ★</option>
                                        <option value="3" <?= ($currentUserReview['rating'] ?? 5) == 3 ? 'selected' : '' ?>>3 ★</option>
                                        <option value="2" <?= ($currentUserReview['rating'] ?? 5) == 2 ? 'selected' : '' ?>>2 ★</option>
                                        <option value="1" <?= ($currentUserReview['rating'] ?? 5) == 1 ? 'selected' : '' ?>>1 ★</option>
                                    </select>
                                    <textarea name="comment" class="form-control" rows="3" placeholder="Write your review..." required><?= htmlspecialchars($currentUserReview['comment'] ?? '') ?></textarea>
                                    <div class="review-actions">
                                        <button type="submit" name="submit_review" class="btn card-btn"><i class="fa-solid fa-paper-plane"></i> <?= $currentUserReview ? 'Update Review' : 'Submit Review' ?></button>
                                        <?php if ($currentUserReview): ?>
                                            <button type="submit" name="delete_review" class="btn btn-secondary card-btn"><i class="fa-solid fa-trash"></i> Delete</button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>

                            <div class="review-box">
                                <h4>Customer Reviews</h4>
                                <?php if (empty($foodReviews)): ?>
                                    <p class="muted">No reviews yet for this dish.</p>
                                <?php else: ?>
                                    <?php foreach ($foodReviews as $review): ?>
                                        <div class="review-item">
                                            <div class="review-header">
                                                <strong><?= htmlspecialchars($review['user_name'] ?? 'Customer') ?></strong>
                                                <span class="stars"><?= str_repeat('★', (int)$review['rating']) ?><?= str_repeat('☆', 5 - (int)$review['rating']) ?></span>
                                            </div>
                                            <p><?= htmlspecialchars($review['comment']) ?></p>
                                            <small><?= date('M d, Y', strtotime($review['created_at'])) ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="section-heading">
                    <h2><i class="fa-solid fa-utensils"></i> Browse Foods</h2>
                    <span><?= count($foodItems) ?> items</span>
                </div>

                <?php if (empty($foodItems)): ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-utensils"></i>
                        <h3>No foods match your current search.</h3>
                        <p>Try another keyword or clear the active category filter.</p>
                    </div>
                <?php else: ?>
                    <div class="food-grid">
                        <?php foreach ($foodItems as $item): ?>
                            <div class="food-card">
                                <div class="food-card-img-container">
                                    <?php if (!empty($item['image_url']) && file_exists(UPLOAD_DIR . $item['image_url'])): ?>
                                        <img src="<?= BASE_URL ?>uploads/<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                    <?php else: ?>
                                        <div class="food-placeholder"><i class="fa-solid fa-bowl-food"></i></div>
                                    <?php endif; ?>
                                </div>
                                <div class="food-card-content">
                                    <span class="food-card-cat"><?= htmlspecialchars($item['category_name'] ?: 'Uncategorized') ?></span>
                                    <h3 class="food-card-title"><?= htmlspecialchars($item['name']) ?></h3>
                                    <p class="food-card-desc"><?= htmlspecialchars($item['description'] ?: 'Freshly made and served hot.') ?></p>
                                    <div class="food-card-footer">
                                        <span class="food-card-price"><?= formatPrice((float)$item['price']) ?></span>
                                        <div class="card-actions">
                                            <a href="dashboard.php?food_id=<?= (int)$item['id'] ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?><?= $activeCat > 0 ? '&category=' . $activeCat : '' ?>" class="text-link">Details</a>
                                            <form action="dashboard.php" method="POST" class="inline-form">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="food_id" value="<?= (int)$item['id'] ?>">
                                                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                                <input type="hidden" name="category" value="<?= $activeCat ?>">
                                                <input type="number" name="quantity" min="1" max="10" value="1" class="quantity-field">
                                                <button type="submit" name="add_to_cart" class="btn card-btn"><i class="fa-solid fa-cart-plus"></i> Add</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <aside class="dashboard-sidebar">
            <div class="card cart-card">
                <div class="section-heading">
                    <h2><i class="fa-solid fa-basket-shopping"></i> Shopping Cart</h2>
                    <span><?= count($cartItems) ?> items</span>
                </div>

                <?php if (empty($cartItems)): ?>
                    <div class="empty-state compact">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <h3>Your basket is empty.</h3>
                        <p>Add a few favorites and they will appear here.</p>
                    </div>
                <?php else: ?>
                    <form action="dashboard.php" method="POST" class="cart-form">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                        <input type="hidden" name="category" value="<?= $activeCat ?>">
                        <?php foreach ($cartItems as $cartItem): ?>
                            <div class="cart-item">
                                <div class="cart-item-info">
                                    <strong><?= htmlspecialchars($cartItem['name']) ?></strong>
                                    <span><?= formatPrice((float)$cartItem['price']) ?> each</span>
                                </div>
                                <div class="cart-controls">
                                    <input type="hidden" name="food_id" value="<?= (int)$cartItem['id'] ?>">
                                    <input type="number" name="quantities[<?= (int)$cartItem['id'] ?>]" value="<?= (int)$cartItem['quantity'] ?>" min="0" max="20" class="quantity-field">
                                    <button type="submit" name="remove_item" value="1" class="icon-btn" title="Remove"><i class="fa-solid fa-trash"></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="cart-actions">
                            <button type="submit" name="update_cart" class="btn btn-secondary"><i class="fa-solid fa-pen-to-square"></i> Update Cart</button>
                            <button type="submit" name="clear_cart" class="btn btn-secondary"><i class="fa-solid fa-broom"></i> Clear</button>
                        </div>
                    </form>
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

                    <div class="summary-box">
                        <div><span>Subtotal</span><strong><?= formatPrice($cartSubtotal) ?></strong></div>
                        <div><span>Delivery</span><strong><?= $deliveryCharge === 0.0 ? 'Free' : formatPrice($deliveryCharge) ?></strong></div>
                        <div><span>Total</span><strong><?= formatPrice($totalAmount) ?></strong></div>
                        <a href="cart.php" class="btn"><i class="fa-solid fa-arrow-right"></i> Go to Cart</a>
                    </div>
                <?php endif; ?>
            </div>
        </aside>
    </section>
</div>

<style>
.dashboard-shell {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.dashboard-hero {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
}

.section-tag {
    color: var(--primary);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.2em;
    font-size: 0.82rem;
    margin-bottom: 8px;
}

.hero-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 24px;
    align-items: start;
}

.dashboard-main,
.dashboard-sidebar {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.profile-card,
.filters-card,
.cart-card,
.detail-card {
    animation: fadeIn 0.3s ease;
}

.profile-details {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-top: 12px;
}

.profile-details p,
.profile-details strong {
    color: var(--text-muted);
}

.profile-details strong {
    color: var(--text-white);
    display: block;
    margin-bottom: 6px;
}

.dashboard-form {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}

.dashboard-search {
    flex: 1;
    min-width: 240px;
}

.dashboard-select {
    min-width: 200px;
}

.dashboard-btn {
    width: auto;
    min-width: 140px;
}

.category-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.pill {
    background: rgba(255,255,255,0.05);
    border: 1px solid var(--glass-border);
    padding: 8px 14px;
    border-radius: 999px;
    color: var(--text-white);
    font-size: 0.9rem;
}

.pill.active,
.pill:hover {
    background: var(--primary);
    border-color: var(--primary);
    color: white;
}

.detail-layout {
    display: grid;
    grid-template-columns: 1fr 1.1fr;
    gap: 20px;
    align-items: center;
}

.detail-image {
    min-height: 220px;
    border-radius: var(--border-radius-lg);
    overflow: hidden;
    background: rgba(255,255,255,0.04);
}

.detail-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.detail-content h3 {
    font-size: 1.45rem;
    margin: 6px 0 10px;
}

.detail-content p {
    color: var(--text-muted);
    line-height: 1.6;
    margin-bottom: 16px;
}

.detail-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.price-highlight {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--text-white);
}

.review-summary {
    margin-top: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    color: var(--text-muted);
}

.stars {
    color: var(--secondary);
    letter-spacing: 2px;
}

.review-box {
    margin-top: 16px;
    padding: 14px;
    border: 1px solid var(--glass-border);
    border-radius: var(--border-radius-md);
    background: rgba(255,255,255,0.03);
}

.review-box h4 {
    margin-bottom: 10px;
}

.review-form {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.review-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.review-item {
    padding: 10px 0;
    border-bottom: 1px solid var(--glass-border);
}

.review-item:last-child {
    border-bottom: none;
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
}

.muted {
    color: var(--text-muted);
}

.food-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
}

.food-card {
    background: rgba(255,255,255,0.03);
    border: 1px solid var(--glass-border);
    border-radius: var(--border-radius-lg);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.food-card-img-container {
    height: 160px;
    background: rgba(255,255,255,0.04);
}

.food-card-img-container img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.food-card-content {
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex: 1;
}

.food-card-desc {
    color: var(--text-muted);
    font-size: 0.92rem;
    line-height: 1.5;
    min-height: 44px;
}

.food-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px solid var(--glass-border);
}

.card-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.inline-form {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}

.quantity-field {
    width: 56px;
    border-radius: 8px;
    border: 1px solid var(--glass-border);
    background: rgba(255,255,255,0.05);
    color: var(--text-white);
    padding: 8px;
    text-align: center;
}

.card-btn {
    width: auto;
    padding: 8px 12px;
    font-size: 0.85rem;
}

.cart-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 12px 0;
    border-bottom: 1px solid var(--glass-border);
}

.cart-item-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.cart-item-info span {
    color: var(--text-muted);
    font-size: 0.9rem;
}

.cart-controls {
    display: flex;
    align-items: center;
    gap: 8px;
}

.icon-btn {
    background: rgba(255,255,255,0.05);
    color: var(--text-white);
    border: 1px solid var(--glass-border);
    border-radius: 8px;
    padding: 8px;
    cursor: pointer;
}

.cart-actions {
    display: flex;
    gap: 10px;
    margin-top: 12px;
    flex-wrap: wrap;
}

.summary-box {
    border-top: 1px solid var(--glass-border);
    margin-top: 16px;
    padding-top: 16px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.summary-box > div {
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: var(--text-muted);
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-muted);
}

.empty-state.compact {
    padding: 24px 10px;
}

.empty-state i {
    font-size: 2rem;
    margin-bottom: 10px;
    color: var(--primary);
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}

.section-heading span {
    color: var(--text-muted);
    font-size: 0.9rem;
}

.text-link {
    color: var(--primary);
    font-weight: 600;
}

@media (max-width: 992px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .dashboard-hero,
    .detail-layout,
    .profile-details {
        grid-template-columns: 1fr;
        display: grid;
    }

    .dashboard-hero {
        gap: 18px;
    }

    .hero-actions,
    .dashboard-form,
    .inline-form,
    .card-actions {
        width: 100%;
    }

    .dashboard-btn,
    .card-btn {
        width: 100%;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
