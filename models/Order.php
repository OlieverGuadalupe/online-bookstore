<?php
/**
 * Order Model
 * Handles order processing and management (FR-08, FR-09, FR-10, FR-12)
 */

class Order {
    private $conn;
    private $table = 'orders';

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Create new order (FR-08)
     */
    public function createOrder($user_id, $cart_items, $shipping_info, $totals) {
        try {
            $this->conn->beginTransaction();

            // Generate unique order number
            $order_number = $this->generateOrderNumber();

            // 1. Insert Main Order
            $query = "INSERT INTO " . $this->table . "
                      (user_id, order_number, subtotal, tax, total,
                       shipping_first_name, shipping_last_name, shipping_address,
                       shipping_city, shipping_state, shipping_zip, shipping_phone,
                       payment_method, payment_status, order_status)
                      VALUES (:user_id, :order_number, :subtotal, :tax, :total,
                              :first_name, :last_name, :address, :city, :state, :zip, :phone,
                              :payment_method, 'pending', 'pending')";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':order_number', $order_number);
            $stmt->bindParam(':subtotal', $totals['subtotal']);
            $stmt->bindParam(':tax', $totals['tax']);
            $stmt->bindParam(':total', $totals['total']);
            $stmt->bindParam(':first_name', $shipping_info['first_name']);
            $stmt->bindParam(':last_name', $shipping_info['last_name']);
            $stmt->bindParam(':address', $shipping_info['address']);
            $stmt->bindParam(':city', $shipping_info['city']);
            $stmt->bindParam(':state', $shipping_info['state']);
            $stmt->bindParam(':zip', $shipping_info['zip']);
            $stmt->bindParam(':phone', $shipping_info['phone']);
            $stmt->bindParam(':payment_method', $shipping_info['payment_method']);
            
            if (empty($cart_items) || !is_array($cart_items)) {
                return [
                    'success' => false, 
                    'error' => 'Your cart is empty. Please add items before checking out.'
                ];
            }

            $stmt->execute();
            $order_id = $this->conn->lastInsertId();

            // 2. Prepare Item and Stock statements OUTSIDE the loop
            $item_query = "INSERT INTO order_items (order_id, book_id, quantity, price, subtotal)
                           VALUES (:order_id, :book_id, :quantity, :price, :subtotal)";
            $item_stmt = $this->conn->prepare($item_query);

            $stock_query = "UPDATE books SET stock_quantity = stock_quantity - :qty
                            WHERE id = :book_id AND stock_quantity >= :qty";
            $stock_stmt = $this->conn->prepare($stock_query);

            // 3. Loop through items
            foreach($cart_items as $item) {
                $subtotal = $item['price'] * $item['quantity'];
                
                // Bind and Execute Order Item
                $item_stmt->bindParam(':order_id', $order_id);
                $item_stmt->bindParam(':book_id', $item['id']);
                $item_stmt->bindParam(':quantity', $item['quantity']);
                $item_stmt->bindParam(':price', $item['price']);
                $item_stmt->bindParam(':subtotal', $subtotal);
                $item_stmt->execute();

                // Bind and Execute Stock Update
                $stock_stmt->bindParam(':qty', $item['quantity']);
                $stock_stmt->bindParam(':book_id', $item['id']);
                
                $stock_stmt->execute();
                
                if($stock_stmt->rowCount() == 0) {
                    throw new Exception("Insufficient stock for: " . $item['title']);
                }
            }

            // Clear user's cart
            $cart_query = "DELETE FROM cart WHERE user_id = :user_id";
            $cart_stmt = $this->conn->prepare($cart_query);
            $cart_stmt->bindParam(':user_id', $user_id);
            $cart_stmt->execute();

            $this->conn->commit();

            return [
                'success' => true,
                'order_id' => $order_id,
                'order_number' => $order_number
            ];

        } catch(Exception $e) {
            $this->conn->rollBack();
            error_log("Order creation failed: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Update payment status
     */
    public function updatePaymentStatus($order_id, $status, $payment_intent_id = null) {
        $query = "UPDATE " . $this->table . "
                  SET payment_status = :status,
                      stripe_payment_intent_id = :payment_intent_id,
                      order_status = CASE 
                        WHEN :status = 'completed' THEN 'processing'
                        WHEN :status = 'failed' THEN 'cancelled'
                        ELSE order_status
                      END
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':payment_intent_id', $payment_intent_id);
        $stmt->bindParam(':id', $order_id);

        return $stmt->execute();
    }

    /**
     * Get user's orders (FR-10)
     */
    public function getUserOrders($user_id, $limit = 20, $offset = 0) {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE user_id = :user_id
                  ORDER BY created_at DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get order details by ID
     */
    public function getOrderById($order_id, $user_id = null) {
        $query = "SELECT o.*, 
                  u.email, u.first_name as user_first_name, u.last_name as user_last_name
                  FROM " . $this->table . " o
                  INNER JOIN users u ON o.user_id = u.id
                  WHERE o.id = :id";

        if($user_id !== null) {
            $query .= " AND o.user_id = :user_id";
        }
        
        $query .= " LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $order_id);
        
        if($user_id !== null) {
            $stmt->bindParam(':user_id', $user_id);
        }
        
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return null;
    }

    /**
     * Get order items
     */
    public function getOrderItems($order_id) {
        $query = "SELECT oi.*, b.title, b.author, b.cover_image
                  FROM order_items oi
                  INNER JOIN books b ON oi.book_id = b.id
                  WHERE oi.order_id = :order_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all orders (admin function - FR-12)
     */
    public function getAllOrders($limit = 20, $offset = 0, $status_filter = null) {
        $query = "SELECT o.*, 
                  u.email, u.first_name as user_first_name, u.last_name as user_last_name
                  FROM " . $this->table . " o
                  INNER JOIN users u ON o.user_id = u.id";

        if($status_filter) {
            $query .= " WHERE o.order_status = :status";
        }

        $query .= " ORDER BY o.created_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        
        if($status_filter) {
            $stmt->bindParam(':status', $status_filter);
        }
        
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update order status (FR-12)
     */
    public function updateOrderStatus($order_id, $status, $tracking_number = null) {
        $query = "UPDATE " . $this->table . "
                  SET order_status = :status,
                      tracking_number = :tracking_number
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':tracking_number', $tracking_number);
        $stmt->bindParam(':id', $order_id);

        return $stmt->execute();
    }

    /**
     * Log transaction (NFR-09)
     */
    public function logTransaction($order_id, $user_id, $type, $status, $amount, $response, $error = null) {
        $query = "INSERT INTO transaction_logs
                  (order_id, user_id, transaction_type, status, amount, stripe_response, error_message, ip_address, user_agent)
                  VALUES (:order_id, :user_id, :type, :status, :amount, :response, :error, :ip, :ua)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':type', $type);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':amount', $amount);
        
        $response_json = json_encode($response);
        $stmt->bindParam(':response', $response_json);
        $stmt->bindParam(':error', $error);
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $stmt->bindParam(':ip', $ip);
        $stmt->bindParam(':ua', $ua);

        return $stmt->execute();
    }

    /**
     * Generate unique order number
     */
    private function generateOrderNumber() {
        return 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    }

    /**
     * Count total orders
     */
    public function countOrders($status_filter = null) {
        if($status_filter) {
            $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE order_status = :status";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':status', $status_filter);
        } else {
            $query = "SELECT COUNT(*) as total FROM " . $this->table;
            $stmt = $this->conn->prepare($query);
        }
        
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
}
