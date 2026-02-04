<?php
/**
 * Admin Book Management - Complete Implementation
 * Add, Edit, Delete books with image upload
 * Requirements: FR-11 (Admin Book Management)
 */

require_once '../../config/bootstrap.php';

// Admin security check
if (!isAdmin()) {
    redirect('/index.php');
}

$bookModel = new Book($db);
$categoryModel = new Category($db);

$success_message = '';
$error_message = '';

// Create uploads directory if it doesn't exist
$upload_dir = '../../public/uploads/books/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Handle Add Book
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $errors = [];
    
    // Validate inputs
    $title = sanitize($_POST['title']);
    $author = sanitize($_POST['author']);
    $isbn = sanitize($_POST['isbn']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock_quantity'];
    $description = sanitize($_POST['description']);
    $publisher = sanitize($_POST['publisher']);
    $year = (int)$_POST['publication_year'];
    
    if (empty($title)) $errors[] = "Title is required";
    if (empty($author)) $errors[] = "Author is required";
    if ($price <= 0) $errors[] = "Price must be greater than 0";
    if ($stock < 0) $errors[] = "Stock cannot be negative";
    
    // Handle file upload
    $cover_image = 'default-book.jpg';
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        $file_type = $_FILES['cover_image']['type'];
        
        if (!in_array($file_type, $allowed_types)) {
            $errors[] = "Only JPG, PNG, and WEBP images are allowed";
        } else {
            $extension = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
            $cover_image = uniqid('book_') . '.' . $extension;
            $target_file = $upload_dir . $cover_image;
            
            if (!move_uploaded_file($_FILES['cover_image']['tmp_name'], $target_file)) {
                $errors[] = "Failed to upload image";
                $cover_image = 'default-book.jpg';
            }
        }
    }
    
    if (empty($errors)) {
        $bookModel->title = $title;
        $bookModel->author = $author;
        $bookModel->isbn = $isbn;
        $bookModel->price = $price;
        $bookModel->stock_quantity = $stock;
        $bookModel->description = $description;
        $bookModel->publisher = $publisher;
        $bookModel->publication_year = $year;
        $bookModel->cover_image = $cover_image;
        
        if ($book_id = $bookModel->create()) {
            // Assign categories
            if (!empty($_POST['categories'])) {
                foreach ($_POST['categories'] as $cat_id) {
                    $categoryModel->assignToBook($book_id, (int)$cat_id);
                }
            }
            $success_message = "Book added successfully!";
        } else {
            $error_message = "Failed to add book";
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// Handle Update Book
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_book'])) {
    $book_id = (int)$_POST['book_id'];
    
    $bookModel->id = $book_id;
    $bookModel->title = sanitize($_POST['title']);
    $bookModel->author = sanitize($_POST['author']);
    $bookModel->isbn = sanitize($_POST['isbn']);
    $bookModel->price = (float)$_POST['price'];
    $bookModel->stock_quantity = (int)$_POST['stock_quantity'];
    $bookModel->description = sanitize($_POST['description']);
    $bookModel->publisher = sanitize($_POST['publisher']);
    $bookModel->publication_year = (int)$_POST['publication_year'];
    
    // Handle new cover image upload
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $extension = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
        $cover_image = uniqid('book_') . '.' . $extension;
        $target_file = $upload_dir . $cover_image;
        
        if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $target_file)) {
            $bookModel->cover_image = $cover_image;
        }
    } else {
        $bookModel->cover_image = $_POST['existing_cover'];
    }
    
    if ($bookModel->update()) {
        // Update categories
        $db->prepare("DELETE FROM book_categories WHERE book_id = ?")->execute([$book_id]);
        if (!empty($_POST['categories'])) {
            foreach ($_POST['categories'] as $cat_id) {
                $categoryModel->assignToBook($book_id, (int)$cat_id);
            }
        }
        $success_message = "Book updated successfully!";
    } else {
        $error_message = "Failed to update book";
    }
}

// Handle Delete Book
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $book_id = (int)$_GET['delete'];
    $bookModel->id = $book_id;
    
    // Check if book is in any orders
    $stmt = $db->prepare("SELECT COUNT(*) FROM order_items WHERE book_id = ?");
    $stmt->execute([$book_id]);
    $in_orders = $stmt->fetchColumn();
    
    if ($in_orders > 0) {
        $error_message = "Cannot delete book that has been ordered. Found in $in_orders orders.";
    } else {
        // Delete from cart and categories first
        $db->prepare("DELETE FROM cart WHERE book_id = ?")->execute([$book_id]);
        $db->prepare("DELETE FROM book_categories WHERE book_id = ?")->execute([$book_id]);
        
        if ($bookModel->delete()) {
            $success_message = "Book deleted successfully!";
        } else {
            $error_message = "Failed to delete book";
        }
    }
}

// Get all books with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$books = $bookModel->getAllBooks($limit, $offset);
$total_books = $bookModel->countBooks();
$total_pages = ceil($total_books / $limit);

// Get all categories for dropdown
$categories = $categoryModel->getAllCategories();

