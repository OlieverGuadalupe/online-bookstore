<?php
/**
 * Checkout Page (FR-08) - Stabilized Version
 */
require_once '../../config/bootstrap.php';

if(!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = '/views/cart/checkout.php';
    redirect('/views/auth/login.php');
}

$cartModel = new Cart($db);
$user_id = $_SESSION['user_id'];

// FR-07: Validate stock
$errors = $cartModel->validateCart($user_id);
if (!empty($errors)) {
    setFlashMessage(implode('<br>', $errors), "danger");
    redirect('/views/cart/view.php');
}

$totals = $cartModel->calculateTotals($user_id);
if ($totals['item_count'] == 0) {
    setFlashMessage("Your cart is empty.", "warning");
    redirect('/views/books/browse.php');
}

$page_title = 'Checkout';
include '../layouts/header.php';
?>

<div class="container py-5">
    <div class="row g-5">
        <div class="col-md-5 order-md-last">
            <h4 class="mb-3">Order Summary</h4>
            <ul class="list-group mb-3">
                <li class="list-group-item d-flex justify-content-between">
                    <span>Subtotal</span>
                    <strong>$<?php echo $totals['subtotal']; ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Tax</span>
                    <strong>$<?php echo $totals['tax']; ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between bg-light">
                    <span class="text-success">Total (USD)</span>
                    <strong class="text-success">$<?php echo $totals['total']; ?></strong>
                </li>
            </ul>
        </div>

        <div class="col-md-7">
            <h4 class="mb-3">Shipping Info</h4>
            <form action="process_order.php" method="POST">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label">First Name</label>
                        <input type="text" class="form-control" name="first_name" required>
                    </div>

                    <div class="col-sm-6">
                        <label class="form-label">Last Name</label>
                        <input type="text" class="form-control" name="last_name" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Phone Number</label>
                        <input type="text" class="form-control" name="phone" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="address" rows="2" required></textarea>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label">City</label>
                        <input type="text" class="form-control" name="city" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">State</label>
                        <input type="text" class="form-control" name="state" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Zip</label>
                        <input type="text" class="form-control" name="zip" required>
                    </div>

                    <div class="col-12 mt-4">
                        <h5>Payment Method</h5>
                        <div class="form-check">
                            <input name="payment_method" type="radio" class="form-check-input" value="COD" checked required>
                            <label class="form-check-label">Cash on Delivery</label>
                        </div>
                        <div class="form-check">
                            <input name="payment_method" type="radio" class="form-check-input" value="Stripe" required>
                            <label class="form-check-label">Credit Card</label>
                        </div>
                    </div>
                </div>

                <hr class="my-4">
                <button class="w-100 btn btn-primary btn-lg" type="submit">Complete Purchase</button>
            </form>
        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>