<?php
require 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'vendor') {
    // If attempting to add to cart without login, redirect to login
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        header("Location: login.php");
        exit;
    }
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $product_id = $_POST['product_id'];

        if ($action == 'add') {
            $quantity = (int) $_POST['quantity'];

            // Check MOQ
            $stmt = $pdo->prepare("SELECT moq, name FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();

            if ($product && $quantity >= $product['moq']) {
                if (isset($_SESSION['cart'][$product_id])) {
                    $_SESSION['cart'][$product_id] += $quantity;
                } else {
                    $_SESSION['cart'][$product_id] = $quantity;
                }
                $message = "Added to cart!";
                // Redirect to prevent form resubmission
                if (strpos($_SERVER['HTTP_REFERER'], 'cart.php') === false) {
                    header("Location: index.php"); // Or stay on page with simpler UX
                    // For now, let's just go to cart to show it happened, or back to index?
                    // Let's redirect to index with a success message param if strictly needed, 
                    // but commonly staying on page or going to cart is better.
                    // The prompt asks for "smooth". 
                    // Let's redirect to cart.php
                    header("Location: cart.php");
                    exit;
                }
            } else {
                $error = "Quantity must be at least " . $product['moq'];
            }
        } elseif ($action == 'update') {
            $quantity = (int) $_POST['quantity'];
            // Verify MOQ again
            $stmt = $pdo->prepare("SELECT moq FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();

            if ($quantity >= $product['moq']) {
                $_SESSION['cart'][$product_id] = $quantity;
            }
        } elseif ($action == 'remove') {
            unset($_SESSION['cart'][$product_id]);
        }
    }

    // Checkout
    if (isset($_POST['checkout'])) {
        if (!empty($_SESSION['cart'])) {
            try {
                $pdo->beginTransaction();

                $total_price = 0;
                $order_items_data = [];

                // Calculate total and prepare items
                foreach ($_SESSION['cart'] as $pid => $qty) {
                    $stmt = $pdo->prepare("SELECT price, in_stock, name, moq FROM products WHERE id = ?");
                    $stmt->execute([$pid]);
                    $prod = $stmt->fetch();

                    if (!$prod['in_stock']) {
                        throw new Exception("Product " . $prod['name'] . " is out of stock.");
                    }
                    if ($qty < $prod['moq']) {
                        throw new Exception("Product " . $prod['name'] . " does not meet MOQ of " . $prod['moq']);
                    }

                    $price = $prod['price'];
                    $total_price += $price * $qty;
                    $order_items_data[] = [
                        'id' => $pid,
                        'qty' => $qty,
                        'price' => $price
                    ];
                }

                // Create Order
                $stmt = $pdo->prepare("INSERT INTO orders (vendor_id, total_price, status) VALUES (?, ?, 'pending')");
                $stmt->execute([$_SESSION['user_id'], $total_price]);
                $order_id = $pdo->lastInsertId();

                // Create Items
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_at_purchase) VALUES (?, ?, ?, ?)");
                foreach ($order_items_data as $item) {
                    $stmt->execute([$order_id, $item['id'], $item['qty'], $item['price']]);
                }

                $pdo->commit();
                $_SESSION['cart'] = [];
                header("Location: vendor_orders.php?success=1");
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Checkout failed: " . $e->getMessage();
            }
        }
    }
}

// Fetch Cart Details
$cart_products = [];
if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_keys($_SESSION['cart']));
    $stmt = $pdo->query("SELECT * FROM products WHERE id IN ($ids)");
    $cart_products = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1>My Cart</h1>

        <?php if ($error): ?>
            <div class="error-msg">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cart_products)): ?>
            <p>Your cart is empty.</p>
            <a href="index.php" class="btn" style="width: auto; margin-top: 1rem;">Browse Products</a>
        <?php else: ?>
            <div class="auth-card" style="width: 100%; max-width: none;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 1rem; text-align: left;">Product</th>
                            <th style="padding: 1rem; text-align: left;">Price</th>
                            <th style="padding: 1rem; text-align: left;">Quantity</th>
                            <th style="padding: 1rem; text-align: left;">Total</th>
                            <th style="padding: 1rem; text-align: left;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $grand_total = 0;
                        foreach ($cart_products as $product):
                            $qty = $_SESSION['cart'][$product['id']];
                            $total = $product['price'] * $qty;
                            $grand_total += $total;
                            ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 1rem;">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </td>
                                <td style="padding: 1rem;">$
                                    <?php echo number_format($product['price'], 2); ?>
                                </td>
                                <td style="padding: 1rem;">
                                    <form action="" method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <input type="number" name="quantity" value="<?php echo $qty; ?>"
                                            min="<?php echo $product['moq']; ?>" class="form-control"
                                            style="width: 80px; display: inline-block;">
                                        <button type="submit" class="btn btn-secondary"
                                            style="width: auto; padding: 0.5rem;">Update</button>
                                    </form>
                                </td>
                                <td style="padding: 1rem;">$
                                    <?php echo number_format($total, 2); ?>
                                </td>
                                <td style="padding: 1rem;">
                                    <form action="" method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <button type="submit" class="btn"
                                            style="width: auto; padding: 0.5rem; background-color: var(--danger-color);">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div style="margin-top: 2rem; text-align: right;">
                    <h2 style="margin-bottom: 1rem;">Total: $
                        <?php echo number_format($grand_total, 2); ?>
                    </h2>
                    <form action="" method="POST">
                        <button type="submit" name="checkout" class="btn"
                            style="width: auto; padding: 1rem 3rem; font-size: 1.25rem;">Place Order</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>

</html>