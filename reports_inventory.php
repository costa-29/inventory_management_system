<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');

// ============================================
// CHECK IF DOWNLOAD IS REQUESTED
// ============================================
if (isset($_GET['download']) && $_GET['download'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="inventory_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Product Name', 'Category', 'Price (TSh)', 'In Stock', 'Reorder Level', 'Status', 'Stock Value (TSh)']);
    
    $conn = getConnection();
    $data = $conn->query("SELECT * FROM products ORDER BY product_name");
    
    while ($row = $data->fetch_assoc()) {
        $status = 'In Stock';
        if ($row['quantity_in_stock'] == 0) $status = 'Out of Stock';
        elseif ($row['quantity_in_stock'] <= $row['reorder_level']) $status = 'Low Stock';
        
        fputcsv($output, [
            $row['product_id'],
            $row['product_name'],
            $row['category'] ?? '-',
            number_format($row['unit_price'], 0),
            $row['quantity_in_stock'],
            $row['reorder_level'],
            $status,
            number_format($row['quantity_in_stock'] * $row['unit_price'], 0)
        ]);
    }
    
    $conn->close();
    fclose($output);
    exit();
}

$conn = getConnection();

$stats = $conn->query("
    SELECT 
        COUNT(*) as total_products,
        COALESCE(SUM(quantity_in_stock), 0) as total_units,
        COUNT(CASE WHEN quantity_in_stock <= reorder_level THEN 1 END) as low_stock_items,
        COALESCE(SUM(quantity_in_stock * unit_price), 0) as total_value
    FROM products
")->fetch_assoc();

$products = $conn->query("SELECT * FROM products ORDER BY quantity_in_stock ASC");
$conn->close();

include 'header.php';
include 'sidebar.php';
?>

<h2>Inventory Report</h2>
<p class="text-muted">Full stock levels and inventory valuation</p>

<div class="mb-3">
    <a href="reports.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Reports</a>
    <a href="?download=csv" class="btn btn-success">
        <i class="fas fa-file-csv"></i> Download CSV
    </a>
    <button onclick="window.print()" class="btn btn-info text-white">
        <i class="fas fa-print"></i> Print
    </button>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number"><?php echo $stats['total_products']; ?></div>
            <div class="label">Total Products</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number"><?php echo $stats['total_units']; ?></div>
            <div class="label">Total Units in Stock</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number" style="color: <?php echo $stats['low_stock_items'] > 0 ? '#dc3545' : '#28a745'; ?>;">
                <?php echo $stats['low_stock_items']; ?>
            </div>
            <div class="label">Low Stock Items</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number"><?php echo formatCurrency($stats['total_value']); ?></div>
            <div class="label">Total Inventory Value</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-success text-white">
        <i class="fas fa-boxes"></i> Detailed Inventory
    </div>
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price (TSh)</th>
                    <th>In Stock</th>
                    <th>Reorder</th>
                    <th>Status</th>
                    <th>Stock Value</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $products->fetch_assoc()): ?>
                    <?php $isLowStock = $row['quantity_in_stock'] <= $row['reorder_level']; ?>
                    <tr class="<?php echo $isLowStock ? 'low-stock' : ''; ?>">
                        <td><?php echo $row['product_id']; ?></td>
                        <td><?php echo $row['product_name']; ?></td>
                        <td><?php echo $row['category'] ?? '-'; ?></td>
                        <td><?php echo formatCurrency($row['unit_price']); ?></td>
                        <td><?php echo $row['quantity_in_stock']; ?></td>
                        <td><?php echo $row['reorder_level']; ?></td>
                        <td>
                            <?php if ($row['quantity_in_stock'] == 0): ?>
                                <span class="badge bg-dark">Out of Stock</span>
                            <?php elseif ($isLowStock): ?>
                                <span class="badge bg-danger">Low Stock</span>
                            <?php else: ?>
                                <span class="badge bg-success">In Stock</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo formatCurrency($row['quantity_in_stock'] * $row['unit_price']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>