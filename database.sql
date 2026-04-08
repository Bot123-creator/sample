-- ============================================
-- PAW POS - Pet Supplies Point of Sale System
-- Full Database Schema
-- ============================================

CREATE DATABASE IF NOT EXISTS paw_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE paw_pos;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin','cashier') DEFAULT 'cashier',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'tag',
    color VARCHAR(7) DEFAULT '#6c757d',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    barcode VARCHAR(100) UNIQUE,
    description TEXT,
    image VARCHAR(255),
    cost_price DECIMAL(10,2) DEFAULT 0.00,
    selling_price DECIMAL(10,2) DEFAULT 0.00,
    stock_quantity INT DEFAULT 0,
    low_stock_threshold INT DEFAULT 10,
    unit VARCHAR(30) DEFAULT 'pcs',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
);

-- Customers table
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) UNIQUE,
    email VARCHAR(100),
    address TEXT,
    loyalty_points INT DEFAULT 0,
    total_spent DECIMAL(12,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Sales table
CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT DEFAULT NULL,
    cashier_id INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    tax_rate DECIMAL(5,2) DEFAULT 0.00,
    tax_amount DECIMAL(12,2) DEFAULT 0.00,
    discount_amount DECIMAL(12,2) DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL,
    amount_paid DECIMAL(12,2) NOT NULL,
    change_amount DECIMAL(12,2) DEFAULT 0.00,
    payment_method ENUM('cash','card','gcash','other') DEFAULT 'cash',
    notes TEXT,
    status ENUM('completed','refunded','voided') DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE RESTRICT
);

-- Sale items table
CREATE TABLE sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    barcode VARCHAR(100),
    quantity INT NOT NULL,
    cost_price DECIMAL(10,2) NOT NULL,
    selling_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- Inventory logs table
CREATE TABLE inventory_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    type ENUM('stock_in','stock_out','adjustment','sale','initial') NOT NULL,
    quantity_before INT NOT NULL,
    quantity_change INT NOT NULL,
    quantity_after INT NOT NULL,
    reference_id INT DEFAULT NULL,
    reference_type VARCHAR(50) DEFAULT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
);

-- ============================================
-- Default Data
-- ============================================

-- Default admin user (password: admin123)
INSERT INTO users (username, password, full_name, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@pawpos.com', 'admin'),
('cashier1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Cashier', 'cashier@pawpos.com', 'cashier');

-- Default categories
INSERT INTO categories (name, slug, description, icon, color) VALUES
('Dog Supplies', 'dog', 'Food, toys, accessories for dogs', 'fa-dog', '#e74c3c'),
('Cat Supplies', 'cat', 'Food, toys, accessories for cats', 'fa-cat', '#9b59b6'),
('Bird Supplies', 'bird', 'Seeds, cages, accessories for birds', 'fa-dove', '#3498db'),
('Fish & Aquarium', 'fish', 'Fish food, tanks, aquarium accessories', 'fa-fish', '#1abc9c'),
('Accessories', 'accessories', 'General pet accessories', 'fa-star', '#f39c12'),
('Medicine & Health', 'medicine', 'Vitamins, medications, health products', 'fa-medkit', '#2ecc71');

-- Sample products
INSERT INTO products (category_id, name, barcode, cost_price, selling_price, stock_quantity, low_stock_threshold, unit) VALUES
(1, 'Royal Canin Adult Dog Food 1kg', 'RC-DOG-001', 250.00, 380.00, 50, 10, 'bag'),
(1, 'Pedigree Puppy Food 500g', 'PED-PUP-001', 120.00, 180.00, 30, 5, 'bag'),
(1, 'Dog Leash Retractable', 'ACC-LESH-001', 150.00, 250.00, 20, 5, 'pcs'),
(2, 'Whiskas Cat Food Tuna 1.2kg', 'WHS-CAT-001', 180.00, 280.00, 40, 8, 'bag'),
(2, 'Cat Scratching Post', 'ACC-SCRATCH-001', 300.00, 500.00, 15, 3, 'pcs'),
(3, 'Versele-Laga Bird Seed Mix 500g', 'VL-SEED-001', 80.00, 130.00, 25, 5, 'bag'),
(4, 'API Fish Food Tropical Flakes', 'API-FISH-001', 90.00, 150.00, 35, 8, 'bottle'),
(4, 'Aquarium Gravel 5kg', 'AQ-GRVL-001', 120.00, 200.00, 20, 5, 'bag'),
(5, 'Pet Carrier Bag Medium', 'ACC-BAG-001', 500.00, 850.00, 10, 3, 'pcs'),
(6, 'Frontline Plus Dog Tick & Flea', 'MED-FLEA-001', 280.00, 450.00, 18, 5, 'box');

-- Sample customers
INSERT INTO customers (name, phone, email, address) VALUES
('Walk-in Customer', '0000000000', NULL, NULL),
('Maria Santos', '09171234567', 'maria@email.com', 'Quezon City'),
('Juan Dela Cruz', '09281234567', 'juan@email.com', 'Manila');
