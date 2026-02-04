<?php
require_once '../../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $cart_id = filter_input(INPUT_POST, 'cart_id', FILTER_SANITIZE_NUMBER_INT);
    $user_id = $_SESSION['user_id'];

    $cartModel = new Cart($db);
    
    if ($cartModel->removeFromCart($cart_id, $user_id)) {
        setFlashMessage("Item removed from cart.", "info");
    }
}
redirect('/views/cart/view.php');