<?php
/**
 * Cart Model
 * Handles shopping cart operations (FR-06, FR-07)
 */

class Cart {
    private $conn;
    private $table = 'cart';

    public $id;
    public $user_id;
    public $book_id;
    public $quantity;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Add item to cart (FR-06)
     */
    public function addToCart($user_id, $book_id, $quantity = 1) {
        // Check if item already exists in cart
        $query = "SELECT id, quantity FROM " . $this->table . "
                  WHERE user_id = :user_id AND book_id = :book_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':book_id', $book_id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            // Update quantity
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $new_quantity = $row['quantity'] + $quantity;
            
            $update_query = "UPDATE " . $this->table . "
                            SET quantity = :quantity
                            WHERE id = :id";
            
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->bindParam(':quantity', $new_quantity);
            $update_stmt->bindParam(':id', $row['id']);
            
            return $update_stmt->execute();
        } else {
            // Insert new item
            $insert_query = "INSERT INTO " . $this->table . "
                            (user_id, book_id, quantity)
                            VALUES (:user_id, :book_id, :quantity)";
            
            $insert_stmt = $this->conn->prepare($insert_query);
            $insert_stmt->bindParam(':user_id', $user_id);
            $insert_stmt->bindParam(':book_id', $book_id);
            $insert_stmt->bindParam(':quantity', $quantity);
            
            return $insert_stmt->execute();
        }
    }

    /**
     * Get cart items for user with book details
     */
    public function getCartItems($user_id) {
        $query = "SELECT c.id as cart_id, c.quantity, c.added_at,
                  b.id, b.title, b.author, b.price, b.cover_image, b.stock_quantity
                  FROM " . $this->table . " c
                  INNER JOIN books b ON c.book_id = b.id
                  WHERE c.user_id = :user_id
                  ORDER BY c.added_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        if($stmt->execute()) {
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return $items ?: []; // Return empty array if no items found
        }
        
        return []; // Return empty array if query fails
    }

    /**
     * Update cart item quantity (FR-06)
     */
    public function updateQuantity($cart_id, $user_id, $quantity) {
        $query = "UPDATE " . $this->table . "
                  SET quantity = :quantity
                  WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':id', $cart_id);
        $stmt->bindParam(':user_id', $user_id);

        return $stmt->execute();
    }

    /**
     * Remove item from cart (FR-06)
     */
    public function removeFromCart($cart_id, $user_id) {
        $query = "DELETE FROM " . $this->table . "
                  WHERE id = :id AND user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $cart_id);
        $stmt->bindParam(':user_id', $user_id);

        return $stmt->execute();
    }

    /**
     * Clear entire cart for user
     */
    public function clearCart($user_id) {
        $query = "DELETE FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        return $stmt->execute();
    }

    /**
     * Calculate cart totals (FR-07)
     */
    public function calculateTotals($user_id) {
        $items = $this->getCartItems($user_id);
        
        $subtotal = 0;
        foreach($items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }

        $tax = $subtotal * TAX_RATE;
        $total = $subtotal + $tax;

        return [
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'tax' => number_format($tax, 2, '.', ''),
            'total' => number_format($total, 2, '.', ''),
            'item_count' => count($items)
        ];
    }

    /**
     * Get cart item count
     */
    public function getCartCount($user_id) {
        $query = "SELECT SUM(quantity) as total FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'] ?? 0;
    }

    /**
     * Validate cart items (check stock availability)
     */
    public function validateCart($user_id) {
        $items = $this->getCartItems($user_id);
        $errors = [];

        foreach($items as $item) {
            if($item['quantity'] > $item['stock_quantity']) {
                $errors[] = "'{$item['title']}' - Only {$item['stock_quantity']} available in stock";
            }
        }

        return $errors;
    }
}
