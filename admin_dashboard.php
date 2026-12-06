<?php
require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');

$conn = getConnection();

if (isAdmin()) {
    // Manager - Full access to everything
    $low_stock = $conn->query("SELECT * FROM products WHERE quantity_in_stock <= reorder_level ORDER BY quantity_in_stock ASC");
    $today_sales = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc();
    $top_products = $conn->query("SELECT p.product_name, SUM(sd.quantity_sold) as total_sold, SUM(sd.line_total) as total_revenue FROM sales_details sd JOIN products p ON sd.product_id = p.product_id GROUP BY p.product_id ORDER BY total_sold DESC LIMIT 5");
    $total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
    $total_customers = $conn->query("SELECT COUNT(*) as count FROM customers")->fetch_assoc()['count'];
    $total_sales_all = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales")->fetch_assoc();
    
    // Staff performance (was Cashier performance)
    $staff_performance = $conn->query("
        SELECT 
            u.user_id,
            u.full_name,
            u.username,
            COUNT(s.sale_id) as total_sales,
            COALESCE(SUM(s.total_amount), 0) as total_revenue,
            COALESCE(AVG(s.total_amount), 0) as avg_sale,
            COUNT(DISTINCT DATE(s.sale_date)) as active_days,
            COUNT(DISTINCT s.customer_id) as unique_customers
        FROM users u
        LEFT JOIN sales s ON u.user_id = s.user_id
        WHERE u.role = 'cashier'
        GROUP BY u.user_id
        ORDER BY total_revenue DESC
    ");
    
    // Today's sales per staff (was cashier)
    $today_staff_sales = $conn->query("
        SELECT 
            u.full_name,
            COUNT(s.sale_id) as sales_count,
            COALESCE(SUM(s.total_amount), 0) as total_revenue
        FROM users u
        LEFT JOIN sales s ON u.user_id = s.user_id AND DATE(s.sale_date) = CURDATE()
        WHERE u.role = 'cashier'
        GROUP BY u.user_id
        ORDER BY total_revenue DESC
    ");
    
} else {
    // Cashier - Limited access
    $user_id = $_SESSION['user_id'];
    $today_sales = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(sale_date) = CURDATE() AND user_id = $user_id")->fetch_assoc();
    $low_stock = $conn->query("SELECT * FROM products WHERE quantity_in_stock <= reorder_level ORDER BY quantity_in_stock ASC LIMIT 5");
    $total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
    $top_products = null;
    $total_customers = null;
    $total_sales_all = null;
    $staff_performance = null;
    $today_staff_sales = null;
}

$recent_sales = $conn->query("
    SELECT s.*, 
           CONCAT(c.first_name, ' ', c.last_name) as customer_name,
           u.full_name as cashier_name
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.customer_id
    LEFT JOIN users u ON s.user_id = u.user_id
    " . (isCashier() ? "WHERE s.user_id = {$_SESSION['user_id']}" : "") . "
    ORDER BY s.sale_date DESC
    LIMIT 10
");

$conn->close();
include 'header.php';
include 'sidebar.php';
?>

<h2>Dashboard</h2>
<p class="text-muted">Welcome back, <?php echo $_SESSION['full_name']; ?>!</p>

<?php $flash = getFlash(); if ($flash): ?>
    <div id="flash-message" class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
        <?php echo $flash['message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="row">
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number"><?php echo $total_products; ?></div>
            <div class="label">Total Products</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number"><?php echo $today_sales['count']; ?></div>
            <div class="label">Today's Sales</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number"><?php echo formatCurrency($today_sales['total']); ?></div>
            <div class="label">Today's Revenue</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number <?php echo $low_stock->num_rows > 0 ? 'text-danger' : ''; ?>">
                <?php echo $low_stock->num_rows; ?>
            </div>
            <div class="label">Low Stock Items</div>
        </div>
    </div>
</div>

<!-- ============================================ -->
<!-- MANAGER: Full Reports Section (was ADMIN) -->
<!-- ============================================ -->
<?php if (isAdmin()): ?>

<!-- Manager Stats Row -->
<div class="row mt-3">
    <div class="col-md-4">
        <div class="stats-card" style="background: #e8f4fd;">
            <div class="number"><?php echo $total_customers; ?></div>
            <div class="label">Total Customers</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stats-card" style="background: #e8f4fd;">
            <div class="number"><?php echo $total_sales_all['count']; ?></div>
            <div class="label">Total Sales (All Time)</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stats-card" style="background: #e8f4fd;">
            <div class="number"><?php echo formatCurrency($total_sales_all['total']); ?></div>
            <div class="label">Total Revenue (All Time)</div>
        </div>
    </div>
</div>

<!-- Staff Performance Section (was Cashier Performance) -->
<div class="card mt-3">
    <div class="card-header bg-info text-white">
        <i class="fas fa-users"></i> Staff Performance Report
        <a href="reports_cashiers.php" class="btn btn-sm btn-light float-end">
            <i class="fas fa-arrow-right"></i> Full Report
        </a>
    </div>
    <div class="card-body">
        <?php if ($staff_performance && $staff_performance->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Staff</th>
                            <th>Sales</th>
                            <th>Revenue</th>
                            <th>Avg Sale</th>
                            <th>Active Days</th>
                            <th>Customers</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $rank = 1;
                        while ($row = $staff_performance->fetch_assoc()): 
                            // Performance rating
                            if ($row['total_revenue'] > 500000) $rating = '⭐⭐⭐';
                            elseif ($row['total_revenue'] > 200000) $rating = '⭐⭐';
                            elseif ($row['total_revenue'] > 0) $rating = '⭐';
                            else $rating = '❌';
                            
                            // Medal for top performers
                            $medal = '';
                            if ($rank == 1 && $row['total_revenue'] > 0) $medal = '🥇';
                            elseif ($rank == 2 && $row['total_revenue'] > 0) $medal = '🥈';
                            elseif ($rank == 3 && $row['total_revenue'] > 0) $medal = '🥉';
                        ?>
                            <tr>
                                <td>
                                    <strong><?php echo $row['full_name']; ?></strong>
                                    <br><small class="text-muted"><?php echo $row['username']; ?></small>
                                    <?php echo $medal; ?>
                                </td>
                                <td><?php echo $row['total_sales']; ?></td>
                                <td><strong><?php echo formatCurrency($row['total_revenue']); ?></strong></td>
                                <td><?php echo formatCurrency($row['avg_sale']); ?></td>
                                <td><?php echo $row['active_days']; ?></td>
                                <td><?php echo $row['unique_customers']; ?></td>
                                <td>
                                    <span class="badge <?php echo $row['total_revenue'] > 0 ? 'bg-success' : 'bg-secondary'; ?>" style="font-size: 1rem;">
                                        <?php echo $rating; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php 
                            $rank++;
                        endwhile; 
                        ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-muted">No staff data available yet.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Today's Staff Performance (was Cashier Performance) -->
<div class="card mt-3">
    <div class="card-header bg-success text-white">
        <i class="fas fa-chart-line"></i> Today's Staff Performance
    </div>
    <div class="card-body">
        <?php if ($today_staff_sales && $today_staff_sales->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Staff</th>
                            <th>Today's Sales</th>
                            <th>Today's Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $today_staff_sales->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['full_name']; ?></td>
                                <td><?php echo $row['sales_count']; ?></td>
                                <td><?php echo formatCurrency($row['total_revenue']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-muted">No sales today.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Top Products -->
<div class="row mt-3">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <i class="fas fa-trophy"></i> Top Selling Products
            </div>
            <div class="card-body">
                <?php if ($top_products && $top_products->num_rows > 0): ?>
                    <ul class="list-group">
                        <?php while ($item = $top_products->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo $item['product_name']; ?>
                                <span class="badge bg-success rounded-pill">
                                    <?php echo $item['total_sold']; ?> sold
                                    <br><small><?php echo formatCurrency($item['total_revenue']); ?></small>
                                </span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted">No sales data yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <i class="fas fa-exclamation-circle"></i> Low Stock Alert
            </div>
            <div class="card-body">
                <?php if ($low_stock->num_rows > 0): ?>
                    <ul class="list-group">
                        <?php while ($item = $low_stock->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo $item['product_name']; ?>
                                <span class="badge bg-danger rounded-pill">
                                    <?php echo $item['quantity_in_stock']; ?> left
                                    <br><small>Reorder at <?php echo $item['reorder_level']; ?></small>
                                </span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-success"><i class="fas fa-check-circle"></i> All items are well stocked!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ============================================ -->
<?php else: ?>
<!-- CASHIER: View Inventory Section -->
<div class="row mt-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-info text-white">
                <i class="fas fa-box"></i> Inventory Status
                <a href="inventory.php" class="btn btn-sm btn-light float-end">
                    <i class="fas fa-arrow-right"></i> View All Inventory
                </a>
            </div>
            <div class="card-body">
                <?php
                $conn2 = getConnection();
                $cashier_low_stock = $conn2->query("SELECT * FROM products WHERE quantity_in_stock <= reorder_level ORDER BY quantity_in_stock ASC LIMIT 10");
                $conn2->close();
                ?>
                <?php if ($cashier_low_stock->num_rows > 0): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> 
                        <strong>Low Stock Alert:</strong> The following items need reordering:
                    </div>
                    <ul class="list-group">
                        <?php while ($item = $cashier_low_stock->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo $item['product_name']; ?>
                                <span class="badge bg-danger rounded-pill">
                                    <?php echo $item['quantity_in_stock']; ?> left (Min: <?php echo $item['reorder_level']; ?>)
                                </span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-success"><i class="fas fa-check-circle"></i> All items are well stocked!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- CASHIER: My Sales Summary -->
<div class="card mt-3">
    <div class="card-header bg-warning text-dark">
        <i class="fas fa-user-chart"></i> My Sales Summary
        <a href="sales.php" class="btn btn-sm btn-dark float-end">
            <i class="fas fa-arrow-right"></i> View All My Sales
        </a>
    </div>
    <div class="card-body">
        <?php
        $user_id = $_SESSION['user_id'];
        $conn3 = getConnection();
        
        $my_stats = $conn3->query("
            SELECT 
                COUNT(*) as total_sales,
                COALESCE(SUM(total_amount), 0) as total_revenue,
                COALESCE(AVG(total_amount), 0) as avg_sale,
                COUNT(DISTINCT DATE(sale_date)) as active_days,
                COUNT(DISTINCT customer_id) as unique_customers
            FROM sales 
            WHERE user_id = $user_id
        ")->fetch_assoc();
        
        $my_products = $conn3->query("
            SELECT p.product_name, SUM(sd.quantity_sold) as qty_sold
            FROM sales_details sd
            JOIN products p ON sd.product_id = p.product_id
            JOIN sales s ON sd.sale_id = s.sale_id
            WHERE s.user_id = $user_id
            GROUP BY p.product_id
            ORDER BY qty_sold DESC
            LIMIT 5
        ");
        $conn3->close();
        ?>
        
        <div class="row">
            <div class="col-md-3">
                <div class="stats-card" style="background: #f8f9fa;">
                    <div class="number" style="font-size: 1.5rem;"><?php echo $my_stats['total_sales']; ?></div>
                    <div class="label">Total Sales</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: #f8f9fa;">
                    <div class="number" style="font-size: 1.5rem;"><?php echo formatCurrency($my_stats['total_revenue']); ?></div>
                    <div class="label">Total Revenue</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: #f8f9fa;">
                    <div class="number" style="font-size: 1.5rem;"><?php echo formatCurrency($my_stats['avg_sale']); ?></div>
                    <div class="label">Average Sale</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" style="background: #f8f9fa;">
                    <div class="number" style="font-size: 1.5rem;"><?php echo $my_stats['active_days']; ?></div>
                    <div class="label">Active Days</div>
                </div>
            </div>
        </div>
        
        <?php if ($my_products->num_rows > 0): ?>
        <div class="mt-3">
            <strong>My Top Selling Products:</strong>
            <ul class="list-group mt-2">
                <?php while ($item = $my_products->fetch_assoc()): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?php echo $item['product_name']; ?>
                        <span class="badge bg-primary rounded-pill">
                            <?php echo $item['qty_sold']; ?> sold
                        </span>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Recent Sales -->
<div class="card mt-3">
    <div class="card-header bg-primary text-white">
        <i class="fas fa-clock"></i> Recent Sales
        <?php if (isCashier()): ?>
            <span class="badge bg-light text-dark float-end">Your sales only</span>
        <?php else: ?>
            <span class="badge bg-light text-dark float-end">All sales</span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if ($recent_sales->num_rows > 0): ?>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <?php if (isAdmin()): ?>
                        <th>Staff</th>
                        <?php endif; ?>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($sale = $recent_sales->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $sale['sale_id']; ?></td>
                            <td><?php echo date('d M Y H:i', strtotime($sale['sale_date'])); ?></td>
                            <td><?php echo $sale['customer_name'] ?? 'Walk-in'; ?></td>
                            <?php if (isAdmin()): ?>
                            <td><?php echo $sale['cashier_name'] ?? 'Unknown'; ?></td>
                            <?php endif; ?>
                            <td><strong><?php echo formatCurrency($sale['total_amount']); ?></strong></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-muted">No sales recorded yet</p>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>