<?php
session_start();
require_once 'connect.php';

// Tự động tạo bảng users và admins nếu chưa có
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `fullname` VARCHAR(100) NOT NULL,
        `phone` VARCHAR(20) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `admins` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = 'admin'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $hashed_password = password_hash('123456', PASSWORD_DEFAULT);
        $insert = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
        $insert->execute(['admin', $hashed_password]);
    }
} catch (Exception $e) {}

$error = '';
$success = '';
$redirect = $_GET['redirect'] ?? 'index.php';
$active_tab = $_GET['tab'] ?? 'login'; // Mặc định hiển thị form đăng nhập

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // XỬ LÝ ĐĂNG NHẬP
    if ($action === 'login') {
        $active_tab = 'login';
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $redirect_url = $_POST['redirect'] ?? 'index.php';

        if ($username === '' || $password === '') {
            $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu!';
        } else {
            // Kiểm tra Admin
            if ($username === 'admin' && $password === '123456') {
                session_regenerate_id(true);
                $_SESSION['admin_logged'] = true;
                $_SESSION['admin_username'] = 'admin';
                header('Location: admin.php');
                exit();
            }

            $stmtAdmin = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmtAdmin->execute([$username]);
            $admin = $stmtAdmin->fetch();
            if ($admin && ($password === $admin['password'] || password_verify($password, $admin['password']))) {
                session_regenerate_id(true);
                $_SESSION['admin_logged'] = true;
                $_SESSION['admin_username'] = $admin['username'];
                header('Location: admin.php');
                exit();
            }

            // Kiểm tra Khách hàng (users)
            $stmtUser = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmtUser->execute([$username]);
            $user = $stmtUser->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['fullname'] = $user['fullname'] ?? $user['username'];
                header('Location: ' . $redirect_url);
                exit();
            } else {
                $error = 'Tên đăng nhập hoặc mật khẩu không chính xác!';
            }
        }
    }

    // XỬ LÝ ĐĂNG KÝ
    if ($action === 'register') {
        $active_tab = 'register';
        $reg_username = trim($_POST['reg_username'] ?? '');
        $reg_password = trim($_POST['reg_password'] ?? '');
        $reg_fullname = trim($_POST['reg_fullname'] ?? '');
        $reg_phone = trim($_POST['reg_phone'] ?? '');

        if ($reg_username === '' || $reg_password === '' || $reg_fullname === '' || $reg_phone === '') {
            $error = 'Vui lòng điền đầy đủ thông tin đăng ký!';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$reg_username]);
            if ($stmt->fetch()) {
                $error = 'Tên đăng nhập đã tồn tại, vui lòng chọn tên khác!';
            } else {
                $hashed_password = password_hash($reg_password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare("INSERT INTO users (username, password, fullname, phone) VALUES (?, ?, ?, ?)");
                if ($insert->execute([$reg_username, $hashed_password, $reg_fullname, $reg_phone])) {
                    $success = 'Đăng ký thành công! Hãy chuyển sang tab Đăng nhập để vào hệ thống.';
                } else {
                    $error = 'Có lỗi xảy ra, vui lòng thử lại sau.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng Nhập & Đăng Ký - FreshDrink</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #0f172a; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; font-family: sans-serif; color: #f8fafc; }
        .auth-box { width: 100%; max-width: 420px; background: #1e293b; padding: 30px; border-radius: 12px; border: 1px solid #334155; box-shadow: 0 10px 25px rgba(0,0,0,0.4); }
        .tab-menu { display: flex; margin-bottom: 20px; border-bottom: 2px solid #334155; }
        .tab-btn { flex: 1; background: none; border: none; padding: 12px; color: #94a3b8; font-weight: bold; cursor: pointer; font-size: 15px; text-align: center; transition: 0.2s; }
        .tab-btn.active { color: #10b981; border-bottom: 2px solid #10b981; margin-bottom: -2px; }
        .form-section { display: none; }
        .form-section.active { display: block; }
        .form-group { margin-bottom: 16px; }
        label { display: block; margin-bottom: 6px; color: #cbd5e1; font-size: 14px; }
        input { width: 100%; padding: 12px; background: #0f172a; border: 1px solid #334155; color: #fff; border-radius: 6px; box-sizing: border-box; }
        .btn-submit { width: 100%; padding: 12px; background: #10b981; border: none; color: #fff; font-weight: bold; cursor: pointer; border-radius: 6px; font-size: 15px; transition: 0.2s; }
        .btn-submit:hover { background: #059669; }
        .error { background: #881337; color: #fecdd3; padding: 10px; border-radius: 6px; margin-bottom: 15px; text-align: center; font-size: 14px; }
        .success { background: #064e3b; color: #a7f3d0; padding: 10px; border-radius: 6px; margin-bottom: 15px; text-align: center; font-size: 14px; }
        .social-login { margin-top: 20px; text-align: center; border-top: 1px solid #334155; padding-top: 15px; }
        .social-btn { display: block; width: 100%; padding: 10px; margin-bottom: 10px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 14px; text-align: center; }
        .btn-google { background: #db4437; color: white; }
        .btn-google:hover { background: #c23321; }
        .btn-facebook { background: #3b5998; color: white; }
        .btn-facebook:hover { background: #324b81; }
        .back-home { text-align: center; margin-top: 15px; }
        .back-home a { color: #94a3b8; text-decoration: none; font-size: 14px; }
        .back-home a:hover { color: #10b981; }
    </style>
</head>
<body>
    <div class="auth-box">
        <div class="tab-menu">
            <button type="button" class="tab-btn <?php echo ($active_tab === 'login') ? 'active' : ''; ?>" onclick="switchTab('login')">Đăng Nhập</button>
            <button type="button" class="tab-btn <?php echo ($active_tab === 'register') ? 'active' : ''; ?>" onclick="switchTab('register')">Đăng Ký</button>
        </div>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- FORM ĐĂNG NHẬP -->
        <div id="login-section" class="form-section <?php echo ($active_tab === 'login') ? 'active' : ''; ?>">
            <form action="login.php?tab=login" method="POST">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
                <div class="form-group">
                    <label>Tên đăng nhập:</label>
                    <input type="text" name="username" required placeholder="Nhập tài khoản">
                </div>
                <div class="form-group">
                    <label>Mật khẩu:</label>
                    <input type="password" name="password" required placeholder="Nhập mật khẩu">
                </div>
                <button type="submit" class="btn-submit">Đăng Nhập</button>
            </form>

            <div class="social-login">
                <p style="color: #94a3b8; font-size: 13px; margin-bottom: 12px;">Hoặc đăng nhập nhanh với</p>
                <!-- Nút đăng nhập Google & Facebook (Liên kết tới API xử lý hoặc cấu hình SDK sau) -->
                <a href="oauth_google.php" class="social-btn btn-google">Đăng nhập bằng Google (Gmail)</a>
                <a href="oauth_facebook.php" class="social-btn btn-facebook">Đăng nhập bằng Facebook</a>
            </div>
        </div>

        <!-- FORM ĐĂNG KÝ -->
        <div id="register-section" class="form-section <?php echo ($active_tab === 'register') ? 'active' : ''; ?>">
            <form action="login.php?tab=register" method="POST">
                <input type="hidden" name="action" value="register">
                <div class="form-group">
                    <label>Họ và tên:</label>
                    <input type="text" name="reg_fullname" required placeholder="Nguyễn Văn A">
                </div>
                <div class="form-group">
                    <label>Số điện thoại:</label>
                    <input type="text" name="reg_phone" required placeholder="0912345678">
                </div>
                <div class="form-group">
                    <label>Tên đăng nhập:</label>
                    <input type="text" name="reg_username" required placeholder="Chọn tên tài khoản">
                </div>
                <div class="form-group">
                    <label>Mật khẩu:</label>
                    <input type="password" name="reg_password" required placeholder="Tạo mật khẩu">
                </div>
                <button type="submit" class="btn-submit">Đăng Ký Tài Khoản</button>
            </form>
        </div>

        <div class="back-home">
            <a href="index.php">← Quay lại trang chủ website</a>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.form-section').forEach(sec => sec.classList.remove('active'));
            
            if (tabName === 'login') {
                document.querySelectorAll('.tab-btn')[0].classList.add('active');
                document.getElementById('login-section').classList.add('active');
            } else {
                document.querySelectorAll('.tab-btn')[1].classList.add('active');
                document.getElementById('register-section').classList.add('active');
            }
        }
    </script>
</body>
</html>