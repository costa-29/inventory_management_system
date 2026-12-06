<?php
require_once 'config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$id = intval($_GET['id'] ?? 0);
$conn = getConnection();
$result = $conn->query("SELECT product_id, product_name, unit_price, quantity_in_stock FROM products WHERE product_id = $id");

if ($result && $result->num_rows > 0) {
    echo json_encode($result->fetch_assoc());
} else {
    echo json_encode(['error' => 'Product not found']);
}
$conn->close();
?>