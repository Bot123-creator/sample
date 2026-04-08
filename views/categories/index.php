<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/Models.php';

requireAdmin();

$pageTitle  = 'Categories';
$activePage = 'categories';

$catModel   = new CategoryModel($conn);
$categories = $catModel->getAll();

$icons = ['tag','dog','cat','dove','fish','star','medkit','heart','home','shopping-cart','paw','bone'];

require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<div class="row g-3">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><i class="fas fa-plus me-2 text-primary"></i>Add Category</div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/controllers/CategoryController.php?action=create">
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g., Dog Supplies">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Short description..."></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Icon</label>
                            <select name="icon" class="form-select">
                                <?php foreach ($icons as $icon): ?>
                                <option value="fa-<?= $icon ?>">fa-<?= $icon ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Color</label>
                            <input type="color" name="color" class="form-control form-control-color" value="#6c757d">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-1"></i>Add Category</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card">
            <div class="card-header"><i class="fas fa-tags me-2 text-primary"></i>All Categories</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Category</th><th>Products</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:32px;height:32px;border-radius:8px;background:<?= h($cat['color']) ?>;display:flex;align-items:center;justify-content:center">
                                    <i class="fas <?= h($cat['icon']) ?> text-white" style="font-size:13px"></i>
                                </div>
                                <div>
                                    <div class="fw-600"><?= h($cat['name']) ?></div>
                                    <div class="text-muted small"><?= h($cat['description'] ?? '') ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge bg-secondary"><?= $cat['product_count'] ?></span></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" onclick="editCategory(<?= htmlspecialchars(json_encode($cat)) ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($cat['product_count'] == 0): ?>
                            <a href="<?= BASE_URL ?>/controllers/CategoryController.php?action=delete&id=<?= $cat['id'] ?>"
                                class="btn btn-sm btn-outline-danger"
                                data-confirm="Delete category '<?= h($cat['name']) ?>'?">
                                <i class="fas fa-trash"></i>
                            </a>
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

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= BASE_URL ?>/controllers/CategoryController.php?action=update">
            <input type="hidden" name="id" id="editId">
            <div class="modal-content" style="background:var(--card-bg);color:var(--text)">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title">Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" name="name" id="editName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="editDescription" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Icon</label>
                            <select name="icon" id="editIcon" class="form-select">
                                <?php foreach ($icons as $icon): ?>
                                <option value="fa-<?= $icon ?>">fa-<?= $icon ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Color</label>
                            <input type="color" name="color" id="editColor" class="form-control form-control-color">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function editCategory(cat) {
    document.getElementById('editId').value = cat.id;
    document.getElementById('editName').value = cat.name;
    document.getElementById('editDescription').value = cat.description || '';
    document.getElementById('editIcon').value = cat.icon;
    document.getElementById('editColor').value = cat.color;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
