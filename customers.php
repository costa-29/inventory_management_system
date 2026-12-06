<?php
require_once 'config.php';
if (!isLoggedIn()) redirect('login.php');

$conn = getConnection();
$customers = $conn->query("SELECT * FROM customers ORDER BY first_name");
$conn->close();

include 'header.php';
include 'sidebar.php';
?>

<h2>Customer Database</h2>
<p class="text-muted">Manage your customer information</p>

<?php $flash = getFlash(); if ($flash): ?>
    <div id="flash-message" class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
        <?php echo $flash['message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="mb-3">
    <a href="customers_add.php" class="btn btn-primary">
        <i class="fas fa-user-plus"></i> Add Customer
    </a>
</div>

<div class="table-responsive">
    <table class="table table-striped table-hover">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Join Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $customers->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['customer_id']; ?></td>
                    <td><?php echo $row['first_name'] . ' ' . $row['last_name']; ?></td>
                    <td><?php echo $row['phone'] ?? '-'; ?></td>
                    <td><?php echo $row['email'] ?? '-'; ?></td>
                    <td><?php echo date('d M Y', strtotime($row['join_date'])); ?></td>
                    <td>
                        <a href="customers_edit.php?id=<?php echo $row['customer_id']; ?>" class="btn btn-sm btn-warning">
                            <i class="fas fa-edit"></i>
                        </a>
                        <?php if (isAdmin()): ?>
                            <a href="customers_delete.php?id=<?php echo $row['customer_id']; ?>" 
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Delete this customer?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include 'footer.php'; ?>