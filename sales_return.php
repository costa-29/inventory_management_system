<?php
require_once 'config.php';

// Check if logged in
if (!isLoggedIn()) redirect('login.php');

// Only admins and cashiers can process returns
if (!isAdmin() && !isCashier()) {
    setFlash('Access denied.', 'danger');
    redirect('dashboard.php');
}

$conn = getConnection();

// Get all sales with customer info
$sales_query = "
    SELECT s.*, 
           CONCAT(c.first_name, ' ', c.last_name) as customer_name,
           u.full_name as cashier_name
    FROM sales s
    JOIN customers c ON s.customer_id = c.customer_id
    JOIN users u ON s.user_id = u.user_id
    WHERE s.total_amount > 0
    ORDER BY s.sale_date DESC
";
$sales = $conn->query($sales_query);

// Handle refund request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['refund_sale_id'])) {
    $sale_id = intval($_POST['refund_sale_id']);
    $refund_reason = trim($_POST['refund_reason'] ?? 'Customer returned items');
    
    $conn->begin_transaction();
    
    try {
        // Get sale details
        $stmt = $conn->prepare("SELECT * FROM sales WHERE sale_id = ?");
        $stmt->bind_param("i", $sale_id);
        $stmt->execute();
        $sale = $stmt->get_result()->fetch_assoc();
        
        if (!$sale) {
            throw new Exception('Sale not found.');
        }
        
        if ($sale['refunded'] == 1) {
            throw new Exception('This sale has already been refunded.');
        }
        
        // Get all products from this sale
        $details = $conn->query("
            SELECT sd.*, p.product_name 
            FROM sales_details sd
            JOIN products p ON sd.product_id = p.product_id
            WHERE sd.sale_id = $sale_id
        ");
        
        // Restore inventory
        while ($item = $details->fetch_assoc()) {
            $conn->query("
                UPDATE products 
                SET quantity_in_stock = quantity_in_stock + {$item['quantity_sold']}
                WHERE product_id = {$item['product_id']}
            ");
        }
        
        // Mark sale as refunded
        $stmt = $conn->prepare("
            UPDATE sales 
            SET refunded = 1, 
                refund_date = NOW(),
                refund_reason = ?
            WHERE sale_id = ?
        ");
        $stmt->bind_param("si", $refund_reason, $sale_id);
        $stmt->execute();
        
        // Log the refund (optional - create a refunds table)
        $conn->query("
            INSERT INTO refunds (sale_id, refund_amount, refund_reason, refunded_by, refund_date)
            VALUES ($sale_id, {$sale['total_amount']}, '$refund_reason', {$_SESSION['user_id']}, NOW())
        ");
        
        $conn->commit();
        
        setFlash("Sale #$sale_id has been refunded successfully! Stock has been restored.", 'success');
        redirect('sales_return.php');
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Error processing refund: ' . $e->getMessage();
    }
}

include 'header.php';
include 'sidebar.php';
?>

<h2>Sale Returns / Refunds</h2>

<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i> 
    <strong>Note:</strong> Processing a refund will restore the items back to inventory.
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-light">
        <i class="fas fa-history"></i> Recent Sales
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover" id="salesTable">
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
                    <?php while ($sale = $sales->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $sale['sale_id']; ?></td>
                            <td><?php echo date('d M Y H:i', strtotime($sale['sale_date'])); ?></td>
                            <td><?php echo htmlspecialchars($sale['customer_name']); ?></td>
                            <td><?php echo formatCurrency($sale['total_amount']); ?></td>
                            <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                            <td>
                                <?php if ($sale['refunded'] == 1): ?>
                                    <span class="badge bg-danger">Refunded</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Completed</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($sale['refunded'] == 0): ?>
                                    <button type="button" class="btn btn-danger btn-sm" 
                                            onclick="showRefundModal(<?php echo $sale['sale_id']; ?>, '<?php echo htmlspecialchars($sale['customer_name']); ?>', '<?php echo formatCurrency($sale['total_amount']); ?>')">
                                        <i class="fas fa-undo"></i> Refund
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">Already Refunded</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    
                    <?php if ($sales->num_rows == 0): ?>
                        <tr>
                            <td colspan="7" class="text-center">No sales found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Refund Modal -->
<div class="modal fade" id="refundModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-undo"></i> Process Refund</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="refund_sale_id" id="refund_sale_id">
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> 
                        This action will:
                        <ul class="mb-0 mt-2">
                            <li>Mark this sale as refunded</li>
                            <li>Restore all items back to inventory</li>
                            <li>Cannot be undone!</li>
                        </ul>
                    </div>
                    
                    <div class="mb-3">
                        <label><strong>Sale #</strong></label>
                        <p id="refund_sale_display" class="fw-bold"></p>
                    </div>
                    
                    <div class="mb-3">
                        <label><strong>Customer</strong></label>
                        <p id="refund_customer_display"></p>
                    </div>
                    
                    <div class="mb-3">
                        <label><strong>Amount to Refund</strong></label>
                        <p id="refund_amount_display" class="fw-bold text-danger"></p>
                    </div>
                    
                    <div class="mb-3">
                        <label for="refund_reason" class="form-label">Refund Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="refund_reason" id="refund_reason" rows="2" required>Customer returned items</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-check-circle"></i> Process Refund
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showRefundModal(saleId, customerName, amount) {
    document.getElementById('refund_sale_id').value = saleId;
    document.getElementById('refund_sale_display').textContent = '#' + saleId;
    document.getElementById('refund_customer_display').textContent = customerName;
    document.getElementById('refund_amount_display').textContent = amount;
    
    var modal = new bootstrap.Modal(document.getElementById('refundModal'));
    modal.show();
}

// Initialize DataTable for better searching/sorting
$(document).ready(function() {
    $('#salesTable').DataTable({
        order: [[0, 'desc']],
        pageLength: 25
    });
});
</script>

<?php include 'footer.php'; ?>