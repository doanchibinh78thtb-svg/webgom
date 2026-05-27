<?php
// FILE: admin/admin_quanly_sanpham.php (Trang Quản Lý Sản Phẩm - Đã sửa lỗi đồng bộ danh mục)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../connect.php';
global $conn;

// 1. BẢO MẬT: Chỉ admin hoặc staff mới có quyền vào kho
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['vai_tro'], ['admin', 'staff'])) {
    header("Location: ../dangnhap.php?error=unauthorized");
    exit();
}

$current_page = basename($_SERVER['PHP_SELF']);

// --- XỬ LÝ THÊM SẢN PHẨM MỚI ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $ten = trim($_POST['ten']);
    $gia = intval($_POST['gia']);
    $chatlieu = trim($_POST['chatlieu']);
    $xuatsu = trim($_POST['xuatsu']);
    $id_danhmuc = intval($_POST['id_danhmuc']);
    
    // Xử lý upload ảnh vào thư mục images/ ngoài gốc
    $hinhanh = "";
    if (isset($_FILES['hinhanh']) && $_FILES['hinhanh']['error'] === 0) {
        $ten_file_anh = time() . '_' . basename($_FILES['hinhanh']['name']);
        $duong_dan_upload = '../images/' . $ten_file_anh;
        
        if (!is_dir('../images')) {
            mkdir('../images', 0777, true);
        }
        
        if (move_uploaded_file($_FILES['hinhanh']['tmp_name'], $duong_dan_upload)) {
            $hinhanh = $ten_file_anh;
        }
    }

    $stmt = $conn->prepare("INSERT INTO sanpham (ten, gia, chatlieu, xuatsu, hinhanh, id_danhmuc) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sisssi", $ten, $gia, $chatlieu, $xuatsu, $hinhanh, $id_danhmuc);
    
    if ($stmt->execute()) {
        header("Location: admin_quanly_sanpham.php?status=add_success");
        exit();
    }
}

// --- XỬ LÝ XÓA SẢN PHẨM ---
if (isset($_GET['delete_id'])) {
    $id_xoa = intval($_GET['delete_id']);
    
    $stmt_img = $conn->prepare("SELECT hinhanh FROM sanpham WHERE id = ?");
    $stmt_img->bind_param("i", $id_xoa);
    $stmt_img->execute();
    $res_img = $stmt_img->get_result()->fetch_assoc();
    if (!empty($res_img['hinhanh']) && file_exists('../images/' . $res_img['hinhanh'])) {
        unlink('../images/' . $res_img['hinhanh']);
    }

    $stmt_del = $conn->prepare("DELETE FROM sanpham WHERE id = ?");
    $stmt_del->bind_param("i", $id_xoa);
    if ($stmt_del->execute()) {
        header("Location: admin_quanly_sanpham.php?status=delete_success");
        exit();
    }
}

// LẤY DANH SÁCH DANH MỤC ĐỂ ĐỔ VÀO Ô SELECT
$list_danhmuc = $conn->query("SELECT * FROM danhmuc ORDER BY id DESC");

// 🔥 ĐÃ CẬP NHẬT ĐỒNG BỘ: Chọn cột danhmuc.tendanhmuc qua LEFT JOIN để hiển thị chuẩn
$sql_sp = "SELECT sanpham.*, danhmuc.ten 
           FROM sanpham 
           LEFT JOIN danhmuc ON sanpham.id_danhmuc = danhmuc.id 
           ORDER BY sanpham.id DESC";
