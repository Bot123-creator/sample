<?php
// ============================================
// Category Model
// ============================================
class CategoryModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll() {
        $result = mysqli_query($this->conn, "SELECT c.*, COUNT(p.id) AS product_count FROM categories c LEFT JOIN products p ON c.id=p.category_id GROUP BY c.id ORDER BY c.name ASC");
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function getById($id) {
        $id = (int)$id;
        $result = mysqli_query($this->conn, "SELECT * FROM categories WHERE id=$id LIMIT 1");
        return mysqli_fetch_assoc($result);
    }

    public function create($data) {
        $name  = esc($this->conn, $data['name']);
        $slug  = esc($this->conn, strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name'])));
        $desc  = esc($this->conn, $data['description'] ?? '');
        $icon  = esc($this->conn, $data['icon'] ?? 'tag');
        $color = esc($this->conn, $data['color'] ?? '#6c757d');
        return mysqli_query($this->conn, "INSERT INTO categories (name, slug, description, icon, color) VALUES ('$name','$slug','$desc','$icon','$color')");
    }

    public function update($id, $data) {
        $id    = (int)$id;
        $name  = esc($this->conn, $data['name']);
        $slug  = esc($this->conn, strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name'])));
        $desc  = esc($this->conn, $data['description'] ?? '');
        $icon  = esc($this->conn, $data['icon'] ?? 'tag');
        $color = esc($this->conn, $data['color'] ?? '#6c757d');
        return mysqli_query($this->conn, "UPDATE categories SET name='$name', slug='$slug', description='$desc', icon='$icon', color='$color' WHERE id=$id");
    }

    public function delete($id) {
        $id = (int)$id;
        $check = mysqli_query($this->conn, "SELECT COUNT(*) as cnt FROM products WHERE category_id=$id");
        $row = mysqli_fetch_assoc($check);
        if ($row['cnt'] > 0) return false;
        return mysqli_query($this->conn, "DELETE FROM categories WHERE id=$id");
    }
}

// ============================================
// Sale Model
// ============================================
class SaleModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function createSale($saleData, $items) {
        $invoice   = esc($this->conn, $saleData['invoice_number']);
        $cust_id   = $saleData['customer_id'] ? (int)$saleData['customer_id'] : 'NULL';
        $cashier   = (int)$saleData['cashier_id'];
        $subtotal  = (float)$saleData['subtotal'];
        $tax_rate  = (float)$saleData['tax_rate'];
        $tax_amt   = (float)$saleData['tax_amount'];
        $discount  = (float)$saleData['discount_amount'];
        $total     = (float)$saleData['total_amount'];
        $paid      = (float)$saleData['amount_paid'];
        $change    = (float)$saleData['change_amount'];
        $method    = esc($this->conn, $saleData['payment_method'] ?? 'cash');
        $notes     = esc($this->conn, $saleData['notes'] ?? '');

        $sql = "INSERT INTO sales (invoice_number, customer_id, cashier_id, subtotal, tax_rate, tax_amount, discount_amount, total_amount, amount_paid, change_amount, payment_method, notes)
                VALUES ('$invoice', $cust_id, $cashier, $subtotal, $tax_rate, $tax_amt, $discount, $total, $paid, $change, '$method', '$notes')";
        
        if (!mysqli_query($this->conn, $sql)) return false;
        $sale_id = mysqli_insert_id($this->conn);

        foreach ($items as $item) {
            $pid      = (int)$item['product_id'];
            $pname    = esc($this->conn, $item['product_name']);
            $barcode  = esc($this->conn, $item['barcode'] ?? '');
            $qty      = (int)$item['quantity'];
            $cost     = (float)$item['cost_price'];
            $price    = (float)$item['selling_price'];
            $sub      = (float)$item['subtotal'];
            mysqli_query($this->conn, "INSERT INTO sale_items (sale_id, product_id, product_name, barcode, quantity, cost_price, selling_price, subtotal)
                VALUES ($sale_id, $pid, '$pname', '$barcode', $qty, $cost, $price, $sub)");
            // Deduct stock
            mysqli_query($this->conn, "UPDATE products SET stock_quantity = stock_quantity - $qty WHERE id=$pid");
        }
        return $sale_id;
    }

    public function getAll($startDate = null, $endDate = null, $limit = 50) {
        $where = "s.status='completed'";
        if ($startDate && $endDate) {
            $s = esc($this->conn, $startDate);
            $e = esc($this->conn, $endDate);
            $where .= " AND DATE(s.created_at) BETWEEN '$s' AND '$e'";
        }
        $result = mysqli_query($this->conn, "SELECT s.*, u.full_name AS cashier_name, COALESCE(c.name, 'Walk-in') AS customer_name
            FROM sales s LEFT JOIN users u ON s.cashier_id=u.id LEFT JOIN customers c ON s.customer_id=c.id
            WHERE $where ORDER BY s.created_at DESC LIMIT " . (int)$limit);
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function getById($id) {
        $id = (int)$id;
        $result = mysqli_query($this->conn, "SELECT s.*, u.full_name AS cashier_name, COALESCE(c.name,'Walk-in') AS customer_name, c.phone AS customer_phone
            FROM sales s LEFT JOIN users u ON s.cashier_id=u.id LEFT JOIN customers c ON s.customer_id=c.id WHERE s.id=$id LIMIT 1");
        $sale = mysqli_fetch_assoc($result);
        if ($sale) {
            $items = mysqli_query($this->conn, "SELECT * FROM sale_items WHERE sale_id=$id");
            $sale['items'] = mysqli_fetch_all($items, MYSQLI_ASSOC);
        }
        return $sale;
    }

    public function getTodayTotal() {
        $result = mysqli_query($this->conn, "SELECT COALESCE(SUM(total_amount),0) AS total, COUNT(*) AS count FROM sales WHERE DATE(created_at)=CURDATE() AND status='completed'");
        return mysqli_fetch_assoc($result);
    }

    public function getMonthlySales($year = null) {
        $year = $year ? (int)$year : (int)date('Y');
        $result = mysqli_query($this->conn, "SELECT MONTH(created_at) AS month, SUM(total_amount) AS total, COUNT(*) AS count
            FROM sales WHERE YEAR(created_at)=$year AND status='completed' GROUP BY MONTH(created_at) ORDER BY month ASC");
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function getRecentTransactions($limit = 10) {
        $result = mysqli_query($this->conn, "SELECT s.*, u.full_name AS cashier_name, COALESCE(c.name,'Walk-in') AS customer_name
            FROM sales s LEFT JOIN users u ON s.cashier_id=u.id LEFT JOIN customers c ON s.customer_id=c.id
            WHERE s.status='completed' ORDER BY s.created_at DESC LIMIT " . (int)$limit);
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function getTotalProfit($startDate = null, $endDate = null) {
        $where = "s.status='completed'";
        if ($startDate && $endDate) {
            $s = esc($this->conn, $startDate);
            $e = esc($this->conn, $endDate);
            $where .= " AND DATE(s.created_at) BETWEEN '$s' AND '$e'";
        }
        $result = mysqli_query($this->conn, "SELECT SUM(si.quantity * (si.selling_price - si.cost_price)) AS profit
            FROM sale_items si JOIN sales s ON si.sale_id=s.id WHERE $where");
        $row = mysqli_fetch_assoc($result);
        return $row['profit'] ?? 0;
    }
}

// ============================================
// Customer Model
// ============================================
class CustomerModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAll($search = '') {
        $where = '1=1';
        if ($search) {
            $s = esc($this->conn, $search);
            $where = "(name LIKE '%$s%' OR phone LIKE '%$s%' OR email LIKE '%$s%')";
        }
        $result = mysqli_query($this->conn, "SELECT * FROM customers WHERE $where ORDER BY name ASC");
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function getById($id) {
        $id = (int)$id;
        $result = mysqli_query($this->conn, "SELECT * FROM customers WHERE id=$id LIMIT 1");
        return mysqli_fetch_assoc($result);
    }

    public function create($data) {
        $name  = esc($this->conn, $data['name']);
        $phone = esc($this->conn, $data['phone']);
        $email = esc($this->conn, $data['email'] ?? '');
        $addr  = esc($this->conn, $data['address'] ?? '');
        return mysqli_query($this->conn, "INSERT INTO customers (name, phone, email, address) VALUES ('$name','$phone','$email','$addr')");
    }

    public function update($id, $data) {
        $id    = (int)$id;
        $name  = esc($this->conn, $data['name']);
        $phone = esc($this->conn, $data['phone']);
        $email = esc($this->conn, $data['email'] ?? '');
        $addr  = esc($this->conn, $data['address'] ?? '');
        return mysqli_query($this->conn, "UPDATE customers SET name='$name', phone='$phone', email='$email', address='$addr' WHERE id=$id");
    }

    public function delete($id) {
        $id = (int)$id;
        return mysqli_query($this->conn, "DELETE FROM customers WHERE id=$id");
    }

    public function getPurchaseHistory($customer_id) {
        $id = (int)$customer_id;
        $result = mysqli_query($this->conn, "SELECT s.* FROM sales s WHERE s.customer_id=$id AND s.status='completed' ORDER BY s.created_at DESC");
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function addLoyaltyPoints($customer_id, $points) {
        $id = (int)$customer_id;
        $pts = (int)$points;
        return mysqli_query($this->conn, "UPDATE customers SET loyalty_points = loyalty_points + $pts WHERE id=$id");
    }

    public function updateTotalSpent($customer_id, $amount) {
        $id  = (int)$customer_id;
        $amt = (float)$amount;
        return mysqli_query($this->conn, "UPDATE customers SET total_spent = total_spent + $amt WHERE id=$id");
    }
}

// ============================================
// Inventory Model
// ============================================
class InventoryModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function log($data) {
        $pid    = (int)$data['product_id'];
        $uid    = (int)$data['user_id'];
        $type   = esc($this->conn, $data['type']);
        $before = (int)$data['quantity_before'];
        $change = (int)$data['quantity_change'];
        $after  = (int)$data['quantity_after'];
        $ref_id = isset($data['reference_id']) ? (int)$data['reference_id'] : 'NULL';
        $ref_type = isset($data['reference_type']) ? "'" . esc($this->conn, $data['reference_type']) . "'" : 'NULL';
        $notes  = esc($this->conn, $data['notes'] ?? '');
        return mysqli_query($this->conn, "INSERT INTO inventory_logs (product_id, user_id, type, quantity_before, quantity_change, quantity_after, reference_id, reference_type, notes)
            VALUES ($pid, $uid, '$type', $before, $change, $after, $ref_id, $ref_type, '$notes')");
    }

    public function getHistory($product_id = null, $limit = 100) {
        $where = '1=1';
        if ($product_id) $where = 'il.product_id=' . (int)$product_id;
        $result = mysqli_query($this->conn, "SELECT il.*, p.name AS product_name, u.full_name AS user_name
            FROM inventory_logs il JOIN products p ON il.product_id=p.id JOIN users u ON il.user_id=u.id
            WHERE $where ORDER BY il.created_at DESC LIMIT " . (int)$limit);
        return mysqli_fetch_all($result, MYSQLI_ASSOC);
    }

    public function stockIn($product_id, $qty, $user_id, $notes = '') {
        $pid = (int)$product_id;
        $qty = (int)$qty;
        $result = mysqli_query($this->conn, "SELECT stock_quantity FROM products WHERE id=$pid LIMIT 1");
        $product = mysqli_fetch_assoc($result);
        $before = (int)$product['stock_quantity'];
        $after  = $before + $qty;
        mysqli_query($this->conn, "UPDATE products SET stock_quantity=$after WHERE id=$pid");
        return $this->log([
            'product_id'      => $pid,
            'user_id'         => $user_id,
            'type'            => 'stock_in',
            'quantity_before' => $before,
            'quantity_change' => $qty,
            'quantity_after'  => $after,
            'notes'           => $notes
        ]);
    }

    public function stockOut($product_id, $qty, $user_id, $notes = '') {
        $pid = (int)$product_id;
        $qty = (int)$qty;
        $result = mysqli_query($this->conn, "SELECT stock_quantity FROM products WHERE id=$pid LIMIT 1");
        $product = mysqli_fetch_assoc($result);
        $before = (int)$product['stock_quantity'];
        $after  = max(0, $before - $qty);
        mysqli_query($this->conn, "UPDATE products SET stock_quantity=$after WHERE id=$pid");
        return $this->log([
            'product_id'      => $pid,
            'user_id'         => $user_id,
            'type'            => 'stock_out',
            'quantity_before' => $before,
            'quantity_change' => -$qty,
            'quantity_after'  => $after,
            'notes'           => $notes
        ]);
    }
}
