# 🐾 PawPOS — Pet Supplies Point of Sale System

A complete, feature-rich POS system built with PHP (no PDO), MySQL, Bootstrap 5, and vanilla JavaScript.

---

## 📁 Project Structure

```
paw-pos/
├── config/
│   ├── database.php        # DB connection, helpers, constants
│   └── auth.php            # Session, login checks, role helpers
├── models/
│   ├── UserModel.php       # User CRUD + authentication
│   ├── ProductModel.php    # Product CRUD + search
│   └── Models.php          # CategoryModel, SaleModel, CustomerModel, InventoryModel
├── views/
│   ├── layout/
│   │   ├── header.php      # Sidebar + topbar layout
│   │   └── footer.php      # Scripts + closing tags
│   ├── auth/               # (Login handled by index.php)
│   ├── dashboard/index.php # Stats, charts, low stock, recent sales
│   ├── pos/
│   │   ├── index.php       # POS interface with cart
│   │   └── receipt.php     # Printable receipt
│   ├── products/
│   │   ├── index.php       # Product list with search/filter
│   │   ├── create.php      # Add product + barcode generator
│   │   └── edit.php        # Edit product
│   ├── categories/index.php
│   ├── sales/index.php     # Sales history + date filter
│   ├── inventory/index.php # Stock in/out + history log
│   ├── customers/index.php # Customer management + history
│   ├── reports/index.php   # Reports with charts
│   └── users/index.php     # User management (admin only)
├── controllers/
│   ├── AuthController.php
│   ├── ProductController.php
│   ├── SaleController.php
│   ├── CategoryController.php
│   ├── InventoryController.php
│   ├── CustomerController.php
│   └── ExportController.php
├── assets/
│   ├── css/style.css       # Main stylesheet (dark mode support)
│   └── js/app.js           # POS logic, cart, barcode, charts
├── uploads/
│   └── products/           # Product images (auto-created)
├── database.sql            # Full DB schema + sample data
└── index.php               # Login page
```

---

## 🚀 Setup Instructions

### 1. Requirements
- PHP 7.4+ (PHP 8.x recommended)
- MySQL 5.7+ or MariaDB 10.x+
- Apache/Nginx with mod_rewrite enabled

### 2. Database Setup
```sql
-- Run in MySQL:
source /path/to/paw-pos/database.sql;
```

Or import via phpMyAdmin.

### 3. Configuration
Edit `/config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // Your MySQL username
define('DB_PASS', '');          // Your MySQL password
define('DB_NAME', 'paw_pos');
define('BASE_URL', 'http://localhost/paw-pos'); // Your URL
define('TAX_RATE', 12);         // VAT percentage
define('CURRENCY', '₱');        // Currency symbol
```

### 4. Upload Permissions
```bash
chmod 755 uploads/
chmod 755 uploads/products/
```

### 5. Place files in web root
```
/var/www/html/paw-pos/   (Linux)
C:\xampp\htdocs\paw-pos\ (XAMPP)
```

### 6. Login
- URL: `http://localhost/paw-pos`
- Admin: `admin` / `password`
- Cashier: `cashier1` / `password`

---

## ✨ Features

### Authentication
- Secure login with bcrypt password hashing
- Role-based access (Admin / Cashier)
- Session timeout protection
- Prevent direct URL access

### POS Interface
- Real-time barcode scanning (hardware scanner supported)
- Barcode search input
- Product name search & category filter
- Add/remove/change quantity in cart
- Subtotal, VAT tax, discount calculation
- Quick amount buttons (₱100, ₱200, ₱500, ₱1000, Exact)
- Auto-calculate change
- Customer selection
- Multiple payment methods (Cash, Card, GCash, Other)
- Printable HTML receipt

### Dashboard
- Today's sales & profit
- Total products & low stock alerts
- Monthly sales bar chart (Chart.js)
- Recent transactions
- Top selling products

### Product Management
- Full CRUD with image upload
- Barcode field + JS barcode generator/preview (JsBarcode)
- Category assignment
- Cost & selling price
- Stock quantity & low stock threshold
- Product status (Active/Inactive)

### Inventory
- Stock In (add stock)
- Stock Out (remove stock)
- Full inventory history log with type, before/after quantities
- Low stock alerts

### Sales & Reports
- Date range filter
- Daily/Monthly report
- Revenue, profit, tax, discount totals
- Export to CSV
- Top selling products chart

### Customer Management
- Add/Edit/Delete customers
- Phone & email
- Purchase history
- Loyalty points (1 point per ₱100)
- Total spent tracking

### Dark Mode
- Click 🌙 in sidebar
- Preference saved in localStorage

---

## 🔐 Security Features
- Password hashing (bcrypt via `password_hash`)
- SQL injection prevention via `mysqli_real_escape_string`
- Session management with timeout
- File upload validation (type + size)
- Role-based access control
- Admin-only pages protected

---

## 🎨 Customization

### Store Info (config/database.php)
```php
define('STORE_NAME', 'PawPOS Pet Supplies');
define('STORE_ADDRESS', '123 Pet Street, Animal City');
define('STORE_PHONE', '+63 917 123 4567');
define('TAX_RATE', 12);
define('CURRENCY', '₱');
```

### Add Categories
Go to Categories page → Add your custom categories with icons and colors.

---

## 📦 Dependencies (CDN - no npm needed)
- Bootstrap 5.3.2
- Font Awesome 6.5
- Chart.js 4.4
- JsBarcode 3.11.6 (product pages only)

All loaded from CDN — no build step required!
