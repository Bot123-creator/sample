<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../models/UserModel.php';

requireAdmin();

$pageTitle  = 'User Management';
$activePage = 'users';

$userModel = new UserModel($conn);

$action = $_POST['action'] ?? '';
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($userModel->usernameExists($_POST['username'])) {
        setFlash('error', 'Username already taken.');
    } else {
        $userModel->create($_POST);
        setFlash('success', 'User created.');
    }
    redirect(BASE_URL . '/views/users/index.php');
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $userModel->update((int)$_POST['id'], $_POST);
    setFlash('success', 'User updated.');
    redirect(BASE_URL . '/views/users/index.php');
}

if (isset($_GET['delete'])) {
    $userModel->delete((int)$_GET['delete']);
    setFlash('success', 'User deleted.');
    redirect(BASE_URL . '/views/users/index.php');
}

$users = $userModel->getAll();
require_once __DIR__ . '/../layout/header.php';
?>
<link rel="stylesheet" href="../../assets/css/style.css">
<div class="row g-3">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><i class="fas fa-user-plus me-2 text-primary"></i>Add User</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="create">
                    <div class="mb-2"><label class="form-label">Username *</label><input type="text" name="username" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
                    <div class="mb-2"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" required minlength="6"></div>
                    <div class="mb-3"><label class="form-label">Role</label>
                        <select name="role" class="form-select">
                            <option value="cashier">Cashier</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-1"></i>Add User</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><i class="fas fa-users-cog me-2 text-primary"></i>All Users</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar" style="width:30px;height:30px;font-size:12px"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
                                <div>
                                    <div class="fw-600"><?= h($u['full_name']) ?></div>
                                    <div class="text-muted small"><?= h($u['email'] ?? '') ?></div>
                                </div>
                            </div>
                        </td>
                        <td><code><?= h($u['username']) ?></code></td>
                        <td><span class="badge <?= $u['role']==='admin' ? 'bg-danger' : 'bg-info' ?>"><?= ucfirst($u['role']) ?></span></td>
                        <td><span class="badge <?= $u['is_active'] ? 'bg-success':'bg-secondary' ?>"><?= $u['is_active']?'Active':'Inactive' ?></span></td>
                        <td class="small"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)"><i class="fas fa-edit"></i></button>
                            <?php if ($u['id'] != $_SESSION['user_id'] && $u['role'] !== 'admin'): ?>
                            <a href="?delete=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete user <?= h($u['username']) ?>?"><i class="fas fa-trash"></i></a>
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
        <form method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editId">
            <div class="modal-content" style="background:var(--card-bg);color:var(--text)">
                <div class="modal-header"><h5 class="modal-title">Edit User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label">Full Name</label><input type="text" name="full_name" id="editFullName" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" id="editEmail" class="form-control"></div>
                    <div class="mb-2"><label class="form-label">New Password <small class="text-muted">(leave blank to keep)</small></label><input type="password" name="password" class="form-control" minlength="6"></div>
                    <div class="mb-2">
                        <label class="form-label">Role</label>
                        <select name="role" id="editRole" class="form-select">
                            <option value="cashier">Cashier</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Status</label>
                        <select name="is_active" id="editStatus" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function editUser(u) {
    document.getElementById('editId').value = u.id;
    document.getElementById('editFullName').value = u.full_name;
    document.getElementById('editEmail').value = u.email || '';
    document.getElementById('editRole').value = u.role;
    document.getElementById('editStatus').value = u.is_active;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
