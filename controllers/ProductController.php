<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/Models.php';

requireLogin();

$productModel = new ProductModel($conn);
$action = $_GET['action'] ?? '';

// AJAX: search by barcode
if ($action === 'search_barcode') {
    header('Content-Type: application/json');
    $barcode = trim($_GET['barcode'] ?? '');
    if (!$barcode) { echo json_encode(['success' => false, 'message' => 'No barcode']); exit; }
    $product = $productModel->getByBarcode($barcode);
    if ($product) {
        echo json_encode(['success' => true, 'product' => [
            'id' => $product['id'], 'name' => $product['name'],
            'barcode' => $product['barcode'], 'selling_price' => $product['selling_price'],
            'cost_price' => $product['cost_price'], 'stock' => $product['stock_quantity'],
            'image' => $product['image'],
        ]]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
    }
    exit;
}

// AJAX: search by name
if ($action === 'search') {
    header('Content-Type: application/json');
    $q = trim($_GET['q'] ?? '');
    $products = $productModel->getAll($q, 0, true);
    echo json_encode(array_map(fn($p) => [
        'id' => $p['id'], 'name' => $p['name'],
        'barcode' => $p['barcode'] ?? '', 'selling_price' => $p['selling_price'],
        'cost_price' => $p['cost_price'], 'stock' => $p['stock_quantity'],
        'image' => $p['image'], 'category_name' => $p['category_name'],
    ], $products));
    exit;
}

// Create product
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();
    $barcode = trim($_POST['barcode'] ?? '');
    if (!empty($barcode) && $productModel->barcodeExists($barcode)) {
        setFlash('error', 'Barcode already exists.');
        redirect(BASE_URL . '/views/products/create.php');
    }

    $image = '';
    if (!empty($_FILES['image']['name'])) {
        $image = handleImageUpload($_FILES['image']);
        if (!$image) {
            setFlash('error', 'Image upload failed. Use JPG, PNG, GIF, or WEBP under 2MB.');
            redirect(BASE_URL . '/views/products/create.php');
        }
    }

    $productId = $productModel->create([
        'category_id'        => $_POST['category_id'],
        'name'               => $_POST['name'],
        'barcode'            => $barcode,
        'description'        => $_POST['description'] ?? '',
        'image'              => $image,
        'cost_price'         => $_POST['cost_price'],
        'selling_price'      => $_POST['selling_price'],
        'stock_quantity'     => $_POST['stock_quantity'],
        'low_stock_threshold' => $_POST['low_stock_threshold'],
        'unit'               => $_POST['unit'],
    ]);

    if ($productId) {
        // Log initial stock
        $invModel = new InventoryModel($conn);
        $invModel->log([
            'product_id'      => $productId,
            'user_id'         => $_SESSION['user_id'],
            'type'            => 'initial',
            'quantity_before' => 0,
            'quantity_change' => (int)$_POST['stock_quantity'],
            'quantity_after'  => (int)$_POST['stock_quantity'],
            'notes'           => 'Initial stock',
        ]);
        setFlash('success', 'Product created successfully.');
    } else {
        setFlash('error', 'Failed to create product.');
    }
    redirect(BASE_URL . '/views/products/index.php');
}

// Update product
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();
    $id = (int)$_POST['id'];
    $barcode = trim($_POST['barcode'] ?? '');
    if (!empty($barcode) && $productModel->barcodeExists($barcode, $id)) {
        setFlash('error', 'Barcode already exists.');
        redirect(BASE_URL . '/views/products/edit.php?id=' . $id);
    }

    $existing = $productModel->getById($id);
    $image = $existing['image'] ?? '';
    if (!empty($_FILES['image']['name'])) {
        $newImage = handleImageUpload($_FILES['image']);
        if ($newImage) {
            // Delete old image
            if ($image && file_exists(UPLOAD_PATH . $image)) unlink(UPLOAD_PATH . $image);
            $image = $newImage;
        }
    }

    $data = [
        'category_id'        => $_POST['category_id'],
        'name'               => $_POST['name'],
        'barcode'            => $barcode,
        'description'        => $_POST['description'] ?? '',
        'image'              => $image,
        'cost_price'         => $_POST['cost_price'],
        'selling_price'      => $_POST['selling_price'],
        'stock_quantity'     => $_POST['stock_quantity'],
        'low_stock_threshold' => $_POST['low_stock_threshold'],
        'unit'               => $_POST['unit'],
        'is_active'          => $_POST['is_active'] ?? 1,
    ];

    // Log stock change if different
    if ($existing && (int)$existing['stock_quantity'] !== (int)$_POST['stock_quantity']) {
        $invModel = new InventoryModel($conn);
        $diff = (int)$_POST['stock_quantity'] - (int)$existing['stock_quantity'];
        $invModel->log([
            'product_id'      => $id,
            'user_id'         => $_SESSION['user_id'],
            'type'            => 'adjustment',
            'quantity_before' => (int)$existing['stock_quantity'],
            'quantity_change' => $diff,
            'quantity_after'  => (int)$_POST['stock_quantity'],
            'notes'           => 'Manual adjustment via product edit',
        ]);
    }

    if ($productModel->update($id, $data)) {
        setFlash('success', 'Product updated successfully.');
    } else {
        setFlash('error', 'Failed to update product.');
    }
    redirect(BASE_URL . '/views/products/index.php');
}

// Delete product
if ($action === 'delete') {
    requireAdmin();
    $id = (int)$_GET['id'];
    $product = $productModel->getById($id);
    if ($product && $product['image'] && file_exists(UPLOAD_PATH . $product['image'])) {
        unlink(UPLOAD_PATH . $product['image']);
    }
    if ($productModel->delete($id)) {
        setFlash('success', 'Product deleted.');
    } else {
        setFlash('error', 'Cannot delete product (may be referenced in sales).');
    }
    redirect(BASE_URL . '/views/products/index.php');
}

// Handle image upload
function handleImageUpload($file) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) return false;
    if ($file['size'] > MAX_FILE_SIZE) return false;
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('prod_', true) . '.' . strtolower($ext);
    if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
    if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $filename)) {
        return $filename;
    }
    return false;
}
