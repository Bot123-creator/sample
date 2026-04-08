<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/ProductModel.php';
require_once __DIR__ . '/../../models/Models.php';

requireLogin();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

$saleModel    = new SaleModel($conn);
$productModel = new ProductModel($conn);

$todaySales     = $saleModel->getTodayTotal();
$productCount   = $productModel->getCount();
$lowStockItems  = $productModel->getLowStock();
$recentSales    = $saleModel->getRecentTransactions(8);
$monthlySales   = $saleModel->getMonthlySales();
$todayProfit    = $saleModel->getTotalProfit(date('Y-m-d'), date('Y-m-d'));
$topSelling     = $productModel->getTopSelling(5);

// Build chart data
$months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$chartLabels = [];
$chartData   = [];
$salesByMonth = array_column($monthlySales, 'total', 'month');
for ($m = 1; $m <= 12; $m++) {
    $chartLabels[] = $months[$m-1];
    $chartData[]   = $salesByMonth[$m] ?? 0;
}

require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<meta name="base-url" content="<?= BASE_URL ?>">
<!-- <link rel="stylesheet" href="../assets/css/style.css"> -->
<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#6c5ce7,#a855f7)">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Today's Sales</div>
                    <div class="stat-value"><?= formatCurrency($todaySales['total']) ?></div>
                    <div style="font-size:12px;opacity:.8"><?= $todaySales['count'] ?> transactions</div>
                </div>
                <div class="stat-icon"><i class="fas fa-cash-register"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#00b894,#00cec9)">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Today's Profit</div>
                    <div class="stat-value"><?= formatCurrency($todayProfit) ?></div>
                    <div style="font-size:12px;opacity:.8">Estimated earnings</div>
                </div>
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#0984e3,#74b9ff)">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Total Products</div>
                    <div class="stat-value"><?= $productCount ?></div>
                    <div style="font-size:12px;opacity:.8">Active items</div>
                </div>
                <div class="stat-icon"><i class="fas fa-box-open"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="background: linear-gradient(135deg,#e17055,#fd79a8)">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label">Low Stock Alerts</div>
                    <div class="stat-value"><?= count($lowStockItems) ?></div>
                    <div style="font-size:12px;opacity:.8">Items need restocking</div>
                </div>
                <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Monthly Sales Chart -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-chart-bar me-2 text-primary"></i>Monthly Sales — <?= date('Y') ?></span>
            </div>
            <div class="card-body p-3">
                <canvas id="monthlySalesChart"  height="80"></canvas>
            </div>
        </div>
    </div>

    <!-- Low Stock -->
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Low Stock</span>
                <a href="<?= BASE_URL ?>/views/inventory/index.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0" style="max-height:320px;overflow-y:auto">
                <?php if (empty($lowStockItems)): ?>
                <div class="text-center text-muted p-4">
                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                    <p class="mb-0">All items well stocked!</p>
                </div>
                <?php else: foreach ($lowStockItems as $item): ?>
                <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom">
                    <div class="product-thumb-placeholder">
                        <?php if ($item['image']): ?>
                        <img src="<?= UPLOAD_URL . h($item['image']) ?>" class="product-thumb" alt="">
                        <?php else: ?>
                        <span style="font-size:18px">📦</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="fw-600 small text-truncate"><?= h($item['name']) ?></div>
                        <div class="text-muted" style="font-size:11px"><?= h($item['category_name']) ?></div>
                    </div>
                    <span class="badge <?= $item['stock_quantity'] === 0 ? 'bg-danger' : 'bg-warning text-dark' ?>">
                        <?= $item['stock_quantity'] ?> <?= h($item['unit']) ?>
                    </span>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-receipt me-2 text-primary"></i>Recent Transactions</span>
                <a href="<?= BASE_URL ?>/views/sales/index.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr>
                            <th>Invoice</th><th>Customer</th><th>Cashier</th><th>Total</th><th>Time</th><th></th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($recentSales as $sale): ?>
                        <tr>
                            <td><span class="fw-600"><?= h($sale['invoice_number']) ?></span></td>
                            <td><?= h($sale['customer_name']) ?></td>
                            <td><?= h($sale['cashier_name']) ?></td>
                            <td class="fw-700 text-primary"><?= formatCurrency($sale['total_amount']) ?></td>
                            <td class="text-muted small"><?= date('h:i A', strtotime($sale['created_at'])) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/views/pos/receipt.php?id=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View Receipt">
                                    <i class="fas fa-print"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentSales)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">No transactions today</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Selling -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-trophy me-2 text-warning"></i>Top Selling Products
            </div>
            <div class="card-body p-0">
                <?php foreach ($topSelling as $idx => $item): ?>
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div class="fw-800 text-muted" style="width:20px;font-size:15px"><?= $idx+1 ?></div>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="fw-600 small text-truncate"><?= h($item['product_name']) ?></div>
                        <div class="text-muted" style="font-size:11px"><?= $item['total_qty'] ?> units sold</div>
                    </div>
                    <div class="fw-700 text-primary small"><?= formatCurrency($item['total_revenue']) ?></div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($topSelling)): ?>
                <div class="text-center text-muted p-4">No sales data yet</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = "<script>renderMonthlySalesChart(" . json_encode($chartLabels) . ", " . json_encode($chartData) . ");</script>";
require_once __DIR__ . '/../layout/footer.php';
?>
