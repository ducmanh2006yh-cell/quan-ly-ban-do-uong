<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';

// Hàm hỗ trợ chống XSS an toàn nếu chưa có sẵn
if (!function_exists('escape')) {
    function escape($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Khởi tạo CSRF Token bảo mật
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Kiểm tra giỏ hàng trống
if (empty($_SESSION['cart'])) {
    header('Location: index.php');
    exit();
}

$total_amount = 0;
foreach ($_SESSION['cart'] as $item) {
    $total_amount += $item['price'] * $item['quantity'];
}

$success = false;
$order_id = 0;
$error = '';

if (isset($_POST['place_order'])) {
    // 1. Phê duyệt CSRF Token
    if (!isset($_POST['csrf_token'] ) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Thao tác không hợp lệ (CSRF verification failed)!");
    }

    // 2. Validate & Sanitize Input
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'cod';
    $user_note = trim($_POST['note'] ?? '');

    if (empty($name) || empty($phone) || empty($address)) {
        $error = "Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ giao hàng!";
    } else {
        $method_text = ($payment_method == 'online') ? 'Chuyển khoản ngân hàng (Mã QR)' : 'Thanh toán tiền mặt khi nhận đồ uống (COD)';
        $final_note = "HTTT: " . $method_text . ($user_note ? " | Ghi chú: " . $user_note : "");

        // 3. Sử dụng Prepared Statements để lưu đơn hàng vào CSDL
        $stmt = $pdo->prepare("INSERT INTO orders (customer_name, phone, address, note, total_amount) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $phone, $address, $final_note, $total_amount])) {
            $order_id = $pdo->lastInsertId();
            
            // Đổi Session ID sau khi đặt hàng thành công để chống Session Fixation
            session_regenerate_id(true);
            unset($_SESSION['cart']);
            $success = true;
        } else {
            $error = "Không thể xử lý đơn hàng, vui lòng thử lại!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh Toán Đồ Uống - FreshDrink</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #0f172a; color: #fff; padding: 20px; font-family: sans-serif; margin: 0; }
        .checkout-box { max-width: 900px; margin: 30px auto; display: flex; gap: 20px; background: #1e293b; padding: 25px; border-radius: 8px; border: 1px solid #334155; }
        .col { flex: 1; }
        h2, h3 { color: #10b981; margin-top: 0; }
        .form-group { margin-bottom: 12px; }
        label { display: block; margin-bottom: 4px; color: #cbd5e1; font-size: 14px; }
        input[type="text"], textarea { width: 100%; padding: 10px; background: #0f172a; border: 1px solid #334155; color: #fff; border-radius: 4px; box-sizing: border-box; }
        
        .payment-options { display: flex; flex-direction: column; gap: 10px; margin-bottom: 15px; }
        .payment-option { background: #0f172a; border: 1px solid #334155; padding: 12px; border-radius: 6px; cursor: pointer; display: flex; align-items: center; gap: 10px; }
        .payment-option input { cursor: pointer; accent-color: #10b981; }

        .qr-card { background: #0f172a; padding: 15px; text-align: center; border-radius: 8px; border: 1px solid #10b981; }
        .qr-card img { width: 100%; max-width: 200px; border-radius: 8px; background: #fff; padding: 5px; border: 2px solid #334155; }
        .cod-card { background: #0f172a; padding: 25px; text-align: center; border-radius: 8px; border: 1px solid #fbbf24; color: #cbd5e1; }
        
        .btn-submit { width: 100%; padding: 12px; background: #10b981; border: none; color: #fff; font-weight: bold; font-size: 16px; cursor: pointer; border-radius: 4px; margin-top: 15px; transition: 0.2s; }
        .btn-submit:hover { background: #059669; }
        .success-box { text-align: center; padding: 40px; background: #1e293b; max-width: 600px; margin: 50px auto; border-radius: 8px; border: 1px solid #10b981; }
        .success-box h2 { color: #10b981; }
        .error-msg { background: #881337; color: #fecdd3; padding: 10px; border-radius: 4px; margin-bottom: 15px; font-size: 14px; }
    </style>
</head>
<body>

    <?php if ($success): ?>
        <div class="success-box">
            <h2>ĐẶT ĐỒ UỐNG THÀNH CÔNG!</h2>
            <p>Mã đơn hàng của bạn là: <strong>#<?php echo intval($order_id); ?></strong></p>
            <p>Cảm ơn bạn đã đặt hàng tại <strong>FreshDrink Store</strong>. Chúng tôi đang chuẩn bị đồ uống và sẽ giao tới bạn trong thời gian sớm nhất!</p>
            <a href="index.php" style="color: #fbbf24; text-decoration: none; font-weight: bold; margin-top: 15px; display: inline-block;">← Quay về Trang chủ</a>
        </div>
    <?php else: ?>

        <div class="checkout-box">
            <div class="col">
                <h2>THÔNG TIN GIAO ĐỒ UỐNG</h2>

                <?php if (!empty($error)): ?>
                    <div class="error-msg"><?php echo escape($error); ?></div>
                <?php endif; ?>

                <form action="" method="POST">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo escape($_SESSION['csrf_token']); ?>">

                    <div class="form-group">
                        <label>Họ và tên người nhận:</label>
                        <input type="text" name="name" required placeholder="Nguyễn Văn A">
                    </div>
                    <div class="form-group">
                        <label>Số điện thoại:</label>
                        <input type="text" name="phone" required placeholder="0987654321">
                    </div>
                    <div class="form-group">
                        <label>Địa chỉ nhận hàng (Ví dụ: Phòng A301, KTX...):</label>
                        <textarea name="address" rows="3" required placeholder="Nhập chi tiết địa chỉ..."></textarea>
                    </div>

                    <div class="form-group">
                        <label>Hình thức thanh toán:</label>
                        <div class="payment-options">
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="cod" checked onchange="togglePayment('cod')">
                                <span>💵 Thanh toán khi nhận hàng (COD)</span>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="online" onchange="togglePayment('online')">
                                <span>💳 Chuyển khoản QR Ngân hàng</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Ghi chú (Độ ngọt, đá, thời gian giao):</label>
                        <textarea name="note" rows="2" placeholder="Ví dụ: 50% đường, ít đá, giao trước 10h..."></textarea>
                    </div>

                    <button type="submit" name="place_order" id="btn-submit" class="btn-submit">XÁC NHẬN ĐẶT HÀNG (COD)</button>
                </form>
            </div>

            <div class="col">
                <!-- Box COD -->
                <div id="box-cod" class="cod-card">
                    <h3 style="color: #fbbf24; margin-bottom: 10px;">THANH TOÁN KHI NHẬN HÀNG</h3>
                    <p>Nhân viên shipper sẽ giao đồ uống tận nơi và thu tiền mặt trực tiếp.</p>
                    <p style="font-size: 1.1em; color: #10b981; margin-top: 15px;">
                        Tổng tiền: <strong><?php echo number_format($total_amount, 0, ',', '.'); ?> VNĐ</strong>
                    </p>
                </div>

                <!-- Box Chuyển khoản QR cá nhân từ file images/qr.jpg -->
                <div id="box-online" class="qr-card" style="display: none;">
                    <h3 style="margin-bottom: 5px; color: #10b981;">QUÉT MÃ QR THANH TOÁN</h3>
                    <p style="margin-top:0; font-size:0.9em; color:#94a3b8;">Sử dụng ứng dụng ngân hàng để quét mã:</p>
                    
                    <!-- Hiển thị ảnh QR cá nhân của bạn -->
                    <img src="images/qr.jpg" alt="Mã QR Thanh Toán" onerror="this.src='https://via.placeholder.com/200?text=QR+Code'">
                    
                    <p style="font-size: 1.1em; color: #fbbf24; margin-bottom: 5px; margin-top: 10px;">
                        Số tiền: <strong><?php echo number_format($total_amount, 0, ',', '.'); ?> VNĐ</strong>
                    </p>
                    <div style="font-size: 0.9em; color: #cbd5e1; text-align: left; background: #1e293b; padding: 10px; border-radius: 6px; margin-top: 10px;">
                        <p style="margin: 0 0 5px 0;"><strong>Chủ TK:</strong> HOANG DUC MANH</p>
                        <p style="margin: 0 0 5px 0;"><strong>Số ĐT:</strong> 0927807588</p>
                        <p style="margin: 0;"><strong>Nội dung:</strong> Thanh toan don hang FreshDrink</p>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function togglePayment(method) {
                var boxCod = document.getElementById('box-cod');
                var boxOnline = document.getElementById('box-online');
                var btnSubmit = document.getElementById('btn-submit');

                if (method === 'online') {
                    boxCod.style.display = 'none';
                    boxOnline.style.display = 'block';
                    btnSubmit.innerText = 'XÁC NHẬN ĐÃ CHUYỂN KHOẢN';
                } else {
                    boxCod.style.display = 'block';
                    boxOnline.style.display = 'none';
                    btnSubmit.innerText = 'XÁC NHẬN ĐẶT HÀNG (COD)';
                }
            }
        </script>

    <?php endif; ?>

</body>
</html>