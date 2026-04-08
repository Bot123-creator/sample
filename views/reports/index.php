<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/ProductModel.php';
require_once __DIR__ . '/../../models/Models.php';

requireAdmin();

$pageTitle  = 'Reports';
$activePage = 'reports';

$saleModel    = new SaleModel($conn);
$productModel = new ProductModel($conn);

$reportType = $_GET['type'] ?? 'daily';
$startDate  = $_GET['start'] ?? date('Y-m-d');
$endDate    = $_GET['end']   ?? date('Y-m-d');

if ($reportType === 'monthly') {
    $startDate = date('Y-m-01');
    $endDate   = date('Y-m-d');
}

$sales   = $saleModel->getAll($startDate, $endDate, 500);
$profit  = $saleModel->getTotalProfit($startDate, $endDate);
$topSelling = $productModel->getTopSelling(10, $startDate, $endDate);

$totalRevenue = array_sum(array_column($sales, 'total_amount'));
$totalTax     = array_sum(array_column($sales, 'tax_amount'));
$totalDiscount = array_sum(array_column($sales, 'discount_amount'));
$subtotal = array_sum(array_column($sales, 'subtotal'));

// Monthly chart data for the year
$monthlySales  = $saleModel->getMonthlySales();
$months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$chartLabels = $months;
$chartData = array_fill(0, 12, 0);
foreach ($monthlySales as $ms) {
    $chartData[$ms['month'] - 1] = (float)$ms['total'];
}

require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<!-- Report Filters -->
<div class="card mb-3">
    <div class="card-body py-2 px-3">
        <form class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label small mb-1">Report Type</label>
                <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="daily"   <?= $reportType==='daily'   ? 'selected':'' ?>>Daily</option>
                    <option value="monthly" <?= $reportType==='monthly' ? 'selected':'' ?>>Monthly</option>
                    <option value="range"   <?= $reportType==='range'   ? 'selected':'' ?>>Date Range</option>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label small mb-1">From</label>
                <input type="date" name="start" class="form-control form-control-sm" value="<?= h($startDate) ?>">
            </div>
            <div class="col-auto">
                <label class="form-label small mb-1">To</label>
                <input type="date" name="end" class="form-control form-control-sm" value="<?= h($endDate) ?>">
            </div>
            <div class="col-auto">
                <button class="btn btn-sm btn-primary">Generate</button>
            </div>
            <div class="col-auto ms-auto">
                <a href="<?= BASE_URL ?>/controllers/ExportController.php?action=sales&start=<?= h($startDate) ?>&end=<?= h($endDate) ?>" class="btn btn-sm btn-success">
                    <i class="fas fa-file-csv me-1"></i>Export CSV
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-sm-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#6c5ce7,#a855f7)">
            <div class="stat-label">Revenue</div>
            <div class="stat-value"><?= formatCurrency($totalRevenue) ?></div>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#00b894,#00cec9)">
            <div class="stat-label">Profit</div>
            <div class="stat-value"><?= formatCurrency($profit) ?></div>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#e17055,#fd79a8)">
            <div class="stat-label">Sub Total</div>
            <div class="stat-value"><?= formatCurrency($subtotal) ?></div>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#fdcb6e,#e17055)">
            <div class="stat-label">Discounts Given</div>
            <div class="stat-value"><?= formatCurrency($totalDiscount) ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Monthly Chart -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="fas fa-chart-bar me-2 text-primary"></i>Monthly Sales — <?= date('Y') ?></div>
            <div class="card-body">
                <canvas id="monthlySalesChart" height="100"></canvas>
            </div>
        </div>
    </div>

    <!-- Top Selling -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="fas fa-trophy me-2 text-warning"></i>Top Selling Products</div>
            <div class="card-body p-0">
                <?php foreach ($topSelling as $idx => $item): ?>
                <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom">
                    <div class="fw-800 text-muted" style="width:22px"><?= $idx+1 ?></div>
                    <div class="flex-grow-1">
                        <div class="fw-600 small"><?= h($item['product_name']) ?></div>
                        <div class="text-muted" style="font-size:11px"><?= $item['total_qty'] ?> sold</div>
                    </div>
                    <div class="fw-700 text-primary small"><?= formatCurrency($item['total_revenue']) ?></div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($topSelling)): ?><div class="text-center text-muted p-4">No data</div><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sales Table -->
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-table me-2 text-primary"></i>
                Sales Report: <?= date('M d, Y', strtotime($startDate)) ?> — <?= date('M d, Y', strtotime($endDate)) ?>
                <span class="badge bg-secondary ms-2"><?= count($sales) ?> transactions</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height:400px;overflow-y:auto">
                    <table class="table table-hover table-sm mb-0">
                        <thead style="position:sticky;top:0;background:var(--bg)">
                            <tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Subtotal</th><th>Discount</th><th>Tax</th><th>Total</th><th>Profit</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($sales as $sale): ?>
                        <tr>
                            <td><code><?= h($sale['invoice_number']) ?></code></td>
                            <td><small><?= date('M d, Y H:i', strtotime($sale['created_at'])) ?></small></td>
                            <td><?= h($sale['customer_name']) ?></td>
                            <td><?= formatCurrency($sale['subtotal']) ?></td>
                            <td class="text-danger"><?= formatCurrency($sale['discount_amount']) ?></td>
                            <td><?= formatCurrency($sale['tax_amount']) ?></td>
                            <td class="fw-700 text-primary"><?= formatCurrency($sale['total_amount']) ?></td>
                            <td>—</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($sales)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No sales in this period</td></tr>
                        <?php endif; ?>
                        </tbody>
                        <?php if (!empty($sales)): ?>
                        <tfoot style="position:sticky;bottom:0;background:var(--bg)">
                            <tr class="fw-700">
                                <td colspan="3">TOTAL</td>
                                <td><?= formatCurrency(array_sum(array_column($sales, 'subtotal'))) ?></td>
                                <td class="text-danger"><?= formatCurrency($totalDiscount) ?></td>
                                <td><?= formatCurrency($totalTax) ?></td>
                                <td class="text-primary"><?= formatCurrency($totalRevenue) ?></td>
                                <td class="text-success"><?= formatCurrency($profit) ?></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
renderMonthlySalesChart(<?= json_encode($chartLabels) ?>, <?= json_encode($chartData) ?>);
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
