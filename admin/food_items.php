<?php
/**
 * Food Items (Menu Items) CRUD Controller
 * Allows administrators to add, edit, list, search, and delete menu dishes.
 * Features category binding, price formatting, availability status toggles, image uploads, and pagination.
 */

$pageTitle = "Manage Menu Items";
$activePage = "food_items";
require_once __DIR__ . '/header.php';

$db = getDBConnection();
$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Create uploads folder if missing
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

// Fetch all categories for select dropdowns
try {
    $catQuery = $db->query("SELECT id, name FROM categories ORDER BY name ASC");
    $categoriesList = $catQuery->fetchAll();
} catch (PDOException $e) {
    $categoriesList = [];
}

// ----------------------------------------------------
// ACTION: DELETE FOOD ITEM
// ----------------------------------------------------
if ($action === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($token)) {
        setFlash('error', 'Security token mismatch. Cannot delete item.');
    } else {
        try {
            // Fetch image to delete from disk
            $stmt = $db->prepare("SELECT image_url FROM foods WHERE id = ?");
            $stmt->execute([$id]);
            $food = $stmt->fetch();
            
            if ($food) {
                if ($food['image_url'] && file_exists(UPLOAD_DIR . $food['image_url'])) {
                    unlink(UPLOAD_DIR . $food['image_url']);
                }
                
                $deleteStmt = $db->prepare("DELETE FROM foods WHERE id = ?");
                $deleteStmt->execute([$id]);
                setFlash('success', 'Menu item deleted successfully.');
            } else {
                setFlash('error', 'Menu item not found.');
            }
        } catch (PDOException $e) {
            setFlash('error', 'Database error: ' . $e->getMessage());
        }
    }
    redirect('admin/food_items.php');
}

// ----------------------------------------------------
// ACTION: ADD FOOD ITEM
// ----------------------------------------------------
if ($action === 'add') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $price = (float)($_POST['price'] ?? 0.00);
        $description = sanitizeInput($_POST['description'] ?? '');
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $csrfToken = $_POST['csrf_token'] ?? '';
        $imageName = null;
        
        // Validation
        if (!verifyCSRFToken($csrfToken)) {
            $error = 'Security token mismatch. Please try again.';
        } elseif (empty($name)) {
            $error = 'Food item name is required.';
        } elseif ($price <= 0) {
            $error = 'Price must be a valid positive decimal value.';
        }
        
        // Handle Image Upload
        if (empty($error) && !empty($_FILES['image']['name'])) {
            $file = $_FILES['image'];
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($fileExt, $allowedExtensions)) {
                $error = 'Invalid image format. Allowed: JPG, JPEG, PNG, GIF, WEBP.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = 'File size exceeds maximum limit of 2MB.';
            } else {
                $imageName = uniqid('food_', true) . '.' . $fileExt;
                if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $imageName)) {
                    $error = 'Failed to upload food image.';
                    $imageName = null;
                }
            }
        }
        
        // Insert into DB
        if (empty($error)) {
            try {
                $insertStmt = $db->prepare("INSERT INTO foods (category_id, name, description, price, image_url, is_available) VALUES (?, ?, ?, ?, ?, ?)");
                $insertStmt->execute([$category_id, $name, $description ?: null, $price, $imageName, $is_available]);
                setFlash('success', 'Menu item added successfully!');
                redirect('admin/food_items.php');
            } catch (PDOException $e) {
                $error = 'Failed to create menu item: ' . $e->getMessage();
                // Clean up file
                if ($imageName && file_exists(UPLOAD_DIR . $imageName)) {
                    unlink(UPLOAD_DIR . $imageName);
                }
            }
        }
    }
}

// ----------------------------------------------------
// ACTION: EDIT FOOD ITEM
// ----------------------------------------------------
if ($action === 'edit') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM foods WHERE id = ?");
    $stmt->execute([$id]);
    $food = $stmt->fetch();
    
    if (!$food) {
        setFlash('error', 'Menu item not found.');
        redirect('admin/food_items.php');
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $price = (float)($_POST['price'] ?? 0.00);
        $description = sanitizeInput($_POST['description'] ?? '');
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $csrfToken = $_POST['csrf_token'] ?? '';
        $imageName = $food['image_url'];
        
        // Validation
        if (!verifyCSRFToken($csrfToken)) {
            $error = 'Security token mismatch. Please try again.';
        } elseif (empty($name)) {
            $error = 'Food item name is required.';
        } elseif ($price <= 0) {
            $error = 'Price must be a valid positive decimal value.';
        }
        
        // Handle image replacement
        if (empty($error) && !empty($_FILES['image']['name'])) {
            $file = $_FILES['image'];
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($fileExt, $allowedExtensions)) {
                $error = 'Invalid image format. Allowed: JPG, JPEG, PNG, GIF, WEBP.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = 'File size exceeds maximum limit of 2MB.';
            } else {
                $newImageName = uniqid('food_', true) . '.' . $fileExt;
                if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newImageName)) {
                    // Delete old file
                    if ($food['image_url'] && file_exists(UPLOAD_DIR . $food['image_url'])) {
                        unlink(UPLOAD_DIR . $food['image_url']);
                    }
                    $imageName = $newImageName;
                } else {
                    $error = 'Failed to upload replacement image.';
                }
            }
        }
        
        // Update DB
        if (empty($error)) {
            try {
                $updateStmt = $db->prepare("UPDATE foods SET category_id = ?, name = ?, description = ?, price = ?, image_url = ?, is_available = ? WHERE id = ?");
                $updateStmt->execute([$category_id, $name, $description ?: null, $price, $imageName, $is_available, $id]);
                setFlash('success', 'Menu item updated successfully!');
                redirect('admin/food_items.php');
            } catch (PDOException $e) {
                $error = 'Failed to update menu item: ' . $e->getMessage();
            }
        }
    }
}

