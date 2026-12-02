<?php
session_start();
require_once 'connect.php';

// Xử lý xóa 1 sản phẩm
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    unset($_SESSION['cart'][$id]);
    header('Location: cart.php');
    exit();
}

// Xử lý xóa toàn bộ giỏ hàng
if (isset($_POST['clear_cart'])) {
    unset($_SESSION['cart']);
    header('Location: cart.php');
    exit();
}

$cart = $_SESSION['cart'] ?? [];
$total_money = 0;
foreach ($cart as $item) {
    $total_money += $item['price'] * $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giỏ Hàng Đồ Uống - FreshDrink</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #0f172a; color: #f8fafc; font-family: sans-serif; padding: 40px 20px; margin: 0; }
        .cart-container { max-width: 900px; margin: 0 auto; background: #1e293b; padding: 25px; border-radius: 12px; border: 1px solid #334155; }
        .back-link { color: #94a3b8; text-decoration: none; display: inline-block; margin-bottom: 20px; }
        .back-link:hover { color: #10b981; }
        h2 { text-align: center; color: #10b981; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: center; border-bottom: 1px solid #334155; }
        th { background: #0f172a; color: #10b981; }
        img { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; background: #334155; }
        .total-box { text-align: right; margin-top: 20px; font-size: 18px; font-weight: bold; color: #fbbf24; }
        .btn-group { display: flex; justify-content: space-between; margin-top: 25px; }
        .btn { padding: 10px 20px; border-radius: 6px; border: none; cursor: pointer; font-weight: bold; text-decoration: none; font-size: 14px; }
        .btn-clear { background: #ef4444; color: white; }
        .btn-checkout { background: #10b981; color: white; }
        .btn-checkout:hover { background: #059669; }
        .btn-login-required { background: #f59e0b; color: #0f172a; }
        .btn-login-required:hover { background: #d97706; }
        .btn-clear:hover { background: #dc2626; }
    </style>
</head>
<body>
    <div class="cart-container">
        <a href="index.php" class="back-link">← Chọn thêm đồ uống khác</a>
        <h2>GIỎ HÀNG CỦA BẠN</h2>

        <?php if (empty($cart)): ?>
            <p style="text-align: center; padding: 30px; color: #94a3b8;">Giỏ hàng của bạn đang trống!</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Hình ảnh</th>
                        <th>Tên món</th>
                        <th>Đơn giá</th>
                        <th>Số lượng</th>
                        <th>Thành tiền</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart as $item): 
                        $subtotal = $item['price'] * $item['quantity'];

                        // Xử lý đường dẫn ảnh thông minh chống lỗi mất ảnh
                        $img_raw = trim($item['image'] ?? '');
                        if (empty($img_raw)) {
                            $img_path = 'images/default.jpg';
                        } elseif (strpos($img_raw, 'images/') === 0 || strpos($img_raw, 'http') === 0) {
                            $img_path = $img_raw;
                        } else {
                            $img_path = 'images/' . $img_raw;
                        }
                    ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars($img_path); ?>" alt="" onerror="this.src='https://via.placeholder.com/50?text=Drink'">
                            </td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo number_format($item['price'], 0, ',', '.'); ?>đ</td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo number_format($subtotal, 0, ',', '.'); ?>đ</td>
                            <td><a href="cart.php?action=delete&id=<?php echo $item['id']; ?>" style="color: #ef4444; text-decoration: none;">Xóa</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="total-box">
                Tổng tiền thanh toán: <?php echo number_format($total_money, 0, ',', '.'); ?> VNĐ
            </div>

            <div class="btn-group">
                <form action="cart.php" method="POST">
                    <button type="submit" name="clear_cart" class="btn btn-clear">Xóa giỏ hàng</button>
                </form>

                <!-- Kiểm tra đăng nhập: Đã đăng nhập vào thẳng checkout.php, chưa đăng nhập chuyển sang login.php kèm tham số redirect -->
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="checkout.php" class="btn btn-checkout">Tiến hành đặt hàng →</a>
                <?php else: ?>
                    <a href="login.php?redirect=checkout.php" class="btn btn-login-required">Đăng nhập để thanh toán →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>