<?php
session_start();
require_once 'connect.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = (int)$_POST['product_id'];
    
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if ($product) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] += 1;
        } else {
            $_SESSION['cart'][$product_id] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'quantity' => 1
            ];
        }
        $message = "Đã thêm " . htmlspecialchars($product['name']) . " vào giỏ hàng thành công!";
    }
}

$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trang Chủ - FreshDrink</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #0f172a; color: #f8fafc; font-family: sans-serif; margin: 0; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; max-width: 1200px; margin: 0 auto 30px; background: #1e293b; padding: 15px 25px; border-radius: 8px; border: 1px solid #334155; }
        .header h1 { color: #10b981; margin: 0; font-size: 22px; }
        .header .menu-right { display: flex; align-items: center; gap: 15px; }
        .header a { color: #fff; text-decoration: none; background: #334155; padding: 8px 15px; border-radius: 6px; font-size: 14px; }
        .header a:hover { background: #475569; }
        .container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
        .product-card { background: #1e293b; border: 1px solid #334155; border-radius: 8px; padding: 15px; text-align: center; }
        .product-card img { width: 100%; height: 160px; object-fit: cover; border-radius: 6px; margin-bottom: 12px; background: #334155; }
        .product-card h3 { font-size: 16px; margin: 10px 0; color: #f8fafc; }
        .product-card .price { color: #fbbf24; font-weight: bold; margin-bottom: 15px; font-size: 15px; }
        .btn-add { background: #10b981; color: white; border: none; padding: 10px 15px; border-radius: 6px; cursor: pointer; font-weight: bold; width: 100%; }
        .btn-add:hover { background: #059669; }
        .alert { background: #10b981; color: #fff; padding: 12px; text-align: center; border-radius: 6px; margin: 0 auto 20px; max-width: 1200px; font-weight: 500; }
    </style>
</head>
<body>
    <div class="header">
        <h1>FreshDrink - Menu Đồ Uống</h1>
        <div class="menu-right">
            <a href="cart.php">🛒 Giỏ hàng (<?php echo isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0; ?>)</a>
            
            <!-- Giao diện khách hàng: Chỉ hiển thị đăng nhập/đăng ký hoặc trạng thái tài khoản khách -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <span style="color: #10b981; font-weight: bold;">Chào, <?php echo htmlspecialchars($_SESSION['fullname'] ?? $_SESSION['username']); ?></span>
                <a href="logout.php" style="background: #ef4444; color: #fff;">Đăng xuất</a>
            <?php else: ?>
                <a href="login.php" style="background: #10b981; color: #fff; font-weight: bold;">Đăng nhập / Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert">
            <?php echo $message; ?> - <a href="cart.php" style="color: #fff; text-decoration: underline;">Xem giỏ hàng ngay</a>
        </div>
    <?php endif; ?>

    <div class="container">
        <?php foreach ($products as $p): ?>
            <?php 
                // Xử lý đường dẫn ảnh thông minh chống lỗi mất ảnh
                $img_raw = trim($p['image']);
                if (empty($img_raw)) {
                    $img_path = 'images/default.jpg';
                } elseif (strpos($img_raw, 'images/') === 0 || strpos($img_raw, 'http') === 0) {
                    $img_path = $img_raw;
                } else {
                    $img_path = 'images/' . $img_raw;
                }
            ?>
            <div class="product-card">
                <img src="<?php echo htmlspecialchars($img_path); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" onerror="this.src='https://via.placeholder.com/200?text=FreshDrink'">
                <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                <div class="price"><?php echo number_format($p['price'], 0, ',', '.'); ?>đ</div>
                <form action="index.php" method="POST">
                    <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                    <button type="submit" name="add_to_cart" class="btn-add">Thêm vào giỏ</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>