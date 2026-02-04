<?php
require_once '../../config/bootstrap.php';
// Admin security check usually lives in header.php, but good to have here too
if (!isAdmin()) redirect(BASE_URL . '/index.php');

$orderModel = new Order($db);
$bookModel = new Book($db);
$userModel = new User($db);

$stats = [
    'total_orders' => $orderModel->countOrders(),
    'total_users'  => $userModel->countUsers(),
    'total_books'  => $bookModel->countBooks(),
    'pending_orders' => $orderModel->countOrders('pending')
];

$page_title = 'Admin Dashboard';
include '../layouts/header.php';
?>

<div class="container-fluid py-4">
    <h2 class="mb-4">Dashboard Overview</h2>
    <div class="row g-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white shadow-sm border-0">
                <div class="card-body">
                    <h6>Total Orders</h6>
                    <h2 class="mb-0"><?php echo $stats['total_orders']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white shadow-sm border-0">
                <div class="card-body">
                    <h6>Active Users</h6>
                    <h2 class="mb-0"><?php echo $stats['total_users']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white shadow-sm border-0">
                <div class="card-body">
                    <h6>Books in Library</h6>
                    <h2 class="mb-0"><?php echo $stats['total_books']; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark shadow-sm border-0">
                <div class="card-body">
                    <h6>Pending Orders</h6>
                    <h2 class="mb-0"><?php echo $stats['pending_orders']; ?></h2>
                </div>
            </div>
        </div>
    </div>
</div>