<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Models.php';

requireLogin();

$invModel = new InventoryModel($conn);
$action = $_GET['action'] ?? '';

if ($action === 'stock_in' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $qty = (int)$_POST['quantity'];
    $notes = trim($_POST['notes'] ?? '');
    if ($qty <= 0) { setFlash('error', 'Quantity must be positive.'); redirect(BASE_URL . '/views/inventory/index.php'); }
    $invModel->stockIn($product_id, $qty, $_SESSION['user_id'], $notes);
    setFlash('success', "Added $qty units to stock.");
    redirect(BASE_URL . '/views/inventory/index.php');
}

if ($action === 'stock_out' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $qty = (int)$_POST['quantity'];
    $notes = trim($_POST['notes'] ?? '');
    if ($qty <= 0) { setFlash('error', 'Quantity must be positive.'); redirect(BASE_URL . '/views/inventory/index.php'); }
    $invModel->stockOut($product_id, $qty, $_SESSION['user_id'], $notes);
    setFlash('success', "Removed $qty units from stock.");
    redirect(BASE_URL . '/views/inventory/index.php');
}
