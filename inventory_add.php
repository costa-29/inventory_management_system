<?php
require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');

// Only admins can add products
if (!isAdmin()) {
    setFlash('Access denied. Only admins can add products.', 'danger');
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getConnection();
    
    // Sanitize inputs using mysqli_real_escape_string
    $product_name = trim($conn->real_escape_string($_POST['product_name'] ?? ''));
    $description = trim($conn->real_escape_string($_POST['description'] ?? ''));
    $category = trim($conn->real_escape_string($_POST['category'] ?? 'Uncategorized'));
    $unit_price = floatval($_POST['unit_price']);
    $quantity = intval($_POST['quantity_in_stock']);
    $reorder = intval($_POST['reorder_level'] ?? 5);
    
    // Validate inputs
    $errors = [];
    if (empty($product_name)) {
        $errors[] = 'Product name is required.';
    }
    if ($unit_price <= 0) {
        $errors[] = 'Unit price must be greater than 0.';
    }
    if ($quantity < 0) {
        $errors[] = 'Quantity cannot be negative.';
    }
    if ($reorder < 0) {
        $errors[] = 'Reorder level cannot be negative.';
    }
    
    // Check if product already exists
    $check = $conn->query("SELECT product_id FROM products WHERE product_name = '$product_name'");
    if ($check->num_rows > 0) {
        $errors[] = 'Product "' . $product_name . '" already exists in inventory.';
    }
    
    if (empty($errors)) {
        $sql = "INSERT INTO products (product_name, description, category, unit_price, quantity_in_stock, reorder_level)
                VALUES ('$product_name', '$description', '$category', $unit_price, $quantity, $reorder)";
        
        if ($conn->query($sql)) {
            $product_id = $conn->insert_id;
            
            // Check if stock_adjustments table exists, if not create it
            $table_check = $conn->query("SHOW TABLES LIKE 'stock_adjustments'");
            if ($table_check->num_rows > 0) {
                // Log the stock addition
                $conn->query("
                    INSERT INTO stock_adjustments (product_id, adjustment, new_quantity, reason, adjusted_by, adjustment_date)
                    VALUES ($product_id, $quantity, $quantity, 'Initial stock entry', {$_SESSION['user_id']}, NOW())
                ");
            }
            
            setFlash("Product '$product_name' added successfully with $quantity units in stock!", 'success');
            $conn->close();
            redirect('inventory.php');
        } else {
            $error = 'Error: ' . $conn->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
    $conn->close();
}

include 'header.php';
include 'sidebar.php';
?>

<h2><i class="fas fa-plus-circle"></i> Add New Product</h2>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" class="row g-3" id="addProductForm">
            <div class="col-md-6">
                <label class="form-label fw-bold">Product Name <span class="text-danger">*</span></label>
                <input type="text" name="product_name" class="form-control" 
                       placeholder="Enter product name" required
                       value="<?php echo $_POST['product_name'] ?? ''; ?>">
                <small class="text-muted">Must be unique. Example: "Samsung Galaxy S23"</small>
            </div>
            
            <div class="col-md-6">
                <label class="form-label fw-bold">Category <span class="text-danger">*</span></label>
                <input type="text" name="category" class="form-control" 
                       placeholder="Enter category" required
                       value="<?php echo $_POST['category'] ?? 'Uncategorized'; ?>">
                <small class="text-muted">Examples: Electronics, Clothing, Food, etc.</small>
            </div>
            
            <div class="col-md-12">
                <label class="form-label fw-bold">Description</label>
                <textarea name="description" class="form-control" rows="3" 
                          placeholder="Enter product description"><?php echo $_POST['description'] ?? ''; ?></textarea>
                <small class="text-muted">Optional: Brief description of the product</small>
            </div>
            
            <div class="col-md-4">
                <label class="form-label fw-bold">Unit Price <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text">TSh</span>
                    <input type="number" step="0.01" name="unit_price" class="form-control" 
                           placeholder="0.00" required min="0.01"
                           value="<?php echo $_POST['unit_price'] ?? ''; ?>">
                </div>
                <small class="text-muted">Selling price per unit</small>
            </div>
            
            <div class="col-md-4">
                <label class="form-label fw-bold">Quantity in Stock <span class="text-danger">*</span></label>
                <input type="number" name="quantity_in_stock" class="form-control" 
                       placeholder="0" required min="0"
                       value="<?php echo $_POST['quantity_in_stock'] ?? ''; ?>">
                <small class="text-muted">Initial stock quantity</small>
            </div>
            
            <div class="col-md-4">
                <label class="form-label fw-bold">Reorder Level <span class="text-danger">*</span></label>
                <input type="number" name="reorder_level" class="form-control" 
                       placeholder="5" required min="0"
                       value="<?php echo $_POST['reorder_level'] ?? 5; ?>">
                <small class="text-muted">Alert when stock falls below this level</small>
            </div>
            
            <div class="col-12">
                <hr>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Save Product
                    </button>
                    <a href="inventory.php" class="btn btn-secondary btn-lg">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    <button type="reset" class="btn btn-warning btn-lg">
                        <i class="fas fa-undo"></i> Reset Form
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Quick Tip Card -->
<div class="card mt-3 bg-light">
    <div class="card-body">
        <h6><i class="fas fa-lightbulb text-warning"></i> Quick Tips:</h6>
        <ul class="mb-0 small">
            <li>Use descriptive product names for easy identification</li>
            <li>Set appropriate reorder levels to avoid stockouts</li>
            <li>Double-check prices before adding new products</li>
            <li>You can always edit product details later from inventory</li>
        </ul>
    </div>
</div>

<script>
// Form validation
document.getElementById('addProductForm').addEventListener('submit', function(e) {
    const productName = document.querySelector('[name="product_name"]').value.trim();
    const unitPrice = parseFloat(document.querySelector('[name="unit_price"]').value);
    const quantity = parseInt(document.querySelector('[name="quantity_in_stock"]').value);
    
    if (!productName) {
        e.preventDefault();
        alert('Please enter a product name.');
        document.querySelector('[name="product_name"]').focus();
        return false;
    }
    
    if (unitPrice <= 0) {
        e.preventDefault();
        alert('Unit price must be greater than 0.');
        document.querySelector('[name="unit_price"]').focus();
        return false;
    }
    
    if (quantity < 0) {
        e.preventDefault();
        alert('Quantity cannot be negative.');
        document.querySelector('[name="quantity_in_stock"]').focus();
        return false;
    }
});

// Auto-capitalize product name
document.querySelector('[name="product_name"]').addEventListener('blur', function() {
    if (this.value) {
        this.value = this.value.replace(/\w\S*/g, function(txt) {
            return txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase();
        });
    }
});
</script>

<style>
.card {
    border: none;
    box-shadow: 0 0 20px rgba(0,0,0,0.08);
}
.card-body {
    padding: 2rem;
}
.form-label {
    font-weight: 500;
}
.input-group-text {
    background-color: #f8f9fa;
}
</style>

<?php include 'footer.php'; ?>