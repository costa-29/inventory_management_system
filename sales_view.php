<?php
require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');

$id = intval($_GET['id'] ?? 0);
$conn = getConnection();

$sale = $conn->query("
    SELECT s.*, 
           CONCAT(c.first_name, ' ', c.last_name) as customer_name,
           u.username as cashier,
           c.phone, c.email, c.address
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.customer_id
    LEFT JOIN users u ON s.user_id = u.user_id
    WHERE s.sale_id = $id
")->fetch_assoc();

if (!$sale) {
    setFlash('Sale not found', 'danger');
    redirect('sales.php');
}

$details = $conn->query("
    SELECT sd.*, p.product_name
    FROM sales_details sd
    JOIN products p ON sd.product_id = p.product_id
    WHERE sd.sale_id = $id
");
$conn->close();

include 'header.php';
include 'sidebar.php';
?>

<h2>Sale Invoice #<?php echo $sale['sale_id']; ?></h2>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-receipt"></i> Sale Details
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Date:</strong> <?php echo date('d M Y H:i', strtotime($sale['sale_date'])); ?><br>
                        <strong>Cashier:</strong> <?php echo $sale['cashier']; ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Customer:</strong> <?php echo $sale['customer_name'] ?? 'Walk-in'; ?><br>
                        <?php if ($sale['customer_id']): ?>
                            <strong>Phone:</strong> <?php echo $sale['phone'] ?? '-'; ?><br>
                            <strong>Email:</strong> <?php echo $sale['email'] ?? '-'; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Unit Price</th>
                            <th>Qty</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $details->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $item['product_name']; ?></td>
                                <td><?php echo formatCurrency($item['unit_price']); ?></td>
                                <td><?php echo $item['quantity_sold']; ?></td>
                                <td><?php echo formatCurrency($item['line_total']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Grand Total:</th>
                            <th><?php echo formatCurrency($sale['total_amount']); ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <i class="fas fa-print"></i> Actions
            </div>
            <div class="card-body">
                <button onclick="window.print()" class="btn btn-secondary w-100 mb-2">
                    <i class="fas fa-print"></i> Print Invoice
                </button>
                <a href="sales.php" class="btn btn-primary w-100">
                    <i class="fas fa-arrow-left"></i> Back to Sales
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>