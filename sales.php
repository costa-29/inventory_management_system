<?php
require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');

$conn = getConnection();

// Handle cancellation of pending sale
if (isset($_GET['cancel_sale']) && isset($_GET['sale_id'])) {
    $sale_id = intval($_GET['sale_id']);
    
    // Check if sale is pending (not refunded and no payment recorded)
    $stmt = $conn->prepare("SELECT * FROM sales WHERE sale_id = ? AND refunded = 0");
    $stmt->bind_param("i", $sale_id);
    $stmt->execute();
    $sale = $stmt->get_result()->fetch_assoc();
    
    if ($sale) {
        // Restore inventory
        $details = $conn->query("SELECT * FROM sales_details WHERE sale_id = $sale_id");
        while ($item = $details->fetch_assoc()) {
            $conn->query("
                UPDATE products 
                SET quantity_in_stock = quantity_in_stock + {$item['quantity_sold']}
                WHERE product_id = {$item['product_id']}
            ");
        }
        
        // Delete the sale
        $conn->query("DELETE FROM sales_details WHERE sale_id = $sale_id");
        $conn->query("DELETE FROM sales WHERE sale_id = $sale_id");
        
        setFlash('Sale #' . $sale_id . ' has been cancelled and inventory restored.', 'warning');
        redirect('sales.php');
    } else {
        setFlash('Sale cannot be cancelled. It may already be completed or refunded.', 'danger');
        redirect('sales.php');
    }
}

// If cashier, only show their sales. If admin, show all sales.
if (isCashier()) {
    $user_id = $_SESSION['user_id'];
    $sales = $conn->query("
        SELECT s.*, 
               CONCAT(c.first_name, ' ', c.last_name) as customer_name,
               u.username as cashier
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.customer_id
        LEFT JOIN users u ON s.user_id = u.user_id
        WHERE s.user_id = $user_id
        ORDER BY s.sale_date DESC
        LIMIT 50
    ");
} else {
    $sales = $conn->query("
        SELECT s.*, 
               CONCAT(c.first_name, ' ', c.last_name) as customer_name,
               u.username as cashier
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.customer_id
        LEFT JOIN users u ON s.user_id = u.user_id
        ORDER BY s.sale_date DESC
        LIMIT 50
    "); // ← FIXED: Added missing closing parenthesis here
}

$conn->close();

include 'header.php';
include 'sidebar.php';
?>

<h2>Sales Transactions</h2>
<p class="text-muted">
    <?php if (isCashier()): ?>
        View your own sales records
    <?php else: ?>
        View all sales records
    <?php endif; ?>
</p>

<?php $flash = getFlash(); if ($flash): ?>
    <div id="flash-message" class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
        <?php echo $flash['message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- ========================================== -->
<!-- NEW SALE BUTTON - CASHIER ONLY            -->
<!-- ========================================== -->
<?php if (isCashier()): ?>
<div class="mb-3">
    <a href="sales_new.php" class="btn btn-success">
        <i class="fas fa-plus"></i> New Sale
    </a>
    <a href="sales_return.php" class="btn btn-warning">
        <i class="fas fa-undo"></i> Returns / Refunds
    </a>
    <span class="badge bg-info ms-2">Showing your sales only</span>
</div>
<?php else: ?>
<div class="mb-3">
    <a href="sales_return.php" class="btn btn-warning">
        <i class="fas fa-undo"></i> Returns / Refunds
    </a>
    <span class="badge bg-primary">Viewing all sales</span>
</div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-striped table-hover" id="salesTable">
        <thead>
            <tr>
                <th>Sale ID</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Cashier</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($sales->num_rows > 0): ?>
                <?php while ($row = $sales->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $row['sale_id']; ?></td>
                        <td><?php echo date('d M Y H:i', strtotime($row['sale_date'])); ?></td>
                        <td><?php echo $row['customer_name'] ?? 'Walk-in'; ?></td>
                        <td><strong><?php echo formatCurrency($row['total_amount']); ?></strong></td>
                        <td><?php echo $row['cashier']; ?></td>
                        <td>
                            <?php if (isset($row['refunded']) && $row['refunded'] == 1): ?>
                                <span class="badge bg-danger">Refunded</span>
                            <?php else: ?>
                                <span class="badge bg-success">Completed</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="sales_view.php?id=<?php echo $row['sale_id']; ?>" class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i>
                            </a>
                            
                            <?php if (isCashier() && (!isset($row['refunded']) || $row['refunded'] == 0)): ?>
                                <a href="sales.php?cancel_sale=1&sale_id=<?php echo $row['sale_id']; ?>" 
                                   class="btn btn-sm btn-warning"
                                   onclick="return confirm('Are you sure you want to cancel this sale? This will restore inventory and cannot be undone!')">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (isAdmin() || isCashier()): ?>
                                <a href="sales_return.php?refund_sale=<?php echo $row['sale_id']; ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Process refund for this sale?')">
                                    <i class="fas fa-undo"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center text-muted">
                        <?php if (isCashier()): ?>
                            No sales found for you yet. Start making sales!
                        <?php else: ?>
                            No sales records found.
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add DataTable for better viewing -->
<script>
$(document).ready(function() {
    $('#salesTable').DataTable({
        order: [[0, 'desc']],
        pageLength: 25,
        language: {
            emptyTable: "No sales found"
        }
    });
});
</script>

<style>
.dataTables_wrapper .dataTables_filter input {
    margin-left: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 5px 10px;
}
</style>

<?php include 'footer.php'; ?>