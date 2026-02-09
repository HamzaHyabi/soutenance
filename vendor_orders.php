<?php
require 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'vendor') {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE vendor_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1>My Orders</h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert"
                style="background: #d1fae5; color: #065f46; padding: 1rem; margin: 1rem 0; border-radius: var(--radius);">
                Order placed successfully!
            </div>
        <?php endif; ?>

        <?php if (count($orders) == 0): ?>
            <p>No past orders.</p>
        <?php else: ?>
            <div class="auth-card" style="width: 100%; max-width: none;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr>
                            <th style="padding: 1rem; text-align: left; border-bottom: 1px solid var(--border-color);">Order
                                ID</th>
                            <th style="padding: 1rem; text-align: left; border-bottom: 1px solid var(--border-color);">Date
                            </th>
                            <th style="padding: 1rem; text-align: left; border-bottom: 1px solid var(--border-color);">Total
                                Price</th>
                            <th style="padding: 1rem; text-align: left; border-bottom: 1px solid var(--border-color);">
                                Status</th>
                            <th style="padding: 1rem; text-align: left; border-bottom: 1px solid var(--border-color);">Items
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order):
                            // Fetch items for this order
                            $stmt = $pdo->prepare("
                                SELECT oi.quantity, oi.price_at_purchase, p.name 
                                FROM order_items oi 
                                JOIN products p ON oi.product_id = p.id 
                                WHERE oi.order_id = ?
                            ");
                            $stmt->execute([$order['id']]);
                            $items = $stmt->fetchAll();
                            ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 1rem;">#
                                    <?php echo $order['id']; ?>
                                </td>
                                <td style="padding: 1rem;">
                                    <?php echo date('M d, Y', strtotime($order['created_at'])); ?>
                                </td>
                                <td style="padding: 1rem;">$
                                    <?php echo number_format($order['total_price'], 2); ?>
                                </td>
                                <td style="padding: 1rem; text-transform: capitalize;">
                                    <?php echo htmlspecialchars($order['status']); ?>
                                </td>
                                <td style="padding: 1rem;">
                                    <ul style="list-style: none; padding: 0;">
                                        <?php foreach ($items as $item): ?>
                                            <li>
                                                <?php echo $item['quantity']; ?> x
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>

</html>