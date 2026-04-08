<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/Models.php';

requireLogin();

$pageTitle  = 'Sales History';
$activePage = 'sales';

$saleModel = new SaleModel($conn);

$startDate = $_GET['start'] ?? date('Y-m-d');
$endDate   = $_GET['end']   ?? date('Y-m-d');
$sales     = $saleModel->getAll($startDate, $endDate, 200);
$profit    = $saleModel->getTotalProfit($startDate, $endDate);

$totalRevenue = array_sum(array_column($sales, 'total_amount'));
$totalTax     = array_sum(array_column($sales, 'tax_amount'));

require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<div class="card mb-3">
    <div class="card-body py-2 px-3">
        <form class="row g-2 align-items-end" method="GET">
            <div class="col-auto">
                <label class="form-label small mb-1">From</label>
                <input type="date" name="start" class="form-control form-control-sm" value="<?= h($startDate) ?>">
            </div>
            <div class="col-auto">
                <label class="form-label small mb-1">To</label>
                <input type="date" name="end" class="form-control form-control-sm" value="<?= h($endDate) ?>">
            </div>
            <div class="col-auto">
                <button class="btn btn-sm btn-primary">Filter</button>
                <a href="?start=<?= date('Y-m-01') ?>&end=<?= date('Y-m-d') ?>" class="btn btn-sm btn-outline-secondary">This Month</a>
                <a href="?start=<?= date('Y-m-d') ?>&end=<?= date('Y-m-d') ?>" class="btn btn-sm btn-outline-secondary">Today</a>
            </div>
            <div class="col-auto ms-auto">
                <a href="<?= BASE_URL ?>/controllers/ExportController.php?action=sales&start=<?= h($startDate) ?>&end=<?= h($endDate) ?>"
                    class="btn btn-sm btn-success">
                    <i class="fas fa-file-excel me-1"></i>Export CSV
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Summary -->
<div class="row g-3 mb-3">
    <div class="col-sm-4">
        <div class="stat-card" style="background:linear-gradient(135deg,#6c5ce7,#a855f7)">
            <div class="stat-label">Total Revenue</div>
            <div class="stat-value"><?= formatCurrency($totalRevenue) ?></div>
            <div style="font-size:12px;opacity:.8"><?= count($sales) ?> transactions</div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card" style="background:linear-gradient(135deg,#00b894,#00cec9)">
            <div class="stat-label">Total Profit</div>
            <div class="stat-value"><?= formatCurrency($profit) ?></div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card" style="background:linear-gradient(135deg,#0984e3,#74b9ff)">
            <div class="stat-label">Total Tax Collected</div>
            <div class="stat-value"><?= formatCurrency($totalTax) ?></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="fas fa-receipt me-2 text-primary"></i>Transactions</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th>Invoice</th><th>Date</th><th>Customer</th><th>Cashier</th>
                    <th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Actions</th>
                </tr></thead>
                <tbody>
                <?php foreach ($sales as $sale): ?>
                <tr>
                    <td><code><?= h($sale['invoice_number']) ?></code></td>
                    <td><small><?= date('M d, Y h:i A', strtotime($sale['created_at'])) ?></small></td>
                    <td><?= h($sale['customer_name']) ?></td>
                    <td><?= h($sale['cashier_name']) ?></td>
                    <td>—</td>
                    <td class="fw-700 text-primary"><?= formatCurrency($sale['total_amount']) ?></td>
                    <td><span class="badge bg-info"><?= strtoupper($sale['payment_method']) ?></span></td>
                    <td>
                        <span class="badge <?= $sale['status'] === 'completed' ? 'bg-success' : ($sale['status'] === 'voided' ? 'bg-danger' : 'bg-warning') ?>">
                            <?= ucfirst($sale['status']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/views/pos/receipt.php?id=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-primary" title="Receipt">
                            <i class="fas fa-print"></i>
                        </a>
                        <?php if ($sale['status'] === 'completed' && isAdmin()): ?>
                        <a href="<?= BASE_URL ?>/controllers/SaleController.php?action=void&id=<?= $sale['id'] ?>"
                            class="btn btn-sm btn-outline-danger" title="Void"
                            data-confirm="Void this sale? This cannot be undone.">
                            <i class="fas fa-ban"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($sales)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No sales found for this period.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
