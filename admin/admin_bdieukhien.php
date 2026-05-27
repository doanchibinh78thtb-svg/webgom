<?php
// FILE: admin_bdieukhien.php (Bảng điều khiển quản trị trung tâm)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../connect.php';
global $conn;

// 1. KIỂM TRA PHÂN QUYỀN: Chỉ cho phép tài khoản có vai trò 'admin' hoặc 'staff' vào trang này
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['vai_tro'], ['admin', 'staff'])) {
    header("Location: ../dangnhap.php?error=unauthorized");
    exit();
}

$current_page = basename($_SERVER['PHP_SELF']);

// --- XỬ LÝ CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG NHANH BẰNG GET ---
if (isset($_GET['update_id']) && isset($_GET['new_status'])) {
    $id_dh = intval($_GET['update_id']);
    $status_moi = trim($_GET['new_status']);
    
    $stmt_up = $conn->prepare("UPDATE donhang SET trangthai = ? WHERE id = ?");
    $stmt_up->bind_param("si", $status_moi, $id_dh);
    $stmt_up->execute();
    
    header("Location: admin_bdieukhien.php?status=update_success");
    exit();
}

// 2. TRUY VẤN SỐ LIỆU THỐNG KÊ (KPI Cards)
$res_total_orders = $conn->query("SELECT COUNT(*) as total FROM donhang");
$total_orders = $res_total_orders->fetch_assoc()['total'] ?? 0;

$res_revenue = $conn->query("SELECT SUM(tongtien) as total_rev FROM donhang WHERE trangthai = 'Đã thanh toán'");
$total_revenue = $res_revenue->fetch_assoc()['total_rev'] ?? 0;

$res_pending = $conn->query("SELECT COUNT(*) as total_pend FROM donhang WHERE trangthai = 'Mới'");
$total_pending = $res_pending->fetch_assoc()['total_pend'] ?? 0;

