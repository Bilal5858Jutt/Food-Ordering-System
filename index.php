<?php
/**
 * Public Customer Storefront (Homepage)
 * Displays categories, searchable food items grid, details modal, and cart handlers.
 */

$pageTitle = "Fresh & Hot Food Delivered";
require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

// Fetch all available categories
try {
    $catQuery = $db->query("SELECT * FROM categories ORDER BY name ASC");
    $categories = $catQuery->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// ----------------------------------------------------
// PROCESS: QUICK ADD TO CART
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $foodId = (int)$_POST['food_id'];
    $qty = (int)($_POST['quantity'] ?? 1);
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrfToken)) {
        setFlash('error', 'Security verification failed.');
    } elseif ($foodId <= 0 || $qty <= 0) {
        setFlash('error', 'Invalid product or quantity.');
    } else {
        // Verify item exists and is available
        $checkStmt = $db->prepare("SELECT name, is_available FROM foods WHERE id = ?");
        $checkStmt->execute([$foodId]);
        $foodItem = $checkStmt->fetch();
        
        if ($foodItem && $foodItem['is_available']) {
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            // Increment quantity if exists
            if (isset($_SESSION['cart'][$foodId])) {
                $_SESSION['cart'][$foodId] += $qty;
            } else {
                $_SESSION['cart'][$foodId] = $qty;
            }
            setFlash('success', "{$foodItem['name']} added to your cart!");
            
            // Redirect to avoid form resubmission
            redirect('index.php' . (!empty($_GET['category']) ? '?category=' . (int)$_GET['category'] : '') . (!empty($_GET['search']) ? '?search=' . urlencode($_GET['search']) : ''));
        } else {
            setFlash('error', 'Sorry, this item is currently unavailable.');
        }
    }
}

// ----------------------------------------------------
// QUERY PARAMETERS: SEARCH & CATEGORY
// ----------------------------------------------------
$search = sanitizeInput($_GET['search'] ?? '');
$activeCat = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$searchWildcard = "%$search%";
$sql = "SELECT f.*, c.name as category_name 
        FROM foods f 
        LEFT JOIN categories c ON f.category_id = c.id 
        WHERE f.is_available = 1 AND (f.name LIKE ? OR f.description LIKE ?)";
$params = [$searchWildcard, $searchWildcard];

if ($activeCat > 0) {
    $sql .= " AND f.category_id = ?";
    $params[] = $activeCat;
}

$sql .= " ORDER BY f.name ASC";

try {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $foodItems = $stmt->fetchAll();
} catch (PDOException $e) {
    $foodItems = [];
    $error = "Failed to load food menu.";
}

$csrfToken = generateCSRFToken();
?>

<!-- Hero Banner -->
<section class="hero">
    <h1>Hungry? Order <span>Fresh Food</span> in Seconds.</h1>
    <p>Satisfy your cravings with premium local cuisines delivered hot and fresh directly to your door.</p>
    
    <!-- Search Bar -->
    <form action="index.php" method="GET" style="display: flex; gap: 10px; max-width: 600px; margin: 0 auto;">
        <?php if ($activeCat > 0): ?>
            <input type="hidden" name="category" value="<?= $activeCat ?>">
        <?php endif; ?>
        <div class="input-group" style="flex: 1;">
            <i class="fa-solid fa-magnifying-glass" style="top:50%; transform: translateY(-50%);"></i>
            <input type="text" name="search" class="form-control" placeholder="Search delicious burgers, pizza, pasta..." value="<?= htmlspecialchars($search) ?>" style="padding-top: 14px; padding-bottom: 14px;">
        </div>
        <button type="submit" class="btn" style="width: auto; padding: 0 25px;"><i class="fa-solid fa-search"></i> Search</button>
    </form>
</section>

