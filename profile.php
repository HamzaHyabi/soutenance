<?php
require 'db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $phone = trim($_POST['phone']);
    $show_contact = isset($_POST['show_contact']) ? 1 : 0;

    $stmt = $pdo->prepare("UPDATE users SET phone = ?, show_contact = ? WHERE id = ?");
    $stmt->execute([$phone, $show_contact, $user_id]);
    $message = "Profile updated successfully!";
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="auth-wrapper" style="min-height: 50vh;">
        <div class="auth-card">
            <h2>My Profile</h2>
            <?php if ($message): ?>
                <div class="alert"
                    style="background: #d1fae5; color: #065f46; padding: 1rem; margin: 1rem 0; border-radius: var(--radius); text-align: center;">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>"
                        disabled>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>"
                        disabled>
                </div>

                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control"
                        value="<?php echo htmlspecialchars($user['phone']); ?>">
                </div>

                <div class="form-group" style="display: flex; align-items: center; gap: 0.5rem;">
                    <input type="checkbox" name="show_contact" id="show_contact" value="1" <?php echo $user['show_contact'] ? 'checked' : ''; ?>>
                    <label for="show_contact" style="margin-bottom: 0;">Show contact info to other users</label>
                </div>

                <button type="submit" class="btn">Update Profile</button>
            </form>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>

</html>