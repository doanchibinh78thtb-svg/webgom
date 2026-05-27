<?php
//bdieukhien.php (Bảng điều khiển Nhân viên - Staff)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Vì file nằm trong thư mục con admin/, cần nhảy ra ngoài bằng ../ để kết nối CSDL
require_once '../connect.php';
global $conn;

// 1. KIỂM TRA PHÂN QUYỀN: Chỉ cho phép tài khoản có vai trò 'staff' vào trang này
if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] !== 'staff') {
    header("Location: ../dangnhap.php?error=unauthorized");
    exit();
}

// --- XỬ LÝ CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG NHANH BẰNG GET ---
if (isset($_GET['update_id']) && isset($_GET['new_status'])) {
    $id_dh = intval($_GET['update_id']);
    $status_moi = trim($_GET['new_status']);
    
    // Nhân viên cập nhật trạng thái đơn hàng khi đi ship hoặc thu tiền hộ COD
    $stmt_up = $conn->prepare("UPDATE donhang SET trangthai = ? WHERE id = ?");
    $stmt_up->bind_param("si", $status_moi, $id_dh);
    $stmt_up->execute();
    
    header("Location: nv_bdieukhien.php?status=update_success");
    exit();
}

// 2. TRUY VẤN SỐ LIỆU THỐNG KÊ CƠ BẢN (Không truy vấn doanh thu tổng)
// Tổng số đơn hàng hệ thống
$res_total_orders = $conn->query("SELECT COUNT(*) as total FROM donhang");
$total_orders = $res_total_orders->fetch_assoc()['total'] ?? 0;

// Số đơn hàng mới đang chờ gói và xử lý
$res_pending = $conn->query("SELECT COUNT(*) as total_pend FROM donhang WHERE trangthai = 'Mới'");
$total_pending = $res_pending->fetch_assoc()['total_pend'] ?? 0;

