<?php
// FILE: tkadmin.php
require_once 'connect.php';
/** @var mysqli $conn */
global $conn;

// Giả lập quyền admin để test (Khi nào làm xong trang đăng nhập thì bỏ dòng dưới)
$_SESSION['vai_tro'] = 'admin'; $_SESSION['hoten'] = 'Đinh Anh Đức';

// Bảo mật trang Admin
if (!isset($_SESSION['vai_tro']) || $_SESSION['vai_tro'] !== 'admin') {
    header("Location: dangnhap.php");
    exit;
}

$act = isset($_GET['act']) ? $_GET['act'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hệ thống Quản trị Gốm Sứ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { display: flex; min-height: 100vh; background-color: #f4f6f9; color: #333; }
        .sidebar { width: 260px; background-color: #b63342; color: white; padding-top: 20px; box-shadow: 2px 0 5px rgba(0,0,0,0.1); }
        .sidebar h3 { text-align: center; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 15px; font-size: 18px; }
        .sidebar a { display: block; color: #f2f2f2; padding: 14px 20px; text-decoration: none; font-size: 15px; transition: 0.2s; }
        .sidebar a:hover, .sidebar a.active { background-color: rgba(255,255,255,0.15); border-left: 5px solid #fff; color: white; }
        .sidebar a i { margin-right: 12px; width: 20px; text-align: center; }
        .main-content { flex: 1; padding: 30px; overflow-y: auto; }
        .top-bar { display: flex; justify-content: flex-end; padding-bottom: 15px; border-bottom: 1px solid #e0e0e0; margin-bottom: 25px; font-size: 14px; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h3><i class="fas fa-gopuram"></i> QUẢN TRỊ GỐM SỨ</h3>
        <a href="tkadmin.php?act=dashboard" class="<?php echo $act == 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-home"></i>Tổng quan</a>
        <a href="tkadmin.php?act=categories" class="<?php echo $act == 'categories' ? 'active' : ''; ?>"><i class="fas fa-boxes"></i>Danh mục gốm</a>
        <a href="tkadmin.php?act=products" class="<?php echo $act == 'products' ? 'active' : ''; ?>"><i class="fas fa-vases"></i>Sản phẩm gốm</a>
        <a href="tkadmin.php?act=orders" class="<?php echo $act == 'orders' ? 'active' : ''; ?>"><i class="fas fa-receipt"></i>Đơn hàng</a>
        <a href="tkadmin.php?act=baocao" class="<?php echo $act == 'baocao' ? 'active' : ''; ?>"><i class="fas fa-chart-bar"></i>Báo cáo doanh thu</a>
        <a href="dangxuat.php" style="margin-top: 40px; color: #ffbcbc;"><i class="fas fa-sign-out-alt"></i>Đăng xuất</a>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <span>Xin chào, <i class="fas fa-user-shield"></i> <b><?php echo $_SESSION['hoten']; ?></b> (Admin)</span>
        </div>

        <?php
        // Gọi file xử lý tương ứng sạch sẽ, không lo sai path
        switch ($act) {
            case 'dashboard':
                echo "<h2>Chào mừng Đức đến với Hệ thống quản lý gốm sứ hoàn toàn mới!</h2><p style='margin-top:10px; color:#666;'>Hệ thống hoạt động ổn định, mã nguồn sạch 100%.</p>";
                break;
            case 'categories':
                if (file_exists('admin/admin_danhmuc.php')) include 'admin/admin_danhmuc.php';
                break;
            case 'products':
                if (file_exists('admin/admin_products.php')) include 'admin/admin_products.php';
                break;
            default:
                echo "<h3>Trang chức năng đang được xây dựng...</h3>";
                break;
        }
        ?>
    </div>
</body>
</html>