<?php
// FILE: admin/admin_danhmuc.php (Trang Quản Lý Danh Mục Gốm Sứ - Đã đồng bộ Sidebar)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../connect.php';
global $conn;

// 1. BẢO MẬT: Chỉ admin hoặc staff mới có quyền cấu hình danh mục
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['vai_tro'], ['admin', 'staff'])) {
    header("Location: ../dangnhap.php?error=unauthorized");
    exit();
}

$current_page = basename($_SERVER['PHP_SELF']);

// --- XỬ LÝ THÊM DANH MỤC MỚI ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_category') {
    $ten = trim($_POST['ten']);
    $mota = trim($_POST['mota']);
    
    if (!empty($ten)) {
        $stmt = $conn->prepare("INSERT INTO danhmuc (ten, mota) VALUES (?, ?)");
        $stmt->bind_param("ss", $ten, $mota);
        if ($stmt->execute()) {
            header("Location: admin_danhmuc.php?status=add_success");
            exit();
        }
    }
}

// --- XỬ LÝ XÓA DANH MỤC ---
if (isset($_GET['delete_id'])) {
    $id_xoa = intval($_GET['delete_id']);
    
    // Kiểm tra xem danh mục này có đang chứa sản phẩm nào không để tránh lỗi liên kết dữ liệu
    $check_sp = $conn->prepare("SELECT id FROM sanpham WHERE id_danhmuc = ? LIMIT 1");
    $check_sp->bind_param("i", $id_xoa);
    $check_sp->execute();
    $res_check = $check_sp->get_result();
    
    if ($res_check->num_rows > 0) {
        header("Location: admin_danhmuc.php?status=delete_error_has_products");
        exit();
    } else {
        $stmt_del = $conn->prepare("DELETE FROM danhmuc WHERE id = ?");
        $stmt_del->bind_param("i", $id_xoa);
        if ($stmt_del->execute()) {
            header("Location: admin_danhmuc.php?status=delete_success");
            exit();
        }
    }
}

