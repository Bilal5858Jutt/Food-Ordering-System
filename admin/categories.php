<?php
/**
 * Category Management CRUD Controller
 * Supports creating, reading, updating, searching, and deleting food categories.
 * Employs image uploads to uploads/ directory, CSRF form protection, and pagination.
 */

$pageTitle = "Manage Categories";
$activePage = "categories";
require_once __DIR__ . '/header.php';

$db = getDBConnection();
$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Create uploads folder if missing
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

// ----------------------------------------------------
// ACTION: DELETE CATEGORY
// ----------------------------------------------------
if ($action === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($token)) {
        setFlash('error', 'Security token mismatch. Cannot delete category.');
    } else {
        try {
            // Fetch old image to delete it from disk
            $stmt = $db->prepare("SELECT image_url FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            $category = $stmt->fetch();
            
            if ($category) {
                if ($category['image_url'] && file_exists(UPLOAD_DIR . $category['image_url'])) {
                    unlink(UPLOAD_DIR . $category['image_url']);
                }
                
                $deleteStmt = $db->prepare("DELETE FROM categories WHERE id = ?");
                $deleteStmt->execute([$id]);
                setFlash('success', 'Category deleted successfully.');
            } else {
                setFlash('error', 'Category not found.');
            }
        } catch (PDOException $e) {
            setFlash('error', 'Database error: ' . $e->getMessage());
        }
    }
    redirect('admin/categories.php');
}

// ----------------------------------------------------
// ACTION: ADD CATEGORY
// ----------------------------------------------------
if ($action === 'add') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $csrfToken = $_POST['csrf_token'] ?? '';
        $imageName = null;
        
        // Validation
        if (!verifyCSRFToken($csrfToken)) {
            $error = 'Security token mismatch. Please try again.';
        } elseif (empty($name)) {
            $error = 'Category name is required.';
        } else {
            // Check uniqueness of name
            $checkStmt = $db->prepare("SELECT id FROM categories WHERE name = ?");
            $checkStmt->execute([$name]);
            if ($checkStmt->fetch()) {
                $error = 'A category with this name already exists.';
            }
        }
        
        // Handle File Upload if there's no error yet
        if (empty($error) && !empty($_FILES['image']['name'])) {
            $file = $_FILES['image'];
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($fileExt, $allowedExtensions)) {
                $error = 'Invalid image format. Allowed: JPG, JPEG, PNG, GIF, WEBP.';
            } elseif ($file['size'] > 2 * 1024 * 1024) { // 2MB Limit
                $error = 'File size exceeds maximum limit of 2MB.';
            } else {
                $imageName = uniqid('cat_', true) . '.' . $fileExt;
                if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $imageName)) {
                    $error = 'Failed to upload category image.';
                    $imageName = null;
                }
            }
        }
        
        // Insert DB
        if (empty($error)) {
            try {
                $insertStmt = $db->prepare("INSERT INTO categories (name, description, image_url) VALUES (?, ?, ?)");
                $insertStmt->execute([$name, $description ?: null, $imageName]);
                setFlash('success', 'Category added successfully!');
                redirect('admin/categories.php');
            } catch (PDOException $e) {
                $error = 'Failed to create category: ' . $e->getMessage();
                // Clean up uploaded file if DB fails
                if ($imageName && file_exists(UPLOAD_DIR . $imageName)) {
                    unlink(UPLOAD_DIR . $imageName);
                }
            }
        }
    }
}

// ----------------------------------------------------
// ACTION: EDIT CATEGORY
// ----------------------------------------------------
if ($action === 'edit') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        setFlash('error', 'Category not found.');
        redirect('admin/categories.php');
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $csrfToken = $_POST['csrf_token'] ?? '';
        $imageName = $category['image_url'];
        
        // Validation
        if (!verifyCSRFToken($csrfToken)) {
            $error = 'Security token mismatch. Please try again.';
        } elseif (empty($name)) {
            $error = 'Category name is required.';
        } else {
            // Check uniqueness of name (ignoring current category)
            $checkStmt = $db->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
            $checkStmt->execute([$name, $id]);
            if ($checkStmt->fetch()) {
                $error = 'A category with this name already exists.';
            }
        }
        
        // Handle File Upload if there's no error yet
        if (empty($error) && !empty($_FILES['image']['name'])) {
            $file = $_FILES['image'];
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($fileExt, $allowedExtensions)) {
                $error = 'Invalid image format. Allowed: JPG, JPEG, PNG, GIF, WEBP.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = 'File size exceeds maximum limit of 2MB.';
            } else {
                $newImageName = uniqid('cat_', true) . '.' . $fileExt;
                if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newImageName)) {
                    // Delete old image
                    if ($category['image_url'] && file_exists(UPLOAD_DIR . $category['image_url'])) {
                        unlink(UPLOAD_DIR . $category['image_url']);
                    }
                    $imageName = $newImageName;
                } else {
                    $error = 'Failed to upload new image.';
                }
            }
        }
        
        // Update DB
        if (empty($error)) {
            try {
                $updateStmt = $db->prepare("UPDATE categories SET name = ?, description = ?, image_url = ? WHERE id = ?");
                $updateStmt->execute([$name, $description ?: null, $imageName, $id]);
                setFlash('success', 'Category updated successfully!');
                redirect('admin/categories.php');
            } catch (PDOException $e) {
                $error = 'Failed to update category: ' . $e->getMessage();
            }
        }
    }
}

