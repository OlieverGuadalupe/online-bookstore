<?php
require_once '../../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $cart_id = filter_input(INPUT_POST, 'cart_id', FILTER_SANITIZE_NUMBER_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_SANITIZE_NUMBER_INT);
    $user_id = $_SESSION['user_id'];

    $cartModel = new Cart($db);
    
    // Optional: You could use your validateCart method here too
    if ($cartModel->updateQuantity($cart_id, $user_id, $quantity)) {
        setFlashMessage("Quantity updated.", "success");
    }
}
redirect('/views/cart/view.php');