<!-- Category Filtering Tabs -->
<section style="margin-bottom: 50px;">
    <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;" id="category-tabs-container">
        <a href="index.php<?= !empty($search) ? '?search=' . urlencode($search) : '' ?>" 
           class="nav-btn <?= $activeCat === 0 ? 'active-tab' : '' ?>" 
           style="padding: 10px 22px; border-radius: 30px; font-weight: 600; font-size: 0.9rem;">
            All Dishes
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="index.php?category=<?= $cat['id'] ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" 
               class="nav-btn <?= $activeCat === $cat['id'] ? 'active-tab' : '' ?>" 
               style="padding: 10px 22px; border-radius: 30px; font-weight: 600; font-size: 0.9rem;">
                <?= htmlspecialchars($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Food Grid Layout -->
<section style="margin-bottom: 60px;">
    <?php if (empty($foodItems)): ?>
        <div style="text-align: center; padding: 80px 20px; color: var(--text-muted);">
            <i class="fa-solid fa-utensils" style="font-size: 3rem; margin-bottom: 15px; color: var(--glass-border);"></i>
            <h3>No delicious items found</h3>
            <p>Try clearing filters or looking up another delicious recipe.</p>
        </div>
    <?php else: ?>
        <div class="food-grid" id="foodGrid">
            <?php foreach ($foodItems as $item): ?>
                <div class="food-card" 
                     data-id="<?= $item['id'] ?>" 
                     data-name="<?= htmlspecialchars($item['name']) ?>" 
                     data-price="<?= $item['price'] ?>" 
                     data-category="<?= htmlspecialchars($item['category_name'] ?: 'Uncategorized') ?>" 
                     data-desc="<?= htmlspecialchars($item['description'] ?: 'No recipe description available.') ?>"
                     data-img="<?= ($item['image_url'] && file_exists(UPLOAD_DIR . $item['image_url'])) ? BASE_URL . 'uploads/' . htmlspecialchars($item['image_url']) : '' ?>">
                    
                    <div class="food-card-img-container">
                        <?php if ($item['image_url'] && file_exists(UPLOAD_DIR . $item['image_url'])): ?>
                            <img src="<?= BASE_URL ?>uploads/<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                        <?php else: ?>
                            <div class="food-placeholder"><i class="fa-solid fa-bowl-food"></i></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="food-card-content">
                        <span class="food-card-cat"><?= htmlspecialchars($item['category_name'] ?: 'Uncategorized') ?></span>
                        <h3 class="food-card-title"><?= htmlspecialchars($item['name']) ?></h3>
                        <p class="food-card-desc"><?= htmlspecialchars($item['description'] ?: 'No recipe description available.') ?></p>
                        
                        <div class="food-card-footer">
                            <span class="food-card-price"><?= formatPrice($item['price']) ?></span>
                            
                            <!-- Add to Cart Form -->
                            <form action="index.php<?= !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '' ?>" method="POST" style="margin: 0;">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                <input type="hidden" name="food_id" value="<?= $item['id'] ?>">
                                <button type="submit" name="add_to_cart" class="btn" style="width: auto; padding: 8px 16px; font-size: 0.85rem; border-radius: 8px;">
                                    <i class="fa-solid fa-cart-plus"></i> Add
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- ---------------------------------------------------- -->
<!-- PREMIUM FOOD DETAIL MODAL -->
<!-- ---------------------------------------------------- -->
<div class="modal-overlay" id="foodModal">
    <div class="modal-card">
        <div class="modal-close" id="modalCloseBtn"><i class="fa-solid fa-times"></i></div>
        
        <div class="modal-grid">
            <div class="modal-img-wrapper" id="modalImgWrapper">
                <!-- Injected via JS -->
            </div>
            
            <div class="modal-info">
                <span class="modal-cat" id="modalCategory">Category</span>
                <h2 class="modal-title" id="modalTitle">Dish Title</h2>
                <p class="modal-desc" id="modalDescription">Detailed descriptions...</p>
                <div class="modal-price" id="modalPrice">$0.00</div>
                
                <form action="index.php" method="POST" style="margin-top: 25px;">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    <input type="hidden" name="food_id" id="modalFoodId" value="">
                    
                    <div style="display: flex; gap: 15px; align-items: center; margin-bottom: 20px;">
                        <label for="modalQty" style="font-weight: 500; font-size: 0.9rem; color: var(--text-muted);">Quantity:</label>
                        <input type="number" name="quantity" id="modalQty" class="form-control" value="1" min="1" max="100" style="width: 80px; padding: 8px; padding-left: 15px;">
                    </div>
                    
                    <button type="submit" name="add_to_cart" class="btn">
                        <i class="fa-solid fa-basket-shopping"></i> Add to Order Basket
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
/* CSS extensions for Home storefront styling */
.active-tab {
    background: var(--primary) !important;
    border-color: var(--primary) !important;
    color: white !important;
    box-shadow: 0 4px 15px rgba(255, 71, 87, 0.3);
}

.food-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
}

.food-card {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: var(--border-radius-lg);
    overflow: hidden;
    transition: var(--transition);
    cursor: pointer;
    display: flex;
    flex-direction: column;
}

.food-card:hover {
    transform: translateY(-5px);
    border-color: rgba(255, 71, 87, 0.15);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.4);
}

.food-card-img-container {
    height: 180px;
    background: #181920;
    overflow: hidden;
    position: relative;
}

.food-card-img-container img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: var(--transition);
}

