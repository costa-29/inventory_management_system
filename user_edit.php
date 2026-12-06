<?php
require_once 'config.php';
if (!isLoggedIn() || !isAdmin()) {
    setFlash('Access denied', 'danger');
    redirect('dashboard.php');
}

$id = intval($_GET['id'] ?? 0);
$conn = getConnection();
$user = $conn->query("SELECT * FROM users WHERE user_id = $id")->fetch_assoc();

if (!$user) {
    setFlash('User not found', 'danger');
    $conn->close();
    redirect('users.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $role = $conn->real_escape_string($_POST['role']);
    
    // Check if password is being updated
    if (!empty($_POST['password'])) {
        $password = md5($_POST['password']);
        $conn->query("UPDATE users SET full_name = '$full_name', role = '$role', password = '$password' WHERE user_id = $id");
    } else {
        $conn->query("UPDATE users SET full_name = '$full_name', role = '$role' WHERE user_id = $id");
    }
    
    if ($conn->affected_rows > 0) {
        setFlash("User updated successfully!");
    } else {
        setFlash("No changes made", 'info');
    }
    $conn->close();
    redirect('users.php');
}

include 'header.php';
include 'sidebar.php';
?>

<h2>Edit User</h2>

<div class="card">
    <div class="card-header bg-warning text-dark">
        <i class="fas fa-user-edit"></i> Editing: <?php echo $user['username']; ?>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" value="<?php echo $user['username']; ?>" disabled>
                <small class="text-muted">Username cannot be changed</small>
            </div>
            <div class="col-md-6">
                <label class="form-label">Full Name *</label>
                <input type="text" name="full_name" class="form-control" value="<?php echo $user['full_name']; ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="cashier" <?php echo $user['role'] == 'cashier' ? 'selected' : ''; ?>>Cashier</option>
                    <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">New Password</label>
                <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
                <small class="text-muted">Leave blank to keep current password</small>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update User
                </button>
                <a href="users.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>