// Generate CSRF Token for Forms
$csrfToken = generateCSRFToken();
?>

<!-- ---------------------------------------------------- -->
<!-- UI RENDER: ADD CATEGORY -->
<!-- ---------------------------------------------------- -->
<?php if ($action === 'add'): ?>
    <div class="admin-page-title">
        <h1>Add New Category</h1>
        <p>Create a new container classification for food items.</p>
    </div>
    
    <div class="card" style="max-width: 600px; margin: 0 auto;">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <div><?= htmlspecialchars($error) ?></div></div>
        <?php endif; ?>
        
        <form action="categories.php?action=add" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            
            <div class="form-group">
                <label for="name">Category Name <span style="color: var(--primary);">*</span></label>
                <div class="input-group">
                    <i class="fa-solid fa-tag"></i>
                    <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Burgers, Pizza, Desserts" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" class="form-control" style="padding-left:15px; height: 120px;" placeholder="Brief description details..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="image">Category Image</label>
                <div class="input-group">
                    <i class="fa-solid fa-image"></i>
                    <input type="file" name="image" id="image" class="form-control" accept="image/*">
                </div>
                <small style="color: var(--text-muted); margin-top: 5px; display: block;">Accepted formats: JPG, JPEG, PNG, GIF, WEBP. Max size: 2MB.</small>
            </div>
            
            <div style="display: flex; gap: 15px; margin-top: 30px;">
                <a href="categories.php" class="btn btn-secondary" style="width: 50%;"><i class="fa-solid fa-arrow-left"></i> Cancel</a>
                <button type="submit" class="btn" style="width: 50%;"><i class="fa-solid fa-plus"></i> Save Category</button>
            </div>
        </form>
    </div>

<!-- ---------------------------------------------------- -->
<!-- UI RENDER: EDIT CATEGORY -->
<!-- ---------------------------------------------------- -->
<?php elseif ($action === 'edit'): ?>
    <div class="admin-page-title">
        <h1>Edit Category: <?= htmlspecialchars($category['name']) ?></h1>
        <p>Modify category description or replace its profile image.</p>
    </div>
    
    <div class="card" style="max-width: 600px; margin: 0 auto;">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <div><?= htmlspecialchars($error) ?></div></div>
        <?php endif; ?>
        
        <form action="categories.php?action=edit&id=<?= $category['id'] ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            
            <div class="form-group">
                <label for="name">Category Name <span style="color: var(--primary);">*</span></label>
                <div class="input-group">
                    <i class="fa-solid fa-tag"></i>
                    <input type="text" name="name" id="name" class="form-control" value="<?= htmlspecialchars($category['name']) ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" class="form-control" style="padding-left:15px; height: 120px;"><?= htmlspecialchars($category['description']) ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Current Image</label>
                <div style="margin-bottom: 15px;">
                    <?php if ($category['image_url'] && file_exists(UPLOAD_DIR . $category['image_url'])): ?>
                        <img src="<?= BASE_URL ?>uploads/<?= htmlspecialchars($category['image_url']) ?>" alt="Category Image" style="max-width: 150px; border-radius: 8px; border: 1px solid var(--border-color);">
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
            
            <div style="display: flex; gap: 15px; margin-top: 30px;">
                <a href="categories.php" class="btn btn-secondary" style="width: 50%;"><i class="fa-solid fa-arrow-left"></i> Cancel</a>
                <button type="submit" class="btn" style="width: 50%;"><i class="fa-solid fa-check"></i> Update Category</button>
            </div>
        </form>
    </div>

