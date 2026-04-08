<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/ProductModel.php';
require_once __DIR__ . '/../../models/Models.php';

requireLogin();

$pageTitle  = 'Products';
$activePage = 'products';

$productModel  = new ProductModel($conn);
$categoryModel = new CategoryModel($conn);

$search      = trim($_GET['search'] ?? '');
$category_id = (int)($_GET['category_id'] ?? 0);
$products    = $productModel->getAll($search, $category_id);
$categories  = $categoryModel->getAll();

require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex gap-2">
        <form class="d-flex gap-2" method="GET">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search products..." value="<?= h($search) ?>">
            <select name="category_id" class="form-select form-select-sm" style="width:160px">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $category_id === $c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-secondary">Filter</button>
            <?php if ($search || $category_id): ?><a href="?" class="btn btn-sm btn-link">Clear</a><?php endif; ?>
        </form>
    </div>
    <?php if (isAdmin()): ?>
    <a href="<?= BASE_URL ?>/views/products/create.php" class="btn btn-primary btn-sm">
        <i class="fas fa-plus"></i> Add Product
    </a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-box-open me-2 text-primary"></i>Products <span class="badge bg-secondary ms-1"><?= count($products) ?></span></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th style="width:50px"></th>
                    <th>Product</th>
                    <th>Barcode</th>
                    <th>Description</th>
                    <th>Category</th>
                    <th>Cost</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
                </tr></thead>
                <tbody>
                <?php foreach ($products as $p): 
                    $stockClass = $p['stock_quantity'] === 0 ? 'stock-critical' : ($p['stock_quantity'] <= $p['low_stock_threshold'] ? 'stock-low' : 'stock-ok');
                ?>
                <tr>
                    <td>
                        <?php if ($p['image']): ?>
                        <img src="<?= UPLOAD_URL . h($p['image']) ?>" class="product-thumb" alt="">
                        <?php else: ?>
                        <div class="product-thumb-placeholder"><span>🐾</span></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="fw-600"><?= h($p['name']) ?></div>
                        <div class="text-muted small"><?= h($p['unit']) ?></div>
                    </td>
                    <td><code><?= h($p['barcode'] ?? '—') ?></code></td>
                    <td><?= h($p['description'] ?? '—') ?></td>
                    <td><?= h($p['category_name']) ?></td>
                    <td><?= formatCurrency($p['cost_price']) ?></td>
                    <td class="fw-700 text-primary"><?= formatCurrency($p['selling_price']) ?></td>
                    <td><span class="stock-badge <?= $stockClass ?>"><?= $p['stock_quantity'] ?> <?= h($p['unit']) ?></span></td>
                    <td>
                        <span class="badge <?= $p['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                            <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
                        </span>
                    </td>
                    <?php if (isAdmin()): ?>
                    <td>
                        <a href="<?= BASE_URL ?>/views/products/edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="<?= BASE_URL ?>/controllers/ProductController.php?action=delete&id=<?= $p['id'] ?>"
                            class="btn btn-sm btn-outline-danger" title="Delete"
                            data-confirm="Delete product '<?= h($p['name']) ?>'? This cannot be undone.">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($products)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">
                    <i class="fas fa-box-open fa-2x mb-2 d-block"></i>No products found
                </td></tr>
                <?php endif; ?>
                </tbody>
                <tfoot><tr>
                    <th style="width:50px"></th>
                    <th>Product</th>
                    <th>Barcode</th>
                    <th>Description</th>
                    <th>Category</th>
                    <th>Cost</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
                </tr></tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
