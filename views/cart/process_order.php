<?php
require_once '../../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $user_id = $_SESSION['user_id'];
    
    $cartModel = new Cart($db);
    $orderModel = new Order($db);

    // 1. Get Cart Data - Force an empty array if null is returned
    $cart_items = $cartModel->getCartItems($user_id) ?? []; 
    $totals = $cartModel->calculateTotals($user_id) ?? ['subtotal' => 0, 'tax' => 0, 'total' => 0];

    if (empty($cart_items)) {
        setFlashMessage("Your cart is empty.", "danger");
        redirect('view.php');
    }

    // 2. Prepare Shipping Info from POST
    $shipping_info = [
        // Using ?? null helps identify if the POST key is missing entirely
        'first_name' => $_POST['first_name'] ?? null, 
        'last_name'  => $_POST['last_name'] ?? null,
        'address'    => $_POST['address'] ?? null,
        'city'       => $_POST['city'] ?? null,
        'state'      => $_POST['state'] ?? null,
        'zip'        => $_POST['zip'] ?? null,
        'phone'      => $_POST['phone'] ?? null,
        'payment_method' => $_POST['payment_method'] ?? 'COD'
    ];
    // 3. Create the Order (Model handles transaction & stock deduction)
    $result = $orderModel->createOrder($user_id, $cart_items, $shipping_info, $totals);

    if ($result['success']) {
        // Log the transaction for audit (NFR-09)
        $orderModel->logTransaction(
            $result['order_id'], 
            $user_id, 
            'purchase', 
            'success', 
            $totals['total'], 
            ['method' => $shipping_info['payment_method']]
        );

        // Redirect to success page with order ID
        redirect('/views/cart/success.php?id=' . $result['order_id']);
    } else {
        setFlashMessage("Order Error: " . $result['error'], "danger");
        redirect('/views/cart/checkout.php');
    }
} else {
    redirect('/views/cart/view.php');
}