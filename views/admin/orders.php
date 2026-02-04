<?php
require_once '../../config/bootstrap.php';
$orderModel = new Order($db);

if (isset($_POST['update_status'])) {
    $orderModel->updateOrderStatus($_POST['order_id'], $_POST['status'], $_POST['tracking']);
    setFlashMessage("Order #{$_POST['order_id']} updated.", "success");
}

$orders = $orderModel->getAllOrders();
include '../layouts/header.php';
?>

<div class="container-fluid py-4">
    <h3>Order Fulfillment</h3>
    <?php foreach($orders as $order): ?>
    <div class="card mb-3 shadow-sm">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <h6 class="mb-0">Order <?php echo $order['order_number']; ?></h6>
                <small class="text-muted">Customer: <?php echo $order['user_first_name']; ?> | Total: $<?php echo $order['total']; ?></small>
            </div>
            <form method="POST" class="d-flex gap-2">
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                <select name="status" class="form-select form-select-sm">
                    <option value="pending" <?php if($order['order_status']=='pending') echo 'selected'; ?>>Pending</option>
                    <option value="processing" <?php if($order['order_status']=='processing') echo 'selected'; ?>>Processing</option>
                    <option value="shipped" <?php if($order['order_status']=='shipped') echo 'selected'; ?>>Shipped</option>
                    <option value="completed" <?php if($order['order_status']=='completed') echo 'selected'; ?>>Completed</option>
                </select>
                <input type="text" name="tracking" placeholder="Tracking #" class="form-control form-control-sm" value="<?php echo $order['tracking_number']; ?>">
                <button type="submit" name="update_status" class="btn btn-sm btn-success">Save</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>