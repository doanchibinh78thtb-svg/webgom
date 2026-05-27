<?php
// FILE: connect.php (Bản làm mới hoàn toàn)

$host = "127.0.0.1";
$user = "root";
$pass = "";
$db   = "quanly_gomsu"; // Tên cơ sở dữ liệu mới cho đồ án gốm sứ

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset("utf8mb4"); 
} catch (mysqli_sql_exception $e) {
    die("<h3 style='color:red; font-family:Arial;'>LỖI KẾT NỐI DATABASE: " . $e->getMessage() . "</h3>");
}

// KHỞI ĐỘNG HỆ THỐNG LƯU TRỮ SESSION
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/** * 
 * @var mysqli $conn 
 */
global $conn;

// HÀM KIỂM TRA ĐỊA CHỈ IP TÁC NGHIỆP TẠI CỬA HÀNG (Dùng cho cổng POS)
function isAtShop() {
    $shop_ips = ['127.0.0.1', '::1', '192.168.1.100']; 
    return in_array($_SERVER['REMOTE_ADDR'], $shop_ips);
}
?>