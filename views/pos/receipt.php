<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/Models.php';

requireLogin();

$id = (int)($_GET['id'] ?? 0);
$saleModel = new SaleModel($conn);
$sale = $saleModel->getById($id);

if (!$sale) {
    setFlash('error', 'Sale not found.');
    redirect(BASE_URL . '/views/sales/index.php');
}
$exchangeRate = 4000; // USD to KHR
$changeKHR = $sale['amount_paid'] * $exchangeRate;

$pageTitle  = 'Receipt #' . $sale['invoice_number'];
$activePage = 'pos';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-3">
                    <div>
                        <h5 class="mb-1">Receipt</h5>
                        <span class="badge bg-success">Completed</span>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="printReceipt()">
                            <i class="fas fa-print"></i> Print
                        </button>
                        <a href="<?= BASE_URL ?>/views/pos/index.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> New Sale
                        </a>
                    </div>
                </div>

                <!-- Receipt Preview -->
                <div id="receipt-print-area" class="receipt-preview border">
                    <div class="text-center mb-2">
                        <div style="font-size:28px"><img src="<?= BASE_URL ?>uploads/products/Logo-Pet.png" alt="" style="width: 250px; height:200px; margin-top: 0px;"></div>
                        <h4><?= STORE_NAME ?></h4>
                        <div><?= STORE_ADDRESS ?></div>
                        <div><?= STORE_PHONE ?></div>
                        <!-- <div><?= STORE_EMAIL ?></div> -->
                    </div>
                    <div class="divider"></div>
                    <div>Invoice: <strong><?= h($sale['invoice_number']) ?></strong></div>
                    <div>Date: <?= date('M d, Y h:i A', strtotime($sale['created_at'])) ?></div>
                    <div>Cashier: <?= h($sale['cashier_name']) ?></div>
                    <div>Customer: <?= h($sale['customer_name']) ?></div>
                    <div class="divider"></div>

                    <table width="100%">
                        <tr>
                            <th style="text-align:left">Item</th>
                            <th style="text-align:center">Qty</th>
                            <th style="text-align:right">Price</th>
                            <th style="text-align:right">Total</th>
                        </tr>
                        <?php foreach ($sale['items'] as $item): ?>
                        <tr>
                            <td><?= h($item['product_name']) ?></td>
                            <td style="text-align:center"><?= $item['quantity'] ?></td>
                            <td style="text-align:right"><?= formatCurrency($item['selling_price']) ?></td>
                            <td style="text-align:right"><?= formatCurrency($item['subtotal']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>

                    <div class="divider"></div>

                    <table width="100%">
                        <tr>
                            <td>Subtotal:</td>
                            <td style="text-align:right"><?= formatCurrency($sale['subtotal']) ?></td>
                        </tr>
                        <?php if ($sale['discount_amount'] > 0): ?>
                        <tr>
                            <td>Discount:</td>
                            <td style="text-align:right">-<?= formatCurrency($sale['discount_amount']) ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td>VAT (<?= $sale['tax_rate'] ?>%):</td>
                            <td style="text-align:right"><?= formatCurrency($sale['tax_amount']) ?></td>
                        </tr>
                        <tr class="total-row">
                            <td><strong>TOTAL:</strong></td>
                            <td style="text-align:right"><strong><?= formatCurrency($sale['total_amount']) ?></strong></td>
                        </tr>
                        <!-- <tr>
                            <td>Cash:</td>
                            <td style="text-align:right"><?= formatCurrency($sale['amount_paid']) ?></td>
                        </tr> -->
                        <tr>
                            <td>Change:</td>
                            <td style="text-align:right"><?= number_format($changeKHR, 0) ?> KHR</td>
                        </tr>
                    </table>

                    <div class="divider"></div>
                    <div class="text-center">
                        <div>Payment: <?= strtoupper($sale['payment_method']) ?></div>
                        <br>
                        <strong>*** Thank you for shopping! ***</strong>
                        <div>Bring your pet some love 🐾</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center">
            <a href="<?= BASE_URL ?>/views/sales/index.php" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-list"></i> View All Sales
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
