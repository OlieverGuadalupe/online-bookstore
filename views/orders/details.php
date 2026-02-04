<?php
require_once '../../config/bootstrap.php';

if (!isLoggedIn()) {
    redirect('/views/auth/login.php');
}

$order_id = $_GET['id'] ?? null;
$user_id = $_SESSION['user_id'];
$orderModel = new Order($db);

// Fetch order and verify it belongs to this user
$order = $orderModel->getOrderById($order_id, $user_id);

if (!$order) {
    setFlashMessage("Order not found.", "danger");
    redirect('my_orders.php');
}

$items = $orderModel->getOrderItems($order_id);

$page_title = 'Order #' . $order['order_number'];
include '../layouts/header.php';
?>

<div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="my_orders.php">My Orders</a></li>
            <li class="breadcrumb-item active">Order Details</li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Items in this Order</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($items as $item): ?>
                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom last-child-border-0">
                        <img src="/assets/img/books/<?php echo $item['cover_image']; ?>" 
                             alt="Book Cover" class="rounded" style="width: 60px; height: 80px; object-fit: cover;">
                        <div class="ms-3 flex-grow-1">
                            <h6 class="mb-0"><?php echo $item['title']; ?></h6>
                            <small class="text-muted">Quantity: <?php echo $item['quantity']; ?></small>
                        </div>
                        <div class="text-end">
                            <span class="fw-bold">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="card-footer bg-light border-0 py-3 text-end">
                    <p class="mb-1">Subtotal: $<?php echo number_format($order['subtotal'], 2); ?></p>
                    <p class="mb-1">Tax: $<?php echo number_format($order['tax'], 2); ?></p>
                    <h4 class="text-primary mb-0">Total: $<?php echo number_format($order['total'], 2); ?></h4>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase small fw-bold">Order Status</h6>
                    <p class="h5 mb-3 text-info"><?php echo ucfirst($order['order_status']); ?></p>
                    
                    <hr>
                    
                    <h6 class="text-muted text-uppercase small fw-bold">Shipping Address</h6>
                    <p class="mb-0"><strong><?php echo $order['shipping_first_name'] . ' ' . $order['shipping_last_name']; ?></strong></p>
                    <p class="mb-0 text-muted"><?php echo $order['shipping_address']; ?></p>
                    <p class="mb-0 text-muted"><?php echo $order['shipping_city'] . ', ' . $order['shipping_state'] . ' ' . $order['shipping_zip']; ?></p>
                    <p class="mt-2 text-muted small"><i class="fas fa-phone me-1"></i> <?php echo $order['shipping_phone']; ?></p>
                </div>
            </div>

            <?php if ($order['tracking_number']): ?>
            <div class="card bg-primary text-white shadow-sm">
                <div class="card-body">
                    <h6 class="text-uppercase small fw-bold">Tracking Number</h6>
                    <p class="h5 mb-0 font-monospace"><?php echo $order['tracking_number']; ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>