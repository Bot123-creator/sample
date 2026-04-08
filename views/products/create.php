<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/ProductModel.php';
require_once __DIR__ . '/../../models/Models.php';

requireAdmin();

$pageTitle  = 'Add Product';
$activePage = 'products';

$productModel  = new ProductModel($conn);
$categoryModel = new CategoryModel($conn);
$categories    = $categoryModel->getAll();

require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex align-items-center gap-2 mb-3">
            <a href="<?= BASE_URL ?>/views/products/index.php" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h5 class="mb-0">Add New Product</h5>
        </div>

        <form method="POST" action="<?= BASE_URL ?>/controllers/ProductController.php?action=create" enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">Product Information</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Product Name *</label>
                                    <input type="text" name="name" class="form-control" required placeholder="e.g., Royal Canin Adult Dog Food">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Category *</label>
                                    <select name="category_id" class="form-select" required>
                                        <option value="">Select category</option>
                                        <?php foreach ($categories as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= h($c['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Barcode / SKU</label>
                                    <div class="input-group">
                                        <input type="text" name="barcode" id="barcodeInput" class="form-control" placeholder="Scan or enter barcode">
                                        <button type="button" class="btn btn-outline-secondary" onclick="generateBarcode()">
                                            <i class="fas fa-barcode"></i> Generate
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" rows="3" placeholder="Product description..."></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Unit</label>
                                    <select name="unit" class="form-select">
                                        <option value="pcs">pcs</option>
                                        <option value="bag">bag</option>
                                        <option value="bottle">bottle</option>
                                        <option value="box">box</option>
                                        <option value="kg">kg</option>
                                        <option value="g">g</option>
                                        <option value="pack">pack</option>
                                        <option value="set">set</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">Pricing & Inventory</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Cost Price *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><?= CURRENCY ?></span>
                                        <input type="number" name="cost_price" class="form-control" required min="0" step="0.01" placeholder="0.00">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Selling Price *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><?= CURRENCY ?></span>
                                        <input type="number" name="selling_price" class="form-control" required min="0" step="0.01" placeholder="0.00">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Stock Quantity *</label>
                                    <input type="number" name="stock_quantity" class="form-control" required min="0" value="0">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Low Stock Threshold</label>
                                    <input type="number" name="low_stock_threshold" class="form-control" min="0" value="<?= LOW_STOCK_DEFAULT ?>">
                                    <div class="form-text">Alert when stock falls below this</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">Product Image</div>
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <img id="imagePreview" src="" alt="" style="display:none;max-width:100%;border-radius:8px;max-height:200px">
                                <div id="imagePlaceholder" style="height:140px;background:var(--bg);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:40px">
                                    🐾
                                </div>
                            </div>
                            <input type="file" name="image" class="form-control image-upload-input" accept="image/*" data-preview="imagePreview" onchange="showPreview(this)">
                            <div class="form-text">JPG, PNG, GIF, WEBP — Max 2MB</div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">Barcode Preview</div>
                        <div class="card-body text-center">
                            <svg id="barcodeSvg" style="max-width:100%"></svg>
                            <div class="text-muted small mt-1" id="barcodeText"></div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="<?= BASE_URL ?>/views/products/index.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Product</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>
<script>
function showPreview(input) {
    const preview = document.getElementById('imagePreview');
    const placeholder = document.getElementById('imagePlaceholder');
    if (input.files[0]) {
        preview.src = URL.createObjectURL(input.files[0]);
        preview.style.display = 'block';
        placeholder.style.display = 'none';
    }
}

function generateBarcode() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    let code = 'PET-';
    for (let i = 0; i < 8; i++) code += chars[Math.floor(Math.random() * chars.length)];
    document.getElementById('barcodeInput').value = code;
    renderBarcode(code);
}

function renderBarcode(val) {
    if (!val) return;
    try {
        JsBarcode("#barcodeSvg", val, { format: "CODE128", height: 50, fontSize: 12, margin: 5 });
        document.getElementById('barcodeText').textContent = val;
    } catch(e) {}
}

document.getElementById('barcodeInput').addEventListener('input', function () {
    renderBarcode(this.value);
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
