<?php
require 'db.php';
// session_start() is called in header.php, but good to have if checking alone.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'supplier') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

// Handle Product Addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $moq = $_POST['moq'];
    $image_url = trim($_POST['image_url']);

    if (!empty($name) && !empty($price) && !empty($moq)) {
        $stmt = $pdo->prepare("INSERT INTO products (supplier_id, name, description, price, moq, image_url) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $name, $description, $price, $moq, $image_url]);
        $message = "Product added successfully!";
    } else {
        $message = "Please fill required fields.";
    }
}

// Handle Stock Toggle
if (isset($_GET['toggle_stock'])) {
    $product_id = $_GET['toggle_stock'];
    // Verify ownership
    $stmt = $pdo->prepare("UPDATE products SET in_stock = NOT in_stock WHERE id = ? AND supplier_id = ?");
    $stmt->execute([$product_id, $user_id]);
    header("Location: supplier_dashboard.php");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $product_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND supplier_id = ?");
    $stmt->execute([$product_id, $user_id]);
    header("Location: supplier_dashboard.php");
    exit;
}

// Fetch Products
$stmt = $pdo->prepare("SELECT * FROM products WHERE supplier_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
        }

        .product-card {
            background: white;
            padding: 1rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .product-info h3 {
            margin-bottom: 0.5rem;
        }

        .product-status {
            font-weight: bold;
        }

        .in-stock {
            color: var(--success-color);
        }

        .out-of-stock {
            color: var(--danger-color);
        }

        .actions a {
            margin-left: 1rem;
            text-decoration: none;
            font-size: 0.9rem;
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1>Supplier Dashboard</h1>

        <?php if ($message): ?>
            <div class="alert"
                style="background: #d1fae5; color: #065f46; padding: 1rem; margin: 1rem 0; border-radius: var(--radius);">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="dashboard-grid">
            <!-- Add Product Form -->
            <div>
                <div class="auth-card" style="width: 100%; max-width: none;">
                    <h2>Add New Product</h2>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Product Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Price ($)</label>
                            <input type="number" step="0.01" name="price" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Minimum Order Quantity (MOQ)</label>
                            <input type="number" name="moq" class="form-control" value="1" required>
                        </div>
                        <div class="form-group">
                            <label>Image URL (Optional)</label>
                            <input type="text" name="image_url" class="form-control"
                                placeholder="https://via.placeholder.com/150">
                        </div>
                        <button type="submit" name="add_product" class="btn">Add Product</button>
                    </form>
                </div>
            </div>

            <!-- Product List -->
            <div>
                <h2>My Products</h2>
                <?php if (count($products) == 0): ?>
                    <p>No products listed yet.</p>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="product-info">
                                <h3>
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </h3>
                                <p>Price: $
                                    <?php echo number_format($product['price'], 2); ?> | MOQ:
                                    <?php echo $product['moq']; ?>
                                </p>
                                <p class="product-status <?php echo $product['in_stock'] ? 'in-stock' : 'out-of-stock'; ?>">
                                    <?php echo $product['in_stock'] ? 'In Stock' : 'Out of Stock'; ?>
                                </p>
                            </div>
                            <div class="actions">
                                <a href="?toggle_stock=<?php echo $product['id']; ?>" style="color: var(--primary-color);">
                                    <?php echo $product['in_stock'] ? 'Mark Out of Stock' : 'Mark In Stock'; ?>
                                </a>
                                <a href="?delete=<?php echo $product['id']; ?>" style="color: var(--danger-color);"
                                    onclick="return confirm('Are you sure?')">Delete</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>