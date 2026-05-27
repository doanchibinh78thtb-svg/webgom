<?php
// FILE: admin/admin_qlnv.php (Trang Quản Lý Nhân Sự Tối Mật - Chỉ ADMIN tối cao được vào)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../connect.php';
global $conn;

// 1. 🔒 LƯỚI ĐIỆN BẢO MẬT: Chặn đứng mọi tài khoản không phải ADMIN tối cao
if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] !== 'admin') {
    header("Location: admin_bdieukhien.php?error=admin_only");
    exit();
}

$current_page = basename($_SERVER['PHP_SELF']);

// --- XỬ LÝ HÀNH ĐỘNG 1: THÊM NHÂN VIÊN MỚI ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_staff') {
    $hoten = trim($_POST['hoten']);
    $email = trim($_POST['email']);
    $matkhau = trim($_POST['matkhau']); 
    $vai_tro = trim($_POST['vai_tro']); // 'staff' hoặc 'admin'

    // Mã hóa mật khẩu (Đức check xem đồ án đang dùng md5 hay password_hash nhé, anh để tạm md5 cho phổ thông)
    $matkhau_mahoa = md5($matkhau);

    // Kiểm tra xem email này đã tồn tại trong hệ thống chưa
    $stmt_check = $conn->prepare("SELECT id FROM quantri WHERE email = ?");
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    if ($stmt_check->get_result()->num_rows > 0) {
        header("Location: admin_qlnv.php?status=email_exist");
        exit();
    }

    // Tiến hành chèn nhân sự mới vào database
    $stmt_add = $conn->prepare("INSERT INTO quantri (hoten, email, matkhau, vai_tro) VALUES (?, ?, ?, ?)");
    $stmt_add->bind_param("ssss", $hoten, $email, $matkhau_mahoa, $vai_tro);
    if ($stmt_add->execute()) {
        header("Location: admin_qlnv.php?status=add_success");
        exit();
    }
}

// --- XỬ LÝ HÀNH ĐỘNG 2: ĐỔI VAI TRÒ NHANH (NÂNG / HẠ CẤP QUYỀN) ---
if (isset($_GET['change_id']) && isset($_GET['role'])) {
    $id_tk = intval($_GET['change_id']);
    $role_moi = trim($_GET['role']);

    // Không cho phép tự hạ quyền của chính bản thân sếp Đức đang đăng nhập
    if ($id_tk === intval($_SESSION['user_id'])) {
        header("Location: admin_qlnv.php?status=self_harm_error");
        exit();
    }

    $stmt_role = $conn->prepare("UPDATE quantri SET vai_tro = ? WHERE id = ?");
    $stmt_role->bind_param("si", $role_moi, $id_tk);
    if ($stmt_role->execute()) {
        header("Location: admin_qlnv.php?status=update_success");
        exit();
    }
}

// --- XỬ LÝ HÀNH ĐỘNG 3: XÓA TÀI KHOẢN NHÂN SỰ ---
if (isset($_GET['delete_id'])) {
    $id_xoa = intval($_GET['delete_id']);

    // Tuyệt đối không cho phép tự xóa chính mình
    if ($id_xoa === intval($_SESSION['user_id'])) {
        header("Location: admin_qlnv.php?status=self_harm_error");
        exit();
    }

    $stmt_del = $conn->prepare("DELETE FROM quantri WHERE id = ?");
    $stmt_del->bind_param("i", $id_xoa);
    if ($stmt_del->execute()) {
        header("Location: admin_qlnv.php?status=delete_success");
        exit();
    }
}

