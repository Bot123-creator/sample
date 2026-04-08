<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle ?? APP_NAME) ?> — <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="icon" href="../../uploads/products/Logo-Pet.png">
    <?= $extraHead ?? '' ?>
</head>
<body>
<div class="wrapper d-flex">
    <!-- Sidebar -->
    <nav id="sidebar" class="sidebar">
        <div class="sidebar-header">
            <div class="brand">
                <span class="brand-icon"><img src="<?= BASE_URL ?>uploads/products/Logo-Pet.png" alt="" style="width: 80px; height:50px"></span>
                <span class="brand-name"><?= APP_NAME ?></span>
            </div>
            <button class="sidebar-toggle btn btn-sm" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)) ?></div>
            <div class="user-info">
                <div class="user-name"><?= h($_SESSION['full_name'] ?? '') ?></div>
                <div class="user-role badge bg-primary"><?= h($_SESSION['user_role'] ?? '') ?></div>
            </div>
        </div>

        <ul class="sidebar-menu">
            <li class="menu-label">Main</li>
            <li class="<?= ($activePage ?? '') === 'dashboard' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/views/dashboard/index.php">
                    <i class="fas fa-tachometer-alt"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="<?= ($activePage ?? '') === 'pos' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/views/pos/index.php">
                    <i class="fas fa-cash-register"></i><span>Point of Sale</span>
                </a>
            </li>

            <li class="menu-label">Catalog</li>
            <li class="<?= ($activePage ?? '') === 'products' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/views/products/index.php">
                    <i class="fas fa-box-open"></i><span>Products</span>
                </a>
            </li>
            <li class="<?= ($activePage ?? '') === 'categories' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/views/categories/index.php">
                    <i class="fas fa-tags"></i><span>Categories</span>
                </a>
            </li>
            <li class="<?= ($activePage ?? '') === 'inventory' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/views/inventory/index.php">
                    <i class="fas fa-warehouse"></i><span>Inventory</span>
                </a>
            </li>

            <li class="menu-label">Business</li>
            <li class="<?= ($activePage ?? '') === 'sales' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/views/sales/index.php">
                    <i class="fas fa-receipt"></i><span>Sales</span>
                </a>
            </li>
            <li class="<?= ($activePage ?? '') === 'customers' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/views/customers/index.php">
                    <i class="fas fa-users"></i><span>Customers</span>
                </a>
            </li>
            <li class="<?= ($activePage ?? '') === 'reports' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/views/reports/index.php">
                    <i class="fas fa-chart-bar"></i><span>Reports</span>
                </a>
            </li>

            <?php if (isAdmin()): ?>
            <li class="menu-label">Admin</li>
            <li class="<?= ($activePage ?? '') === 'users' ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>/views/users/index.php">
                    <i class="fas fa-user-shield"></i><span>Users</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>

        <div class="sidebar-footer">
            <button class="btn btn-sm w-100 dark-toggle" id="darkToggle">
                <i class="fas fa-moon"></i> <span>Dark Mode</span>
            </button>
            <a href="<?= BASE_URL ?>/controllers/AuthController.php?action=logout" class="btn btn-sm btn-danger w-100 mt-1">
                <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content flex-grow-1">
        <!-- Top Bar -->
        <div class="topbar d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm sidebar-toggle-btn" id="sidebarToggleBtn">
                    <i class="fas fa-bars"></i>
                </button>
                <h5 class="topbar-title mb-0"><?= h($pageTitle ?? 'Dashboard') ?></h5>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small"><i class="fas fa-clock"></i> <span id="liveClock"></span></span>
                <a href="<?= BASE_URL ?>/views/pos/index.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-cash-register"></i> New Sale
                </a>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show mx-3 mt-3" role="alert">
            <i class="fas fa-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
            <?= h($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Page Content -->
        <div class="page-content p-3">
