<?php
require_once __DIR__ . '/../config/database.php';

class ProductDAL {
    private $conn;
    private $table = "products";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        if ($this->conn === null) {
            throw new Exception("Database connection failed.");
        }

        try {
            $this->conn->exec("ALTER TABLE products ADD COLUMN sort_order INT DEFAULT 0 AFTER featured");
        } catch (\Exception $e) {}
        try {
            $this->conn->exec("ALTER TABLE products ADD COLUMN cost_price DECIMAL(10,2) NULL AFTER original_price");
        } catch (\Exception $e) {}
        try {
            $this->conn->exec("ALTER TABLE products ADD COLUMN is_combo TINYINT(1) NOT NULL DEFAULT 0 AFTER featured");
        } catch (\Exception $e) {}
    }

    public function getAll() {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.sort_order ASC, p.created_at DESC, p.id DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getActive() {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC, p.id DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug, 
            s.business_name as supplier_name, s.supplier_code, s.district as supplier_district,
            s.status as supplier_verification_status
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function getBySlug($slug) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug,
            s.business_name as supplier_name, s.supplier_code, s.district as supplier_district,
            s.status as supplier_verification_status
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.slug = :slug");
        $stmt->execute([':slug' => $slug]);
        return $stmt->fetch();
    }

    public function getByCategory($categoryId, $limit = null) {
        $sql = "SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = :category_id AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC, p.id DESC";
        if ($limit !== null) {
            $sql .= " LIMIT :limit";
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        if ($limit !== null) {
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getFilteredByCategory(int $categoryId, string $filter = 'all', ?int $subcategoryId = null, ?int $limit = null, int $offset = 0, ?int $randomSeed = null): array {
        $filter = in_array($filter, ['all', 'popular', 'new-arrivals'], true) ? $filter : 'all';

        $joins = "LEFT JOIN categories c ON p.category_id = c.id";
        $where = "p.category_id = :category_id AND p.status = 'active'";
        if ($subcategoryId !== null && $subcategoryId > 0) {
            $where .= " AND p.subcategory_id = :subcategory_id";
        }

        if ($filter === 'popular') {
            $joins .= "
                LEFT JOIN (
                    SELECT product_id, COALESCE(SUM(quantity), 0) AS total_sold
                    FROM order_items
                    GROUP BY product_id
                ) oi ON oi.product_id = p.id
                LEFT JOIN (
                    SELECT product_id, COUNT(*) AS review_count
                    FROM reviews
                    GROUP BY product_id
                ) rv ON rv.product_id = p.id";
            $where .= " AND (p.featured = 1 OR COALESCE(oi.total_sold, 0) > 0 OR COALESCE(rv.review_count, 0) > 0)";
            $orderBy = "ORDER BY COALESCE(oi.total_sold, 0) DESC, p.featured DESC, COALESCE(rv.review_count, 0) DESC, p.sort_order ASC, p.created_at DESC, p.id DESC";
        } elseif ($filter === 'new-arrivals') {
            $orderBy = "ORDER BY p.created_at DESC, p.id DESC";
        } else {
            $orderBy = ($randomSeed !== null)
                ? "ORDER BY p.id ASC"
                : "ORDER BY p.sort_order ASC, p.created_at DESC, p.id DESC";
        }

        // For shuffled 'all' views, fetch all matching category rows first, shuffle across the full category, then slice pagination
        if ($filter === 'all' && $randomSeed !== null) {
            $sql = "SELECT p.*, c.name as category_name FROM " . $this->table . " p $joins WHERE $where $orderBy";
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
            if ($subcategoryId !== null && $subcategoryId > 0) {
                $stmt->bindValue(':subcategory_id', $subcategoryId, PDO::PARAM_INT);
            }
            $stmt->execute();
            $rows = $stmt->fetchAll();

            if (count($rows) > 1) {
                if ($randomSeed > 0) {
                    mt_srand($randomSeed);
                    for ($i = count($rows) - 1; $i > 0; $i--) {
                        $j = mt_rand(0, $i);
                        if ($i !== $j) {
                            $tmp = $rows[$i];
                            $rows[$i] = $rows[$j];
                            $rows[$j] = $tmp;
                        }
                    }
                    mt_srand();
                } else {
                    shuffle($rows);
                }
            }

            if ($limit !== null && $limit > 0) {
                return array_slice($rows, max(0, $offset), $limit);
            }
            return $rows;
        }

        $sql = "SELECT p.*, c.name as category_name FROM " . $this->table . " p $joins WHERE $where $orderBy";
        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        if ($subcategoryId !== null && $subcategoryId > 0) {
            $stmt->bindValue(':subcategory_id', $subcategoryId, PDO::PARAM_INT);
        }
        if ($limit !== null && $limit > 0) {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countFilteredByCategory(int $categoryId, string $filter = 'all', ?int $subcategoryId = null): int {
        $filter = in_array($filter, ['all', 'popular', 'new-arrivals'], true) ? $filter : 'all';

        $joins = "";
        $where = "p.category_id = :category_id AND p.status = 'active'";
        if ($subcategoryId !== null && $subcategoryId > 0) {
            $where .= " AND p.subcategory_id = :subcategory_id";
        }

        if ($filter === 'popular') {
            $joins = "
                LEFT JOIN (
                    SELECT product_id, COALESCE(SUM(quantity), 0) AS total_sold
                    FROM order_items
                    GROUP BY product_id
                ) oi ON oi.product_id = p.id
                LEFT JOIN (
                    SELECT product_id, COUNT(*) AS review_count
                    FROM reviews
                    GROUP BY product_id
                ) rv ON rv.product_id = p.id";
            $where .= " AND (p.featured = 1 OR COALESCE(oi.total_sold, 0) > 0 OR COALESCE(rv.review_count, 0) > 0)";
        }

        $sql = "SELECT COUNT(*) FROM " . $this->table . " p $joins WHERE $where";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        if ($subcategoryId !== null && $subcategoryId > 0) {
            $stmt->bindValue(':subcategory_id', $subcategoryId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function getFreeShippingEligible($threshold, $limit = 8) {
        $threshold = (float)$threshold;
        $sql = "SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active'";
        if ($threshold > 0) {
            $sql .= " AND p.price >= :threshold";
        }
        $sql .= " ORDER BY p.sort_order ASC, p.created_at DESC, p.id DESC LIMIT :limit";
        $stmt = $this->conn->prepare($sql);
        if ($threshold > 0) {
            $stmt->bindValue(':threshold', $threshold);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getBySubcategory($subcategoryId) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.subcategory_id = :subcategory_id AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC, p.id DESC");
        $stmt->execute([':subcategory_id' => $subcategoryId]);
        return $stmt->fetchAll();
    }

    public function getFeatured($limit = 6) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.featured = 1 AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC, p.id DESC LIMIT :limit");
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getLatest($limit = 8) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status = 'active' ORDER BY p.created_at DESC, p.id DESC LIMIT :limit");
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getDeepDiscounts($minPercent = 30, $limit = 8) {
        $minPercent = (float)$minPercent;
        $sql = "SELECT p.*, c.name as category_name,
                       ROUND(((p.original_price - p.price) / p.original_price) * 100) AS discount_percent
                FROM " . $this->table . " p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.status = 'active'
                  AND p.original_price IS NOT NULL
                  AND p.original_price > 0
                  AND p.original_price > p.price
                  AND (((p.original_price - p.price) / p.original_price) * 100) > :min_percent
                ORDER BY discount_percent DESC, p.sort_order ASC, p.created_at DESC, p.id DESC
                LIMIT :limit";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':min_percent', $minPercent);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getComboPacks($limit = 8) {
        $sql = "SELECT p.*, c.name as category_name FROM " . $this->table . " p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.status = 'active' AND COALESCE(p.is_combo, 0) = 1
                ORDER BY p.sort_order ASC, p.created_at DESC, p.id DESC
                LIMIT :limit";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getRelated($categoryId, $excludeId, $limit = 6) {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = :category_id AND p.id != :exclude_id AND p.status = 'active' ORDER BY RAND() LIMIT :limit");
        $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindParam(':exclude_id', $excludeId, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create($data) {
        $stmt = $this->conn->prepare("INSERT INTO " . $this->table . " (category_id, name, slug, description, details, price, original_price, cost_price, stock, image, images, author, status, featured) VALUES (:category_id, :name, :slug, :description, :details, :price, :original_price, :cost_price, :stock, :image, :images, :author, :status, :featured)");
        return $stmt->execute([
            ':category_id' => $data['category_id'],
            ':name' => $data['name'],
            ':slug' => $data['slug'],
            ':description' => $data['description'],
            ':details' => $data['details'],
            ':price' => $data['price'],
            ':original_price' => $data['original_price'],
            ':cost_price' => $data['cost_price'] ?? null,
            ':stock' => $data['stock'],
            ':image' => $data['image'],
            ':images' => $data['images'],
            ':author' => $data['author'],
            ':status' => $data['status'],
            ':featured' => $data['featured']
        ]);
    }

    public function update($id, $data) {
        $fields = "category_id=:category_id, name=:name, slug=:slug, description=:description, details=:details, price=:price, original_price=:original_price, cost_price=:cost_price, stock=:stock, author=:author, status=:status, featured=:featured";
        $params = [
            ':id' => $id,
            ':category_id' => $data['category_id'],
            ':name' => $data['name'],
            ':slug' => $data['slug'],
            ':description' => $data['description'],
            ':details' => $data['details'],
            ':price' => $data['price'],
            ':original_price' => $data['original_price'],
            ':cost_price' => $data['cost_price'] ?? null,
            ':stock' => $data['stock'],
            ':author' => $data['author'],
            ':status' => $data['status'],
            ':featured' => $data['featured']
        ];

        if (!empty($data['image'])) {
            $fields .= ", image=:image";
            $params[':image'] = $data['image'];
        }
        if (!empty($data['images'])) {
            $fields .= ", images=:images";
            $params[':images'] = $data['images'];
        }

        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET $fields WHERE id=:id");
        return $stmt->execute($params);
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM " . $this->table . " WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function search($query) {
        $searchTerm = '%' . $query . '%';
        $sql = "SELECT p.*, c.name as category_name FROM " . $this->table . " p LEFT JOIN categories c ON p.category_id = c.id WHERE (p.name LIKE :search OR p.description LIKE :search2 OR p.author LIKE :search3) AND p.status = 'active' ORDER BY p.sort_order ASC, p.created_at DESC, p.id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':search', $searchTerm, PDO::PARAM_STR);
        $stmt->bindParam(':search2', $searchTerm, PDO::PARAM_STR);
        $stmt->bindParam(':search3', $searchTerm, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function decrementStock($productId, $quantity) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET stock = stock - :qty WHERE id = :id AND stock >= :qty");
        return $stmt->execute([':qty' => (int)$quantity, ':id' => (int)$productId]);
    }

    /**
     * @param int[] $productIds
     * @return array<int, int>
     */
    public function getSoldCountsByProductIds(array $productIds): array
    {
        $productIds = array_values(array_filter(array_map('intval', $productIds)));
        if (empty($productIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $sql = "SELECT product_id, COALESCE(SUM(quantity), 0) AS total_sold
                FROM order_items
                WHERE product_id IN ($placeholders)
                GROUP BY product_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($productIds);

        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(int)$row['product_id']] = (int)$row['total_sold'];
        }
        return $counts;
    }

    public function updateSortOrder($id, $sortOrder) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET sort_order = :sort_order WHERE id = :id");
        return $stmt->execute([':sort_order' => (int)$sortOrder, ':id' => (int)$id]);
    }

    public function getBySupplier(int $supplierId): array
    {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name 
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.supplier_id = :sid 
            ORDER BY p.id DESC");
        $stmt->execute([':sid' => $supplierId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPendingApprovals(): array
    {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, s.business_name as supplier_name, s.supplier_code
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.approval_status IN ('pending', 'pending_approval') 
            ORDER BY p.id DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateApprovalStatus(int $id, string $status, ?string $notes = null): bool
    {
        $stmt = $this->conn->prepare("UPDATE " . $this->table . " SET 
            approval_status = :status,
            approval_notes = :notes,
            status = CASE WHEN :status = 'approved' THEN 'active' ELSE 'inactive' END,
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :id");
        return $stmt->execute([
            ':id' => $id,
            ':status' => $status,
            ':notes' => $notes
        ]);
    }

    public function getExportReadyProducts(int $limit = 12): array
    {
        $stmt = $this->conn->prepare("SELECT p.*, c.name as category_name, s.business_name as supplier_name 
            FROM " . $this->table . " p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.export_ready = 1 AND p.approval_status = 'approved' AND p.status = 'active'
            ORDER BY p.sort_order ASC, p.id DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveSupplierProduct(array $data, ?int $productId = null): int|bool
    {
        if ($productId) {
            $sql = "UPDATE " . $this->table . " SET 
                category_id = :cid, subcategory_id = :scid, name = :name, slug = :slug,
                description = :desc, details = :details, price = :price, original_price = :oprice,
                stock = :stock, image = :image, images = :images,
                made_in_sri_lanka = :misl, verified_supplier_badge = :vsb, export_ready = :exr, quality_verified = :qv,
                hs_code = :hsc, weight_kg = :wkg, package_dimensions = :pdim, origin_district = :odist,
                ingredients = :ingr, certifications = :certs, min_order_qty = :moq,
                wholesale_price = :wprice, wholesale_moq = :wmoq,
                approval_status = 'pending_approval',
                updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND supplier_id = :sid";
            $stmt = $this->conn->prepare($sql);
            $ok = $stmt->execute([
                ':id' => $productId,
                ':sid' => $data['supplier_id'],
                ':cid' => $data['category_id'],
                ':scid' => !empty($data['subcategory_id']) ? $data['subcategory_id'] : null,
                ':name' => $data['name'],
                ':slug' => $data['slug'],
                ':desc' => $data['description'],
                ':details' => $data['details'] ?? '',
                ':price' => $data['price'],
                ':oprice' => !empty($data['original_price']) ? $data['original_price'] : null,
                ':stock' => $data['stock'],
                ':image' => $data['image'],
                ':images' => $data['images'] ?? '',
                ':misl' => !empty($data['made_in_sri_lanka']) ? 1 : 0,
                ':vsb' => !empty($data['verified_supplier_badge']) ? 1 : 0,
                ':exr' => !empty($data['export_ready']) ? 1 : 0,
                ':qv' => !empty($data['quality_verified']) ? 1 : 0,
                ':hsc' => trim($data['hs_code'] ?? ''),
                ':wkg' => !empty($data['weight_kg']) ? (float)$data['weight_kg'] : null,
                ':pdim' => trim($data['package_dimensions'] ?? ''),
                ':odist' => trim($data['origin_district'] ?? 'Galle'),
                ':ingr' => trim($data['ingredients'] ?? ''),
                ':certs' => trim($data['certifications'] ?? ''),
                ':moq' => !empty($data['min_order_qty']) ? (int)$data['min_order_qty'] : 1,
                ':wprice' => !empty($data['wholesale_price']) ? (float)$data['wholesale_price'] : null,
                ':wmoq' => !empty($data['wholesale_moq']) ? (int)$data['wholesale_moq'] : null,
            ]);
            return $ok ? $productId : false;
        } else {
            $sql = "INSERT INTO " . $this->table . " (
                supplier_id, category_id, subcategory_id, name, slug, description, details,
                price, original_price, stock, image, images, author, status, approval_status,
                made_in_sri_lanka, verified_supplier_badge, export_ready, quality_verified,
                hs_code, weight_kg, package_dimensions, origin_district, ingredients, certifications,
                min_order_qty, wholesale_price, wholesale_moq
            ) VALUES (
                :sid, :cid, :scid, :name, :slug, :desc, :details,
                :price, :oprice, :stock, :image, :images, :author, 'inactive', 'pending_approval',
                :misl, :vsb, :exr, :qv,
                :hsc, :wkg, :pdim, :odist, :ingr, :certs,
                :moq, :wprice, :wmoq
            )";
            $stmt = $this->conn->prepare($sql);
            $ok = $stmt->execute([
                ':sid' => $data['supplier_id'],
                ':cid' => $data['category_id'],
                ':scid' => !empty($data['subcategory_id']) ? $data['subcategory_id'] : null,
                ':name' => $data['name'],
                ':slug' => $data['slug'],
                ':desc' => $data['description'],
                ':details' => $data['details'] ?? '',
                ':price' => $data['price'],
                ':oprice' => !empty($data['original_price']) ? $data['original_price'] : null,
                ':stock' => $data['stock'],
                ':image' => $data['image'],
                ':images' => $data['images'] ?? '',
                ':author' => $data['author'] ?? 'Upega.lk',
                ':misl' => !empty($data['made_in_sri_lanka']) ? 1 : 0,
                ':vsb' => !empty($data['verified_supplier_badge']) ? 1 : 0,
                ':exr' => !empty($data['export_ready']) ? 1 : 0,
                ':qv' => !empty($data['quality_verified']) ? 1 : 0,
                ':hsc' => trim($data['hs_code'] ?? ''),
                ':wkg' => !empty($data['weight_kg']) ? (float)$data['weight_kg'] : null,
                ':pdim' => trim($data['package_dimensions'] ?? ''),
                ':odist' => trim($data['origin_district'] ?? 'Galle'),
                ':ingr' => trim($data['ingredients'] ?? ''),
                ':certs' => trim($data['certifications'] ?? ''),
                ':moq' => !empty($data['min_order_qty']) ? (int)$data['min_order_qty'] : 1,
                ':wprice' => !empty($data['wholesale_price']) ? (float)$data['wholesale_price'] : null,
                ':wmoq' => !empty($data['wholesale_moq']) ? (int)$data['wholesale_moq'] : null,
            ]);
            return $ok ? (int)$this->conn->lastInsertId() : false;
        }
    }
}
