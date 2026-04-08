<?php
// ============================================
// Product Model
// ============================================
class ProductModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll($search = '', $category_id = 0, $active_only = false) {
        $where = ['1=1'];
        if ($active_only) $where[] = 'p.is_active=1';
        if ($search) {
            $s = esc($this->conn, $search);
            $where[] = "(p.name LIKE '%$s%' OR p.barcode LIKE '%$s%')";
        }
        if ($category_id) $where[] = 'p.category_id=' . (int)$category_id;
        $whereStr = implode(' AND ', $where);
        $result = mysqli_query($this->conn, "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE $whereStr ORDER BY p.name ASC");
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function getById($id) {
        $id = (int)$id;
        $result = mysqli_query($this->conn, "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.id=$id LIMIT 1");
        return mysqli_fetch_assoc($result);
    }

    public function getByBarcode($barcode) {
        $barcode = esc($this->conn, $barcode);
        $result = mysqli_query($this->conn, "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.barcode='$barcode' AND p.is_active=1 LIMIT 1");
        return mysqli_fetch_assoc($result);
    }

    public function create($data) {
        $cat_id   = (int)$data['category_id'];
        $name     = esc($this->conn, $data['name']);
        $barcode  = esc($this->conn, $data['barcode']);
        $desc     = esc($this->conn, $data['description']);
        $image    = esc($this->conn, $data['image'] ?? '');
        $cost     = (float)$data['cost_price'];
        $sell     = (float)$data['selling_price'];
        $stock    = (int)$data['stock_quantity'];
        $low      = (int)$data['low_stock_threshold'];
        $unit     = esc($this->conn, $data['unit']);
        $sql = "INSERT INTO products (category_id, name, barcode, description, image, cost_price, selling_price, stock_quantity, low_stock_threshold, unit)
                VALUES ($cat_id, '$name', '$barcode', '$desc', '$image', $cost, $sell, $stock, $low, '$unit')";
        if (mysqli_query($this->conn, $sql)) {
            return mysqli_insert_id($this->conn);
        }
        return false;
    }

    public function update($id, $data) {
        $id       = (int)$id;
        $cat_id   = (int)$data['category_id'];
        $name     = esc($this->conn, $data['name']);
        $barcode  = esc($this->conn, $data['barcode']);
        $desc     = esc($this->conn, $data['description']);
        $cost     = (float)$data['cost_price'];
        $sell     = (float)$data['selling_price'];
        $stock    = (int)$data['stock_quantity'];
        $low      = (int)$data['low_stock_threshold'];
        $unit     = esc($this->conn, $data['unit']);
        $active   = (int)$data['is_active'];
        $imageSQL = '';
        if (!empty($data['image'])) {
            $image = esc($this->conn, $data['image']);
            $imageSQL = ", image='$image'";
        }
        $sql = "UPDATE products SET category_id=$cat_id, name='$name', barcode='$barcode', description='$desc', cost_price=$cost, selling_price=$sell, stock_quantity=$stock, low_stock_threshold=$low, unit='$unit', is_active=$active $imageSQL WHERE id=$id";
        return mysqli_query($this->conn, $sql);
    }

    public function delete($id) {
        $id = (int)$id;
        return mysqli_query($this->conn, "DELETE FROM products WHERE id=$id");
    }

    public function updateStock($id, $qty) {
        $id = (int)$id;
        $qty = (int)$qty;
        return mysqli_query($this->conn, "UPDATE products SET stock_quantity=$qty WHERE id=$id");
    }

    public function getLowStock() {
        $result = mysqli_query($this->conn, "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.stock_quantity <= p.low_stock_threshold AND p.is_active=1 ORDER BY p.stock_quantity ASC");
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function getCount() {
        $result = mysqli_query($this->conn, "SELECT COUNT(*) as cnt FROM products WHERE is_active=1");
        $row = mysqli_fetch_assoc($result);
        return $row['cnt'];
    }

    public function getTopSelling($limit = 10, $startDate = null, $endDate = null) {
        $dateFilter = '';
        if ($startDate && $endDate) {
            $s = esc($this->conn, $startDate);
            $e = esc($this->conn, $endDate);
            $dateFilter = "AND DATE(s.created_at) BETWEEN '$s' AND '$e'";
        }
        $result = mysqli_query($this->conn, "SELECT si.product_id, si.product_name, SUM(si.quantity) AS total_qty, SUM(si.subtotal) AS total_revenue
            FROM sale_items si JOIN sales s ON si.sale_id=s.id WHERE s.status='completed' $dateFilter
            GROUP BY si.product_id, si.product_name ORDER BY total_qty DESC LIMIT " . (int)$limit);
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function barcodeExists($barcode, $excludeId = 0) {
        $barcode = esc($this->conn, $barcode);
        $excludeId = (int)$excludeId;
        $result = mysqli_query($this->conn, "SELECT id FROM products WHERE barcode='$barcode' AND id!=$excludeId LIMIT 1");
        return mysqli_num_rows($result) > 0;
    }
}
