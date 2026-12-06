<?php
// ============================================
// MBWAMBO BOUTIQUE MIS - SINGLE FILE SOLUTION
// ============================================

session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'mbwambo_mis');

function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

// ============================================
// HANDLE LOGIN
// ============================================
if (isset($_POST['login'])) {
    $conn = getConnection();
    $username = $conn->real_escape_string($_POST['username']);
    $password = md5($_POST['password']);
    
    $result = $conn->query("SELECT * FROM users WHERE username = '$username' AND password = '$password'");
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $conn->close();
        redirect('?page=dashboard');
    } else {
        $error = 'Invalid username or password';
    }
    $conn->close();
}

// ============================================
// HANDLE LOGOUT
// ============================================
if (isset($_GET['logout'])) {
    session_destroy();
    redirect('?page=login');
}

// ============================================
// HANDLE ADD PRODUCT
// ============================================
if (isset($_POST['add_product'])) {
    if (!isLoggedIn()) redirect('?page=login');
    $conn = getConnection();
    $conn->query("INSERT INTO products (product_name, description, category, unit_price, quantity_in_stock, reorder_level)
                  VALUES (
                      '{$conn->real_escape_string($_POST['product_name'])}',
                      '{$conn->real_escape_string($_POST['description'])}',
                      '{$conn->real_escape_string($_POST['category'])}',
                      {$_POST['unit_price']},
                      {$_POST['quantity_in_stock']},
                      {$_POST['reorder_level']}
                  )");
    $conn->close();
    $msg = 'Product added successfully!';
    redirect('?page=inventory');
}

// ============================================
// HANDLE DELETE PRODUCT
// ============================================
if (isset($_GET['delete_product'])) {
    if (!isLoggedIn() || $_SESSION['role'] != 'admin') redirect('?page=login');
    $conn = getConnection();
    $conn->query("DELETE FROM products WHERE product_id = {$_GET['delete_product']}");
    $conn->close();
    redirect('?page=inventory');
}

// ============================================
// HANDLE NEW SALE
// ============================================
if (isset($_POST['complete_sale'])) {
    if (!isLoggedIn()) redirect('?page=login');
    
    $conn = getConnection();
    $conn->begin_transaction();
    
    try {
        $customer_id = $_POST['customer_id'] ? intval($_POST['customer_id']) : 'NULL';
        $conn->query("INSERT INTO sales (customer_id, user_id) VALUES ($customer_id, {$_SESSION['user_id']})");
        $sale_id = $conn->insert_id;
        $total = 0;
        
        $product_ids = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        
        for ($i = 0; $i < count($product_ids); $i++) {
            if (empty($product_ids[$i]) || empty($quantities[$i]) || $quantities[$i] <= 0) continue;
            
            $pid = intval($product_ids[$i]);
            $qty = intval($quantities[$i]);
            $product = $conn->query("SELECT * FROM products WHERE product_id = $pid")->fetch_assoc();
            $line_total = $product['unit_price'] * $qty;
            $total += $line_total;
            
            $conn->query("INSERT INTO sales_details (sale_id, product_id, quantity_sold, unit_price, line_total)
                          VALUES ($sale_id, $pid, $qty, {$product['unit_price']}, $line_total)");
            $conn->query("UPDATE products SET quantity_in_stock = quantity_in_stock - $qty WHERE product_id = $pid");
        }
        
        $conn->query("UPDATE sales SET total_amount = $total WHERE sale_id = $sale_id");
        $conn->commit();
        $conn->close();
        $msg = "Sale #$sale_id completed! Total: " . formatCurrency($total);
        redirect('?page=sales');
    } catch (Exception $e) {
        $conn->rollback();
        $conn->close();
        $error = 'Error: ' . $e->getMessage();
    }
}

// ============================================
// HANDLE ADD CUSTOMER
// ============================================
if (isset($_POST['add_customer'])) {
    if (!isLoggedIn()) redirect('?page=login');
    $conn = getConnection();
    $conn->query("INSERT INTO customers (first_name, last_name, phone, email, address)
                  VALUES (
                      '{$conn->real_escape_string($_POST['first_name'])}',
                      '{$conn->real_escape_string($_POST['last_name'])}',
                      '{$conn->real_escape_string($_POST['phone'])}',
                      '{$conn->real_escape_string($_POST['email'])}',
                      '{$conn->real_escape_string($_POST['address'])}'
                  )");
    $conn->close();
    redirect('?page=customers');
}

// ============================================
// GET CURRENT PAGE
// ============================================
$page = $_GET['page'] ?? (isLoggedIn() ? 'dashboard' : 'login');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mbwambo Boutique MIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; }
        .sidebar { min-height: 100vh; background: #2c3e50; position: fixed; top: 0; left: 0; width: 250px; padding: 20px; }
        .sidebar .nav-link { color: #ecf0f1; padding: 10px 15px; border-radius: 5px; margin-bottom: 2px; }
        .sidebar .nav-link:hover { background: #34495e; }
        .sidebar .nav-link.active { background: #1abc9c; color: white; }
        .content { margin-left: 250px; padding: 20px; }
        .stats-card { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .stats-card .number { font-size: 2rem; font-weight: bold; color: #2c3e50; }
        .stats-card .label { color: #7f8c8d; }
        .low-stock { background-color: #f8d7da !important; }
        .login-container { max-width: 400px; margin: 100px auto; padding: 30px; background: white; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
        @media (max-width: 768px) { .sidebar { width: 100%; position: relative; min-height: auto; } .content { margin-left: 0; } }
    </style>
</head>
<body>

<?php if (isLoggedIn()): ?>
<!-- SIDEBAR -->
<div class="sidebar">
    <h4 class="text-white text-center mb-4"><i class="fas fa-store"></i><br>Mbwambo Boutique</h4>
    <hr class="bg-light">
    <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link <?php echo $page == 'dashboard' ? 'active' : ''; ?>" href="?page=dashboard"><i class="fas fa-home"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $page == 'inventory' ? 'active' : ''; ?>" href="?page=inventory"><i class="fas fa-box"></i> Inventory</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $page == 'sales' ? 'active' : ''; ?>" href="?page=sales"><i class="fas fa-shopping-cart"></i> Sales</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $page == 'customers' ? 'active' : ''; ?>" href="?page=customers"><i class="fas fa-users"></i> Customers</a></li>
        <li class="nav-item"><a class="nav-link <?php echo $page == 'reports' ? 'active' : ''; ?>" href="?page=reports"><i class="fas fa-chart-bar"></i> Reports</a></li>
        <li class="nav-item mt-3"><hr class="bg-light"><a class="nav-link text-danger" href="?logout=1"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
    <div class="text-white small mt-5 text-center">Logged in as: <strong><?php echo $_SESSION['full_name']; ?></strong></div>
</div>

<div class="content">
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: LOGIN -->
<!-- ============================================ -->
<?php if ($page == 'login'): ?>
<div class="container">
    <div class="login-container">
        <h3 class="text-center"><i class="fas fa-store"></i> Mbwambo Boutique</h3>
        <h5 class="text-center text-muted">Management Information System</h5>
        <hr>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
            <button type="submit" name="login" class="btn btn-primary w-100"><i class="fas fa-sign-in-alt"></i> Login</button>
        </form>
        <div class="text-center mt-3"><small class="text-muted">Default: admin / admin123</small></div>
    </div>
</div>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: DASHBOARD -->
<!-- ============================================ -->
<?php if ($page == 'dashboard' && isLoggedIn()): 
    $conn = getConnection();
    $low_stock = $conn->query("SELECT * FROM products WHERE quantity_in_stock <= reorder_level ORDER BY quantity_in_stock ASC");
    $today_sales = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc();
    $top_products = $conn->query("SELECT p.product_name, SUM(sd.quantity_sold) as total_sold FROM sales_details sd JOIN products p ON sd.product_id = p.product_id GROUP BY p.product_id ORDER BY total_sold DESC LIMIT 5");
    $recent_sales = $conn->query("SELECT s.*, CONCAT(c.first_name, ' ', c.last_name) as customer_name FROM sales s LEFT JOIN customers c ON s.customer_id = c.customer_id ORDER BY s.sale_date DESC LIMIT 10");
    $total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
    $conn->close();
?>
    <h2>Dashboard</h2>
    <p class="text-muted">Welcome back, <?php echo $_SESSION['full_name']; ?>!</p>
    
    <?php if (isset($msg)): ?>
        <div class="alert alert-success alert-dismissible fade show"><?php echo $msg; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-3"><div class="stats-card"><div class="number"><?php echo $total_products; ?></div><div class="label">Total Products</div></div></div>
        <div class="col-md-3"><div class="stats-card"><div class="number"><?php echo $today_sales['count']; ?></div><div class="label">Today's Sales</div></div></div>
        <div class="col-md-3"><div class="stats-card"><div class="number"><?php echo formatCurrency($today_sales['total']); ?></div><div class="label">Today's Revenue</div></div></div>
        <div class="col-md-3"><div class="stats-card"><div class="number text-danger"><?php echo $low_stock->num_rows; ?></div><div class="label">Low Stock Items</div></div></div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card"><div class="card-header bg-danger text-white"><i class="fas fa-exclamation-circle"></i> Low Stock Alert</div>
                <div class="card-body">
                    <?php if ($low_stock->num_rows > 0): ?>
                        <ul class="list-group"><?php while ($item = $low_stock->fetch_assoc()): ?><li class="list-group-item d-flex justify-content-between"><?php echo $item['product_name']; ?><span class="badge bg-danger"><?php echo $item['quantity_in_stock']; ?> left</span></li><?php endwhile; ?></ul>
                    <?php else: ?>
                        <p class="text-success"><i class="fas fa-check-circle"></i> All items are well stocked!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card"><div class="card-header bg-success text-white"><i class="fas fa-trophy"></i> Top Selling Products</div>
                <div class="card-body">
                    <?php if ($top_products->num_rows > 0): ?>
                        <ul class="list-group"><?php while ($item = $top_products->fetch_assoc()): ?><li class="list-group-item d-flex justify-content-between"><?php echo $item['product_name']; ?><span class="badge bg-success"><?php echo $item['total_sold']; ?> sold</span></li><?php endwhile; ?></ul>
                    <?php else: ?>
                        <p class="text-muted">No sales data yet</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mt-3"><div class="card-header bg-primary text-white"><i class="fas fa-clock"></i> Recent Sales</div>
        <div class="card-body">
            <?php if ($recent_sales->num_rows > 0): ?>
                <table class="table table-striped"><thead><tr><th>#</th><th>Date</th><th>Customer</th><th>Total</th></tr></thead>
                <tbody><?php while ($s = $recent_sales->fetch_assoc()): ?><tr><td>#<?php echo $s['sale_id']; ?></td><td><?php echo date('d M Y H:i', strtotime($s['sale_date'])); ?></td><td><?php echo $s['customer_name'] ?? 'Walk-in'; ?></td><td><?php echo formatCurrency($s['total_amount']); ?></td></tr><?php endwhile; ?></tbody></table>
            <?php else: ?>
                <p class="text-muted">No sales recorded yet</p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: INVENTORY -->
<!-- ============================================ -->
<?php if ($page == 'inventory' && isLoggedIn()): 
    $conn = getConnection();
    $products = $conn->query("SELECT * FROM products ORDER BY product_name");
    $conn->close();
?>
    <h2>Inventory Management</h2>
    <div class="mb-3"><a href="?page=add_product" class="btn btn-primary"><i class="fas fa-plus"></i> Add Product</a></div>
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead><tr><th>ID</th><th>Product</th><th>Category</th><th>Price</th><th>In Stock</th><th>Reorder</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php while ($row = $products->fetch_assoc()): 
                    $isLow = $row['quantity_in_stock'] <= $row['reorder_level'];
                ?>
                <tr class="<?php echo $isLow ? 'low-stock' : ''; ?>">
                    <td><?php echo $row['product_id']; ?></td>
                    <td><?php echo $row['product_name']; ?></td>
                    <td><?php echo $row['category'] ?? '-'; ?></td>
                    <td><?php echo formatCurrency($row['unit_price']); ?></td>
                    <td><?php echo $row['quantity_in_stock']; ?></td>
                    <td><?php echo $row['reorder_level']; ?></td>
                    <td><span class="badge <?php echo $isLow ? 'bg-danger' : 'bg-success'; ?>"><?php echo $isLow ? 'Low Stock' : 'In Stock'; ?></span></td>
                    <td>
                        <a href="?page=edit_product&id=<?php echo $row['product_id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                        <a href="?delete_product=<?php echo $row['product_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')"><i class="fas fa-trash"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: ADD PRODUCT -->
<!-- ============================================ -->
<?php if ($page == 'add_product' && isLoggedIn()): ?>
    <h2>Add New Product</h2>
    <form method="POST" class="row g-3">
        <div class="col-md-6"><label class="form-label">Product Name *</label><input type="text" name="product_name" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Category</label><input type="text" name="category" class="form-control"></div>
        <div class="col-md-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
        <div class="col-md-4"><label class="form-label">Unit Price *</label><input type="number" step="0.01" name="unit_price" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Quantity *</label><input type="number" name="quantity_in_stock" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Reorder Level *</label><input type="number" name="reorder_level" class="form-control" value="5" required></div>
        <div class="col-12"><button type="submit" name="add_product" class="btn btn-primary"><i class="fas fa-save"></i> Save</button> <a href="?page=inventory" class="btn btn-secondary">Cancel</a></div>
    </form>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: EDIT PRODUCT -->
<!-- ============================================ -->
<?php if ($page == 'edit_product' && isLoggedIn()): 
    $conn = getConnection();
    $product = $conn->query("SELECT * FROM products WHERE product_id = {$_GET['id']}")->fetch_assoc();
    $conn->close();
    if (!$product) redirect('?page=inventory');
?>
    <h2>Edit Product</h2>
    <form method="POST" class="row g-3">
        <div class="col-md-6"><label class="form-label">Product Name *</label><input type="text" name="product_name" class="form-control" value="<?php echo $product['product_name']; ?>" required></div>
        <div class="col-md-6"><label class="form-label">Category</label><input type="text" name="category" class="form-control" value="<?php echo $product['category']; ?>"></div>
        <div class="col-md-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"><?php echo $product['description']; ?></textarea></div>
        <div class="col-md-4"><label class="form-label">Unit Price *</label><input type="number" step="0.01" name="unit_price" class="form-control" value="<?php echo $product['unit_price']; ?>" required></div>
        <div class="col-md-4"><label class="form-label">Quantity *</label><input type="number" name="quantity_in_stock" class="form-control" value="<?php echo $product['quantity_in_stock']; ?>" required></div>
        <div class="col-md-4"><label class="form-label">Reorder Level *</label><input type="number" name="reorder_level" class="form-control" value="<?php echo $product['reorder_level']; ?>" required></div>
        <div class="col-12">
            <button type="submit" name="add_product" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
            <a href="?page=inventory" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: SALES -->
<!-- ============================================ -->
<?php if ($page == 'sales' && isLoggedIn()): 
    $conn = getConnection();
    $sales = $conn->query("SELECT s.*, CONCAT(c.first_name, ' ', c.last_name) as customer_name, u.username as cashier FROM sales s LEFT JOIN customers c ON s.customer_id = c.customer_id LEFT JOIN users u ON s.user_id = u.user_id ORDER BY s.sale_date DESC LIMIT 50");
    $conn->close();
?>
    <h2>Sales Transactions</h2>
    <div class="mb-3"><a href="?page=new_sale" class="btn btn-success"><i class="fas fa-plus"></i> New Sale</a></div>
    <table class="table table-striped">
        <thead><tr><th>#</th><th>Date</th><th>Customer</th><th>Total</th><th>Cashier</th></tr></thead>
        <tbody>
            <?php while ($row = $sales->fetch_assoc()): ?>
            <tr><td>#<?php echo $row['sale_id']; ?></td><td><?php echo date('d M Y H:i', strtotime($row['sale_date'])); ?></td><td><?php echo $row['customer_name'] ?? 'Walk-in'; ?></td><td><strong><?php echo formatCurrency($row['total_amount']); ?></strong></td><td><?php echo $row['cashier']; ?></td></tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: NEW SALE -->
<!-- ============================================ -->
<?php if ($page == 'new_sale' && isLoggedIn()): 
    $conn = getConnection();
    $customers = $conn->query("SELECT * FROM customers ORDER BY first_name");
    $products = $conn->query("SELECT * FROM products WHERE quantity_in_stock > 0 ORDER BY product_name");
    $conn->close();
?>
    <h2>New Sale</h2>
    <?php if (isset($error)): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
    <form method="POST" id="saleForm">
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-3"><div class="card-header">Customer</div>
                    <div class="card-body"><select name="customer_id" class="form-select"><option value="">Walk-in Customer</option><?php while ($c = $customers->fetch_assoc()): ?><option value="<?php echo $c['customer_id']; ?>"><?php echo $c['first_name'] . ' ' . $c['last_name']; ?></option><?php endwhile; ?></select></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-3"><div class="card-header">Total</div>
                    <div class="card-body text-center"><h2 id="saleTotal">$0.00</h2></div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><i class="fas fa-cart-plus"></i> Items <button type="button" class="btn btn-sm btn-primary float-end" onclick="addRow()"><i class="fas fa-plus"></i> Add Item</button></div>
            <div class="card-body">
                <table class="table" id="itemsTable">
                    <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Line Total</th><th></th></tr></thead>
                    <tbody>
                        <tr>
                            <td><select name="product_id[]" class="form-select product-select" onchange="updateProduct(this)"><option value="">Select</option><?php $products->data_seek(0); while ($p = $products->fetch_assoc()): ?><option value="<?php echo $p['product_id']; ?>" data-price="<?php echo $p['unit_price']; ?>"><?php echo $p['product_name']; ?> (<?php echo $p['quantity_in_stock']; ?> left)</option><?php endwhile; ?></select></td>
                            <td><input type="text" class="form-control price-display" readonly value="$0.00"></td>
                            <td><input type="number" name="quantity[]" class="form-control qty-input" min="1" value="1" onchange="updateTotal()"></td>
                            <td><input type="text" class="form-control line-total" readonly value="$0.00"></td>
                            <td><button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)"><i class="fas fa-times"></i></button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3"><button type="submit" name="complete_sale" class="btn btn-success btn-lg"><i class="fas fa-check-circle"></i> Complete Sale</button> <a href="?page=sales" class="btn btn-secondary">Cancel</a></div>
    </form>
    <script>
        function updateProduct(select) { const row = select.closest('tr'); const price = select.options[select.selectedIndex]?.dataset?.price || 0; row.querySelector('.price-display').value = '$' + parseFloat(price).toFixed(2); updateTotal(); }
        function updateTotal() { const rows = document.querySelectorAll('#itemsTable tbody tr'); let grandTotal = 0; rows.forEach(row => { const price = parseFloat(row.querySelector('.product-select')?.options[row.querySelector('.product-select')?.selectedIndex]?.dataset?.price || 0); const qty = parseInt(row.querySelector('.qty-input')?.value || 0); const lineTotal = price * qty; row.querySelector('.line-total').value = '$' + lineTotal.toFixed(2); grandTotal += lineTotal; }); document.getElementById('saleTotal').textContent = '$' + grandTotal.toFixed(2); }
        function addRow() { const tbody = document.querySelector('#itemsTable tbody'); const newRow = tbody.rows[0].cloneNode(true); newRow.querySelector('.product-select').value = ''; newRow.querySelector('.price-display').value = '$0.00'; newRow.querySelector('.qty-input').value = 1; newRow.querySelector('.line-total').value = '$0.00'; tbody.appendChild(newRow); }
        function removeRow(btn) { const tbody = document.querySelector('#itemsTable tbody'); if (tbody.rows.length > 1) { btn.closest('tr').remove(); updateTotal(); } else { alert('Need at least one item.'); } }
        document.addEventListener('change', function(e) { if (e.target.classList.contains('qty-input')) updateTotal(); });
    </script>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: CUSTOMERS -->
<!-- ============================================ -->
<?php if ($page == 'customers' && isLoggedIn()): 
    $conn = getConnection();
    $customers = $conn->query("SELECT * FROM customers ORDER BY first_name");
    $conn->close();
?>
    <h2>Customer Database</h2>
    <div class="mb-3"><a href="?page=add_customer" class="btn btn-primary"><i class="fas fa-user-plus"></i> Add Customer</a></div>
    <table class="table table-striped">
        <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Email</th><th>Join Date</th></tr></thead>
        <tbody>
            <?php while ($row = $customers->fetch_assoc()): ?>
            <tr><td><?php echo $row['customer_id']; ?></td><td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td><td><?php echo $row['phone'] ?? '-'; ?></td><td><?php echo $row['email'] ?? '-'; ?></td><td><?php echo date('d M Y', strtotime($row['join_date'])); ?></td></tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: ADD CUSTOMER -->
<!-- ============================================ -->
<?php if ($page == 'add_customer' && isLoggedIn()): ?>
    <h2>Add Customer</h2>
    <form method="POST" class="row g-3">
        <div class="col-md-6"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Last Name *</label><input type="text" name="last_name" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
        <div class="col-md-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
        <div class="col-12"><button type="submit" name="add_customer" class="btn btn-primary"><i class="fas fa-save"></i> Save</button> <a href="?page=customers" class="btn btn-secondary">Cancel</a></div>
    </form>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: REPORTS -->
<!-- ============================================ -->
<?php if ($page == 'reports' && isLoggedIn()): 
    $conn = getConnection();
    $stats = $conn->query("SELECT COUNT(*) as total_products, COALESCE(SUM(quantity_in_stock), 0) as total_units, COUNT(CASE WHEN quantity_in_stock <= reorder_level THEN 1 END) as low_stock_items FROM products")->fetch_assoc();
    $sales_stats = $conn->query("SELECT COUNT(*) as total_sales, COALESCE(SUM(total_amount), 0) as total_revenue FROM sales WHERE DATE(sale_date) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetch_assoc();
    $conn->close();
?>
    <h2>Reports</h2>
    <div class="row">
        <div class="col-md-6">
            <div class="card"><div class="card-header bg-primary text-white"><i class="fas fa-boxes"></i> Inventory Summary</div>
                <div class="card-body">
                    <ul class="list-group">
                        <li class="list-group-item d-flex justify-content-between">Total Products <span class="badge bg-primary"><?php echo $stats['total_products']; ?></span></li>
                        <li class="list-group-item d-flex justify-content-between">Total Units in Stock <span class="badge bg-success"><?php echo $stats['total_units']; ?></span></li>
                        <li class="list-group-item d-flex justify-content-between">Low Stock Items <span class="badge bg-danger"><?php echo $stats['low_stock_items']; ?></span></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card"><div class="card-header bg-success text-white"><i class="fas fa-chart-line"></i> Sales Summary (30 days)</div>
                <div class="card-body">
                    <ul class="list-group">
                        <li class="list-group-item d-flex justify-content-between">Total Sales <span class="badge bg-success"><?php echo $sales_stats['total_sales']; ?></span></li>
                        <li class="list-group-item d-flex justify-content-between">Total Revenue <span class="badge bg-primary"><?php echo formatCurrency($sales_stats['total_revenue']); ?></span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div class="mt-3">
        <a href="?page=inventory_report" class="btn btn-info"><i class="fas fa-file-alt"></i> Full Inventory Report</a>
        <a href="?page=sales_report" class="btn btn-info"><i class="fas fa-file-alt"></i> Full Sales Report</a>
    </div>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: INVENTORY REPORT -->
<!-- ============================================ -->
<?php if ($page == 'inventory_report' && isLoggedIn()): 
    $conn = getConnection();
    $products = $conn->query("SELECT * FROM products ORDER BY quantity_in_stock ASC");
    $conn->close();
?>
    <h2>Inventory Report</h2>
    <table class="table table-striped">
        <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>In Stock</th><th>Reorder</th><th>Status</th><th>Value</th></tr></thead>
        <tbody>
            <?php while ($row = $products->fetch_assoc()): 
                $isLow = $row['quantity_in_stock'] <= $row['reorder_level'];
            ?>
            <tr class="<?php echo $isLow ? 'low-stock' : ''; ?>">
                <td><?php echo $row['product_name']; ?></td>
                <td><?php echo $row['category'] ?? '-'; ?></td>
                <td><?php echo formatCurrency($row['unit_price']); ?></td>
                <td><?php echo $row['quantity_in_stock']; ?></td>
                <td><?php echo $row['reorder_level']; ?></td>
                <td><span class="badge <?php echo $isLow ? 'bg-danger' : 'bg-success'; ?>"><?php echo $isLow ? 'Low' : 'OK'; ?></span></td>
                <td><?php echo formatCurrency($row['quantity_in_stock'] * $row['unit_price']); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php endif; ?>

<!-- ============================================ -->
<!-- PAGE: SALES REPORT -->
<!-- ============================================ -->
<?php if ($page == 'sales_report' && isLoggedIn()): 
    $conn = getConnection();
    $start = $_GET['start'] ?? date('Y-m-01');
    $end = $_GET['end'] ?? date('Y-m-d');
    $daily = $conn->query("SELECT DATE(sale_date) as date, COUNT(*) as num, COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(sale_date) BETWEEN '$start' AND '$end' GROUP BY DATE(sale_date) ORDER BY date DESC");
    $summary = $conn->query("SELECT COUNT(*) as total_sales, COALESCE(SUM(total_amount), 0) as total_revenue, COALESCE(AVG(total_amount), 0) as avg FROM sales WHERE DATE(sale_date) BETWEEN '$start' AND '$end'")->fetch_assoc();
    $conn->close();
?>
    <h2>Sales Report</h2>
    <form method="GET" class="row g-3 mb-3">
        <input type="hidden" name="page" value="sales_report">
        <div class="col-md-4"><label>Start</label><input type="date" name="start" class="form-control" value="<?php echo $start; ?>"></div>
        <div class="col-md-4"><label>End</label><input type="date" name="end" class="form-control" value="<?php echo $end; ?>"></div>
        <div class="col-md-4 d-flex align-items-end"><button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Generate</button></div>
    </form>
    <div class="row mb-3">
        <div class="col-md-4"><div class="stats-card"><div class="number"><?php echo $summary['total_sales']; ?></div><div class="label">Total Sales</div></div></div>
        <div class="col-md-4"><div class="stats-card"><div class="number"><?php echo formatCurrency($summary['total_revenue']); ?></div><div class="label">Total Revenue</div></div></div>
        <div class="col-md-4"><div class="stats-card"><div class="number"><?php echo formatCurrency($summary['avg']); ?></div><div class="label">Average Transaction</div></div></div>
    </div>
    <table class="table table-striped">
        <thead><tr><th>Date</th><th>Transactions</th><th>Revenue</th></tr></thead>
        <tbody>
            <?php while ($row = $daily->fetch_assoc()): ?>
            <tr><td><?php echo date('d M Y', strtotime($row['date'])); ?></td><td><?php echo $row['num']; ?></td><td><?php echo formatCurrency($row['total']); ?></td></tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if (isLoggedIn()): ?>
</div> <!-- End content -->
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>