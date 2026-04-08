<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/Models.php';

requireLogin();

$pageTitle  = 'Customers';
$activePage = 'customers';

$customerModel = new CustomerModel($conn);
$search = trim($_GET['search'] ?? '');
$customers = $customerModel->getAll($search);

// View individual customer
$viewCustomer = null;
$purchaseHistory = [];
if (isset($_GET['view'])) {
    $viewCustomer = $customerModel->getById((int)$_GET['view']);
    if ($viewCustomer) {
        $purchaseHistory = $customerModel->getPurchaseHistory($viewCustomer['id']);
    }
}

require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<div class="row g-3">
    <!-- Add Customer Form -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><i class="fas fa-user-plus me-2 text-primary"></i>Add Customer</div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/controllers/CustomerController.php?action=create">
                    <div class="mb-2">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="name" class="form-control" required placeholder="Customer name">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" class="form-control" placeholder="09XX XXX XXXX">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email@example.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-1"></i>Add Customer</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Customer List -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-users me-2 text-primary"></i>Customers</span>
                <form class="d-flex gap-2">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="<?= h($search) ?>">
                    <button class="btn btn-sm btn-outline-secondary">Go</button>
                    <?php if ($search): ?><a href="?" class="btn btn-sm btn-link">Clear</a><?php endif; ?>
                </form>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Name</th><th>Phone</th><th>Purchases</th><th>Total Spent</th><th>Points</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($customers as $c): ?>
                    <tr>
                        <td>
                            <div class="fw-600"><?= h($c['name']) ?></div>
                            <div class="text-muted small"><?= h($c['email'] ?? '') ?></div>
                        </td>
                        <td><?= h($c['phone']) ?></td>
                        <td>—</td>
                        <td class="fw-700"><?= formatCurrency($c['total_spent']) ?></td>
                        <td><span class="badge bg-warning text-dark"><?= $c['loyalty_points'] ?> pts</span></td>
                        <td>
                            <a href="?view=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="History">
                                <i class="fas fa-eye"></i>
                            </a>
                            <button class="btn btn-sm btn-outline-secondary" onclick="editCustomer(<?= htmlspecialchars(json_encode($c)) ?>)" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($c['id'] > 1 && isAdmin()): ?>
                            <a href="<?= BASE_URL ?>/controllers/CustomerController.php?action=delete&id=<?= $c['id'] ?>"
                                class="btn btn-sm btn-outline-danger" data-confirm="Delete <?= h($c['name']) ?>?">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($customers)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No customers found</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($viewCustomer): ?>
        <div class="card">
            <div class="card-header">
                <i class="fas fa-history me-2"></i>Purchase History: <?= h($viewCustomer['name']) ?>
                <a href="?" class="btn btn-sm btn-outline-secondary float-end">Close</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Invoice</th><th>Date</th><th>Total</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($purchaseHistory as $s): ?>
                    <tr>
                        <td><code><?= h($s['invoice_number']) ?></code></td>
                        <td><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
                        <td class="fw-700"><?= formatCurrency($s['total_amount']) ?></td>
                        <td><a href="<?= BASE_URL ?>/views/pos/receipt.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-print"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($purchaseHistory)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">No purchases yet</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= BASE_URL ?>/controllers/CustomerController.php?action=update">
            <input type="hidden" name="id" id="editId">
            <div class="modal-content" style="background:var(--card-bg);color:var(--text)">
                <div class="modal-header"><h5 class="modal-title">Edit Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label">Name *</label><input type="text" name="name" id="editName" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">Phone</label><input type="tel" name="phone" id="editPhone" class="form-control"></div>
                    <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" id="editEmail" class="form-control"></div>
                    <div class="mb-2"><label class="form-label">Address</label><textarea name="address" id="editAddress" class="form-control" rows="2"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function editCustomer(c) {
    document.getElementById('editId').value = c.id;
    document.getElementById('editName').value = c.name;
    document.getElementById('editPhone').value = c.phone || '';
    document.getElementById('editEmail').value = c.email || '';
    document.getElementById('editAddress').value = c.address || '';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
