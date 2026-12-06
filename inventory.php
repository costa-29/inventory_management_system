<?php
require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');

$conn = getConnection();
$products = $conn->query("SELECT * FROM products ORDER BY product_name");
$conn->close();

include 'header.php';
include 'sidebar.php';
?>

<h2>Inventory Management</h2>
<p class="text-muted">Manage your product catalog</p>

<?php $flash = getFlash(); if ($flash): ?>
    <div id="flash-message" class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
        <?php echo $flash['message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="mb-3">
    <a href="inventory_add.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add New Product
    </a>
</div>

<div class="table-responsive">
    <table class="table table-striped table-hover" id="inventoryTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Product</th>
                <th>Category</th>
                <th>Price (TSh)</th>
                <th>In Stock</th>
                <th>Reorder Level</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $products->fetch_assoc()): ?>
                <?php $isLowStock = $row['quantity_in_stock'] <= $row['reorder_level']; ?>
                <tr class="<?php echo $isLowStock ? 'low-stock' : ''; ?>">
                    <td><?php echo $row['product_id']; ?></td>
                    <td>
                        <strong><?php echo $row['product_name']; ?></strong>
                        <br><small class="text-muted"><?php echo substr($row['description'] ?? '', 0, 50); ?></small>
                    </td>
                    <td><?php echo $row['category'] ?? '-'; ?></td>
                    <td><?php echo formatCurrency($row['unit_price']); ?></td>
                    <td><?php echo $row['quantity_in_stock']; ?></td>
                    <td><?php echo $row['reorder_level']; ?></td>
                    <td>
                        <?php if ($isLowStock): ?>
                            <span class="badge bg-danger">Low Stock</span>
                        <?php else: ?>
                            <span class="badge bg-success">In Stock</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="inventory_edit.php?id=<?php echo $row['product_id']; ?>" class="btn btn-sm btn-warning">
                            <i class="fas fa-edit"></i>
                        </a>
                        <?php if (isAdmin()): ?>
                            <a href="inventory_delete.php?id=<?php echo $row['product_id']; ?>" 
                               class="btn btn-sm btn-danger" 
                               onclick="return confirm('Delete this product?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include 'footer.php'; ?>