<!-- ---------------------------------------------------- -->
<!-- UI RENDER: LIST & SEARCH CATEGORIES -->
<!-- ---------------------------------------------------- -->
<?php else: ?>
    <?php
    // Pagination & Search setup
    $search = sanitizeInput($_GET['search'] ?? '');
    $page = (int)($_GET['page'] ?? 1);
    if ($page < 1) $page = 1;
    $limit = 5;
    $offset = ($page - 1) * $limit;
    
    // Build SQL based on search filter
    $searchWildcard = "%$search%";
    
    $countStmt = $db->prepare("SELECT COUNT(*) FROM categories WHERE name LIKE ? OR description LIKE ?");
    $countStmt->execute([$searchWildcard, $searchWildcard]);
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = ceil($totalRecords / $limit) ?: 1;
    
    $listStmt = $db->prepare("SELECT * FROM categories WHERE name LIKE ? OR description LIKE ? ORDER BY name ASC LIMIT ? OFFSET ?");
    $listStmt->bindValue(1, $searchWildcard, PDO::PARAM_STR);
    $listStmt->bindValue(2, $searchWildcard, PDO::PARAM_STR);
    $listStmt->bindValue(3, $limit, PDO::PARAM_INT);
    $listStmt->bindValue(4, $offset, PDO::PARAM_INT);
    $listStmt->execute();
    $categories = $listStmt->fetchAll();
    ?>

    <div class="admin-page-title" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
        <div>
            <h1>Categories</h1>
            <p>Manage and organize classification tags for menu food items.</p>
        </div>
        <a href="categories.php?action=add" class="btn" style="width: auto; padding: 10px 20px;"><i class="fa-solid fa-plus"></i> Add Category</a>
    </div>

    <!-- Search & List Card -->
    <div class="table-card">
        <div class="table-header" style="justify-content: flex-end; margin-bottom: 25px;">
            <form action="categories.php" method="GET" style="display: flex; gap: 10px; width: 100%; max-width: 400px;">
                <div class="input-group" style="flex: 1;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="search" class="form-control" placeholder="Search categories..." value="<?= htmlspecialchars($search) ?>" style="padding-top: 10px; padding-bottom: 10px;">
                </div>
                <button type="submit" class="btn" style="width: auto; padding: 0 18px;"><i class="fa-solid fa-search"></i></button>
                <?php if (!empty($search)): ?>
                    <a href="categories.php" class="btn btn-secondary" style="width: auto; padding: 10px 15px;" title="Clear Search"><i class="fa-solid fa-times"></i></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Created At</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 40px 0;">No categories found matching your query.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <?php if ($cat['image_url'] && file_exists(UPLOAD_DIR . $cat['image_url'])): ?>
                                        <img src="<?= BASE_URL ?>uploads/<?= htmlspecialchars($cat['image_url']) ?>" alt="Category Thumbnail" style="width: 50px; height: 50px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border-color);">
                                    <?php else: ?>
                                        <div style="width: 50px; height: 50px; border-radius: 8px; background: rgba(255,255,255,0.03); border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; color: var(--text-muted); font-size: 0.65rem;">No Image</div>
                                    <?php endif; ?>
                                </td>
                                <td><strong style="color: var(--text-white);"><?= htmlspecialchars($cat['name']) ?></strong></td>
                                <td style="max-width: 300px; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; color: var(--text-muted);">
                                    <?= htmlspecialchars($cat['description'] ?: 'No description provided.') ?>
                                </td>
                                <td><?= date('M d, Y', strtotime($cat['created_at'])) ?></td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 8px;">
                                        <a href="categories.php?action=edit&id=<?= $cat['id'] ?>" class="action-btn edit" title="Edit Category">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <a href="categories.php?action=delete&id=<?= $cat['id'] ?>&csrf_token=<?= $csrfToken ?>" class="action-btn delete" onclick="return confirm('Are you sure you want to delete the category \'<?= htmlspecialchars($cat['name'], ENT_QUOTES) ?>\'? All linked items will have their category cleared.');" title="Delete Category">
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
                    <a href="categories.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="action-btn" style="width: auto; padding: 0 15px;"><i class="fa-solid fa-angle-left"></i> Prev</a>
                <?php endif; ?>

                <!-- Page numbers -->
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <span class="action-btn" style="background: var(--primary); color: white; border-color: var(--primary); width: 35px; height: 35px;"><?= $p ?></span>
                    <?php else: ?>
                        <a href="categories.php?page=<?= $p ?>&search=<?= urlencode($search) ?>" class="action-btn" style="width: 35px; height: 35px;"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <!-- Next Link -->
                <?php if ($page < $totalPages): ?>
                    <a href="categories.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="action-btn" style="width: auto; padding: 0 15px;">Next <i class="fa-solid fa-angle-right"></i></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
