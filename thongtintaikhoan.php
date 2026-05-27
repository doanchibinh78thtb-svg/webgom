<?php
// FILE: thongtintaikhoan.php (Bản Đầy Đủ: Đồng bộ giao diện Menu + Biến màu sắc + Đồng bộ Giỏ hàng PHP)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';
global $conn;

// Kiểm tra xem người dùng đã đăng nhập chưa, nếu chưa bắt quay về trang chủ đăng nhập
if (!isset($_SESSION['user_id']) || $_SESSION['vai_tro'] !== 'client') {
    header("Location: index.php?error=require_login");
    exit();
}

$id_kh = intval($_SESSION['user_id']);

// 1. LẤY THÔNG TIN TÀI KHOẢN KHÁCH HÀNG
$res_kh = $conn->query("SELECT hoten, sdt, diachi, email, tendangnhap FROM khachhang WHERE id = $id_kh");
$khachhang = $res_kh->fetch_assoc();

// 2. LẤY DANH SÁCH LỊCH SỬ ĐƠN HÀNG CỦA KHÁCH HÀNG NÀY
$sql_dh = "SELECT * FROM donhang WHERE idkhachhang = $id_kh ORDER BY id DESC";
$res_dh = $conn->query($sql_dh);

// Đón nhận các trạng thái thông báo từ URL trả về
$status = $_GET['status'] ?? '';

