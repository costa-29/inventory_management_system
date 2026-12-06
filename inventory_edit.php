<?php
require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');

$id = intval($_GET['id'] ?? 0);
$conn = getConnection();
$product = $conn->query("SELECT * FROM products WHERE product_id = $id")->fetch_assoc();

if (!$product) {
    setFlash('Product not found', 'danger');
    redirect('inventory.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_name = escape($_POST['product_name']);
    $description = escape($_POST['description']);
    $category = escape($_POST['category']);
    $unit_price = floatval($_POST['unit_price']);
    $quantity = intval($_POST['quantity_in_stock']);
    $reorder = intval($_POST['reorder_level']);
    
    $sql = "UPDATE products SET 
            product_name = '$product_name',
            description = '$description',
            category = '$category',
            unit_price = $unit_price,
            quantity_in_stock = $quantity,
            reorder_level = $reorder
            WHERE product_id = $id";
    
    if ($conn->query($sql)) {
        setFlash('Product updated successfully!');
        $conn->close();
        redirect('inventory.php');
    } else {
        $error = 'Error: ' . $conn->error;
    }
}
$conn->close();

include 'header.php';
include 'sidebar.php';
?>

<h2>Edit Product</h2>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Product Name *</label>
        <input type="text" name="product_name" class="form-control" value="<?php echo $product['product_name']; ?>" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Category</label>
        <input type="text" name="category" class="form-control" value="<?php echo $product['category']; ?>">
    </div>
    <div class="col-md-12">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="3"><?php echo $product['description']; ?></textarea>
    </div>
    <div class="col-md-4">
        <label class="form-label">Unit Price *</label>
        <input type="number" step="0.01" name="unit_price" class="form-control" value="<?php echo $product['unit_price']; ?>" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Quantity in Stock *</label>
        <input type="number" name="quantity_in_stock" class="form-control" value="<?php echo $product['quantity_in_stock']; ?>" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Reorder Level *</label>
        <input type="number" name="reorder_level" class="form-control" value="<?php echo $product['reorder_level']; ?>" required>
    </div>
    <div class="col-12">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Product</button>
        <a href="inventory.php" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php include 'footer.php'; ?>