// 3. LẤY DANH SÁCH TOÀN BỘ ĐƠN HÀNG TRÊN HỆ THỐNG
$sql_all_dh = "SELECT * FROM donhang ORDER BY id DESC";
$result_dh = $conn->query($sql_all_dh);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Quản Trị Mộc - Bảng Điều Khiển</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --sidebar-width: 260px; --mau-admin-chinh: #2C3E50; --mau-accent: #1ABC9C; --mau-nen: #F8F9FA; --mau-chu: #333333; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: var(--mau-nen); color: var(--mau-chu); display: flex; min-height: 100vh; }
        .sidebar { width: var(--sidebar-width); background: var(--mau-admin-chinh); color: white; padding: 25px 15px; position: fixed; height: 100vh; }
        .sidebar-brand { text-align: center; font-size: 20px; font-weight: bold; margin-bottom: 35px; padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); color: var(--mau-accent); }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li { margin-bottom: 8px; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; color: #ECF0F1; text-decoration: none; padding: 12px 15px; border-radius: 6px; font-size: 15px; transition: 0.2s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(255,255,255,0.1); color: var(--mau-accent); font-weight: 600; }
        .main-content { margin-left: var(--sidebar-width); flex: 1; padding: 30px; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; align-items: center; justify-content: space-between; border-left: 5px solid #ccc; }
        .stat-card.card-revenue { border-left-color: #2ECC71; }
        .stat-card.card-orders { border-left-color: #3498DB; }
        .stat-card.card-pending { border-left-color: #E67E22; }
        .stat-title { font-size: 14px; color: #7F8C8D; text-transform: uppercase; font-weight: 600; }
        .stat-value { font-size: 24px; font-weight: bold; margin-top: 5px; color: #2C3E50; }
        .stat-icon { font-size: 36px; color: #BDC3C7; }
        .data-section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .section-header { font-size: 18px; font-weight: bold; margin-bottom: 20px; color: var(--mau-admin-chinh); display: flex; align-items: center; gap: 10px; }
        .admin-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
        .admin-table th { background: #F4F6F7; padding: 14px; color: #34495E; font-weight: 600; border-bottom: 2px solid #E2E8F0; }
        .admin-table td { padding: 14px; border-bottom: 1px solid #E2E8F0; vertical-align: middle; }
        .admin-table tr:hover { background: #FBFCFC; }
        .status-badge { padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: bold; display: inline-block; }
        .status-paid { background: #E8F8F5; color: #1ABC9C; }
        .status-new { background: #EBF5FB; color: #2980B9; }
        .btn-action { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; display: inline-flex; align-items: center; gap: 4px; cursor: pointer; border: none; }
        .btn-approve { background: #2ECC71; color: white; }
        .btn-approve:hover { background: #27AE60; }
        .logout-link { color: #E74C3C !important; font-weight: bold; }
    </style>
</head>
<body>
    
    <div class="sidebar">
        <div class="sidebar-brand"><i class="fas fa-tools"></i> BẢNG ĐIỀU KHIỂN</div>
        <ul class="sidebar-menu">
            <li>
                <a href="admin_bdieukhien.php" class="<?php echo $current_page == 'admin_bdieukhien.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i> Tổng quan hệ thống
                </a>
            </li>
            <li>
                <a href="admin_quanly_sanpham.php" class="<?php echo $current_page == 'admin_quanly_sanpham.php' ? 'active' : ''; ?>">
                    <i class="fas fa-boxes"></i> Kho sản phẩm gốm
                </a>
            </li>
            <li>
                <a href="admin_danhmuc.php" class="<?php echo $current_page == 'admin_danhmuc.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tags"></i> Quản lý danh mục
                </a>
            </li>
            <?php if (isset($_SESSION['vai_tro']) && $_SESSION['vai_tro'] === 'admin'): ?>
                <li>
                    <a href="admin_qlnv.php" class="<?php echo $current_page == 'admin_qlnv.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-cog"></i> Quản lý nhân viên
                    </a>
                </li>
            <?php endif; ?>
            <li><a href="../index.php" target="_blank"><i class="fas fa-store"></i> Xem trang chủ</a></li>
            <li style="margin-top: 100px;"><a href="../dangxuat.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="admin-header">
            <h2>Hệ Thống Thống Kê & Xử Lý Đơn Hàng</h2>
            <div style="font-size: 14px; color:#555;">
                Xin chào: <strong style="color:var(--mau-admin-chinh);"><?php echo htmlspecialchars($_SESSION['ho_ten'] ?? 'Quản trị viên'); ?></strong> 
                <span style="background:#1ABC9C; color:white; padding:2px 8px; border-radius:10px; font-size:11px; margin-left:5px; font-weight:bold;">
                    <?php echo strtoupper($_SESSION['vai_tro']); ?>
                </span>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card card-revenue">
                <div>
                    <div class="stat-title">Doanh Thu QR Thành Công</div>
                    <div class="stat-value"><?php echo number_format($total_revenue, 0, ',', '.'); ?>đ</div>
                </div>
                <div class="stat-icon"><i class="fas fa-wallet" style="color:#2ECC71;"></i></div>
            </div>
            <div class="stat-card card-orders">
                <div>
                    <div class="stat-title">Tổng Đơn Đã Phát Sinh</div>
                    <div class="stat-value"><?php echo $total_orders; ?> đơn</div>
                </div>
                <div class="stat-icon"><i class="fas fa-shopping-cart" style="color:#3498DB;"></i></div>
            </div>
            <div class="stat-card card-pending">
                <div>
                    <div class="stat-title">Đơn Mới Chờ Xử Lý</div>
                    <div class="stat-value"><?php echo $total_pending; ?> đơn</div>
                </div>
                <div class="stat-icon"><i class="fas fa-clock" style="color:#E67E22;"></i></div>
            </div>
        </div>

        <div class="data-section">
            <div class="section-header"><i class="fas fa-list-alt"></i> Danh Sách Lộ Trình Đơn Hàng Mới Nhất</div>
            
            <?php if ($result_dh && $result_dh->num_rows > 0): ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Mã ĐH</th>
                            <th>Khách Hàng nhận</th>
                            <th>Số Điện Thoại</th>
                            <th>Địa Chỉ Nhận</th>
                            <th>Tổng Tiền</th>
                            <th>Hình Thức</th>
                            <th>Trạng Thái</th>
                            <th>Hành ĐỘng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($dh = $result_dh->fetch_assoc()): ?>
                            <tr>
                                <td style="font-weight: bold; color:var(--mau-admin-chinh);">#<?php echo $dh['id']; ?></td>
                                <td style="font-weight: 600;"><?php echo htmlspecialchars($dh['hoten']); ?></td>
                                <td><?php echo htmlspecialchars($dh['sdt']); ?></td>
                                <td style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlspecialchars($dh['diachi']); ?>">
                                    <?php echo htmlspecialchars($dh['diachi']); ?>
                                </td>
                                <td style="font-weight: bold; color: red;"><?php echo number_format($dh['tongtien'], 0, ',', '.'); ?>đ</td>
                                <td>
                                    <span style="font-size: 13px; font-weight: 500;">
                                        <?php echo ($dh['loai_dh'] === 'Online') ? '⚡ QR PayOS' : '📦 Ship COD'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($dh['trangthai'] === 'Đã thanh toán'): ?>
                                        <span class="status-badge status-paid"><i class="fas fa-check-circle"></i> Đã nổ tiền</span>
                                    <?php else: ?>
                                        <span class="status-badge status-new"><i class="fas fa-spinner fa-spin"></i> Chờ xử lý</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($dh['trangthai'] !== 'Đã thanh toán'): ?>
                                        <a href="admin_bdieukhien.php?update_id=<?php echo $dh['id']; ?>&new_status=Đã%20thanh%20toán" class="btn-action btn-approve" onclick="return confirm('Đức có chắc chắn xác nhận đơn hàng này đã thu được tiền mặt thành công không?')">
                                            <i class="fas fa-check"></i> Duyệt thu
                                        </a>
                                    <?php else: ?>
                                        <span style="color:#aaa; font-size:12px;"><i class="fas fa-lock"></i> Hoàn tất</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 40px 0;">Chưa có dữ liệu đơn hàng nào phát sinh trên hệ thống.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('status') === 'update_success') {
        Swal.fire({
            icon: 'success',
            title: 'Cập nhật trạng thái thành công!',
            text: 'Dữ liệu doanh thu thu được đã được gộp thẳng vào Ví tổng bảng điều khiển!',
            timer: 2000,
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
        }).then(() => {
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }
    </script>
</body>
</html>