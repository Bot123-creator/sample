<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/Models.php';

requireAdmin();

$catModel = new CategoryModel($conn);
$action = $_GET['action'] ?? '';

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    if (!$name) { setFlash('error', 'Name is required.'); redirect(BASE_URL . '/views/categories/index.php'); }
    $catModel->create(['name' => $name, 'description' => $_POST['description'] ?? '', 'icon' => $_POST['icon'] ?? 'tag', 'color' => $_POST['color'] ?? '#6c757d']);
    setFlash('success', 'Category created.');
    redirect(BASE_URL . '/views/categories/index.php');
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $catModel->update($id, ['name' => $_POST['name'] ?? '', 'description' => $_POST['description'] ?? '', 'icon' => $_POST['icon'] ?? 'tag', 'color' => $_POST['color'] ?? '#6c757d']);
    setFlash('success', 'Category updated.');
    redirect(BASE_URL . '/views/categories/index.php');
}

if ($action === 'delete') {
    $id = (int)$_GET['id'];
    if ($catModel->delete($id)) {
        setFlash('success', 'Category deleted.');
    } else {
        setFlash('error', 'Cannot delete: category has products.');
    }
    redirect(BASE_URL . '/views/categories/index.php');
}
