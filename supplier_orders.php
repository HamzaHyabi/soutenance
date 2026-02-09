<?php
require 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'supplier') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch orders containing products from this supplier
// This is a bit complex: An order might contain products from multiple suppliers?
// The prompt says "Vendors can contact multiple suppliers and place orders directly through the app."
// Typically this implies either separate orders per supplier OR a unified cart.
// If unified cart, we need to split orders or show items relevant to this supplier.
// For simplicity and "placing orders directly", let's assume an Order is split by Supplier logic or we query line items.
// Let's query Order Items for this Supplier.

$stmt = $pdo->prepare("
    SELECT oi.*, o.created_at, o.status, p.name as product_name, u.username as vendor_name, u.email as vendor_email, u.phone as vendor_phone, u.show_contact
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    JOIN orders o ON oi.order_id = o.id
    JOIN users u ON o.vendor_id = u.id
    WHERE p.supplier_id = ?
    ORDER BY o.created_at DESC
");
$stmt->execute([$user_id]);
$order_items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Received Orders</title>
    <link rel="stylesheet" href="style.css">
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        th,
        td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        th {
            background-color: var(--background-color);
            font-weight: 600;
        }

        tr:last-child td {
            border-bottom: none;
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1>Received Orders</h1>

        <?php if (count($order_items) == 0): ?>
            <p>No orders received yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Vendor</th>
                        <th>Contact</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_items as $item): ?>
                        <tr>
                            <td>
                                <?php echo date('M d, Y', strtotime($item['created_at'])); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($item['product_name']); ?>
                            </td>
                            <td>
                                <?php echo $item['quantity']; ?>
                            </td>
                            <td>$
                                <?php echo number_format($item['quantity'] * $item['price_at_purchase'], 2); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($item['vendor_name']); ?>
                            </td>
                            <td>
                                <?php if ($item['show_contact']): ?>
                                    <?php echo htmlspecialchars($item['vendor_email']); ?><br>
                                    <?php echo htmlspecialchars($item['vendor_phone']); ?>
                                <?php else: ?>
                                    <span style="color: var(--text-light); font-style: italic;">Hidden</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>

</html>