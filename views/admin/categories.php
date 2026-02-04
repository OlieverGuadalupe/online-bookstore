<?php
/**
 * Admin Category Management
 * Manage hierarchical book categories
 * Requirements: FR-03 (Browse by Category), NFR-13 (Scalable Categories)
 */

require_once '../../config/bootstrap.php';

// Admin security check
if (!isAdmin()) {
    redirect('/index.php');
}

$categoryModel = new Category($db);

$success_message = '';
$error_message = '';

// Handle Add Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $categoryModel->name = sanitize($_POST['category_name']);
    $categoryModel->description = sanitize($_POST['description']);
    $categoryModel->parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    
    if ($categoryModel->create()) {
        $success_message = "Category added successfully!";
    } else {
        $error_message = "Failed to add category.";
    }
}

// Handle Delete Category
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $category_id = (int)$_GET['delete'];
    
    // Check if category has subcategories
    $subcategories = $categoryModel->getSubcategories($category_id);
    
    if (empty($subcategories)) {
        $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
        if ($stmt->execute([$category_id])) {
            $success_message = "Category deleted successfully!";
        } else {
            $error_message = "Failed to delete category.";
        }
    } else {
        $error_message = "Cannot delete category with subcategories. Delete subcategories first.";
    }
}

// Get all categories for display
$all_categories = $categoryModel->getAllCategories();

$page_title = 'Manage Categories';
include '../layouts/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-folder-tree"></i> Category Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                    <i class="fas fa-plus"></i> Add New Category
                </button>
            </div>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Categories Table -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Category Name</th>
                                    <th>Slug</th>
                                    <th>Parent Category</th>
                                    <th>Description</th>
                                    <th>Books</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($all_categories)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            <i class="fas fa-folder-open fa-3x mb-3"></i>
                                            <p>No categories found. Add your first category!</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($all_categories as $category): ?>
                                        <tr>
                                            <td><?php echo $category['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($category['name']); ?></strong>
                                                <?php if ($category['parent_id']): ?>
                                                    <br><small class="text-muted"><i class="fas fa-arrow-turn-up fa-rotate-90"></i> Subcategory</small>
                                                <?php endif; ?>
                                            </td>
                                            <td><code><?php echo htmlspecialchars($category['slug']); ?></code></td>
                                            <td>
                                                <?php 
                                                if ($category['parent_id']) {
                                                    $parent = $categoryModel->getCategoryById($category['parent_id']);
                                                    echo htmlspecialchars($parent['name']);
                                                } else {
                                                    echo '<span class="text-muted">Top Level</span>';
                                                }
                                                ?>
                                            </td>
                                            <td><?php echo htmlspecialchars(substr($category['description'], 0, 50)) . (strlen($category['description']) > 50 ? '...' : ''); ?></td>
                                            <td>
                                                <?php
                                                $stmt = $db->prepare("SELECT COUNT(*) FROM book_categories WHERE category_id = ?");
                                                $stmt->execute([$category['id']]);
                                                $book_count = $stmt->fetchColumn();
                                                ?>
                                                <span class="badge bg-info"><?php echo $book_count; ?> books</span>
                                            </td>
                                            <td><?php echo formatDate($category['created_at']); ?></td>
                                            <td>
                                                <a href="?delete=<?php echo $category['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Are you sure you want to delete this category?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        
                                        <?php
                                        // Show subcategories indented
                                        $subcategories = $categoryModel->getSubcategories($category['id']);
                                        foreach ($subcategories as $subcat):
                                        ?>
                                            <tr class="table-secondary">
                                                <td><?php echo $subcat['id']; ?></td>
                                                <td class="ps-5">
                                                    <i class="fas fa-level-up-alt fa-rotate-90"></i>
                                                    <?php echo htmlspecialchars($subcat['name']); ?>
                                                </td>
                                                <td><code><?php echo htmlspecialchars($subcat['slug']); ?></code></td>
                                                <td><?php echo htmlspecialchars($category['name']); ?></td>
                                                <td><?php echo htmlspecialchars(substr($subcat['description'], 0, 50)); ?></td>
                                                <td>
                                                    <?php
                                                    $stmt = $db->prepare("SELECT COUNT(*) FROM book_categories WHERE category_id = ?");
                                                    $stmt->execute([$subcat['id']]);
                                                    $subcat_count = $stmt->fetchColumn();
                                                    ?>
                                                    <span class="badge bg-info"><?php echo $subcat_count; ?> books</span>
                                                </td>
                                                <td><?php echo formatDate($subcat['created_at']); ?></td>
                                                <td>
                                                    <a href="?delete=<?php echo $subcat['id']; ?>" 
                                                       class="btn btn-sm btn-outline-danger"
                                                       onclick="return confirm('Are you sure?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-folder-plus"></i> Add New Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="category_name" class="form-label">Category Name *</label>
                        <input type="text" class="form-control" id="category_name" name="category_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="parent_id" class="form-label">Parent Category</label>
                        <select class="form-select" id="parent_id" name="parent_id">
                            <option value="">Top Level Category</option>
                            <?php 
                            $top_categories = array_filter($all_categories, function($cat) {
                                return $cat['parent_id'] === null;
                            });
                            foreach ($top_categories as $cat): 
                            ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Leave empty for top-level category</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_category" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>