// 3. LẤY DANH SÁCH ĐƠN HÀNG ĐỂ NHÂN VIÊN XỬ LÝ
$sql_all_dh = "SELECT * FROM donhang ORDER BY id DESC";
$result_dh = $conn->query($sql_all_dh);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Tác Nghiệp Nhân Viên - Gốm Sứ Mộc</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --sidebar-width: 260px;
            --mau-staff-chinh: #34495E; /* Màu xanh xám đá lịch sự */
            --mau-accent: #E67E22;       /* Cam đất gốm mộc */
            --mau-nen: #F8F9FA;
            --mau-chu: #333333;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: var(--mau-nen); color: var(--mau-chu); display: flex; min-height: 100vh; }
        
        /* SIDEBAR CHO NHÂN VIÊN */
        .sidebar { width: var(--sidebar-width); background: var(--mau-staff-chinh); color: white; padding: 25px 15px; position: fixed; height: 100vh; }
        .sidebar-brand { text-align: center; font-size: 18px; font-weight: bold; margin-bottom: 35px; padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); color: var(--mau-accent); }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li { margin-bottom: 8px; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; color: #ECF0F1; text-decoration: none; padding: 12px 15px; border-radius: 6px; font-size: 15px; transition: 0.2s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(255,255,255,0.1); color: var(--mau-accent); font-weight: 600; }
        
        /* CONTENT */
        .main-content { margin-left: var(--sidebar-width); flex: 1; padding: 30px; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
        
        /* CARDS GRID (Đã bóc gỡ thẻ doanh thu tài chính) */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; align-items: center; justify-content: space-between; border-left: 5px solid #ccc; }
        .stat-card.card-orders { border-left-color: #3498DB; }
        .stat-card.card-pending { border-left-color: #E67E22; }
        .stat-title { font-size: 14px; color: #7F8C8D; text-transform: uppercase; font-weight: 600; }
        .stat-value { font-size: 24px; font-weight: bold; margin-top: 5px; color: #2C3E50; }
        .stat-icon { font-size: 36px; color: #BDC3C7; }
        
        /* TABLE đơn hàng */
        .data-section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .section-header { font-size: 18px; font-weight: bold; margin-bottom: 20px; color: var(--mau-staff-chinh); display: flex; align-items: center; gap: 10px; }
        .admin-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
        .admin-table th { background: #F4F6F7; padding: 14px; color: #34495E; font-weight: 600; border-bottom: 2px solid #E2E8F0; }
        .admin-table td { padding: 14px; border-bottom: 1px solid #E2E8F0; vertical-align: middle; }
        .admin-table tr:hover { background: #FBFCFC; }
        
        .status-badge { padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: bold; display: inline-block; }
        .status-paid { background: #E8F8F5; color: #1ABC9C; }
        .status-new { background: #EBF5FB; color: #2980B9; }
        
        .btn-action { padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; display: inline-flex; align-items: center; gap: 4px; cursor: pointer; border: none; }
        .btn-approve { background: #E67E22; color: white; }
        .btn-approve:hover { background: #D35400; }
        .logout-link { color: #E74C3C !important; font-weight: bold; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand"><i class="fas fa-user-shield"></i> KHÔNG GIAN NHÂN VIÊN</div>
        <ul class="sidebar-menu">
            <li><a href="nv_bdieukhien.php" class="active"><i class="fas fa-tasks"></i> Đơn xử lý nghiệp vụ</a></li>
            <li><a href="#"><i class="fas fa-boxes"></i> Kiểm kho tác phẩm</a></li>
            <li style="margin-top: 100px;"><a href="../dangxuat.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Đăng xuất tác nghiệp</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="admin-header">
            <h2>Bảng Phân Phối & Xác Minh Đơn Hàng</h2>
            <div style="font-size: 14px; color:#555;">
                Nhân viên trực ca: <strong style="color:var(--mau-staff-chinh);"><?php echo htmlspecialchars($_SESSION['ho_ten'] ?? 'Nhân viên'); ?></strong> 
                <span style="background:#E67E22; color:white; padding:2px 8px; border-radius:10px; font-size:11px; margin-left:5px; font-weight:bold;">
                    <?php echo strtoupper($_SESSION['vai_tro']); ?>
                </span>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card card-orders">
                <div>
                    <div class="stat-title">Toàn Bộ Đơn Trên Hệ Thống</div>
                    <div class="stat-value"><?php echo $total_orders; ?> đơn</div>
                </div>
                <div class="stat-icon"><i class="fas fa-shopping-cart" style="color:#3498DB;"></i></div>
            </div>
            <div class="stat-card card-pending">
                <div>
                    <div class="stat-title">Đơn Cần Đóng Gói / Giao Nhận</div>
                    <div class="stat-value"><?php echo $total_pending; ?> đơn</div>
                </div>
                <div class="stat-icon"><i class="fas fa-box-open" style="color:#E67E22;"></i></div>
            </div>
        </div>

        <div class="data-section">
            <div class="section-header"><i class="fas fa-shipping-fast"></i> Lịch Trình Giao Nhận Đồ Gốm</div>
            
            <?php if ($result_dh && $result_dh->num_rows > 0): ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Mã ĐH</th>
                            <th>Khách Nhận Hàng</th>
                            <th>Số Điện Thoại</th>
                            <th>Địa Chỉ Giao Đồ</th>
                            <th>Tổng Tiền Thu</th>
                            <th>Hình Thức</th>
                            <th>Trạng Thái</th>
                            <th>Tác Vụ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($dh = $result_dh->fetch_assoc()): ?>
                            <tr>
                                <td style="font-weight: bold; color:var(--mau-staff-chinh);">#<?php echo $dh['id']; ?></td>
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
                                        <span class="status-badge status-paid"><i class="fas fa-check-circle"></i> Đã hoàn tất</span>
                                    <?php else: ?>
                                        <span class="status-badge status-new"><i class="fas fa-clock"></i> Chờ đi ship</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($dh['trangthai'] !== 'Đã thanh toán'): ?>
                                        <a href="nv_bdieukhien.php?update_id=<?php echo $dh['id']; ?>&new_status=Đã%20thanh%20toán" class="btn-action btn-approve" onclick="return confirm('Bạn có chắc chắn đơn này đã giao thành công và thu đủ tiền mặt COD không?')">
                                            <i class="fas fa-truck-loading"></i> Giao xong
                                        </a>
                                    <?php else: ?>
                                        <span style="color:#aaa; font-size:12px;"><i class="fas fa-lock"></i> Đã chốt đơn</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 40px 0;">Hệ thống chưa ghi nhận đơn hàng nào cần đi ship.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('status') === 'update_success') {
        Swal.fire({
            icon: 'success',
            title: 'Đã cập nhật trạng thái giao hàng!',
            text: 'Đơn hàng đã được đánh dấu hoàn thành an toàn!',
            timer: 1800,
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