// 2. TRUY VẤN LẤY TOÀN BỘ DANH MỤC HIỆN CÓ
$res_dm = $conn->query("SELECT * FROM danhmuc ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Danh Mục Gốm - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --sidebar-width: 260px; --mau-admin-chinh: #2C3E50; --mau-accent: #1ABC9C; --mau-nen: #F8F9FA; --mau-chu: #333333; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: var(--mau-nen); color: var(--mau-chu); display: flex; min-height: 100vh; }
        
        /* SIDEBAR ĐỒNG BỘ MÁY ĐỨC */
        .sidebar { width: var(--sidebar-width); background: var(--mau-admin-chinh); color: white; padding: 25px 15px; position: fixed; height: 100vh; }
        .sidebar-brand { text-align: center; font-size: 20px; font-weight: bold; margin-bottom: 35px; padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); color: var(--mau-accent); }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li { margin-bottom: 8px; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; color: #ECF0F1; text-decoration: none; padding: 12px 15px; border-radius: 6px; font-size: 15px; transition: 0.2s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(255,255,255,0.1); color: var(--mau-accent); font-weight: 600; }
        .logout-link { color: #E74C3C !important; font-weight: bold; }

        /* NỘI DUNG */
        .main-content { margin-left: var(--sidebar-width); flex: 1; padding: 30px; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
        
        /* GRID CHIA ĐÔI FORM - BẢNG */
        .manager-grid { display: grid; grid-template-columns: 320px 1fr; gap: 25px; align-items: start; }
        .card-box { background: white; padding: 22px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .card-title { font-size: 16px; font-weight: bold; margin-bottom: 18px; color: var(--mau-admin-chinh); display: flex; align-items: center; gap: 8px; border-bottom: 1px solid #eee; padding-bottom: 8px; }
        
        /* FORM STYLES */
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #555; }
        .form-control { width: 100%; padding: 10px 12px; border: 1px solid #DDD; border-radius: 5px; font-size: 14px; outline: none; }
        .form-control:focus { border-color: var(--mau-accent); }
        .btn-submit { width: 100%; padding: 12px; background: #b63342; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; transition: 0.2s; margin-top: 10px; }
        .btn-submit:hover { background: #91242F; }

        /* TABLE STYLES */
        .admin-table { width: 100%; border-collapse: collapse; font-size: 14px; text-align: left; }
        .admin-table th { background: #F4F6F7; padding: 12px; color: #34495E; font-weight: 600; border-bottom: 2px solid #E2E8F0; }
        .admin-table td { padding: 12px; border-bottom: 1px solid #E2E8F0; vertical-align: middle; }
        
        .btn-delete { color: #E74C3C; text-decoration: none; font-weight: bold; font-size: 13px; padding: 5px 10px; border: 1px solid #FADBD8; border-radius: 4px; background: #FDEDEC; transition: 0.2s; }
        .btn-delete:hover { background: #E74C3C; color: white; }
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
            <h2>Thiết Lập & Phân Tách Nhóm Cổ Vật</h2>
            <div style="font-size: 14px;">Quyền hạn: <strong style="color:var(--mau-accent);"><?php echo strtoupper($_SESSION['vai_tro']); ?></strong></div>
        </div>

        <div class="manager-grid">
            <div class="card-box">
                <div class="card-title"><i class="fas fa-plus-circle"></i> Thêm danh mục mới</div>
                <form action="admin_danhmuc.php" method="POST">
                    <input type="hidden" name="action" value="add_category">
                    
                    <div class="form-group">
                        <label>Tên nhóm danh mục</label>
                        <input type="text" name="ten" class="form-control" placeholder="Ví dụ: Ấm chén trà, Bình phong thủy..." required>
                    </div>
                    
                    <div class="form-group">
                        <label>Mô tả tóm tắt nhóm</label>
                        <textarea name="mota" class="form-control" rows="4" placeholder="Nhập vài dòng mô tả về chất gốm hoặc công dụng..." style="resize: none;"></textarea>
                    </div>
                    
                    <button type="submit" class="btn-submit"><i class="fas fa-plus"></i> Đắp thêm phân loại</button>
                </form>
            </div>

            <div class="card-box">
                <div class="card-title"><i class="fas fa-tags"></i> Các phân loại hiện có (<?php echo $res_dm->num_rows; ?> nhóm)</div>
                
                <?php if ($res_dm && $res_dm->num_rows > 0): ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th width="10%">Mã ID</th>
                                <th width="30%">Tên Nhóm Phân Loại</th>
                                <th>Ghi chú / Mô tả đặc điểm</th>
                                <th width="15%">Tác vụ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($dm = $res_dm->fetch_assoc()): ?>
                                <tr>
                                    <td><strong style="color: #7f8c8d;">#<?php echo $dm['id']; ?></strong></td>
                                    <td style="font-weight: 600; color:#2C3E50;"><i class="fas fa-folder-open" style="color: #F1C40F; margin-right: 5px;"></i> <?php echo htmlspecialchars($dm['ten']); ?></td>
                                    <td style="color: #555; font-size: 13px;"><?php echo htmlspecialchars($dm['mota'] ?: 'Chưa có mô tả cụ thể.'); ?></td>
                                    <td>
                                        <a href="admin_danhmuc.php?delete_id=<?php echo $dm['id']; ?>" class="btn-delete" onclick="return confirm(' có chắc muốn xóa bỏ nhóm phân loại này không?')">
                                            <i class="fas fa-trash-alt"></i> Xóa
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #999; padding: 40px 0;">Chưa có phân loại gốm sứ nào được khởi tạo!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status');
    if (status === 'add_success') {
        Swal.fire({ icon: 'success', title: 'Tạo danh mục thành công!', text: 'Phân loại mới đã sẵn sàng phục vụ khai lò sản phẩm!', timer: 2200, showConfirmButton: false, toast: true, position: 'top-end' });
    } else if (status === 'delete_success') {
        Swal.fire({ icon: 'warning', title: 'Đã xóa danh mục!', text: 'Nhóm phân loại gốm đã gỡ bỏ thành công!', timer: 2200, showConfirmButton: false, toast: true, position: 'top-end' });
    } else if (status === 'delete_error_has_products') {
        Swal.fire({ icon: 'error', title: 'Không thể xóa!', text: 'Danh mục này đang có sản phẩm thuộc về nó. Đức hãy xóa hoặc đổi danh mục của sản phẩm trước nhé bro!', confirmButtonColor: '#b63342' });
    }
    if (status) { window.history.replaceState({}, document.title, window.location.pathname); }
    </script>
</body>
</html>