.food-card:hover .food-card-img-container img {
    transform: scale(1.05);
}

.food-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3.5rem;
    color: rgba(255, 255, 255, 0.05);
    background: linear-gradient(135deg, #181920 0%, #101116 100%);
}

.food-card-content {
    padding: 20px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.food-card-cat {
    color: var(--primary);
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
}

.food-card-title {
    font-size: 1.15rem;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--text-white);
}

.food-card-desc {
    font-size: 0.85rem;
    color: var(--text-muted);
    line-height: 1.5;
    margin-bottom: 20px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    flex: 1;
}

.food-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid var(--glass-border);
    padding-top: 15px;
}

.food-card-price {
    font-size: 1.25rem;
    font-weight: 800;
    color: var(--text-white);
}

/* Modal Styling */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    backdrop-filter: blur(8px);
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s ease;
    padding: 20px;
}

.modal-overlay.active {
    opacity: 1;
    pointer-events: all;
}

.modal-card {
    background: var(--dark-card);
    border: 1px solid var(--glass-border);
    border-radius: 24px;
    max-width: 750px;
    width: 100%;
    overflow: hidden;
    position: relative;
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
    transform: scale(0.9) translateY(15px);
    transition: transform 0.3s ease;
}

.modal-overlay.active .modal-card {
    transform: scale(1) translateY(0);
}

.modal-close {
    position: absolute;
    top: 20px;
    right: 20px;
    width: 36px;
    height: 36px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid var(--glass-border);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 10;
    transition: var(--transition);
}

.modal-close:hover {
    background: var(--primary);
    border-color: var(--primary);
    color: white;
}

.modal-grid {
    display: grid;
    grid-template-columns: 1.1fr 1fr;
}

.modal-img-wrapper {
    height: 380px;
    background: #101116;
}

.modal-img-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.modal-img-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 5rem;
    color: rgba(255,255,255,0.02);
}

.modal-info {
    padding: 40px 30px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.modal-cat {
    color: var(--primary);
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 10px;
}

.modal-title {
    font-size: 1.8rem;
    font-weight: 800;
    margin-bottom: 15px;
    line-height: 1.2;
}

.modal-desc {
    color: var(--text-muted);
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: 20px;
}

.modal-price {
    font-size: 1.7rem;
    font-weight: 800;
    color: var(--text-white);
}

@media (max-width: 768px) {
    .modal-grid {
        grid-template-columns: 1fr;
    }
    .modal-img-wrapper {
        height: 200px;
    }
    .modal-info {
        padding: 30px 20px;
    }
}
</style>

<!-- Food Details Modal Handler Script -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const foodGrid = document.getElementById('foodGrid');
    const foodModal = document.getElementById('foodModal');
    const modalCloseBtn = document.getElementById('modalCloseBtn');
    
    // Modal Selectors
    const modalImgWrapper = document.getElementById('modalImgWrapper');
    const modalCategory = document.getElementById('modalCategory');
    const modalTitle = document.getElementById('modalTitle');
    const modalDescription = document.getElementById('modalDescription');
    const modalPrice = document.getElementById('modalPrice');
    const modalFoodId = document.getElementById('modalFoodId');
    const modalQty = document.getElementById('modalQty');

    if (foodGrid && foodModal) {
        foodGrid.addEventListener('click', (e) => {
            const card = e.target.closest('.food-card');
            // If click is on the Add to Cart button/form, don't open modal
            if (!card || e.target.closest('form') || e.target.closest('button')) {
                return;
            }

            // Extract data attributes
            const id = card.dataset.id;
            const name = card.dataset.name;
            const price = parseFloat(card.dataset.price);
            const category = card.dataset.category;
            const desc = card.dataset.desc;
            const img = card.dataset.img;

            // Populate Modal
            modalFoodId.value = id;
            modalTitle.textContent = name;
            modalCategory.textContent = category;
            modalDescription.textContent = desc;
            modalPrice.textContent = '$' + price.toFixed(2);
            modalQty.value = 1;

            if (img) {
                modalImgWrapper.innerHTML = `<img src="${img}" alt="${name}">`;
            } else {
                modalImgWrapper.innerHTML = `<div class="modal-img-placeholder"><i class="fa-solid fa-bowl-food"></i></div>`;
            }

            // Open Modal
            foodModal.classList.add('active');
        });

        // Close Modal
        modalCloseBtn.addEventListener('click', () => {
            foodModal.classList.remove('active');
        });

        // Close on clicking overlay
        foodModal.addEventListener('click', (e) => {
            if (e.target === foodModal) {
                foodModal.classList.remove('active');
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
