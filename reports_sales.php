<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// ============================================
// CHECK IF DOWNLOAD IS REQUESTED
// ============================================
if (isset($_GET['download']) && $_GET['download'] == 'csv') {
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV Header
    fputcsv($output, ['Date', 'Number of Sales', 'Total Revenue (TSh)']);
    
    // Get data
    $conn = getConnection();
    $data = $conn->query("
        SELECT DATE(sale_date) as date, 
               COUNT(*) as num_sales,
               COALESCE(SUM(total_amount), 0) as total
        FROM sales 
        WHERE DATE(sale_date) BETWEEN '$start_date' AND '$end_date'
        GROUP BY DATE(sale_date)
        ORDER BY date DESC
    ");
    
    while ($row = $data->fetch_assoc()) {
        fputcsv($output, [
            date('d M Y', strtotime($row['date'])),
            $row['num_sales'],
            number_format($row['total'], 0)
        ]);
    }
    
    $conn->close();
    fclose($output);
    exit();
}

$conn = getConnection();

$daily_sales = $conn->query("
    SELECT DATE(sale_date) as date, 
           COUNT(*) as num_sales,
           COALESCE(SUM(total_amount), 0) as total
    FROM sales 
    WHERE DATE(sale_date) BETWEEN '$start_date' AND '$end_date'
    GROUP BY DATE(sale_date)
    ORDER BY date DESC
");

$summary = $conn->query("
    SELECT 
        COUNT(*) as total_transactions,
        COALESCE(SUM(total_amount), 0) as total_revenue,
        COALESCE(AVG(total_amount), 0) as avg_transaction,
        COUNT(DISTINCT customer_id) as unique_customers
    FROM sales 
    WHERE DATE(sale_date) BETWEEN '$start_date' AND '$end_date'
")->fetch_assoc();

$top_products = $conn->query("
    SELECT p.product_name, SUM(sd.quantity_sold) as qty_sold, SUM(sd.line_total) as revenue
    FROM sales_details sd
    JOIN products p ON sd.product_id = p.product_id
    JOIN sales s ON sd.sale_id = s.sale_id
    WHERE DATE(s.sale_date) BETWEEN '$start_date' AND '$end_date'
    GROUP BY p.product_id
    ORDER BY revenue DESC
    LIMIT 10
");

$conn->close();

include 'header.php';
include 'sidebar.php';
?>

<h2>Sales Report</h2>
<p class="text-muted">Full sales performance and revenue trends</p>

<div class="mb-3">
    <a href="reports.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Reports</a>
    <a href="?<?php echo http_build_query(array_merge($_GET, ['download' => 'csv'])); ?>" class="btn btn-success">
        <i class="fas fa-file-csv"></i> Download CSV
    </a>
    <button onclick="window.print()" class="btn btn-info text-white">
        <i class="fas fa-print"></i> Print
    </button>
</div>

<!-- Date Filter -->
<form method="GET" class="row g-3 mb-4">
    <div class="col-md-4">
        <label class="form-label">Start Date</label>
        <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">End Date</label>
        <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Generate</button>
    </div>
</form>

<!-- Summary Stats -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number"><?php echo $summary['total_transactions']; ?></div>
            <div class="label">Transactions</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number"><?php echo formatCurrency($summary['total_revenue']); ?></div>
            <div class="label">Total Revenue</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number"><?php echo formatCurrency($summary['avg_transaction']); ?></div>
            <div class="label">Avg Transaction</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stats-card">
            <div class="number"><?php echo $summary['unique_customers']; ?></div>
            <div class="label">Unique Customers</div>
        </div>
    </div>
</div>

<!-- Daily Sales Table -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <i class="fas fa-table"></i> Daily Sales Breakdown
    </div>
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Number of Sales</th>
                    <th>Total Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($daily_sales->num_rows > 0): ?>
                    <?php while ($row = $daily_sales->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($row['date'])); ?></td>
                            <td><?php echo $row['num_sales']; ?></td>
                            <td><strong><?php echo formatCurrency($row['total']); ?></strong></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="text-center text-muted">No sales in this period</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Top Products Table -->
<div class="card">
    <div class="card-header bg-success text-white">
        <i class="fas fa-trophy"></i> Top Selling Products
    </div>
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th>Quantity Sold</th>
                    <th>Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($top_products->num_rows > 0): ?>
                    <?php $rank = 1; while ($row = $top_products->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $rank; ?></td>
                            <td><?php echo $row['product_name']; ?></td>
                            <td><?php echo $row['qty_sold']; ?></td>
                            <td><strong><?php echo formatCurrency($row['revenue']); ?></strong></td>
                        </tr>
                    <?php $rank++; endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-center text-muted">No sales data</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>