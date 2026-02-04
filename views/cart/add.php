<?php
require_once '../../config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $book_id = filter_input(INPUT_POST, 'book_id', FILTER_SANITIZE_NUMBER_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_SANITIZE_NUMBER_INT) ?? 1;
    $user_id = $_SESSION['user_id'];

    $cartModel = new Cart($db);
    
    if ($cartModel->addToCart($user_id, $book_id, $quantity)) {
        setFlashMessage("Item added to cart successfully!", "success");
    } else {
        setFlashMessage("Failed to add item. Please try again.", "danger");
    }
}
redirect('/views/cart/view.php');