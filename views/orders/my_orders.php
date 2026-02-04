<?php
require_once '../../config/bootstrap.php';

if (!isLoggedIn()) {
    redirect('/views/auth/login.php');
}

$orderModel = new Order($db);
$user_id = $_SESSION['user_id'];

// Fetch the last 20 orders
$orders = $orderModel->getUserOrders($user_id);

$page_title = 'My Orders';
include '../layouts/header.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-shopping-bag me-2"></i> My Order History</h2>
    </div>

    <?php if (empty($orders)): ?>
        <div class="text-center py-5">
            <p class="lead text-muted">You haven't placed any orders yet.</p>
            <a href="http://localhost/online-bookstore/" class="btn btn-primary">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><span class="fw-bold"><?php echo $order['order_number']; ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                            <td>$<?php echo number_format($order['total'], 2); ?></td>
                            <td>
                                <span class="badge rounded-pill bg-<?php 
                                    echo ($order['order_status'] === 'completed') ? 'success' : 
                                         (($order['order_status'] === 'cancelled') ? 'danger' : 'info'); 
                                ?>">
                                    <?php echo ucfirst($order['order_status']); ?>
                                </span>
                            </td>
                            <td><small class="text-muted"><?php echo $order['payment_method']; ?></small></td>
                            <td class="text-end">
                                <a href="details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    View Details
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../layouts/footer.php'; ?>