<?php
/**
 * Book Model
 * Handles all book-related database operations
 * Implements FR-03, FR-04, FR-05, FR-11
 */

class Book {
    private $conn;
    private $table = 'books';

    public $id;
    public $isbn;
    public $title;
    public $author;
    public $publisher;
    public $publication_year;
    public $description;
    public $price;
    public $stock_quantity;
    public $cover_image;
    public $pages;
    public $language;
    public $status;
    public $featured;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get all books with pagination (FR-03)
     */
    public function getAllBooks($limit = ITEMS_PER_PAGE, $offset = 0, $category_id = null) {
        if ($category_id) {
            $query = "SELECT DISTINCT b.* 
                      FROM " . $this->table . " b
                      INNER JOIN book_categories bc ON b.id = bc.book_id
                      WHERE bc.category_id = :category_id AND b.status = 'available'
                      ORDER BY b.created_at DESC
                      LIMIT :limit OFFSET :offset";
        } else {
            $query = "SELECT * FROM " . $this->table . "
                      WHERE status = 'available'
                      ORDER BY created_at DESC
                      LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->conn->prepare($query);
        
        if ($category_id) {
            $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
        }
        
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Search books by title, author, or ISBN (FR-04)
     * Uses FULLTEXT index for performance (NFR-01)
     */
    public function searchBooks($keyword, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE (MATCH(title, author, description) AGAINST(:keyword IN NATURAL LANGUAGE MODE)
                  OR isbn LIKE :isbn_keyword)
                  AND status = 'available'
                  ORDER BY 
                    CASE 
                      WHEN title LIKE :exact_keyword THEN 1
                      WHEN author LIKE :exact_keyword THEN 2
                      ELSE 3
                    END,
                    created_at DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        
        $keyword = htmlspecialchars(strip_tags($keyword));
        $isbn_keyword = '%' . $keyword . '%';
        $exact_keyword = '%' . $keyword . '%';
        
        $stmt->bindParam(':keyword', $keyword);
        $stmt->bindParam(':isbn_keyword', $isbn_keyword);
        $stmt->bindParam(':exact_keyword', $exact_keyword);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get book by ID (FR-05)
     */
    public function getBookById($id) {
        $query = "SELECT b.*, 
                  GROUP_CONCAT(c.name) as categories
                  FROM " . $this->table . " b
                  LEFT JOIN book_categories bc ON b.id = bc.book_id
                  LEFT JOIN categories c ON bc.category_id = c.id
                  WHERE b.id = :id
                  GROUP BY b.id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $book = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Increment view count
            $this->incrementViews($id);
            
            return $book;
        }

        return null;
    }

    /**
     * Get featured books for homepage
     */
    public function getFeaturedBooks($limit = 8) {
        $query = "SELECT * FROM " . $this->table . "
                  WHERE featured = 1 AND status = 'available'
                  ORDER BY views DESC, created_at DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create new book (FR-11)
     */
    public function create() {
        $query = "INSERT INTO " . $this->table . "
                  (isbn, title, author, publisher, publication_year, description, price, 
                   stock_quantity, cover_image, pages, language, status, featured)
                  VALUES (:isbn, :title, :author, :publisher, :publication_year, :description, 
                          :price, :stock_quantity, :cover_image, :pages, :language, :status, :featured)";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->isbn = htmlspecialchars(strip_tags($this->isbn));
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->author = htmlspecialchars(strip_tags($this->author));

        // Bind
        $stmt->bindParam(':isbn', $this->isbn);
        $stmt->bindParam(':title', $this->title);
        $stmt->bindParam(':author', $this->author);
        $stmt->bindParam(':publisher', $this->publisher);
        $stmt->bindParam(':publication_year', $this->publication_year);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':price', $this->price);
        $stmt->bindParam(':stock_quantity', $this->stock_quantity);
        $stmt->bindParam(':cover_image', $this->cover_image);
        $stmt->bindParam(':pages', $this->pages);
        $stmt->bindParam(':language', $this->language);
        $stmt->bindParam(':status', $this->status);
        $stmt->bindParam(':featured', $this->featured);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    /**
     * Update book (FR-11)
     */
    public function update() {
        $query = "UPDATE " . $this->table . "
                  SET title = :title,
                      author = :author,
                      publisher = :publisher,
                      publication_year = :publication_year,
                      description = :description,
                      price = :price,
                      stock_quantity = :stock_quantity,
                      cover_image = :cover_image,
                      pages = :pages,
                      language = :language,
                      status = :status,
                      featured = :featured
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);

        // Sanitize
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->author = htmlspecialchars(strip_tags($this->author));

        // Bind
        $stmt->bindParam(':title', $this->title);
        $stmt->bindParam(':author', $this->author);
        $stmt->bindParam(':publisher', $this->publisher);
        $stmt->bindParam(':publication_year', $this->publication_year);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':price', $this->price);
        $stmt->bindParam(':stock_quantity', $this->stock_quantity);
        $stmt->bindParam(':cover_image', $this->cover_image);
        $stmt->bindParam(':pages', $this->pages);
        $stmt->bindParam(':language', $this->language);
        $stmt->bindParam(':status', $this->status);
        $stmt->bindParam(':featured', $this->featured);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    /**
     * Delete book (FR-11)
     */
    public function delete() {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        return $stmt->execute();
    }

    /**
     * Update stock quantity
     */
    public function updateStock($book_id, $quantity) {
        $query = "UPDATE " . $this->table . "
                  SET stock_quantity = stock_quantity - :quantity
                  WHERE id = :id AND stock_quantity >= :quantity";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':id', $book_id);

        return $stmt->execute();
    }

    /**
     * Increment view count
     */
    private function incrementViews($id) {
        $query = "UPDATE " . $this->table . " SET views = views + 1 WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
    }

    /**
     * Count total books
     */
    public function countBooks($category_id = null) {
        if ($category_id) {
            $query = "SELECT COUNT(DISTINCT b.id) as total 
                      FROM " . $this->table . " b
                      INNER JOIN book_categories bc ON b.id = bc.book_id
                      WHERE bc.category_id = :category_id AND b.status = 'available'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $category_id);
        } else {
            $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE status = 'available'";
            $stmt = $this->conn->prepare($query);
        }
        
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    /**
     * Count search results
     */
    public function countSearchResults($keyword) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table . "
                  WHERE (MATCH(title, author, description) AGAINST(:keyword IN NATURAL LANGUAGE MODE)
                  OR isbn LIKE :isbn_keyword)
                  AND status = 'available'";

        $stmt = $this->conn->prepare($query);
        $keyword = htmlspecialchars(strip_tags($keyword));
        $isbn_keyword = '%' . $keyword . '%';
        
        $stmt->bindParam(':keyword', $keyword);
        $stmt->bindParam(':isbn_keyword', $isbn_keyword);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }
}