$result_sp = $conn->query($sql_sp);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Kho Gốm Sứ - Admin</title>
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
        .logout-link { color: #E74C3C !important; font-weight: bold; }

        .main-content { margin-left: var(--sidebar-width); flex: 1; padding: 30px; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
        
        .manager-grid { display: grid; grid-template-columns: 320px 1fr; gap: 25px; align-items: start; }
        .card-box { background: white; padding: 22px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .card-title { font-size: 16px; font-weight: bold; margin-bottom: 18px; color: var(--mau-admin-chinh); display: flex; align-items: center; gap: 8px; border-bottom: 1px solid #eee; padding-bottom: 8px; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #555; }
        .form-control { width: 100%; padding: 10px 12px; border: 1px solid #DDD; border-radius: 5px; font-size: 14px; outline: none; background: white; }
        .form-control:focus { border-color: var(--mau-accent); }
        .btn-submit { width: 100%; padding: 12px; background: #8B5A2B; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; transition: 0.2s; margin-top: 10px; }
        .btn-submit:hover { background: #6E4720; }

        .admin-table { width: 100%; border-collapse: collapse; font-size: 14px; text-align: left; }
        .admin-table th { background: #F4F6F7; padding: 12px; color: #34495E; font-weight: 600; border-bottom: 2px solid #E2E8F0; }
        .admin-table td { padding: 12px; border-bottom: 1px solid #E2E8F0; vertical-align: middle; }
        .img-preview { width: 55px; height: 55px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; background: #eee; }
        
        /* 🔥 FIX LỖI VỠ CHỮ NÚT XÓA TÁC PHẨM TRONG BẢNG */
        .btn-delete { color: #E74C3C; text-decoration: none; font-weight: bold; font-size: 13px; padding: 6px 12px; border: 1px solid #FADBD8; border-radius: 4px; background: #FDEDEC; transition: 0.2s; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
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
            <h2>Kế Hoạch & Điều Phối Kho Tác Phẩm</h2>
            <div style="font-size: 14px;">Quyền hạn: <strong style="color:var(--mau-accent);"><?php echo strtoupper($_SESSION['vai_tro']); ?></strong></div>
        </div>

        <div class="manager-grid">
            <div class="card-box">
                <div class="card-title"><i class="fas fa-plus-circle"></i> Chế tác tác phẩm mới</div>
                
                <form action="admin_quanly_sanpham.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label>Tên tác phẩm gốm</label>
                        <input type="text" name="ten" class="form-control" placeholder="Ví dụ: Bình hút lộc men lam" required>
                    </div>

                    <div class="form-group">
                        <label>Phân loại danh mục</label>
                        <select name="id_danhmuc" class="form-control" required>
                            <option value="">-- Chọn danh mục gốm --</option>
                            <?php if ($list_danhmuc && $list_danhmuc->num_rows > 0): ?>
                                <?php while($dm = $list_danhmuc->fetch_assoc()): ?>
                                    <option value="<?php echo $dm['id']; ?>"><?php echo htmlspecialchars($dm['ten']); ?></option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Giá niêm yết (đđ)</label>
                        <input type="number" name="gia" class="form-control" placeholder="Ví dụ: 450000" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Loại men / Chất liệu</label>
                        <input type="text" name="chatlieu" class="form-control" placeholder="Ví dụ: Men rạn cổ, Gốm mộc..." required>
                    </div>
                    
                    <div class="form-group">
                        <label>Lò gốm xuất xứ</label>
                        <input type="text" name="xuatsu" class="form-control" placeholder="Ví dụ: Bát Tràng, Chu Đậu..." required>
                    </div>
                    
                    <div class="form-group">
                        <label>Hình ảnh thực tế tác phẩm</label>
                        <input type="file" name="hinhanh" class="form-control" accept="image/*" required>
                    </div>
                    
                    <button type="submit" class="btn-submit"><i class="fas fa-fire"></i> Khai lò nhập kho</button>
                </form>
            </div>

            <div class="card-box">
                <div class="card-title"><i class="fas fa-warehouse"></i> Danh sách tác phẩm lưu kho (<?php echo $result_sp->num_rows; ?> mẫu)</div>
                
                <?php if ($result_sp && $result_sp->num_rows > 0): ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Ảnh</th>
                                <th>Tên tác phẩm</th>
                                <th>Phân Loại</th> <th>Đơn giá</th>
                                <th>Dòng Men</th>
                                <th>Nơi chế tác</th>
                                <th>Tác vụ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($sp = $result_sp->fetch_assoc()): 
                                $src_anh = !empty($sp['hinhanh']) ? '../images/' . $sp['hinhanh'] : 'https://via.placeholder.com/100';
                            ?>
                                <tr>
                                    <td><img src="<?php echo $src_anh; ?>" class="img-preview" alt="Gốm"></td>
                                    <td style="font-weight: 600; color:#2C3E50;"><?php echo htmlspecialchars($sp['ten']); ?></td>
                                    
                                    <td style="font-weight: 500; color:#1ABC9C;">
                                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($sp['ten'] ?? 'Chưa phân loại'); ?>
                                    </td>
                                    
                                    <td style="font-weight: bold; color:#E67E22;"><?php echo number_format($sp['gia'], 0, ',', '.'); ?>đ</td>
                                    <td><span style="background:#EBF5FB; color:#2980B9; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:500;"><?php echo htmlspecialchars($sp['chatlieu']); ?></span></td>
                                    <td><?php echo htmlspecialchars($sp['xuatsu']); ?></td>
                                    <td>
                                        <a href="admin_quanly_sanpham.php?delete_id=<?php echo $sp['id']; ?>" class="btn-delete" onclick="return confirm('Đức có chắc chắn muốn đập bỏ, xóa vĩnh viễn mẫu gốm sứ này khỏi kho không?')">
                                            <i class="fas fa-trash-alt"></i> Xóa
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #999; padding: 40px 0;">Kho hàng hiện tại đang trống rỗng!</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status');
    if (status === 'add_success') {
        Swal.fire({ icon: 'success', title: 'Đã nhập kho sản phẩm!', text: 'Tác phẩm mới đã phân loại và sẵn sàng mở bán!', timer: 2000, showConfirmButton: false, toast: true, position: 'top-end' });
    } else if (status === 'delete_success') {
        Swal.fire({ icon: 'warning', title: 'Đã xóa sản phẩm!', text: 'Mẫu gốm sứ đã được gỡ bỏ khỏi kho dữ liệu thành công!', timer: 2000, showConfirmButton: false, toast: true, position: 'top-end' });
    }
    if (status) { window.history.replaceState({}, document.title, window.location.pathname); }
    </script>
</body>
</html>