// Generate CSRF Token for Forms
$csrfToken = generateCSRFToken();
?>

<!-- ---------------------------------------------------- -->
<!-- UI RENDER: ADD MENU ITEM -->
<!-- ---------------------------------------------------- -->
<?php if ($action === 'add'): ?>
    <div class="admin-page-title">
        <h1>Add New Menu Item</h1>
        <p>Publish a new culinary offering for customers to purchase.</p>
    </div>
    
    <div class="card" style="max-width: 600px; margin: 0 auto;">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <div><?= htmlspecialchars($error) ?></div></div>
        <?php endif; ?>
        
        <form action="food_items.php?action=add" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            
            <div class="form-group">
                <label for="name">Dish Title <span style="color: var(--primary);">*</span></label>
                <div class="input-group">
                    <i class="fa-solid fa-utensils"></i>
                    <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Garlic Herb Ribeye Steak" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <div class="input-group">
                        <i class="fa-solid fa-tags"></i>
                        <select name="category_id" id="category_id" class="form-control" style="padding-left: 45px; appearance: none; -webkit-appearance: none;">
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categoriesList as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="price">Price ($) <span style="color: var(--primary);">*</span></label>
                    <div class="input-group">
                        <i class="fa-solid fa-dollar-sign"></i>
                        <input type="number" name="price" id="price" class="form-control" placeholder="9.99" step="0.01" min="0.01" value="<?= htmlspecialchars($_POST['price'] ?? '') ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" class="form-control" style="padding-left:15px; height: 100px;" placeholder="Describe ingredients, cooking styles, size toppings..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="image">Dish Image</label>
                <div class="input-group">
                    <i class="fa-solid fa-image"></i>
                    <input type="file" name="image" id="image" class="form-control" accept="image/*">
                </div>
                <small style="color: var(--text-muted); margin-top: 5px; display: block;">Accepted formats: JPG, JPEG, PNG, GIF, WEBP. Max size: 2MB.</small>
            </div>
            
            <div class="form-group">
                <label class="checkbox-container">
                    <input type="checkbox" name="is_available" id="is_available" value="1" checked>
                    Make this item available immediately (In Stock)
                </label>
            </div>
            
            <div style="display: flex; gap: 15px; margin-top: 30px;">
                <a href="food_items.php" class="btn btn-secondary" style="width: 50%;"><i class="fa-solid fa-arrow-left"></i> Cancel</a>
                <button type="submit" class="btn" style="width: 50%;"><i class="fa-solid fa-plus"></i> Publish Item</button>
            </div>
        </form>
    </div>

