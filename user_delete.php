<?php
require_once 'config.php';
if (!isLoggedIn() || !isAdmin()) {
    setFlash('Access denied', 'danger');
    redirect('dashboard.php');
}

$id = intval($_GET['id'] ?? 0);

if ($id == $_SESSION['user_id']) {
    setFlash('You cannot delete your own account', 'danger');
    redirect('users.php');
}

$conn = getConnection();
$conn->query("DELETE FROM users WHERE user_id = $id");

if ($conn->affected_rows > 0) {
    setFlash('User deleted successfully', 'warning');
} else {
    setFlash('User not found', 'danger');
}
$conn->close();
redirect('users.php');
?>