<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/ProductModel.php';
require_once __DIR__ . '/../../models/Models.php';

requireLogin();

$pageTitle  = 'Point of Sale';
$activePage = 'pos';

$productModel  = new ProductModel($conn);
$categoryModel = new CategoryModel($conn);
$customerModel = new CustomerModel($conn);

$products   = $productModel->getAll('', 0, true);
$categories = $categoryModel->getAll();
$customers  = $customerModel->getAll();

require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<meta name="base-url" content="<?= BASE_URL ?>">
<input type="hidden" id="tax-rate" value="<?= TAX_RATE ?>">

<div class="pos-wrapper">
    <!-- LEFT: Products -->
    <div class="pos-products">
        <!-- Search Bar -->
        <div class="card mb-2">
            <div class="card-body py-2 px-3">
                <div class="row g-2">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-barcode text-muted"></i></span>
                            <input type="text" id="barcode-search" class="form-control barcode-input"
                                placeholder="Scan barcode or type here..." autocomplete="off">
                            <button class="btn btn-outline-secondary" onclick="searchByBarcode(document.getElementById('barcode-search').value)">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" id="product-search" class="form-control" placeholder="Search products...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="customer-select">
                            <option value="">Walk-in Customer</option>
                            <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= h($c['name']) ?> (<?= h($c['phone']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Category Filters -->
        <div class="d-flex gap-2 mb-2 flex-wrap">
            <button class="btn btn-sm btn-primary category-filter-btn active" data-category="">
                <i class="fas fa-th"></i> All
            </button>
            <?php foreach ($categories as $cat): ?>
            <button class="btn btn-sm btn-outline-secondary category-filter-btn" data-category="<?= $cat['id'] ?>" style="border-color:<?= h($cat['color']) ?>;color:<?= h($cat['color']) ?>">
                <i class="fas fa-<?= h($cat['icon']) ?>"></i> <?= h($cat['name']) ?>
            </button>
            <?php endforeach; ?>
        </div>

        <!-- Product Grid -->
        <div class="product-grid">
            <?php foreach ($products as $p): 
                $outOfStock = $p['stock_quantity'] <= 0;
            ?>
            <div class="product-card <?= $outOfStock ? 'out-of-stock' : '' ?>"
                data-name="<?= h(strtolower($p['name'])) ?>"
                data-barcode="<?= h(strtolower($p['barcode'] ?? '')) ?>"
                data-category="<?= $p['category_id'] ?>"
                onclick="<?= !$outOfStock ? "addToCart({id:{$p['id']},name:'" . addslashes(h($p['name'])) . "',barcode:'" . addslashes($p['barcode'] ?? '') . "',selling_price:{$p['selling_price']},cost_price:{$p['cost_price']},stock:{$p['stock_quantity']}})" : '' ?>">
                <?php if ($p['image']): ?>
                <img src="<?= UPLOAD_URL . h($p['image']) ?>" class="product-img" alt="">
                <?php else: ?>
                <div class="product-img-placeholder">🐾</div>
                <?php endif; ?>
                <div class="product-name"><?= h($p['name']) ?></div>
                <div class="product-price"><?= formatCurrency($p['selling_price']) ?></div>
                <div class="product-stock">
                    <?php if ($outOfStock): ?>
                    <span class="text-danger">Out of Stock</span>
                    <?php else: ?>
                    <?= $p['stock_quantity'] ?> <?= h($p['unit']) ?> left
                    <?php endif; ?>
                </div>
                <div class="description"><?= h($p['description']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- RIGHT: Cart -->
    <div class="pos-cart">
        <div class="pos-cart-header">
            <div class="d-flex justify-content-between align-items-center">
                <span><i class="fas fa-shopping-cart me-2 text-primary"></i>Cart</span>
                <button id="clear-cart-btn" class="btn btn-sm btn-outline-danger">
                    <i class="fas fa-trash"></i> Clear
                </button>
            </div>
        </div>

        <div class="pos-cart-items" id="cart-items">
            <!-- JS renders items here -->
        </div>
        <div id="cart-empty" style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:180px;color:var(--text-muted)">
            <i class="fas fa-shopping-basket fa-3x mb-3" style="opacity:.25"></i>
            <p class="mb-0">Cart is empty</p>
            <small>Click products or scan barcodes to add</small>
        </div>

        <div class="pos-cart-footer">
            <!-- Discount -->
            <div class="mb-2">
                <label class="form-label mb-1 small fw-600">Discount (<?= CURRENCY ?>)</label>
                <input type="number" id="discount-input" class="form-control form-control-sm" min="0" step="1" placeholder="0.00">
            </div>

            <!-- Totals -->
            <div class="total-row"><span>Subtotal:</span><span id="subtotal-display"><?= CURRENCY ?>0.00</span></div>
            <div class="total-row text-danger"><span>Discount:</span><span>-<span id="discount-display"><?= CURRENCY ?>0.00</span></span></div>
            <div class="total-row text-muted"><span>Tax (<?= TAX_RATE ?>% VAT):</span><span id="tax-display"><?= CURRENCY ?>0.00</span></div>
            <div class="total-row grand"><span>TOTAL:</span><span id="total-display"><?= CURRENCY ?>0.00</span></div>
            
            <!-- Payment -->
            <div class="mb-2 mt-2">
                <label class="form-label mb-1 small fw-600">Amount Paid</label>
                <input type="number" id="amount-paid" class="form-control" min="0" step="0.01" placeholder="0.00">
                <div class="d-flex gap-1 mt-1">
                    <button class="btn btn-sm btn-outline-secondary flex-fill quick-amount" data-amount="100"><?= CURRENCY ?>100</button>
                    <button class="btn btn-sm btn-outline-secondary flex-fill quick-amount" data-amount="200"><?= CURRENCY ?>200</button>
                    <button class="btn btn-sm btn-outline-secondary flex-fill quick-amount" data-amount="500"><?= CURRENCY ?>500</button>
                    <button class="btn btn-sm btn-outline-secondary flex-fill quick-amount" data-amount="1000"><?= CURRENCY ?>1K</button>
                    <button class="btn btn-sm btn-primary flex-fill quick-amount" data-amount="exact">Exact</button>
                </div>
            </div>

            <div class="total-row" style="font-size:15px;color:var(--success)">
                <span>Change:</span><strong id="change-display"> 0</strong>
            </div>

            <!-- Submit Form -->
            <form method="POST" action="<?= BASE_URL ?>/controllers/SaleController.php?action=process" id="checkout-form">
                <input type="hidden" name="cart_data" id="cart-data">
                <input type="hidden" name="customer_id" id="customer-id-val">
                <input type="hidden" name="subtotal_val" id="subtotal-val">
                <input type="hidden" name="tax_rate" value="<?= TAX_RATE ?>">
                <input type="hidden" name="tax_amount_val" id="tax-amount-val">
                <input type="hidden" name="discount_val" id="discount-val">
                <input type="hidden" name="total_val" id="total-val">
                <input type="hidden" name="change_val" id="change-val">
                <input type="hidden" name="amount_paid" id="amount-paid-form">
                <select name="payment_method" class="form-select form-select-sm mb-2">
                    <option value="cash">💵 Cash</option>
                    <option value="card">💳 Card</option>
                    <option value="gcash">📱 GCash</option>
                    <option value="other">Other</option>
                </select>
                <textarea name="notes" class="form-control form-control-sm mb-2" placeholder="Order notes..." rows="1"></textarea>
                <button type="submit" id="pay-btn" class="btn btn-primary w-100 py-2 fw-700" disabled>
                    <i class="fas fa-cash-register me-2"></i>Process Payment
                </button>
            </form>
        </div>
    </div>
</div>

<script>

// Sync amount paid to hidden field
document.getElementById('amount-paid').addEventListener('input', function () {
    document.getElementById('amount-paid-form').value = this.value;
});

// Barcode search input
document.getElementById('barcode-search').addEventListener('keypress', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        if (this.value.trim()) searchByBarcode(this.value.trim());
    }
});

// Initialize
renderCart();
</script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
