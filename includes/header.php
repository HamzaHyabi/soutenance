<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<nav class="navbar">
    <div class="container">
        <a href="<?php echo (isset($_SESSION['role']) && $_SESSION['role'] == 'supplier') ? 'supplier_dashboard.php' : 'index.php'; ?>"
            class="nav-brand">
            VendorConnect
        </a>
        <div class="nav-links">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['role'] == 'supplier'): ?>
                    <a href="supplier_dashboard.php">Dashboard</a>
                    <a href="supplier_orders.php">Received Orders</a>
                <?php else: ?>
                    <a href="index.php">Browse Products</a>
                    <a href="vendor_orders.php">My Orders</a>
                    <a href="cart.php">Cart</a>
                <?php endif; ?>
                <a href="profile.php">My Profile</a>
                <a href="logout.php" style="color: var(--danger-color);">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>