$page_title = 'Manage Books';
include '../layouts/header.php';
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-book"></i> Book Inventory Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBookModal">
                    <i class="fas fa-plus"></i> Add New Book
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
            
            <!-- Books Table -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Cover</th>
                                    <th>Title / Author</th>
                                    <th>ISBN</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Categories</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($books as $book): ?>
                                    <tr>
                                        <td>
                                            <img src="../../public/uploads/books/<?php echo htmlspecialchars($book['cover_image']); ?>" 
                                                 alt="Cover" 
                                                 style="width: 50px; height: 70px; object-fit: cover;"
                                                 onerror="this.src='../../public/uploads/books/default-book.jpg'">
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($book['title']); ?></strong><br>
                                            <small class="text-muted">by <?php echo htmlspecialchars($book['author']); ?></small>
                                        </td>
                                        <td><code><?php echo htmlspecialchars($book['isbn']); ?></code></td>
                                        <td><strong><?php echo formatPrice($book['price']); ?></strong></td>
                                        <td>
                                            <?php if ($book['stock_quantity'] <= 5): ?>
                                                <span class="badge bg-danger"><?php echo $book['stock_quantity']; ?></span>
                                            <?php elseif ($book['stock_quantity'] <= 20): ?>
                                                <span class="badge bg-warning text-dark"><?php echo $book['stock_quantity']; ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-success"><?php echo $book['stock_quantity']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $book_cats = $categoryModel->getBookCategories($book['id']);
                                            foreach ($book_cats as $cat) {
                                                echo '<span class="badge bg-info me-1">' . htmlspecialchars($cat['name']) . '</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editBookModal<?php echo $book['id']; ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="?delete=<?php echo $book['id']; ?>" 
                                                   class="btn btn-outline-danger"
                                                   onclick="return confirm('Are you sure you want to delete this book?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                    <!-- Edit Book Modal -->
                                    <div class="modal fade" id="editBookModal<?php echo $book['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-warning">
                                                    <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Book</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" enctype="multipart/form-data">
                                                    <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                                    <input type="hidden" name="existing_cover" value="<?php echo $book['cover_image']; ?>">
                                                    <div class="modal-body">
                                                        <div class="row">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Title *</label>
                                                                <input type="text" class="form-control" name="title" 
                                                                       value="<?php echo htmlspecialchars($book['title']); ?>" required>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Author *</label>
                                                                <input type="text" class="form-control" name="author" 
                                                                       value="<?php echo htmlspecialchars($book['author']); ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="row">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">ISBN</label>
                                                                <input type="text" class="form-control" name="isbn" 
                                                                       value="<?php echo htmlspecialchars($book['isbn']); ?>">
                                                            </div>
                                                            <div class="col-md-3 mb-3">
                                                                <label class="form-label">Price *</label>
                                                                <input type="number" step="0.01" class="form-control" name="price" 
                                                                       value="<?php echo $book['price']; ?>" required>
                                                            </div>
                                                            <div class="col-md-3 mb-3">
                                                                <label class="form-label">Stock *</label>
                                                                <input type="number" class="form-control" name="stock_quantity" 
                                                                       value="<?php echo $book['stock_quantity']; ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="row">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Publisher</label>
                                                                <input type="text" class="form-control" name="publisher" 
                                                                       value="<?php echo htmlspecialchars($book['publisher'] ?? ''); ?>">
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label">Publication Year</label>
                                                                <input type="number" class="form-control" name="publication_year" 
                                                                       value="<?php echo $book['publication_year'] ?? ''; ?>">
                                                            </div>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Description</label>
                                                            <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($book['description'] ?? ''); ?></textarea>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Categories</label>
                                                            <select class="form-select" name="categories[]" multiple size="5">
                                                                <?php
                                                                $selected_cats = array_column($categoryModel->getBookCategories($book['id']), 'id');
                                                                foreach ($categories as $cat):
                                                                ?>
                                                                    <option value="<?php echo $cat['id']; ?>" 
                                                                            <?php echo in_array($cat['id'], $selected_cats) ? 'selected' : ''; ?>>
                                                                        <?php echo htmlspecialchars($cat['name']); ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Cover Image</label>
                                                            <input type="file" class="form-control" name="cover_image" accept="image/*">
                                                            <small class="text-muted">Leave empty to keep current image</small>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="update_book" class="btn btn-warning">
                                                            <i class="fas fa-save"></i> Update Book
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Book Modal -->
<div class="modal fade" id="addBookModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-book-medical"></i> Add New Book</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Author *</label>
                            <input type="text" class="form-control" name="author" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">ISBN</label>
                            <input type="text" class="form-control" name="isbn" placeholder="978-0-123456-78-9">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Price ($) *</label>
                            <input type="number" step="0.01" class="form-control" name="price" required min="0">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Stock Quantity *</label>
                            <input type="number" class="form-control" name="stock_quantity" required min="0" value="0">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Publisher</label>
                            <input type="text" class="form-control" name="publisher">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Publication Year</label>
                            <input type="number" class="form-control" name="publication_year" min="1900" max="<?php echo date('Y'); ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Enter book description..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Categories</label>
                        <select class="form-select" name="categories[]" multiple size="5">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cover Image</label>
                        <input type="file" class="form-control" name="cover_image" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_book" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Book
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>