// 2. TRUY VẤN LẤY TOÀN BỘ TÀI KHOẢN TRÊN HỆ THỐNG ĐỂ QUẢN LÝ
$result_tk = $conn->query("SELECT id, hoten, email, vai_tro FROM quantri ORDER BY vai_tro ASC, id DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Nhân Sự - Admin Tối Cao</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --sidebar-width: 260px; --mau-admin-chinh: #2C3E50; --mau-accent: #1ABC9C; --mau-nen: #F8F9FA; --mau-chu: #333333; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: var(--mau-nen); color: var(--mau-chu); display: flex; min-height: 100vh; }
        
        /* SIDEBAR ĐỒNG BỘ */
        .sidebar { width: var(--sidebar-width); background: var(--mau-admin-chinh); color: white; padding: 25px 15px; position: fixed; height: 100vh; }
        .sidebar-brand { text-align: center; font-size: 20px; font-weight: bold; margin-bottom: 35px; padding-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); color: var(--mau-accent); }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li { margin-bottom: 8px; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; color: #ECF0F1; text-decoration: none; padding: 12px 15px; border-radius: 6px; font-size: 15px; transition: 0.2s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(255,255,255,0.1); color: var(--mau-accent); font-weight: 600; }
        .logout-link { color: #E74C3C !important; font-weight: bold; }

        /* NỘI DUNG CHÍNH */
        .main-content { margin-left: var(--sidebar-width); flex: 1; padding: 30px; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
        
        /* GRID LAYOUT */
        .manager-grid { display: grid; grid-template-columns: 330px 1fr; gap: 25px; align-items: start; }
        .card-box { background: white; padding: 22px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .card-title { font-size: 16px; font-weight: bold; margin-bottom: 18px; color: var(--mau-admin-chinh); display: flex; align-items: center; gap: 8px; border-bottom: 1px solid #eee; padding-bottom: 8px; }
        
        /* FORMS */
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #555; }
        .form-control { width: 100%; padding: 10px 12px; border: 1px solid #DDD; border-radius: 5px; font-size: 14px; outline: none; background: white; }
        .form-control:focus { border-color: var(--mau-accent); }
        .btn-submit { width: 100%; padding: 12px; background: #2980b9; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; transition: 0.2s; margin-top: 10px; }
        .btn-submit:hover { background: #1f618d; }

        /* TABLES */
        .admin-table { width: 100%; border-collapse: collapse; font-size: 14px; text-align: left; }
        .admin-table th { background: #F4F6F7; padding: 12px; color: #34495E; font-weight: 600; border-bottom: 2px solid #E2E8F0; }
        .admin-table td { padding: 12px; border-bottom: 1px solid #E2E8F0; vertical-align: middle; }
        
        /* BADGES */
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; text-transform: uppercase; display: inline-block; }
        .badge-admin { background: #FADBD8; color: #C0392B; }
        .badge-staff { background: #D4EFDF; color: #1E8449; }
        .badge-user { background: #E5E7E9; color: #5D6D7E; }

        /* BUTTONS */
        .btn-action { text-decoration: none; font-size: 12px; padding: 4px 8px; border-radius: 4px; font-weight: 600; margin-right: 3px; display: inline-block; border: 1px solid transparent; transition: 0.2s; }
        .btn-promote { background: #EBF5FB; color: #2980B9; border-color: #AED6F1; }
        .btn-promote:hover { background: #2980B9; color: white; }
        .btn-demote { background: #FEF9E7; color: #F39C12; border-color: #F9E79F; }
        .btn-demote:hover { background: #F39C12; color: white; }
        .btn-delete { background: #FDEDEC; color: #E74C3C; border-color: #FADBD8; }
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
            <h2>Quản Trị Nhân Sự & Phân Quyền Hệ Thống</h2>
            <div style="font-size: 14px;">Quyền hạn: <strong style="color:var(--mau-accent);"><?php echo strtoupper($_SESSION['vai_tro']); ?></strong></div>
        </div>

        <div class="manager-grid">
            <div class="card-box">
                <div class="card-title"><i class="fas fa-user-plus"></i> Cấp tài khoản mới</div>
                <form action="admin_qlnv.php" method="POST">
                    <input type="hidden" name="action" value="add_staff">
                    
                    <div class="form-group">
                        <label>Họ và tên nhân sự</label>
                        <input type="text" name="hoten" class="form-control" placeholder="Ví dụ: Đinh Anh Đức" required>
                    </div>

                    <div class="form-group">
                        <label>Địa chỉ Email đăng nhập</label>
                        <input type="email" name="email" class="form-control" placeholder="Ví dụ: duc@gmail.com" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Mật khẩu khởi tạo</label>
                        <input type="password" name="matkhau" class="form-control" placeholder="Nhập mật khẩu bí mật" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Chức vụ / Quyền hạn</label>
                        <select name="vai_tro" class="form-control" required>
                            <option value="staff">Nhân viên kho (Staff)</option>
                            <option value="admin">Quản trị viên tối cao (Admin)</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-submit"><i class="fas fa-shield-alt"></i> Khởi tạo nhân sự</button>
                </form>
            </div>

            <div class="card-box">
                <div class="card-title"><i class="fas fa-users-cog"></i> Danh sách tài khoản hệ thống (<?php echo $result_tk->num_rows; ?> tài khoản)</div>
                
                <?php if ($result_tk && $result_tk->num_rows > 0): ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Họ và Tên</th>
                                <th>Email</th>
                                <th>Quyền Hạn</th>
                                <th>Thay đổi quyền nhanh</th>
                                <th>Tác vụ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($tk = $result_tk->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-weight: 600; color:#2C3E50;">
                                        <i class="fas fa-user-circle" style="color:#bdc3c7; margin-right: 5px;"></i>
                                        <?php echo htmlspecialchars($tk['hoten']); ?>
                                        <?php if(intval($tk['id']) === intval($_SESSION['user_id'])) echo ' <small style="color:#95a5a6;">(Bạn)</small>'; ?>
                                    </td>
                                    <td><code><?php echo htmlspecialchars($tk['email']); ?></code></td>
                                    <td>
                                        <?php if ($tk['vai_tro'] === 'admin'): ?>
                                            <span class="badge badge-admin"><i class="fas fa-crown"></i> Admin</span>
                                        <?php elseif ($tk['vai_tro'] === 'staff'): ?>
                                            <span class="badge badge-staff"><i class="fas fa-user-shield"></i> Staff</span>
                                        <?php else: ?>
                                            <span class="badge badge-user"><i class="fas fa-user"></i> User</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if(intval($tk['id']) !== intval($_SESSION['user_id'])): ?>
                                            <?php if ($tk['vai_tro'] === 'user'): ?>
                                                <a href="admin_qlnv.php?change_id=<?php echo $tk['id']; ?>&role=staff" class="btn-action btn-promote" title="Nâng cấp lên Nhân viên"><i class="fas fa-arrow-up"></i> Lên Staff</a>
                                            <?php elseif ($tk['vai_tro'] === 'staff'): ?>
                                                <a href="admin_qlnv.php?change_id=<?php echo $tk['id']; ?>&role=admin" class="btn-action btn-promote" style="background:#FEF5E7; color:#D35400; border-color:#F5CBA7;" title="Nâng cấp lên Admin"><i class="fas fa-crown"></i> Lên Admin</a>
                                                <a href="admin_qlnv.php?change_id=<?php echo $tk['id']; ?>&role=user" class="btn-action btn-demote" title="Hạ cấp xuống khách hàng thường"><i class="fas fa-arrow-down"></i> Hạ xuống User</a>
                                            <?php elseif ($tk['vai_tro'] === 'admin'): ?>
                                                <a href="admin_qlnv.php?change_id=<?php echo $tk['id']; ?>&role=staff" class="btn-action btn-demote" title="Hạ cấp xuống Nhân viên"><i class="fas fa-arrow-down"></i> Hạ xuống Staff</a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="font-size:12px; color:#aaa;"><i class="fas fa-lock"></i> Đang sở hữu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if(intval($tk['id']) !== intval($_SESSION['user_id'])): ?>
                                            <a href="admin_qlnv.php?delete_id=<?php echo $tk['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Đức có chắc chắn muốn trục xuất và xóa vĩnh viễn tài khoản nhân sự này không?')">
                                                <i class="fas fa-user-times"></i> Xóa
                                            </a>
                                        <?php else: ?>
                                            <span style="font-size:12px; color:#aaa;">Không thể xóa</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #999; padding: 40px 0;">Hệ thống chưa ghi nhận bất cứ tài khoản nào.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status');
    if (status === 'add_success') {
        Swal.fire({ icon: 'success', title: 'Khởi tạo thành công!', text: 'Nhân sự mới đã được cấp quyền truy cập hệ thống quản trị!', timer: 2000, showConfirmButton: false, toast: true, position: 'top-end' });
    } else if (status === 'update_success') {
        Swal.fire({ icon: 'success', title: 'Cập nhật quyền hạn thành công!', text: 'Vai trò tài khoản đã được điều phối lại chính xác!', timer: 2000, showConfirmButton: false, toast: true, position: 'top-end' });
    } else if (status === 'delete_success') {
        Swal.fire({ icon: 'warning', title: 'Đã trục xuất nhân sự!', text: 'Tài khoản người dùng đã bị xóa vĩnh viễn khỏi hệ thống!', timer: 2000, showConfirmButton: false, toast: true, position: 'top-end' });
    } else if (status === 'email_exist') {
        Swal.fire({ icon: 'error', title: 'Lỗi trùng lặp!', text: 'Địa chỉ Email này đã có người đăng ký sử dụng từ trước!', confirmButtonColor: '#2980b9' });
    } else if (status === 'self_harm_error') {
        Swal.fire({ icon: 'error', title: 'Hành động bị cấm!', text: 'Đức bro không thể tự xóa hoặc tự hạ quyền tối cao của chính mình nhé!', confirmButtonColor: '#C0392B' });
    }
    if (status) { window.history.replaceState({}, document.title, window.location.pathname); }
    </script>
</body>
</html>