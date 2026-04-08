<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/ProductModel.php';
require_once __DIR__ . '/../../models/Models.php';

requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$productModel  = new ProductModel($conn);
$categoryModel = new CategoryModel($conn);

$product = $productModel->getById($id);
if (!$product) { setFlash('error', 'Product not found.'); redirect(BASE_URL . '/views/products/index.php'); }

$categories = $categoryModel->getAll();
$pageTitle  = 'Edit Product';
$activePage = 'products';
require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex align-items-center gap-2 mb-3">
            <a href="<?= BASE_URL ?>/views/products/index.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i></a>
            <h5 class="mb-0">Edit: <?= h($product['name']) ?></h5>
        </div>

        <form method="POST" action="<?= BASE_URL ?>/controllers/ProductController.php?action=update" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $product['id'] ?>">
            <div class="row g-3">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">Product Information</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Product Name *</label>
                                    <input type="text" name="name" class="form-control" required value="<?= h($product['name']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Category *</label>
                                    <select name="category_id" class="form-select" required>
                                        <?php foreach ($categories as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= $c['id'] == $product['category_id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Barcode / SKU</label>
                                    <input type="text" name="barcode" id="barcodeInput" class="form-control" value="<?= h($product['barcode'] ?? '') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" rows="3"><?= h($product['description'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Unit</label>
                                    <select name="unit" class="form-select">
                                        <?php foreach (['pcs','bag','bottle','box','kg','g','pack','set'] as $u): ?>
                                        <option value="<?= $u ?>" <?= $product['unit'] === $u ? 'selected' : '' ?>><?= $u ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Status</label>
                                    <select name="is_active" class="form-select">
                                        <option value="1" <?= $product['is_active'] ? 'selected' : '' ?>>Active</option>
                                        <option value="0" <?= !$product['is_active'] ? 'selected' : '' ?>>Inactive</option>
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
                                        <input type="number" name="cost_price" class="form-control" required step="0.01" value="<?= $product['cost_price'] ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Selling Price *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><?= CURRENCY ?></span>
                                        <input type="number" name="selling_price" class="form-control" required step="0.01" value="<?= $product['selling_price'] ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Stock Quantity *</label>
                                    <input type="number" name="stock_quantity" class="form-control" required min="0" value="<?= $product['stock_quantity'] ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Low Stock Threshold</label>
                                    <input type="number" name="low_stock_threshold" class="form-control" min="0" value="<?= $product['low_stock_threshold'] ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">Product Image</div>
                        <div class="card-body text-center">
                            <?php if ($product['image']): ?>
                            <img id="imagePreview" src="<?= UPLOAD_URL . h($product['image']) ?>" alt="" style="max-width:100%;border-radius:8px;max-height:180px;margin-bottom:12px">
                            <?php else: ?>
                            <img id="imagePreview" src="" alt="" style="display:none;max-width:100%;border-radius:8px;max-height:180px;margin-bottom:12px">
                            <div id="imagePlaceholder" style="height:120px;background:var(--bg);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:40px;margin-bottom:12px">🐾</div>
                            <?php endif; ?>
                            <input type="file" name="image" class="form-control" accept="image/*" onchange="showPreview(this)">
                            <div class="form-text">Leave blank to keep current image</div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">Barcode</div>
                        <div class="card-body text-center">
                            <svg id="barcodeSvg" style="max-width:100%"></svg>
                        </div>
                    </div>
                </div>

                <div class="col-12 d-flex gap-2 justify-content-end">
                    <a href="<?= BASE_URL ?>/views/products/index.php" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update Product</button>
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
        if (placeholder) placeholder.style.display = 'none';
    }
}
// Initial barcode
try {
    const bc = <?= json_encode($product['barcode'] ?? '') ?>;
    if (bc) JsBarcode("#barcodeSvg", bc, { format: "CODE128", height: 50, fontSize: 12, margin: 5 });
} catch(e){}
document.getElementById('barcodeInput').addEventListener('input', function () {
    if (this.value) try { JsBarcode("#barcodeSvg", this.value, { format:"CODE128", height:50, fontSize:12, margin:5 }); } catch(e){}
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
