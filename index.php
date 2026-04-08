<?php
session_start();
require_once __DIR__ . '/config/database.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/views/dashboard/index.php');
    exit;
}

$error = '';
if (isset($_GET['timeout'])) $error = 'Session timed out. Please log in again.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/models/UserModel.php';
    $userModel = new UserModel($conn);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter username and password.';
    } else {
        $user = $userModel->authenticate($username, $password);
        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['last_activity'] = time();
            header('Location: ' . BASE_URL . '/views/dashboard/index.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>../assets/css/style.css">
    <link rel="stylesheet" href="assets/css/style.css">
    
</head>
<body>
<div class="login-wrapper">
    <div class="login-card">
        <div class="login-logo">
            <span class="logo-icon"><img src="<?= BASE_URL ?>uploads/products/Logo-Pet.png" alt="" style="width: 250px; height:200px"></span>
            <h2><?= APP_NAME ?></h2>
            <p><?= STORE_NAME ?></p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><i class="fas fa-exclamation-circle me-2"></i><?= h($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label text-dark">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                    <input type="text" name="username" class="form-control bg-white text-dark border-start-0"
                        placeholder="Enter username" value="<?= h($_POST['username'] ?? '') ?>" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label text-dark">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" name="password" id="passwordInput"
                        class="form-control bg-white text-dark border-start-0 border-end-0"
                        placeholder="Enter password" required>
                    <button type="button" class="input-group-text bg-white border-start-0" id="togglePw">
                        <i class="fas fa-eye text-muted"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-600">
                <i class="fas fa-sign-in-alt me-2"></i>Sign In
            </button>
        </form>

        <div class="text-center mt-4 text-muted small">
            <p class="mb-1">Demo credentials:</p>
            <p class="mb-0"><strong>Admin: Son Pheaktrabot</strong> </p>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePw')?.addEventListener('click', function () {
    const pw = document.getElementById('passwordInput');
    const icon = this.querySelector('i');
    pw.type = pw.type === 'password' ? 'text' : 'password';
    icon.className = pw.type === 'password' ? 'fas fa-eye text-muted' : 'fas fa-eye-slash text-muted';
});
const savedTheme = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
</script>
</body>
</html>
