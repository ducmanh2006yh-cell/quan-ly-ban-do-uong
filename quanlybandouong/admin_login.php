<?php
session_start();
require_once 'connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Tài khoản admin cố định
    if ($username === 'admin' && $password === '123456') {
        session_regenerate_id(true);
        $_SESSION['admin_logged'] = true;
        $_SESSION['admin_username'] = 'admin';
        header('Location: admin.php');
        exit();
    } else {
        $error = 'Tên đăng nhập hoặc mật khẩu quản trị không chính xác!';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng Nhập Quản Trị - FreshDrink</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #0f172a; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; font-family: sans-serif; color: #f8fafc; }
        .login-box { width: 100%; max-width: 400px; background: #1e293b; padding: 30px; border-radius: 12px; border: 1px solid #334155; box-shadow: 0 10px 25px rgba(0,0,0,0.4); }
        h2 { text-align: center; color: #10b981; margin-bottom: 25px; }
        .form-group { margin-bottom: 18px; }
        label { display: block; margin-bottom: 6px; color: #cbd5e1; font-size: 14px; }
        input { width: 100%; padding: 12px; background: #0f172a; border: 1px solid #334155; color: #fff; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #10b981; border: none; color: #fff; font-weight: bold; cursor: pointer; border-radius: 6px; font-size: 15px; transition: 0.2s; }
        button:hover { background: #059669; }
        .error { background: #881337; color: #fecdd3; padding: 10px; border-radius: 6px; margin-bottom: 15px; text-align: center; font-size: 14px; }
        .back-home { text-align: center; margin-top: 15px; }
        .back-home a { color: #94a3b8; text-decoration: none; font-size: 14px; }
        .back-home a:hover { color: #10b981; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>QUẢN TRỊ VIÊN ĐĂNG NHẬP</h2>
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form action="" method="POST">
            <div class="form-group">
                <label>Tên đăng nhập:</label>
                <input type="text" name="username" required placeholder="Nhập admin">
            </div>
            <div class="form-group">
                <label>Mật khẩu:</label>
                <input type="password" name="password" required placeholder="Nhập 123456">
            </div>
            <button type="submit">Đăng Nhập Quản Trị</button>
        </form>
        <div class="back-home">
            <a href="index.php">← Quay lại trang chủ website</a>
        </div>
    </div>
</body>
</html>