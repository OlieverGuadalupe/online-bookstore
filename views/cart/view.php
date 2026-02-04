<?php
/**
 * View Shopping Cart (FR-06, FR-07)
 */

require_once '../../config/bootstrap.php';

if(!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = '/views/cart/view.php';
    redirect('/views/auth/login.php');
}

$cartModel = new Cart($db);
$cart_items = $cartModel->getCartItems($_SESSION['user_id']);
$totals = $cartModel->calculateTotals($_SESSION['user_id']);

$page_title = 'Shopping Cart';
include '../layouts/header.php';
?>

<div class="container py-5">
    <h2 class="mb-4"><i class="fas fa-shopping-cart"></i> Shopping Cart</h2>

    <?php if(!empty($cart_items)): ?>
        <div class="row">
            <div class="col-lg-8">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($cart_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo getBookImageUrl($item['cover_image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($item['title']); ?>"
                                                 style="width: 60px; height: 80px; object-fit: cover;" 
                                                 class="me-3">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($item['title']); ?></h6>
                                                <small class="text-muted">by <?php echo htmlspecialchars($item['author']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo formatPrice($item['price']); ?></td>
                                    <td>
                                        <form action="update.php" method="POST" class="d-inline">
                                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                                   min="1" max="<?php echo $item['stock_quantity']; ?>" 
                                                   class="form-control form-control-sm" style="width: 70px;" 
                                                   onchange="this.form.submit()">
                                        </form>
                                    </td>
                                    <td><?php echo formatPrice($item['price'] * $item['quantity']); ?></td>
                                    <td>
                                        <form action="remove.php" method="POST">
                                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" 
                                                    data-confirm="Remove this item from cart?">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Order Summary</h5>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span><?php echo formatPrice($totals['subtotal']); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax (8%):</span>
                            <span><?php echo formatPrice($totals['tax']); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total:</strong>
                            <strong class="text-primary"><?php echo formatPrice($totals['total']); ?></strong>
                        </div>
                        <a href="checkout.php" class="btn btn-primary w-100">
                            <i class="fas fa-shopping-bag"></i> Proceed to Checkout
                        </a>
                        <a href="../books/browse.php" class="btn btn-outline-secondary w-100 mt-2">
                            Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-shopping-cart fa-5x text-muted mb-3"></i>
            <h3>Your cart is empty</h3>
            <p class="text-muted">Start adding some books to your cart!</p>
            <a href="../books/browse.php" class="btn btn-primary">
                <i class="fas fa-book"></i> Browse Books
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include '../layouts/footer.php'; ?>
