<?php
require 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$role = isset($_SESSION['role']) ? $_SESSION['role'] : null;

// Filter logic
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sql = "SELECT p.*, u.username as supplier_name, u.show_contact, u.email as supplier_email, u.phone as supplier_phone 
        FROM products p 
        JOIN users u ON p.supplier_id = u.id 
        WHERE p.in_stock = 1";

$params = [];
if ($search) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Dashboard - Browse Products</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .product-card {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: transform 0.2s;
            display: flex;
            flex-direction: column;
        }

        .product-card:hover {
            transform: translateY(-2px);
        }

        .product-image {
            height: 200px;
            background-color: #e5e7eb;
            background-size: cover;
            background-position: center;
        }

        .product-content {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .product-title {
            font-size: 1.25rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .product-supplier {
            color: var(--text-light);
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }

        .product-price {
            font-size: 1.25rem;
            color: var(--primary-color);
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .product-moq {
            font-size: 0.875rem;
            color: var(--danger-color);
            margin-bottom: 1rem;
        }

        .add-to-cart-form {
            margin-top: auto;
            display: flex;
            gap: 0.5rem;
        }

        .qty-input {
            width: 70px;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h1>Available Products</h1>
            <form action="" method="GET" style="display: flex; gap: 0.5rem;">
                <input type="text" name="search" class="form-control" placeholder="Search products..."
                    value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn" style="width: auto;">Search</button>
            </form>
        </div>

        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-image"
                        style="background-image: url('<?php echo !empty($product['image_url']) ? htmlspecialchars($product['image_url']) : 'https://via.placeholder.com/300?text=No+Image'; ?>');">
                    </div>
                    <div class="product-content">
                        <h2 class="product-title">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </h2>
                        <div class="product-supplier">
                            Supplier:
                            <?php echo htmlspecialchars($product['supplier_name']); ?>
                            <?php if ($product['show_contact']): ?>
                                <br>
                                <small>
                                    <?php echo htmlspecialchars($product['supplier_email']); ?>
                                </small>
                            <?php endif; ?>
                        </div>
                        <p style="margin-bottom: 1rem; color: var(--text-color);">
                            <?php echo htmlspecialchars($product['description']); ?>
                        </p>

                        <div class="product-price">$
                            <?php echo number_format($product['price'], 2); ?>
                        </div>
                        <div class="product-moq">Min. Order Qty:
                            <?php echo $product['moq']; ?>
                        </div>

                        <?php if ($role == 'vendor'): ?>
                            <form action="cart.php" method="POST" class="add-to-cart-form">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="number" name="quantity" class="qty-input" min="<?php echo $product['moq']; ?>"
                                    value="<?php echo $product['moq']; ?>">
                                <button type="submit" class="btn">Add to Cart</button>
                            </form>
                        <?php elseif (!$role): ?>
                            <a href="login.php" class="btn btn-secondary">Login to Buy</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>

</html>