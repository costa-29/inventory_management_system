<?php
require_once 'config.php';
if (!isLoggedIn() || !isAdmin()) {
    setFlash('Unauthorized access', 'danger');
    redirect('inventory.php');
}

$id = intval($_GET['id'] ?? 0);
$conn = getConnection();
$conn->query("DELETE FROM products WHERE product_id = $id");

if ($conn->affected_rows > 0) {
    setFlash('Product deleted successfully', 'warning');
} else {
    setFlash('Product not found', 'danger');
}
$conn->close();
redirect('inventory.php');
?>