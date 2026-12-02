<?php
require_once 'connect.php';

// Kiểm tra quyền Admin
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: login.php');
    exit();
}

$message = '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Lấy thông tin sản phẩm cần sửa
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    die("Sản phẩm không tồn tại!");
}

if (isset($_POST['update_product'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token không hợp lệ!");
    }

    $name = trim($_POST['name']);
    $category_id = intval($_POST['category_id']);
    $price = floatval($_POST['price']);
    $old_price = !empty($_POST['old_price']) ? floatval($_POST['old_price']) : NULL;
    $description = trim($_POST['description']);
    $image_folder = $product['image']; // Giữ ảnh cũ mặc định

    // Kiểm tra nếu có upload ảnh mới
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = md5(time() . bin2hex(random_bytes(5))) . '.' . $fileExtension;
            $uploadFileDir = 'images/';
            $dest_path = $uploadFileDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $image_folder = $dest_path;
            }
        }
    }

    // Cập nhật CSDL bằng Prepared Statement
    $update_stmt = $pdo->prepare("UPDATE products SET name = ?, category_id = ?, price = ?, old_price = ?, image = ?, description = ? WHERE id = ?");
    if ($update_stmt->execute([$name, $category_id, $price, $old_price, $image_folder, $description, $id])) {
        header("Location: admin.php?msg=updated");
        exit();
    } else {
        $message = "Lỗi khi cập nhật sản phẩm!";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa Đồ Uống - Admin FreshDrink</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #0f172a; color: #fff; padding: 20px; }
        .form-container { max-width: 550px; margin: 20px auto; background: #1e293b; padding: 25px; border-radius: 8px; border: 1px solid #334155; }
        h2 { text-align: center; color: #f59e0b; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #cbd5e1; }
        input, select, textarea { width: 100%; padding: 10px; background: #0f172a; border: 1px solid #334155; color: #fff; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #f59e0b; border: none; color: #000; font-weight: bold; cursor: pointer; border-radius: 4px; }
        button:hover { background: #d97706; }
        .msg { background: #881337; color: #fecdd3; padding: 10px; border-radius: 4px; margin-bottom: 15px; text-align: center; }
        a { color: #fbbf24; text-decoration: none; display: inline-block; margin-top: 15px; }
        .preview-img { width: 70px; height: 70px; object-fit: cover; border-radius: 4px; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>CẬP NHẬT ĐỒ UỐNG</h2>
        <?php if ($message != '') echo "<div class='msg'>" . escape($message) . "</div>"; ?>
        
        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo escape($_SESSION['csrf_token']); ?>">

            <div class="form-group">
                <label>Tên đồ uống:</label>
                <input type="text" name="name" required value="<?php echo escape($product['name']); ?>">
            </div>
            <div class="form-group">
                <label>Danh mục đồ uống:</label>
                <select name="category_id" required>
                    <option value="1" <?php echo ($product['category_id'] == 1) ? 'selected' : ''; ?>>Cà Phê (1)</option>
                    <option value="2" <?php echo ($product['category_id'] == 2) ? 'selected' : ''; ?>>Trà Sữa & Trà Trái Cây (2)</option>
                    <option value="3" <?php echo ($product['category_id'] == 3) ? 'selected' : ''; ?>>Nước Ép & Sinh Tố (3)</option>
                    <option value="4" <?php echo ($product['category_id'] == 4) ? 'selected' : ''; ?>>Đồ Uống Đá Xay (4)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Giá bán (VNĐ):</label>
                <input type="number" name="price" required value="<?php echo escape($product['price']); ?>">
            </div>
            <div class="form-group">
                <label>Giá gốc (VNĐ):</label>
                <input type="number" name="old_price" value="<?php echo escape($product['old_price']); ?>">
            </div>
            <div class="form-group">
                <label>Hình ảnh hiện tại:</label><br>
                <img src="<?php echo escape($product['image']); ?>" class="preview-img" alt="Ảnh sản phẩm"><br>
                <label style="margin-top: 8px;">Chọn ảnh mới thay thế (nếu muốn đổi):</label>
                <input type="file" name="image" accept="image/*">
            </div>
            <div class="form-group">
                <label>Mô tả ngắn:</label>
                <textarea name="description" rows="3"><?php echo escape($product['description']); ?></textarea>
            </div>
            <button type="submit" name="update_product">Lưu Thay Đổi</button>
        </form>
        <a href="admin.php">← Quay lại trang quản lý</a>
    </div>
</body>
</html>