<?php
require_once '../../config/bootstrap.php';

$bookModel = new Book($db);

// Get filter parameters
$cat_id = $_GET['category'] ?? null;
$page = $_GET['page'] ?? 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Fetch data
$books = $bookModel->getAllBooks($limit, $offset, $cat_id);

$page_title = 'Browse Books';
include '../layouts/header.php'; // Check if this path is correct!
?>

<div class="container py-5">
    <div class="row">
        <div class="col-md-3">
            <h4 class="mb-3">Categories</h4>
            <div class="list-group">
                <a href="browse.php" class="list-group-item list-group-item-action <?php echo !$cat_id ? 'active' : ''; ?>">All Categories</a>
                </div>
        </div>

        <div class="col-md-9">
            <div class="row g-4">
                <?php if ($books): ?>
                    <?php foreach ($books as $book): ?>
                        <div class="col-md-4">
                            <div class="card h-100 shadow-sm">
                                <img src="../../assets/img/books/<?php echo $book['cover_image'] ?: 'default.png'; ?>" 
                                     class="card-img-top" alt="..." style="height: 300px; object-fit: cover;">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                                    <p class="text-muted small">by <?php echo htmlspecialchars($book['author']); ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="h5 mb-0">$<?php echo number_format($book['price'], 2); ?></span>
                                        <a href="details.php?id=<?php echo $book['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <p class="lead">No books found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>