<?php
require_once 'connect.php';

$message = '';
$message_type = 'danger';

if (isset($_POST['add_product'])) {
    // 1. Phê duyệt CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Xác thực yêu cầu thất bại (CSRF Token invalid)!");
    }

    // 2. Làm sạch và kiểm tra dữ liệu đầu vào
    $name = trim($_POST['name']);
    $category_id = intval($_POST['category_id']);
    $price = floatval($_POST['price']);
    $old_price = !empty($_POST['old_price']) ? floatval($_POST['old_price']) : NULL;
    $description = trim($_POST['description']);

    if (empty($name) || $price <= 0) {
        $message = "Vui lòng nhập tên đồ uống và giá bán hợp lệ!";
    } else {
        // 3. Xử lý Upload Ảnh Đồ Uống An Toàn
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['image']['tmp_name'];
            $fileName = $_FILES['image']['name'];
            $fileSize = $_FILES['image']['size'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            // Chỉ cho phép các định dạng ảnh hợp lệ
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $fileTmpPath);
            finfo_close($finfo);

            if ($fileSize > 5 * 1024 * 1024) { // Max 5MB
                $message = "File ảnh quá lớn! Vui lòng chọn file dưới 5MB.";
            } elseif (!in_array($fileExtension, $allowedExtensions) || !in_array($mimeType, $allowedMimeTypes)) {
                $message = "Cảnh báo bảo mật: Chỉ cho phép upload file hình ảnh (JPG, PNG, WEBP, GIF)!";
            } else {
                // Đổi tên file ngẫu nhiên nhằm tránh ghi đè & tấn công RCE
                $newFileName = md5(time() . bin2hex(random_bytes(5))) . '.' . $fileExtension;
                $uploadFileDir = 'images/';
                
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                
                $dest_path = $uploadFileDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    // 4. Lưu CSDL sử dụng PDO Prepared Statement (Chống SQLi)
                    $stmt = $pdo->prepare("INSERT INTO products (name, category_id, price, old_price, image, description) VALUES (?, ?, ?, ?, ?, ?)");
                    if ($stmt->execute([$name, $category_id, $price, $old_price, $dest_path, $description])) {
                        $message = "Thêm đồ uống mới thành công!";
                        $message_type = 'success';
                    } else {
                        $message = "Lỗi hệ thống khi thêm đồ uống!";
                    }
                } else {
                    $message = "Không thể lưu file ảnh tải lên!";
                }
            }
        } else {
            $message = "Vui lòng chọn hình ảnh sản phẩm hợp lệ!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm Đồ Uống Mới - FreshDrink Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #0f172a; color: #fff; padding: 20px; }
        .form-container { max-width: 550px; margin: 30px auto; background: #1e293b; padding: 25px; border-radius: 8px; border: 1px solid #334155; }
        h2 { text-align: center; color: #10b981; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #cbd5e1; }
        input, select, textarea { width: 100%; padding: 10px; background: #0f172a; border: 1px solid #334155; color: #fff; border-radius: 4px; }
        button { width: 100%; padding: 12px; background: #10b981; border: none; color: #fff; font-weight: bold; cursor: pointer; border-radius: 4px; }
        button:hover { background: #059669; }
        .msg { padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; }
        .msg.success { background: #065f46; color: #34d399; }
        .msg.danger { background: #881337; color: #fecdd3; }
        a { color: #fbbf24; text-decoration: none; display: inline-block; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>THÊM ĐỒ UỐNG MỚI</h2>
        <?php if ($message != ''): ?>
            <div class="msg <?php echo $message_type; ?>"><?php echo escape($message); ?></div>
        <?php endif; ?>
        
        <form action="" method="POST" enctype="multipart/form-data">
            <!-- CSRF Token -->
            <input type="hidden" name="csrf_token" value="<?php echo escape($_SESSION['csrf_token']); ?>">

            <div class="form-group">
                <label>Tên đồ uống:</label>
                <input type="text" name="name" required placeholder="Ví dụ: Trà Sữa Oolong Lài">
            </div>
            <div class="form-group">
                <label>Danh mục đồ uống:</label>
                <select name="category_id" required>
                    <option value="1">Cà Phê (1)</option>
                    <option value="2">Trà Sữa & Trà Trái Cây (2)</option>
                    <option value="3">Nước Ép & Sinh Tố (3)</option>
                    <option value="4">Đồ Uống Đá Xay (4)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Giá bán (VNĐ):</label>
                <input type="number" name="price" required placeholder="Ví dụ: 35000">
            </div>
            <div class="form-group">
                <label>Giá gốc (VNĐ):</label>
                <input type="number" name="old_price" placeholder="Ví dụ: 45000">
            </div>
            <div class="form-group">
                <label>Hình ảnh đồ uống (JPG, PNG, WEBP):</label>
                <input type="file" name="image" accept="image/*" required>
            </div>
            <div class="form-group">
                <label>Mô tả ngắn:</label>
                <textarea name="description" rows="3" placeholder="Nhập hương vị, thành phần chính..."></textarea>
            </div>
            <button type="submit" name="add_product">Thêm Đồ Uống</button>
        </form>
        <a href="admin.php">← Quay lại trang quản lý</a>
    </div>
</body>
</html>