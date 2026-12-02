<?php
require_once 'connect.php';

// Kiểm tra quyền đăng nhập Admin (Bảo vệ tuyến đường)
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: login.php');
    exit();
}

// Xử lý Xóa sản phẩm an toàn bằng POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Lỗi bảo mật CSRF token!");
    }

    $delete_id = intval($_POST['delete_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$delete_id]);
        header("Location: admin.php?msg=deleted");
        exit();
    } catch (PDOException $e) {
        $error = "Không thể xóa sản phẩm do vướng dữ liệu liên quan!";
    }
}

// Lấy danh sách sản phẩm
try {
    $stmt = $pdo->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
    $error = "Lỗi tải dữ liệu sản phẩm.";
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trang Quản Trị Admin - FreshDrink</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { font-family: Arial, sans-serif; background: #0f172a; color: #f8fafc; margin: 0; padding: 20px; }
        .admin-container { max-width: 1100px; margin: 0 auto; background: #1e293b; padding: 25px; border-radius: 8px; border: 1px solid #334155; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #334155; padding-bottom: 15px; margin-bottom: 20px; }
        .btn { padding: 8px 16px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block; cursor: pointer; border: none; }
        .btn-add { background: #10b981; color: white; }
        .btn-home { background: #64748b; color: white; margin-right: 10px; }
        .btn-edit { background: #f59e0b; color: white; margin-right: 5px; }
        .btn-delete { background: #ef4444; color: white; }
        .btn-logout { background: #b91c1c; color: white; margin-left: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #334155; padding: 12px; text-align: center; }
        th { background-color: #0f172a; color: #10b981; }
        tr:nth-child(even) { background-color: rgba(255,255,255,0.02); }
        img.prod-img { width: 55px; height: 55px; object-fit: cover; border-radius: 6px; }
        .alert { padding: 10px 15px; margin-bottom: 15px; border-radius: 4px; }
        .alert-success { background: #065f46; color: #34d399; }
        .alert-danger { background: #881337; color: #fecdd3; }
    </style>
</head>
<body>

<div class="admin-container">
    <div class="admin-header">
        <h2>QUẢN TRỊ HỆ THỐNG ĐỒ UỐNG (Xin chào: <?php echo escape($_SESSION['admin_username']); ?>)</h2>
        <div>
            <a href="index.php" class="btn btn-home">Xem Website</a>
            <a href="add_product.php" class="btn btn-add">+ Thêm Món Mới</a>
            <a href="logout.php" class="btn btn-logout" onclick="return confirm('Bạn có muốn đăng xuất?');">Đăng Xuất</a>
        </div>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
        <div class="alert alert-success">Đã xóa sản phẩm thành công!</div>
    <?php elseif (isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
        <div class="alert alert-success">Cập nhật sản phẩm thành công!</div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo escape($error); ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Hình ảnh</th>
                <th>Tên đồ uống</th>
                <th>Danh mục</th>
                <th>Giá bán</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $item): ?>
                    <tr>
                        <td><?php echo escape($item['id']); ?></td>
                        <td>
                            <img src="<?php echo escape($item['image'] ?? 'images/default-drink.jpg'); ?>" class="prod-img" alt="Ảnh">
                        </td>
                        <td style="text-align: left; font-weight: bold;"><?php echo escape($item['name']); ?></td>
                        <td><?php echo escape($item['cat_name'] ?? 'Chưa phân loại'); ?></td>
                        <td style="color: #fbbf24; font-weight: bold;">
                            <?php echo number_format($item['price'] ?? 0, 0, ',', '.'); ?> đ
                        </td>
                        <td>
                            <a href="edit_product.php?id=<?php echo intval($item['id']); ?>" class="btn btn-edit">Sửa</a>
                            <form action="admin.php" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này không?');" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo escape($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="delete_id" value="<?php echo intval($item['id']); ?>">
                                <button type="submit" class="btn btn-delete">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">Chưa có sản phẩm nào trong cơ sở dữ liệu.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>