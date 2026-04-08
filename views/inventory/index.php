<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/ProductModel.php';
require_once __DIR__ . '/../../models/Models.php';

requireLogin();

$pageTitle  = 'Inventory Management';
$activePage = 'inventory';

$productModel = new ProductModel($conn);
$invModel     = new InventoryModel($conn);

$products    = $productModel->getAll('', 0, true);
$lowStock    = $productModel->getLowStock();
$history     = $invModel->getHistory(null, 50);

require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<div class="row g-3">
    <!-- Stock In Form -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header text-success"><i class="fas fa-plus-circle me-2"></i>Stock In</div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/controllers/InventoryController.php?action=stock_in">
                    <div class="mb-3">
                        <label class="form-label">Product *</label>
                        <select name="product_id" class="form-select" required>
                            <option value="">Select product</option>
                            <?php foreach ($products as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= h($p['name']) ?> (Stock: <?= $p['stock_quantity'] ?> <?= h($p['unit']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity *</label>
                        <input type="number" name="quantity" class="form-control" required min="1" placeholder="Units to add">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g., Purchase Order #123">
                    </div>
                    <button type="submit" class="btn btn-success w-100">
                        <i class="fas fa-plus me-1"></i>Add Stock
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Stock Out Form -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header text-danger"><i class="fas fa-minus-circle me-2"></i>Stock Out</div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/controllers/InventoryController.php?action=stock_out">
                    <div class="mb-3">
                        <label class="form-label">Product *</label>
                        <select name="product_id" class="form-select" required>
                            <option value="">Select product</option>
                            <?php foreach ($products as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= h($p['name']) ?> (Stock: <?= $p['stock_quantity'] ?> <?= h($p['unit']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity *</label>
                        <input type="number" name="quantity" class="form-control" required min="1" placeholder="Units to remove">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reason</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g., Expired, Damaged, Returned">
                    </div>
                    <button type="submit" class="btn btn-danger w-100">
                        <i class="fas fa-minus me-1"></i>Remove Stock
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <?php if (!empty($lowStock)): ?>
    <div class="col-12">
        <div class="card border-warning">
            <div class="card-header text-warning"><i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alert (<?= count($lowStock) ?> items)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Product</th><th>Category</th><th>Current Stock</th><th>Min. Threshold</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($lowStock as $item): ?>
                        <tr>
                            <td class="fw-600"><?= h($item['name']) ?></td>
                            <td><?= h($item['category_name']) ?></td>
                            <td>
                                <span class="fw-700 <?= $item['stock_quantity'] === 0 ? 'text-danger' : 'text-warning' ?>">
                                    <?= $item['stock_quantity'] ?> <?= h($item['unit']) ?>
                                </span>
                            </td>
                            <td><?= $item['low_stock_threshold'] ?> <?= h($item['unit']) ?></td>
                            <td>
                                <?php if ($item['stock_quantity'] === 0): ?>
                                <span class="badge bg-danger">Out of Stock</span>
                                <?php else: ?>
                                <span class="badge bg-warning text-dark">Low Stock</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Inventory History -->
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="fas fa-history me-2 text-primary"></i>Inventory History (Last 50)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Before</th><th>Change</th><th>After</th><th>By</th><th>Notes</th></tr></thead>
                        <tbody>
                        <?php foreach ($history as $log): 
                            $typeBadge = ['stock_in'=>'bg-success','stock_out'=>'bg-danger','adjustment'=>'bg-info','sale'=>'bg-primary','initial'=>'bg-secondary'][$log['type']] ?? 'bg-secondary';
                        ?>
                        <tr>
                            <td class="small"><?= date('M d, Y H:i', strtotime($log['created_at'])) ?></td>
                            <td class="fw-600"><?= h($log['product_name']) ?></td>
                            <td><span class="badge <?= $typeBadge ?> text-capitalize"><?= str_replace('_',' ',$log['type']) ?></span></td>
                            <td><?= $log['quantity_before'] ?></td>
                            <td class="fw-700 <?= $log['quantity_change'] > 0 ? 'text-success' : 'text-danger' ?>">
                                <?= $log['quantity_change'] > 0 ? '+' : '' ?><?= $log['quantity_change'] ?>
                            </td>
                            <td><?= $log['quantity_after'] ?></td>
                            <td><?= h($log['user_name']) ?></td>
                            <td class="text-muted small"><?= h($log['notes'] ?? '') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($history)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-3">No inventory history yet</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
