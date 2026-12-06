<?php
require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');
if (!isAdmin()) {
    setFlash('Access denied. Admin only.', 'danger');
    redirect('dashboard.php');
}

$conn = getConnection();
$users = $conn->query("SELECT * FROM users ORDER BY role DESC, username");

// Handle user deletion
if (isset($_GET['delete']) && isAdmin()) {
    $id = intval($_GET['delete']);
    if ($id != $_SESSION['user_id']) { // Prevent self-deletion
        $conn->query("DELETE FROM users WHERE user_id = $id");
        setFlash('User deleted successfully', 'warning');
    } else {
        setFlash('You cannot delete your own account', 'danger');
    }
    redirect('users.php');
}

$conn->close();
include 'header.php';
include 'sidebar.php';
?>

<h2>Manage Users</h2>
<p class="text-muted">Add and manage system users (cashiers and admins)</p>

<?php $flash = getFlash(); if ($flash): ?>
    <div id="flash-message" class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
        <?php echo $flash['message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Add User Form -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <i class="fas fa-user-plus"></i> Add New User
    </div>
    <div class="card-body">
        <form method="POST" action="users_add.php" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Username *</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Full Name *</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Password *</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="cashier">Cashier</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-success w-100">
                    <i class="fas fa-save"></i> Add User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- User List -->
<div class="card">
    <div class="card-header bg-info text-white">
        <i class="fas fa-users"></i> User List
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $users->data_seek(0);
                    while ($row = $users->fetch_assoc()): 
                    ?>
                        <tr>
                            <td><?php echo $row['user_id']; ?></td>
                            <td><?php echo $row['username']; ?></td>
                            <td><?php echo $row['full_name']; ?></td>
                            <td>
                                <span class="badge <?php echo $row['role'] == 'admin' ? 'bg-danger' : 'bg-info'; ?>">
                                    <?php echo ucfirst($row['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                            <td>
                                <a href="users_edit.php?id=<?php echo $row['user_id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($row['user_id'] != $_SESSION['user_id']): ?>
                                    <a href="users.php?delete=<?php echo $row['user_id']; ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Delete this user?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>