// --- ĐỒNG BỘ GIỎ HÀNG: Trích xuất mảng Session PHP dịch sang chuỗi JSON đổ xuống Front-end ---
$cart_json = '[]';
if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    $cart_json = json_encode(array_values($_SESSION['cart']), JSON_UNESCAPED_UNICODE);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tài Khoản Của Tôi - Gốm Sứ Mộc</title>
    <link rel="stylesheet" href="st.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        /* ĐỒNG BỘ CSS VARIABLES: Khớp nối hệ thống màu sắc Linen cao cấp từ st.css */
        :root {
            --mau-dat-set: #8B4513;     
            --mau-dat-nung: #A0522D;    
            --mau-nen-kem: #FAF7F2;     
            --mau-chu-toi: #2C2C2C;     
            --mau-vang-tram: #D4AF37;   
            --mau-do-gia: #B22222;      
        }

        .profile-container { max-width: 1200px; margin: 40px auto; padding: 0 20px; display: flex; gap: 30px; }
        .profile-sidebar { flex: 1; background: #ffffff; padding: 25px; border-radius: 8px; border: 1px solid #E6DFD3; height: fit-content; }
        .profile-main { flex: 2.5; background: #ffffff; padding: 30px; border-radius: 8px; border: 1px solid #E6DFD3; }
        .section-title { color: var(--mau-dat-set); font-size: 18px; font-weight: 700; margin-bottom: 20px; padding-bottom: 8px; border-bottom: 2px solid #E6DFD3; }
        
        /* Đồ họa thông tin người dùng */
        .user-avatar-box { text-align: center; margin-bottom: 20px; }
        .user-avatar-box i { font-size: 70px; color: var(--mau-dat-set); }
        .user-info-text { margin-top: 10px; font-size: 14px; color: #555; line-height: 2; }
        .user-info-text strong { color: #333; }

        /* Bảng lịch sử đơn hàng */
        .order-table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px; }
        .order-table th { background: #FAF7F2; padding: 12px; border: 1px solid #E6DFD3; color: var(--mau-dat-set); text-align: left; }
        .order-table td { padding: 12px; border: 1px solid #E6DFD3; vertical-align: middle; }
        .order-table tr:hover { background: #fdfdfb; }
        
        /* Badge trạng thái */
        .badge { padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: bold; display: inline-block; }
        .badge-success { background: #e1f7ec; color: #219653; }
        .badge-pending { background: #ffe9e9; color: var(--mau-do-gia); }
        
        /* Nút thao tác nhanh */
        .btn-repay { background: var(--mau-dat-set); color: white; border: none; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; transition: 0.3s; display: inline-flex; align-items: center; gap: 4px; }
        .btn-repay:hover { background: var(--mau-dat-nung); }
        .logout-btn { display: block; width: 100%; text-align: center; background: #ea5455; color: white; padding: 10px; border-radius: 4px; text-decoration: none; font-weight: bold; margin-top: 25px; font-size: 14px; transition: 0.3s; }
        .logout-btn:hover { background: #bd3c3c; }
    </style>
</head>
<body>

    <script>
    (function() {
        const phpCartData = <?php echo $cart_json; ?>;
        if (phpCartData && phpCartData.length > 0) {
            localStorage.setItem('cart_guest', JSON.stringify(phpCartData));
        } else {
            localStorage.removeItem('cart_guest');
        }
    })();
    </script>

    <header>
        <div class="header-main">
            <a href="index.php" class="logo"><i class="fas fa-gopuram"></i> Gốm Sứ Mộc</a>
            <form action="index.php" method="GET" class="search-box">
                <input type="text" name="search" placeholder="Tìm tác phẩm gốm sứ...">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
            <div class="header-actions">
                <a href="checkout.php" class="action-btn cart-btn"><i class="fas fa-shopping-bag"></i><span id="cartCount">0</span></a>
                <a href="thongtintaikhoan.php" class="action-btn user-btn"><i class="fas fa-user-circle"></i> <span><?php echo htmlspecialchars($khachhang['hoten']); ?></span></a>
            </div>
        </div>
        
        <nav class="header-nav">
            <a href="index.php">Trang chủ</a>
            <a href="index.php#products">Sản phẩm trưng bày</a>
            <a href="#">Câu chuyện nghề</a>
            <a href="lienhe.php">Liên hệ tòa soạn</a>
        </nav>
    </header>

    <div class="profile-container">
        <div class="profile-sidebar">
            <div class="section-title"><i class="fas fa-id-card"></i> Hồ Sơ Cá Nhân</div>
            <div class="user-avatar-box">
                <i class="fas fa-user-circle"></i>
                <h3 style="margin-top: 10px; color:#333;"><?php echo htmlspecialchars($khachhang['hoten']); ?></h3>
                <span style="font-size: 12px; color:#888; background:#eee; padding:2px 8px; border-radius:10px;">Thành viên Mộc</span>
            </div>
            <div class="user-info-text">
                <div><i class="fas fa-user" style="width:20px;"></i> Tên đăng nhập: <strong><?php echo htmlspecialchars($khachhang['tendangnhap']); ?></strong></div>
                <div><i class="fas fa-envelope" style="width:20px;"></i> Hòm thư Email: <strong><?php echo htmlspecialchars($khachhang['email'] ?? 'Chưa cập nhật'); ?></strong></div>
                <div><i class="fas fa-phone" style="width:20px;"></i> Điện thoại: <strong><?php echo htmlspecialchars($khachhang['sdt'] ?? 'Chưa có'); ?></strong></div>
                <div><i class="fas fa-map-marker-alt" style="width:20px;"></i> Địa chỉ: <strong><?php echo htmlspecialchars($khachhang['diachi'] ?? 'Chưa có'); ?></strong></div>
            </div>
            <a href="dangxuat.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> ĐĂNG XUẤT TÀI KHOẢN</a>
        </div>

        <div class="profile-main">
            <div class="section-title"><i class="fas fa-history"></i> Lịch Sử Đơn Hàng Đã Đặt</div>
            
            <?php if ($res_dh && $res_dh->num_rows > 0): ?>
                <table class="order-table">
                    <thead>
                        <tr>
                            <th width="10%">Mã ĐH</th>
                            <th width="35%">Thông tin giao nhận</th>
                            <th width="15%">Tổng tiền</th>
                            <th width="15%">Hình thức</th>
                            <th width="15%">Trạng thái</th>
                            <th width="10%">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($dh = $res_dh->fetch_assoc()): ?>
                            <tr>
                                <td style="text-align: center; font-weight: bold; color: var(--mau-dat-set);">#<?php echo $dh['id']; ?></td>
                                <td>
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($dh['hoten']); ?> (<?php echo htmlspecialchars($dh['sdt']); ?>)</div>
                                    <div style="font-size: 12px; color:#666; margin-top:4px;"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($dh['diachi']); ?></div>
                                    <?php if(!empty($dh['ghichu'])): ?>
                                        <div style="font-size: 12px; color:brown; font-style:italic; margin-top:2px;">* Ý kiến: <?php echo htmlspecialchars($dh['ghichu']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight: bold; color: var(--mau-do-gia);"><?php echo number_format($dh['tongtien'], 0, ',', '.'); ?>đ</td>
                                <td>
                                    <span style="font-size:13px; font-weight:500;">
                                        <?php echo ($dh['loai_dh'] === 'Tại quầy') ? 'Tại quầy POS' : (($dh['loai_dh'] === 'Online') ? 'Quét QR PayOS' : 'Ship COD mặt'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($dh['trangthai'] === 'Đã thanh toán'): ?>
                                        <span class="badge badge-success"><i class="fas fa-check-circle"></i> Đã thanh toán</span>
                                    <?php else: ?>
                                        <span class="badge badge-pending"><i class="fas fa-clock"></i> Chờ nộp tiền</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($dh['trangthai'] === 'Mới' && $dh['loai_dh'] === 'Online'): ?>
                                        <button class="btn-repay" onclick="triggerRepayPayOS(<?php echo $dh['id']; ?>)">
                                            <i class="fas fa-qrcode"></i> Trả lại
                                        </button>
                                    <?php else: ?>
                                        <span style="color:#aaa; font-size:12px;">Xong</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 60px 0; color:#999;">
                    <i class="fas fa-box-open" style="font-size: 48px; margin-bottom: 15px; color:#ccc;"></i>
                    <p>Đức chưa đặt mua tác phẩm gốm sứ nào cả.</p>
                    <a href="index.php" style="color: var(--mau-dat-set); font-weight: bold; text-decoration: underline;">Ra trang chủ mua ngay bro!</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p> &copy; <?php echo date("Y"); ?> Gốm Sứ Mộc. Giữ gìn hồn cốt tinh hoa Việt Nam.</p>
    </footer>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Cập nhật số đếm bong bóng trên Header từ kho LocalStorage
        let localCart = JSON.parse(localStorage.getItem('cart_guest')) || [];
        let badge = document.getElementById('cartCount');
        if(badge) badge.innerText = localCart.reduce((sum, item) => sum + parseInt(item.quantity || 1), 0);

        // Bắn popup thông báo SweetAlert2 dựa theo trạng thái đơn hàng trên URL
        const urlParams = new URLSearchParams(window.location.search);
        const currentStatus = urlParams.get('status');

        if (currentStatus === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Thanh toán thành công!',
                text: 'Cổng ngân hàng PayOS đã ghi nhận giao dịch. Đơn hàng gốm sứ của Đức đang được chuẩn bị đóng gói xốp bảo vệ!',
                confirmButtonColor: '#8B5A2B'
            }).then(() => {
                window.history.replaceState({}, document.title, window.location.pathname);
            });
        } else if (currentStatus === 'success_cod') {
            Swal.fire({
                icon: 'success',
                title: 'Đặt hàng thành công (COD)!',
                text: 'Đơn hàng ship mặt đã ghi nhận vào hệ thống. Nghệ nhân Mộc sẽ sớm liên hệ xác nhận giao hàng cho bạn!',
                confirmButtonColor: '#8B5A2B'
            }).then(() => {
                window.history.replaceState({}, document.title, window.location.pathname);
            });
        }

        // Tạo link hóa đơn quét mã QR mới tinh qua file payos.php
        window.triggerRepayPayOS = function(orderId) {
            Swal.fire({
                title: 'Đang kết nối cổng ngân hàng...',
                text: 'Vui lòng đợi trong giây lát để hệ thống tạo mã QR quét mới',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            fetch('payos.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ order_id: orderId })
            })
            .then(res => res.json())
            .then(data => {
                Swal.close();
                if (data.status === 'success') {
                    window.location.href = data.redirect_url;
                } else {
                    Swal.fire('Lỗi kết nối', data.message, 'error');
                }
            })
            .catch(err => {
                Swal.close();
                Swal.fire('Thất bại', 'Không thể liên kết đến máy chủ cổng PayOS!', 'error');
            });
        }
    });
    </script>
</body>
</html>