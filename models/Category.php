<?php
/**
 * Category Model
 * Handles hierarchical category structure (NFR-13)
 */

class Category {
    private $conn;
    private $table = 'categories';

    public $id;
    public $name;
    public $slug;
    public $description;
    public $parent_id;
    public $display_order;
    public $status;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get all active categories
     */
    public function getAllCategories() {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE status = 'active'
                  ORDER BY parent_id, display_order, name";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get top-level categories (parent_id IS NULL)
     */
    public function getTopCategories() {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE parent_id IS NULL AND status = 'active'
                  ORDER BY display_order, name";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get subcategories of a parent category
     */
    public function getSubcategories($parent_id) {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE parent_id = :parent_id AND status = 'active'
                  ORDER BY display_order, name";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':parent_id', $parent_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get category by ID
     */
    public function getCategoryById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return null;
    }

    /**
     * Get category by slug
     */
    public function getCategoryBySlug($slug) {
        $query = "SELECT * FROM " . $this->table . " WHERE slug = :slug LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':slug', $slug);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return null;
    }

    /**
     * Create new category (admin function)
     */
    public function create() {
        $query = "INSERT INTO " . $this->table . "
                  (name, slug, description, parent_id, display_order, status)
                  VALUES (:name, :slug, :description, :parent_id, :display_order, :status)";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->slug = $this->generateSlug($this->name);

        // Bind
        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':slug', $this->slug);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':parent_id', $this->parent_id);
        $stmt->bindParam(':display_order', $this->display_order);
        $stmt->bindParam(':status', $this->status);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    /**
     * Assign category to book
     */
    public function assignToBook($book_id, $category_id) {
        $query = "INSERT IGNORE INTO book_categories (book_id, category_id) VALUES (:book_id, :category_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':book_id', $book_id);
        $stmt->bindParam(':category_id', $category_id);
        return $stmt->execute();
    }

    /**
     * Remove category from book
     */
    public function removeFromBook($book_id, $category_id) {
        $query = "DELETE FROM book_categories WHERE book_id = :book_id AND category_id = :category_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':book_id', $book_id);
        $stmt->bindParam(':category_id', $category_id);
        return $stmt->execute();
    }

    /**
     * Get categories for a specific book
     */
    public function getBookCategories($book_id) {
        $query = "SELECT c.* FROM " . $this->table . " c
                  INNER JOIN book_categories bc ON c.id = bc.category_id
                  WHERE bc.book_id = :book_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':book_id', $book_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Generate URL-friendly slug
     */
    private function generateSlug($text) {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim($text, '-');
        return $text;
    }
}
