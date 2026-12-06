<?php
require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');

include 'header.php';
include 'sidebar.php';
?>

<h2>📊 Reports Dashboard</h2>
<p class="text-muted">Generate and download business reports</p>

<!-- Download Full Report Button -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h4><i class="fas fa-file-download"></i> Download Complete Report</h4>
                <p class="mb-2">Get all reports in one CSV file including:</p>
                <div class="row">
                    <div class="col-md-3">
                        <span class="badge bg-light text-dark">📊 Summary Stats</span>
                    </div>
                    <div class="col-md-3">
                        <span class="badge bg-light text-dark">📈 Sales Report</span>
                    </div>
                    <div class="col-md-3">
                        <span class="badge bg-light text-dark">📦 Inventory Report</span>
                    </div>
                    <div class="col-md-3">
                        <span class="badge bg-light text-dark">👤 Cashier Performance</span>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="download_full_report.php" class="btn btn-light btn-lg">
                        <i class="fas fa-file-csv"></i> Download Full Report (CSV)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Individual Report Cards -->
<div class="row">
    <!-- Sales Report Card -->
    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-chart-line"></i> Sales Report
            </div>
            <div class="card-body">
                <p>View sales performance, revenue trends, and top products.</p>
                <div class="d-grid gap-2">
                    <a href="reports_sales.php" class="btn btn-primary">
                        <i class="fas fa-eye"></i> View Report
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Inventory Report Card -->
    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header bg-success text-white">
                <i class="fas fa-boxes"></i> Inventory Report
            </div>
            <div class="card-body">
                <p>View stock levels, low stock items, and inventory valuation.</p>
                <div class="d-grid gap-2">
                    <a href="reports_inventory.php" class="btn btn-success">
                        <i class="fas fa-eye"></i> View Report
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Cashier Performance Card -->
    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header bg-info text-white">
                <i class="fas fa-users"></i> Cashier Performance
            </div>
            <div class="card-body">
                <p>View cashier performance, sales metrics, and rankings.</p>
                <div class="d-grid gap-2">
                    <a href="reports_cashiers.php" class="btn btn-info text-white">
                        <i class="fas fa-eye"></i> View Report
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>