<!-- ---------------------------------------------------- -->
<!-- UI RENDER: EDIT MENU ITEM -->
<!-- ---------------------------------------------------- -->
<?php elseif ($action === 'edit'): ?>
    <div class="admin-page-title">
        <h1>Edit Menu Item: <?= htmlspecialchars($food['name']) ?></h1>
        <p>Modify pricing, categories, descriptions, availability states, or image cover.</p>
    </div>
    
    <div class="card" style="max-width: 600px; margin: 0 auto;">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <div><?= htmlspecialchars($error) ?></div></div>
        <?php endif; ?>
        
        <form action="food_items.php?action=edit&id=<?= $food['id'] ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            
            <div class="form-group">
                <label for="name">Dish Title <span style="color: var(--primary);">*</span></label>
                <div class="input-group">
                    <i class="fa-solid fa-utensils"></i>
                    <input type="text" name="name" id="name" class="form-control" value="<?= htmlspecialchars($food['name']) ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <div class="input-group">
                        <i class="fa-solid fa-tags"></i>
                        <select name="category_id" id="category_id" class="form-control" style="padding-left: 45px; appearance: none; -webkit-appearance: none;">
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categoriesList as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $food['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="price">Price ($) <span style="color: var(--primary);">*</span></label>
                    <div class="input-group">
                        <i class="fa-solid fa-dollar-sign"></i>
                        <input type="number" name="price" id="price" class="form-control" step="0.01" min="0.01" value="<?= htmlspecialchars($food['price']) ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" class="form-control" style="padding-left:15px; height: 100px;"><?= htmlspecialchars($food['description']) ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Current Image</label>
                <div style="margin-bottom: 15px;">
                    <?php if ($food['image_url'] && file_exists(UPLOAD_DIR . $food['image_url'])): ?>
                        <img src="<?= BASE_URL ?>uploads/<?= htmlspecialchars($food['image_url']) ?>" alt="Dish Cover" style="max-width: 150px; border-radius: 8px; border: 1px solid var(--border-color);">
                    <?php else: ?>
                        <div style="width: 100px; height: 100px; border-radius: 8px; background: rgba(255,255,255,0.03); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 0.8rem; border: 1px solid var(--border-color);">No Image</div>
                    <?php endif; ?>
                </div>
                
                <label for="image">Replace Image</label>
                <div class="input-group">
                    <i class="fa-solid fa-image"></i>
                    <input type="file" name="image" id="image" class="form-control" accept="image/*">
                </div>
                <small style="color: var(--text-muted); margin-top: 5px; display: block;">Accepted formats: JPG, JPEG, PNG, GIF, WEBP. Max size: 2MB.</small>
            </div>
            
            <div class="form-group">
                <label class="checkbox-container">
                    <input type="checkbox" name="is_available" id="is_available" value="1" <?= $food['is_available'] == 1 ? 'checked' : '' ?>>
                    This item is available for customer ordering
                </label>
            </div>
            
            <div style="display: flex; gap: 15px; margin-top: 30px;">
                <a href="food_items.php" class="btn btn-secondary" style="width: 50%;"><i class="fa-solid fa-arrow-left"></i> Cancel</a>
                <button type="submit" class="btn" style="width: 50%;"><i class="fa-solid fa-check"></i> Save Changes</button>
            </div>
        </form>
    </div>

<!-- ---------------------------------------------------- -->
<!-- UI RENDER: LIST & SEARCH MENU ITEMS -->
<!-- ---------------------------------------------------- -->
<?php else: ?>
    <?php
    // Pagination, Search, and Category Filtering
    $search = sanitizeInput($_GET['search'] ?? '');
    $filter_category = !empty($_GET['category']) ? (int)$_GET['category'] : 0;
    
    $page = (int)($_GET['page'] ?? 1);
    if ($page < 1) $page = 1;
    $limit = 5;
    $offset = ($page - 1) * $limit;
    
    $searchWildcard = "%$search%";
    
    // Construct dynamic PDO queries
    $countQueryString = "SELECT COUNT(*) FROM foods WHERE (name LIKE ? OR description LIKE ?)";
    $listQueryString = "SELECT f.*, c.name as category_name FROM foods f LEFT JOIN categories c ON f.category_id = c.id WHERE (f.name LIKE ? OR f.description LIKE ?)";
    
    $params = [$searchWildcard, $searchWildcard];
    if ($filter_category > 0) {
        $countQueryString .= " AND category_id = ?";
        $listQueryString .= " AND category_id = ?";
        $params[] = $filter_category;
    }
    
    $listQueryString .= " ORDER BY f.name ASC LIMIT ? OFFSET ?";
    
    // Run Counts
    $countStmt = $db->prepare($countQueryString);
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = ceil($totalRecords / $limit) ?: 1;
    
    // Run Lists
    $listStmt = $db->prepare($listQueryString);
    // Bind parameters safely
    $i = 1;
    $listStmt->bindValue($i++, $searchWildcard, PDO::PARAM_STR);
    $listStmt->bindValue($i++, $searchWildcard, PDO::PARAM_STR);
    if ($filter_category > 0) {
        $listStmt->bindValue($i++, $filter_category, PDO::PARAM_INT);
    }
    $listStmt->bindValue($i++, $limit, PDO::PARAM_INT);
    $listStmt->bindValue($i++, $offset, PDO::PARAM_INT);
    $listStmt->execute();
    
    $foods = $listStmt->fetchAll();
    ?>

    <div class="admin-page-title" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
        <div>
            <h1>Menu Items</h1>
            <p>Publish, configure, and monitor availability of gourmet kitchen options.</p>
        </div>
        <a href="food_items.php?action=add" class="btn" style="width: auto; padding: 10px 20px;"><i class="fa-solid fa-plus"></i> Add Menu Item</a>
    </div>

    <!-- Filters & List Card -->
    <div class="table-card">
        <!-- Search and Category Filters -->
        <div style="margin-bottom: 25px;">
            <form action="food_items.php" method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; justify-content: space-between; align-items: center;">
                <div style="display: flex; gap: 10px; flex: 1; min-width: 280px; max-width: 500px;">
                    <div class="input-group" style="flex: 1;">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="search" class="form-control" placeholder="Search dish title or recipe details..." value="<?= htmlspecialchars($search) ?>" style="padding-top: 10px; padding-bottom: 10px;">
                    </div>
                    
                    <select name="category" class="form-control" style="width: 160px; padding-left: 15px; padding-top: 10px; padding-bottom: 10px; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;utf8,<svg fill=%22%238b8d99%22 height=%2224%22 viewBox=%220 0 24 24%22 width=%2224%22 xmlns=%22http://www.w3.org/2000/svg%22><path d=%22M7 10l5 5 5-5z%22/><path d=%22M0 0h24v24H0z%22 fill=%22none%22/></svg>'); background-repeat: no-repeat; background-position: right 10px center;">
                        <option value="">All Categories</option>
                        <?php foreach ($categoriesList as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $filter_category === (int)$cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn" style="width: auto; padding: 10px 20px;"><i class="fa-solid fa-filter"></i> Apply Filters</button>
                    <?php if (!empty($search) || $filter_category > 0): ?>
                        <a href="food_items.php" class="btn btn-secondary" style="width: auto; padding: 10px 15px;" title="Reset filters"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Availability</th>
                        <th>Created At</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($foods)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 40px 0;">No dishes found matching selection.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($foods as $dish): ?>
                            <tr>
                                <td>
                                    <?php if ($dish['image_url'] && file_exists(UPLOAD_DIR . $dish['image_url'])): ?>
                                        <img src="<?= BASE_URL ?>uploads/<?= htmlspecialchars($dish['image_url']) ?>" alt="Dish Thumbnail" style="width: 50px; height: 50px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border-color);">
                                    <?php else: ?>
                                        <div style="width: 50px; height: 50px; border-radius: 8px; background: rgba(255,255,255,0.03); border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 0.65rem;">No Image</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="color: var(--text-white); display: block;"><?= htmlspecialchars($dish['name']) ?></strong>
                                    <small style="color: var(--text-muted); max-width: 250px; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?= htmlspecialchars($dish['description'] ?: 'No description recipe.') ?>
                                    </small>
                                </td>
                                <td>
                                    <span style="font-size: 0.85rem; color: rgba(255,255,255,0.85); background: rgba(255,255,255,0.03); padding: 4px 10px; border-radius: 6px; border: 1px solid var(--border-color);">
                                        <?= htmlspecialchars($dish['category_name'] ?: 'Uncategorized') ?>
                                    </span>
                                </td>
                                <td><strong style="color: var(--primary);"><?= formatPrice($dish['price']) ?></strong></td>
                                <td>
                                    <?php if ($dish['is_available'] == 1): ?>
                                        <span class="badge badge-delivered" style="font-size:0.7rem;"><i class="fa-solid fa-circle-check" style="margin-right: 4px;"></i> In Stock</span>
                                    <?php else: ?>
                                        <span class="badge badge-cancelled" style="font-size:0.7rem;"><i class="fa-solid fa-circle-xmark" style="margin-right: 4px;"></i> Out of Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('M d, Y', strtotime($dish['created_at'])) ?></td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 8px;">
                                        <a href="food_items.php?action=edit&id=<?= $dish['id'] ?>" class="action-btn edit" title="Edit Item">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <a href="food_items.php?action=delete&id=<?= $dish['id'] ?>&csrf_token=<?= $csrfToken ?>" class="action-btn delete" onclick="return confirm('Are you sure you want to delete \'<?= htmlspecialchars($dish['name'], ENT_QUOTES) ?>\'? This action is permanent.');" title="Delete Item">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($totalPages > 1): ?>
            <div style="margin-top: 30px; display: flex; justify-content: center; gap: 8px;">
                <!-- Prev Link -->
                <?php if ($page > 1): ?>
                    <a href="food_items.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&category=<?= $filter_category ?>" class="action-btn" style="width: auto; padding: 0 15px;"><i class="fa-solid fa-angle-left"></i> Prev</a>
                <?php endif; ?>

                <!-- Page numbers -->
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <span class="action-btn" style="background: var(--primary); color: white; border-color: var(--primary); width: 35px; height: 35px;"><?= $p ?></span>
                    <?php else: ?>
                        <a href="food_items.php?page=<?= $p ?>&search=<?= urlencode($search) ?>&category=<?= $filter_category ?>" class="action-btn" style="width: 35px; height: 35px;"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <!-- Next Link -->
                <?php if ($page < $totalPages): ?>
                    <a href="food_items.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&category=<?= $filter_category ?>" class="action-btn" style="width: auto; padding: 0 15px;">Next <i class="fa-solid fa-angle-right"></i></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
