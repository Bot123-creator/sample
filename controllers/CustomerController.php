<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Models.php';

requireLogin();

$customerModel = new CustomerModel($conn);
$action = $_GET['action'] ?? '';

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    if (!$name) { setFlash('error', 'Name is required.'); redirect(BASE_URL . '/views/customers/index.php'); }
    $customerModel->create(['name' => $name, 'phone' => $_POST['phone'] ?? '', 'email' => $_POST['email'] ?? '', 'address' => $_POST['address'] ?? '']);
    setFlash('success', 'Customer added.');
    redirect(BASE_URL . '/views/customers/index.php');
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $customerModel->update($id, ['name' => $_POST['name'] ?? '', 'phone' => $_POST['phone'] ?? '', 'email' => $_POST['email'] ?? '', 'address' => $_POST['address'] ?? '']);
    setFlash('success', 'Customer updated.');
    redirect(BASE_URL . '/views/customers/index.php');
}

if ($action === 'delete') {
    requireAdmin();
    $id = (int)$_GET['id'];
    if ($id === 1) { setFlash('error', 'Cannot delete Walk-in Customer.'); redirect(BASE_URL . '/views/customers/index.php'); }
    $customerModel->delete($id);
    setFlash('success', 'Customer deleted.');
    redirect(BASE_URL . '/views/customers/index.php');
}

// AJAX search for POS
if ($action === 'search') {
    header('Content-Type: application/json');
    $q = trim($_GET['q'] ?? '');
    $customers = $customerModel->getAll($q);
    echo json_encode($customers);
    exit;
}
