<?php
/**
 * Homepage - Online Bookstore System
 * Displays featured books and categories
 */

require_once 'config/bootstrap.php';

// Initialize models
$bookModel = new Book($db);
$categoryModel = new Category($db);

// Get featured books
$featured_books = $bookModel->getFeaturedBooks(8);

// Get top categories
$categories = $categoryModel->getTopCategories();

// Get cart count if logged in
$cart_count = 0;
if(isLoggedIn()) {
    $cartModel = new Cart($db);
    $cart_count = $cartModel->getCartCount($_SESSION['user_id']);
}

// Page title
$page_title = 'Home';

// Include header
include 'views/layouts/header.php';
?>

<!-- Hero Section -->
<section class="hero-section bg-primary text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-3">Welcome to Online Bookstore</h1>
                <p class="lead mb-4">Discover thousands of books across all genres. From bestsellers to hidden gems, find your next great read here.</p>
                <a href="views/books/browse.php" class="btn btn-light btn-lg">Browse Books</a>
            </div>
            <div class="col-lg-6 text-center">
                <i class="fas fa-book-open" style="font-size: 200px; opacity: 0.3;"></i>
            </div>
        </div>
    </div>
</section>

<!-- Search Section -->
<section class="search-section py-4 bg-light">
    <div class="container">
        <form action="views/books/search.php" method="GET" class="row g-3">
            <div class="col-lg-10">
                <div class="input-group input-group-lg">
                    <input type="text" name="q" class="form-control" placeholder="Search by title, author, or ISBN..." required>
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </div>
        </form>
    </div>
</section>

<!-- Categories Section -->
<section class="categories-section py-5">
    <div class="container">
        <h2 class="text-center mb-4">Browse by Category</h2>
        <div class="row g-3">
            <?php if(!empty($categories)): ?>
                <?php foreach($categories as $category): ?>
                    <div class="col-md-4 col-lg-3">
                        <a href="views/books/browse.php?category=<?php echo $category['id']; ?>" class="text-decoration-none">
                            <div class="card h-100 text-center category-card">
                                <div class="card-body">
                                    <i class="fas fa-folder-open fa-3x text-primary mb-3"></i>
                                    <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                                    <?php if($category['description']): ?>
                                        <p class="card-text text-muted small"><?php echo htmlspecialchars($category['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <p class="text-center text-muted">No categories available.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Featured Books Section -->
<section class="featured-books py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-4">Featured Books</h2>
        <div class="row g-4">
            <?php if(!empty($featured_books)): ?>
                <?php foreach($featured_books as $book): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 book-card">
                            <a href="views/books/details.php?id=<?php echo $book['id']; ?>">
                                <img src="<?php echo getBookImageUrl($book['cover_image']); ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($book['title']); ?>"
                                     style="height: 300px; object-fit: cover;">
                            </a>
                            <div class="card-body">
                                <h5 class="card-title">
                                    <a href="views/books/details.php?id=<?php echo $book['id']; ?>" 
                                       class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars(truncateText($book['title'], 50)); ?>
                                    </a>
                                </h5>
                                <p class="card-text text-muted small">
                                    by <?php echo htmlspecialchars($book['author']); ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-primary fw-bold fs-5"><?php echo formatPrice($book['price']); ?></span>
                                    <?php if($book['stock_quantity'] > 0): ?>
                                        <span class="badge bg-success">In Stock</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Out of Stock</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if($book['stock_quantity'] > 0): ?>
                                <div class="card-footer bg-transparent">
                                    <?php if(isLoggedIn()): ?>
                                        <form action="views/cart/add.php" method="POST">
                                            <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="fas fa-cart-plus"></i> Add to Cart
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <a href="views/auth/login.php" class="btn btn-outline-primary w-100">
                                            Login to Purchase
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <p class="text-center text-muted">No featured books available.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="views/books/browse.php" class="btn btn-primary btn-lg">View All Books</a>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features-section py-5">
    <div class="container">
        <div class="row text-center g-4">
            <div class="col-md-3">
                <i class="fas fa-shipping-fast fa-3x text-primary mb-3"></i>
                <h5>Fast Delivery</h5>
                <p class="text-muted">Get your books delivered quickly to your doorstep</p>
            </div>
            <div class="col-md-3">
                <i class="fas fa-lock fa-3x text-primary mb-3"></i>
                <h5>Secure Payment</h5>
                <p class="text-muted">All transactions are encrypted and secure</p>
            </div>
            <div class="col-md-3">
                <i class="fas fa-book fa-3x text-primary mb-3"></i>
                <h5>Wide Selection</h5>
                <p class="text-muted">Thousands of titles across all genres</p>
            </div>
            <div class="col-md-3">
                <i class="fas fa-headset fa-3x text-primary mb-3"></i>
                <h5>24/7 Support</h5>
                <p class="text-muted">Our support team is always ready to help</p>
            </div>
        </div>
    </div>
</section>

<style>
.category-card {
    transition: transform 0.3s, box-shadow 0.3s;
    cursor: pointer;
}

.category-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.book-card {
    transition: transform 0.3s, box-shadow 0.3s;
}

.book-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}
</style>

<?php include 'views/layouts/footer.php'; ?>
