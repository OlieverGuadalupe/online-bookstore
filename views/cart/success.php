<?php
require_once '../../config/bootstrap.php';
$orderModel = new Order($db);

$order_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
$order = $orderModel->getOrderById($order_id, $_SESSION['user_id']);

if (!$order) {
    redirect('../books/browse.php');
}

$page_title = "Order Success";
include '../layouts/header.php';
?>

<div class="container py-5 text-center">
    <div class="mb-4">
        <i class="fas fa-check-circle fa-5x text-success"></i>
    </div>
    <h2 class="display-5 fw-bold">Thank You for Your Order!</h2>
    <p class="lead text-muted">Your order has been placed successfully.</p>
    
    <div class="card mx-auto shadow-sm" style="max-width: 500px;">
        <div class="card-body">
            <h5 class="text-uppercase small text-muted mb-3">Order Confirmation</h5>
            <h4 class="mb-3"><?php echo $order['order_number']; ?></h4>
            <p class="mb-1"><strong>Status:</strong> <span class="badge bg-warning text-dark"><?php echo ucfirst($order['order_status']); ?></span></p>
            <p><strong>Total Paid:</strong> $<?php echo number_format($order['total'], 2); ?></p>
            <hr>
            <p class="small">A confirmation email will be sent to <strong><?php echo $_SESSION['user_email'] ?? 'your email'; ?></strong> shortly.</p>
        </div>
    </div>

    <div class="mt-4">
        <a href="../books/browse.php" class="btn btn-primary px-4">Continue Shopping</a>
        <a href="../user/orders.php" class="btn btn-outline-secondary px-4">View My Orders</a>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>