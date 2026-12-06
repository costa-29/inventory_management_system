<?php
require_once 'config.php';
if (!isLoggedIn() || !isAdmin()) {
    setFlash('Access denied. Admin only.', 'danger');
    redirect('dashboard.php');
}

// ============================================
// GENERATE FULL REPORT WITH ALL SECTIONS
// ============================================

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="full_business_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// ============================================
// SECTION 1: HEADER / TITLE
// ============================================
fputcsv($output, ['MBWAMBO BOUTIQUE - FULL BUSINESS REPORT']);
fputcsv($output, ['Generated on:', date('d M Y H:i:s')]);
fputcsv($output, ['']);
fputcsv($output, ['']);

// ============================================
// SECTION 2: SUMMARY STATS
// ============================================
fputcsv($output, ['========== SUMMARY STATISTICS ==========']);

$conn = getConnection();

// Get summary stats
$total_products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$total_customers = $conn->query("SELECT COUNT(*) as count FROM customers")->fetch_assoc()['count'];
$total_sales = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales")->fetch_assoc();
$today_sales = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(sale_date) = CURDATE()")->fetch_assoc();
$low_stock = $conn->query("SELECT COUNT(*) as count FROM products WHERE quantity_in_stock <= reorder_level")->fetch_assoc()['count'];

fputcsv($output, ['Total Products', $total_products]);
fputcsv($output, ['Total Customers', $total_customers]);
fputcsv($output, ['Total Sales (All Time)', $total_sales['count']]);
fputcsv($output, ['Total Revenue (All Time)', 'TSh ' . number_format($total_sales['total'], 0)]);
fputcsv($output, ['Today\'s Sales', $today_sales['count']]);
fputcsv($output, ['Today\'s Revenue', 'TSh ' . number_format($today_sales['total'], 0)]);
fputcsv($output, ['Low Stock Items', $low_stock]);
fputcsv($output, ['']);

// ============================================
// SECTION 3: SALES REPORT
// ============================================
fputcsv($output, ['========== SALES REPORT ==========']);
fputcsv($output, ['Date', 'Number of Sales', 'Total Revenue (TSh)']);

$sales_data = $conn->query("
    SELECT DATE(sale_date) as date, 
           COUNT(*) as num_sales,
           COALESCE(SUM(total_amount), 0) as total
    FROM sales 
    GROUP BY DATE(sale_date)
    ORDER BY date DESC
");

while ($row = $sales_data->fetch_assoc()) {
    fputcsv($output, [
        date('d M Y', strtotime($row['date'])),
        $row['num_sales'],
        number_format($row['total'], 0)
    ]);
}

fputcsv($output, ['']);

// ============================================
// SECTION 4: TOP SELLING PRODUCTS
// ============================================
fputcsv($output, ['========== TOP SELLING PRODUCTS ==========']);
fputcsv($output, ['#', 'Product Name', 'Quantity Sold', 'Revenue (TSh)']);

$top_products = $conn->query("
    SELECT p.product_name, SUM(sd.quantity_sold) as qty_sold, SUM(sd.line_total) as revenue
    FROM sales_details sd
    JOIN products p ON sd.product_id = p.product_id
    GROUP BY p.product_id
    ORDER BY revenue DESC
    LIMIT 20
");

$rank = 1;
while ($row = $top_products->fetch_assoc()) {
    fputcsv($output, [
        $rank,
        $row['product_name'],
        $row['qty_sold'],
        number_format($row['revenue'], 0)
    ]);
    $rank++;
}

fputcsv($output, ['']);

// ============================================
// SECTION 5: INVENTORY REPORT
// ============================================
fputcsv($output, ['========== INVENTORY REPORT ==========']);
fputcsv($output, ['ID', 'Product Name', 'Category', 'Price (TSh)', 'In Stock', 'Reorder Level', 'Status', 'Stock Value (TSh)']);

$inventory = $conn->query("SELECT * FROM products ORDER BY product_name");

while ($row = $inventory->fetch_assoc()) {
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

fputcsv($output, ['']);

// ============================================
// SECTION 6: LOW STOCK ALERT
// ============================================
fputcsv($output, ['========== LOW STOCK ALERT ==========']);
fputcsv($output, ['Product Name', 'Current Stock', 'Reorder Level', 'Action Required']);

$low_stock_items = $conn->query("
    SELECT product_name, quantity_in_stock, reorder_level 
    FROM products 
    WHERE quantity_in_stock <= reorder_level 
    ORDER BY quantity_in_stock ASC
");

while ($row = $low_stock_items->fetch_assoc()) {
    fputcsv($output, [
        $row['product_name'],
        $row['quantity_in_stock'],
        $row['reorder_level'],
        'REORDER NOW!'
    ]);
}

fputcsv($output, ['']);

// ============================================
// SECTION 7: CASHIER PERFORMANCE
// ============================================
fputcsv($output, ['========== CASHIER PERFORMANCE ==========']);
fputcsv($output, ['Rank', 'Cashier', 'Username', 'Total Sales', 'Total Revenue (TSh)', 'Avg Sale (TSh)', 'Active Days', 'Customers']);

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

$rank = 1;
while ($row = $cashiers->fetch_assoc()) {
    fputcsv($output, [
        $rank,
        $row['full_name'],
        $row['username'],
        $row['total_sales'],
        number_format($row['total_revenue'], 0),
        number_format($row['avg_sale'], 0),
        $row['active_days'],
        $row['unique_customers']
    ]);
    $rank++;
}

fputcsv($output, ['']);

// ============================================
// SECTION 8: CUSTOMER LIST
// ============================================
fputcsv($output, ['========== CUSTOMER LIST ==========']);
fputcsv($output, ['ID', 'Name', 'Phone', 'Email', 'Join Date']);

$customers = $conn->query("
    SELECT customer_id, first_name, last_name, phone, email, join_date 
    FROM customers 
    ORDER BY first_name
");

while ($row = $customers->fetch_assoc()) {
    fputcsv($output, [
        $row['customer_id'],
        $row['first_name'] . ' ' . $row['last_name'],
        $row['phone'] ?? '-',
        $row['email'] ?? '-',
        date('d M Y', strtotime($row['join_date']))
    ]);
}

fputcsv($output, ['']);

// ============================================
// SECTION 9: FOOTER
// ============================================
fputcsv($output, ['=========================================']);
fputcsv($output, ['End of Report']);
fputcsv($output, ['Generated on: ' . date('d M Y H:i:s')]);
fputcsv($output, ['© ' . date('Y') . ' Mbwambo Boutique']);

$conn->close();
fclose($output);
exit();
?>