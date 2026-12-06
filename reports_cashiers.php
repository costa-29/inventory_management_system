<?php
require_once 'config.php';
if (!isLoggedIn() || !isAdmin()) {
    setFlash('Access denied. Admin only.', 'danger');
    redirect('dashboard.php');
}

// ============================================
// CHECK IF DOWNLOAD IS REQUESTED
// ============================================
if (isset($_GET['download']) && $_GET['download'] == 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="cashier_performance_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Rank', 'Cashier', 'Username', 'Total Sales', 'Total Revenue (TSh)', 'Avg Sale (TSh)', 'Active Days', 'Customers', 'Rating']);
    
    $conn = getConnection();
    $data = $conn->query("
        SELECT 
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
    
    $rank = 1;
    while ($row = $data->fetch_assoc()) {
        if ($row['total_revenue'] > 500000) $rating = '⭐⭐⭐';
        elseif ($row['total_revenue'] > 200000) $rating = '⭐⭐';
        elseif ($row['total_revenue'] > 0) $rating = '⭐';
        else $rating = '❌';
        
        fputcsv($output, [
            $rank,
            $row['full_name'],
            $row['username'],
            $row['total_sales'],
            number_format($row['total_revenue'], 0),
            number_format($row['avg_sale'], 0),
            $row['active_days'],
            $row['unique_customers'],
            $rating
        ]);
        $rank++;
    }
    
    $conn->close();
    fclose($output);
    exit();
}

$conn = getConnection();

$cashiers = $conn->query("
    SELECT 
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

$conn->close();

include 'header.php';
include 'sidebar.php';
?>

<h2>Cashier Performance Report</h2>
<p class="text-muted">Full cashier performance and rankings</p>

<div class="mb-3">
    <a href="reports.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Reports</a>
    <a href="?download=csv" class="btn btn-success">
        <i class="fas fa-file-csv"></i> Download CSV
    </a>
    <button onclick="window.print()" class="btn btn-info text-white">
        <i class="fas fa-print"></i> Print
    </button>
</div>

<div class="card">
    <div class="card-header bg-info text-white">
        <i class="fas fa-users"></i> Cashier Performance Details
    </div>
    <div class="card-body">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Cashier</th>
                    <th>Sales</th>
                    <th>Revenue</th>
                    <th>Avg Sale</th>
                    <th>Active Days</th>
                    <th>Customers</th>
                    <th>Rating</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $rank = 1;
                while ($row = $cashiers->fetch_assoc()): 
                    if ($row['total_revenue'] > 500000) $rating = '⭐⭐⭐';
                    elseif ($row['total_revenue'] > 200000) $rating = '⭐⭐';
                    elseif ($row['total_revenue'] > 0) $rating = '⭐';
                    else $rating = '❌';
                ?>
                    <tr>
                        <td><?php echo $rank; ?></td>
                        <td>
                            <strong><?php echo $row['full_name']; ?></strong>
                            <br><small>@<?php echo $row['username']; ?></small>
                        </td>
                        <td><?php echo $row['total_sales']; ?></td>
                        <td><strong><?php echo formatCurrency($row['total_revenue']); ?></strong></td>
                        <td><?php echo formatCurrency($row['avg_sale']); ?></td>
                        <td><?php echo $row['active_days']; ?></td>
                        <td><?php echo $row['unique_customers']; ?></td>
                        <td>
                            <span class="badge <?php echo $row['total_revenue'] > 0 ? 'bg-success' : 'bg-secondary'; ?>">
                                <?php echo $rating; ?>
                            </span>
                        </td>
                    </tr>
                <?php $rank++; endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>