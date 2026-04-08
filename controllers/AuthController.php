<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/UserModel.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'logout':
        session_unset();
        session_destroy();
        redirect(BASE_URL . '/index.php');
        break;

    case 'update_profile':
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userModel = new UserModel($conn);
            $data = [
                'full_name' => $_POST['full_name'] ?? '',
                'email'     => $_POST['email'] ?? '',
                'role'      => $_SESSION['user_role'],
                'is_active' => 1,
                'password'  => $_POST['new_password'] ?? '',
            ];
            if (!empty($data['password']) && $data['password'] !== ($_POST['confirm_password'] ?? '')) {
                setFlash('error', 'Passwords do not match.');
            } else {
                $userModel->update($_SESSION['user_id'], $data);
                $_SESSION['full_name'] = $data['full_name'];
                setFlash('success', 'Profile updated successfully.');
            }
        }
        redirect(BASE_URL . '/views/dashboard/index.php');
        break;
}
