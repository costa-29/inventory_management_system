<?php if (isLoggedIn()): ?>
<div style="display: flex; min-height: 100vh;">
    <!-- SIDEBAR -->
    <nav class="sidebar" style="
        position: fixed;
        top: 0;
        left: 0;
        width: 200px;
        height: 100vh;
        background: #2c3e50;
        padding: 20px;
        overflow-y: auto;
        z-index: 100;
    ">
        <h4 class="text-white text-center mb-4">
            <i class="fas fa-store"></i><br>
            Mbwambo Boutique
        </h4>
        <hr class="bg-light">
        
        <!-- Role Badge -->
        <div class="text-center mb-3">
            <span class="badge <?php echo isAdmin() ? 'bg-danger' : 'bg-info'; ?>" style="font-size: 0.9rem;">
                <i class="fas fa-<?php echo isAdmin() ? 'crown' : 'user'; ?>"></i>
                <?php echo isAdmin() ? 'Manager' : ucfirst($_SESSION['role']); ?>
            </span>
        </div>
        
        <ul class="nav flex-column">
            <!-- Dashboard - Everyone -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            
            <!-- ========================================== -->
            <!-- CASHIER ONLY: Create Invoice               -->
            <!-- ========================================== -->
            <?php if (isCashier()): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'sales_new.php' ? 'active' : ''; ?>" href="sales_new.php">
                    <i class="fas fa-file-invoice"></i> Create Invoice
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Sales - Everyone (Admin sees all, Cashier sees their own) -->
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'sales') !== false ? 'active' : ''; ?>" href="sales.php">
                    <i class="fas fa-shopping-cart"></i> Sales
                </a>
            </li>
            
            <!-- Customers - Everyone -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'active' : ''; ?>" href="customers.php">
                    <i class="fas fa-users"></i> Customers
                </a>
            </li>
            
            <!-- Inventory - Everyone -->
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'inventory') !== false ? 'active' : ''; ?>" href="inventory.php">
                    <i class="fas fa-box"></i> <?php echo isAdmin() ? 'Manage Stock' : 'View Inventory'; ?>
                </a>
            </li>
            
            <!-- ========================================== -->
            <!-- MANAGER ONLY MENU (was ADMIN ONLY)        -->
            <!-- ========================================== -->
            <?php if (isAdmin()): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" href="users.php">
                    <i class="fas fa-users-cog"></i> Manage Staff
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo strpos($_SERVER['PHP_SELF'], 'reports') !== false ? 'active' : ''; ?>" href="reports.php">
                    <i class="fas fa-chart-bar"></i> Generate Reports
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Logout - Everyone -->
            <li class="nav-item mt-3">
                <hr class="bg-light">
                <a class="nav-link text-danger" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
        <div class="text-white small mt-5 text-center">
            Logged in as: <strong><?php echo $_SESSION['full_name'] ?? 'User'; ?></strong>
        </div>
    </nav>
    
    <!-- MAIN CONTENT -->
    <main class="content" style="
        margin-left: 200px;
        padding: 20px;
        min-height: 100vh;
        width: calc(100% - 200px);
        background: #f4f6f9;
    ">
<?php endif; ?>