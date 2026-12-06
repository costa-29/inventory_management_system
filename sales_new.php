<?php
require_once 'config.php';

// Check if logged in
if (!isLoggedIn()) redirect('login.php');

// ============================================
// BLOCK ADMIN FROM MAKING SALES
// ============================================
if (isAdmin()) {
    setFlash('Admins cannot make sales. Only cashiers can.', 'danger');
    redirect('dashboard.php');
}

// Only cashiers can proceed
if (!isCashier()) {
    setFlash('Access denied. Cashier only.', 'danger');
    redirect('dashboard.php');
}

$conn = getConnection();
$products = $conn->query("SELECT * FROM products WHERE quantity_in_stock > 0 ORDER BY product_name");
$conn->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $customer_email = trim($_POST['customer_email'] ?? '');
    $product_ids = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    
    $conn = getConnection();
    $conn->begin_transaction();
    
    try {
        // Check if customer exists, if not create new
        if (empty($customer_name)) {
            throw new Exception('Please enter customer name');
        }
        
        // Clean the customer name
        $customer_name = trim($customer_name);
        $customer_phone = trim($customer_phone);
        $customer_email = trim($customer_email);
        
        // Split the full name into first and last name
        $name_parts = explode(' ', $customer_name, 2);
        $first_name = $name_parts[0];
        $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
        
        $customer_id = null;
        
        // FIRST: Try to find customer by phone (MOST RELIABLE)
        if (!empty($customer_phone)) {
            $stmt = $conn->prepare("SELECT customer_id, first_name, last_name FROM customers WHERE phone = ?");
            $stmt->bind_param("s", $customer_phone);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $customer = $result->fetch_assoc();
                $customer_id = $customer['customer_id'];
                
                // Update name if it has changed
                if ($customer['first_name'] != $first_name || $customer['last_name'] != $last_name) {
                    $stmt = $conn->prepare("UPDATE customers SET first_name = ?, last_name = ? WHERE customer_id = ?");
                    $stmt->bind_param("ssi", $first_name, $last_name, $customer_id);
                    $stmt->execute();
                }
            }
        }
        
        // SECOND: If not found by phone, try by exact name
        if ($customer_id === null) {
            $stmt = $conn->prepare("SELECT customer_id FROM customers WHERE first_name = ? AND last_name = ?");
            $stmt->bind_param("ss", $first_name, $last_name);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $customer = $result->fetch_assoc();
                $customer_id = $customer['customer_id'];
                
                // Update phone/email if provided
                if (!empty($customer_phone) || !empty($customer_email)) {
                    $update_fields = [];
                    $update_params = [];
                    $types = "";
                    
                    if (!empty($customer_phone)) {
                        $update_fields[] = "phone = ?";
                        $update_params[] = $customer_phone;
                        $types .= "s";
                    }
                    if (!empty($customer_email)) {
                        $update_fields[] = "email = ?";
                        $update_params[] = $customer_email;
                        $types .= "s";
                    }
                    
                    if (!empty($update_fields)) {
                        $update_params[] = $customer_id;
                        $types .= "i";
                        $update_sql = "UPDATE customers SET " . implode(", ", $update_fields) . " WHERE customer_id = ?";
                        $stmt = $conn->prepare($update_sql);
                        $stmt->bind_param($types, ...$update_params);
                        $stmt->execute();
                    }
                }
            }
        }
        
        // THIRD: If still not found, create new customer
        if ($customer_id === null) {
            $stmt = $conn->prepare("INSERT INTO customers (first_name, last_name, phone, email, join_date) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param("ssss", $first_name, $last_name, $customer_phone, $customer_email);
            $stmt->execute();
            $customer_id = $conn->insert_id;
        }
        
        // Insert sale
        $sql = "INSERT INTO sales (customer_id, user_id) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $customer_id, $_SESSION['user_id']);
        $stmt->execute();
        $sale_id = $conn->insert_id;
        
        $total = 0;
        $items_added = 0;
        
        // Loop through all products (supports multiple items)
        for ($i = 0; $i < count($product_ids); $i++) {
            if (empty($product_ids[$i]) || empty($quantities[$i]) || $quantities[$i] <= 0) continue;
            
            $pid = intval($product_ids[$i]);
            $qty = intval($quantities[$i]);
            
            $product = $conn->query("SELECT * FROM products WHERE product_id = $pid")->fetch_assoc();
            
            // Check stock
            if ($product['quantity_in_stock'] < $qty) {
                throw new Exception("Not enough stock for {$product['product_name']}. Available: {$product['quantity_in_stock']}");
            }
            
            $line_total = $product['unit_price'] * $qty;
            $total += $line_total;
            $items_added++;
            
            // Insert detail
            $conn->query("
                INSERT INTO sales_details (sale_id, product_id, quantity_sold, unit_price, line_total)
                VALUES ($sale_id, $pid, $qty, {$product['unit_price']}, $line_total)
            ");
            
            // Update inventory (AUTO-UPDATE)
            $conn->query("
                UPDATE products 
                SET quantity_in_stock = quantity_in_stock - $qty 
                WHERE product_id = $pid
            ");
        }
        
        if ($items_added == 0) {
            throw new Exception('Please add at least one product to the sale.');
        }
        
        // Update total
        $conn->query("UPDATE sales SET total_amount = $total WHERE sale_id = $sale_id");
        
        $conn->commit();
        
        $customer_info = $customer_name;
        if (!empty($customer_phone)) $customer_info .= " (Phone: $customer_phone)";
        
        setFlash("Sale #$sale_id completed! Customer: $customer_info, Items: $items_added, Total: " . formatCurrency($total));
        $conn->close();
        redirect('sales.php');
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Error processing sale: ' . $e->getMessage();
        $conn->close();
    }
}

include 'header.php';
include 'sidebar.php';
?>

<h2>New Sale</h2>

<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> 
    <strong>Note:</strong> Inventory will be automatically updated when you complete this sale.
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" id="saleForm">
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header bg-light">Customer Information</div>
                <div class="card-body">
                    <div class="mb-2">
                        <label for="customer_name" class="form-label fw-bold">Customer Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="customer_name" name="customer_name" 
                               placeholder="Enter customer full name" required>
                        <small class="text-muted">Enter the customer's name as they tell you</small>
                    </div>
                    
                    <div class="mb-2">
                        <label for="customer_phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="customer_phone" name="customer_phone" 
                               placeholder="Enter customer phone number">
                        <small class="text-muted">Optional: Enter phone number for customer records</small>
                    </div>
                    
                    <div class="mb-2">
                        <label for="customer_email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="customer_email" name="customer_email" 
                               placeholder="Enter customer email address">
                        <small class="text-muted">Optional: Enter email for customer records</small>
                    </div>
                    
                    <!-- Quick Walk-in button -->
                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="setWalkIn()">
                        <i class="fas fa-user"></i> Quick Walk-in
                    </button>
                    
                    <button type="button" class="btn btn-sm btn-outline-info mt-2 ms-1" onclick="clearCustomer()">
                        <i class="fas fa-eraser"></i> Clear All
                    </button>
                    
                    <div id="customer_status" class="mt-2"></div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-header bg-light">Sale Total</div>
                <div class="card-body text-center">
                    <h2 id="saleTotal">TSh 0</h2>
                    <small class="text-muted">Cashier: <?php echo $_SESSION['full_name']; ?></small>
                    <div id="itemCount" class="mt-2 text-muted">Items: 0</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header bg-light">
            <i class="fas fa-cart-plus"></i> Items
            <button type="button" class="btn btn-sm btn-primary float-end" onclick="addRow()">
                <i class="fas fa-plus"></i> Add Item
            </button>
            <button type="button" class="btn btn-sm btn-success float-end me-2" onclick="addMultipleItems()">
                <i class="fas fa-layer-group"></i> Add Multiple
            </button>
        </div>
        <div class="card-body">
            <table class="table table-bordered" id="itemsTable">
                <thead>
                    <tr>
                        <th style="width:35%">Product</th>
                        <th style="width:15%">Price (TSh)</th>
                        <th style="width:15%">Quantity</th>
                        <th style="width:20%">Line Total</th>
                        <th style="width:15%">Action</th>
                    </tr>
                </thead>
                <tbody id="itemsBody">
                    <tr>
                        <td>
                            <select name="product_id[]" class="form-select product-select" onchange="updateProduct(this)" required>
                                <option value="">-- Select Product --</option>
                                <?php 
                                $products->data_seek(0);
                                while ($p = $products->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $p['product_id']; ?>" data-price="<?php echo $p['unit_price']; ?>" data-stock="<?php echo $p['quantity_in_stock']; ?>">
                                        <?php echo $p['product_name']; ?> (<?php echo $p['quantity_in_stock']; ?> in stock)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </td>
                        <td><input type="text" class="form-control price-display" readonly value="TSh 0"></td>
                        <td>
                            <input type="number" name="quantity[]" class="form-control qty-input" 
                                   min="1" value="1" onchange="updateTotal()" onkeyup="updateTotal()">
                        </td>
                        <td><input type="text" class="form-control line-total" readonly value="TSh 0"></td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)">
                                <i class="fas fa-times"></i> Remove
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="text-muted small">
                <i class="fas fa-info-circle"></i> Click <strong>"Add Item"</strong> to add more products to this sale.
            </div>
        </div>
    </div>
    
    <div class="mt-3">
        <button type="submit" class="btn btn-success btn-lg" id="completeSaleBtn">
            <i class="fas fa-check-circle"></i> Complete Sale
        </button>
        <a href="sales.php" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<script>
function updateProduct(select) {
    const row = select.closest('tr');
    const price = select.options[select.selectedIndex]?.dataset?.price || 0;
    row.querySelector('.price-display').value = 'TSh ' + parseFloat(price).toLocaleString();
    updateTotal();
}

function updateTotal() {
    const rows = document.querySelectorAll('#itemsBody tr');
    let grandTotal = 0;
    let itemCount = 0;
    
    rows.forEach(row => {
        const select = row.querySelector('.product-select');
        const price = parseFloat(select?.options[select?.selectedIndex]?.dataset?.price || 0);
        const qty = parseInt(row.querySelector('.qty-input')?.value || 0);
        const lineTotal = price * qty;
        const lineTotalDisplay = row.querySelector('.line-total');
        if (lineTotalDisplay) {
            lineTotalDisplay.value = 'TSh ' + lineTotal.toLocaleString();
        }
        if (select && select.value) {
            grandTotal += lineTotal;
            itemCount++;
        }
    });
    
    document.getElementById('saleTotal').textContent = 'TSh ' + grandTotal.toLocaleString();
    document.getElementById('itemCount').textContent = 'Items: ' + itemCount;
}

function addRow() {
    const tbody = document.getElementById('itemsBody');
    const newRow = tbody.rows[0].cloneNode(true);
    
    // Reset values
    newRow.querySelector('.product-select').value = '';
    newRow.querySelector('.price-display').value = 'TSh 0';
    newRow.querySelector('.qty-input').value = 1;
    newRow.querySelector('.line-total').value = 'TSh 0';
    
    // Clear any selected option
    const select = newRow.querySelector('.product-select');
    select.selectedIndex = 0;
    
    tbody.appendChild(newRow);
    updateTotal();
    
    // Scroll to the new row
    newRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function addMultipleItems() {
    // Add 3 rows at once for faster checkout
    for (let i = 0; i < 3; i++) {
        addRow();
    }
}

function removeRow(btn) {
    const tbody = document.getElementById('itemsBody');
    if (tbody.rows.length > 1) {
        btn.closest('tr').remove();
        updateTotal();
    } else {
        alert('You need at least one item in the sale.');
    }
}

function setWalkIn() {
    document.getElementById('customer_name').value = 'Walk-in Customer';
    document.getElementById('customer_phone').value = '';
    document.getElementById('customer_email').value = '';
    document.getElementById('customer_status').innerHTML = '<span class="badge bg-info">Walk-in Customer</span>';
}

function clearCustomer() {
    document.getElementById('customer_name').value = '';
    document.getElementById('customer_phone').value = '';
    document.getElementById('customer_email').value = '';
    document.getElementById('customer_status').innerHTML = '';
}

// Auto-calculate when quantity changes
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('qty-input') || e.target.classList.contains('product-select')) {
        updateTotal();
    }
});

// Form validation
document.querySelector('#saleForm').addEventListener('submit', function(e) {
    const customerName = document.getElementById('customer_name').value.trim();
    if (!customerName) {
        e.preventDefault();
        alert('Please enter the customer name or click "Quick Walk-in"');
        document.getElementById('customer_name').focus();
        return false;
    }
    
    // Check if at least one product is selected
    const productSelects = document.querySelectorAll('.product-select');
    let hasProduct = false;
    productSelects.forEach(select => {
        if (select.value) hasProduct = true;
    });
    
    if (!hasProduct) {
        e.preventDefault();
        alert('Please add at least one product to the sale.');
        return false;
    }
});

document.addEventListener('DOMContentLoaded', function() {
    updateTotal();
    document.getElementById('customer_name').focus();
});
</script>

<?php include 'footer.php'; ?>