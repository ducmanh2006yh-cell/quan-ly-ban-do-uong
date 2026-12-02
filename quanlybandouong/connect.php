<?php
// connect.php - Kết nối cơ sở dữ liệu PDO an toàn

$debug = true;

// Tự nhận biết đang chạy ở máy (XAMPP) hay trên hosting
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);

if ($isLocal) {
    // Cấu hình trên máy (XAMPP)
    $host     = 'localhost';
    $dbname   = 'beverage_db';
    $username = 'root';
    $password = '';
} else {
    // Cấu hình chuẩn xác theo tài khoản if0_43332379 trong ảnh của bạn
    $host     = 'sql202.infinityfree.com';
    $dbname   = 'if0_43332379_beverage_db';
    $username = 'if0_43332379';
    $password = 'DÁN_MẬT_KHẨU_VỪA_COPY_VÀO_ĐÂY'; // Bấm nút copy ở mục MYSQL PASSWORD trên InfinityFree rồi dán vào đây
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // Tắt giả lập prepared statement để tăng tính bảo mật SQLi
    ]);
} catch (PDOException $e) {
    error_log("Lỗi kết nối CSDL: " . $e->getMessage());
    if ($debug) {
        die("Lỗi kết nối: " . htmlspecialchars($e->getMessage()));
    }
    die("Dịch vụ hiện tại đang bảo trì, vui lòng quay lại sau!");
}

// Cấu hình Session an toàn
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Khởi tạo CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Hàm hỗ trợ chống XSS
function escape($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>