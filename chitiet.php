<?php
// FILE: chitiet.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';
global $conn;

$id_sp = isset($_GET['id']) ? intval($_GET['id']) : 0;
$sanpham = null;
$result_rel = null;

if ($id_sp > 0) {
    // 1. LẤY THÔNG TIN SẢN PHẨM CHÍNH
    $sql = "SELECT * FROM sanpham WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_sp);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $sanpham = $result->fetch_assoc();
        $anh_sp = !empty($sanpham['hinhanh']) ? 'images/' . $sanpham['hinhanh'] : 'https://via.placeholder.com/600x600?text=Gom+Su';
        $formatPrice = number_format($sanpham['gia'], 0, ',', '.') . 'đ';
        $ten_sp = htmlspecialchars($sanpham['ten']);
        $id_danhmuc = $sanpham['id_danhmuc'];

        // 2. LẤY 4 SẢN PHẨM LIÊN QUAN (Cùng danh mục, khác ID hiện tại)
        $sql_related = "SELECT * FROM sanpham WHERE id_danhmuc = ? AND id != ? ORDER BY id DESC LIMIT 4";
        $stmt_rel = $conn->prepare($sql_related);
        $stmt_rel->bind_param("ii", $id_danhmuc, $id_sp);
        $stmt_rel->execute();
        $result_rel = $stmt_rel->get_result();

    } else {
        die("<h2 style='text-align:center; padding: 50px; color:#c92a2a;'>Rất tiếc! Tác phẩm này không tồn tại.</h2>");
    }
} else {
    die("<h2 style='text-align:center; padding: 50px; color:#c92a2a;'>Đường dẫn không hợp lệ!</h2>");
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $ten_sp; ?> - Gốm Sứ Mộc</title>
    <link rel="stylesheet" href="st.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="background: #FAF7F2;">

    <header>
        <div class="header-main">
            <a href="index.php" class="logo"><i class="fas fa-gopuram"></i> Gốm Sứ Mộc</a>

            <div class="search-wrapper">
                <form action="index.php" method="GET" class="search-box" autocomplete="off">
                    <input type="text" name="keyword" placeholder="Tìm tác phẩm gốm sứ, ấm chén, đồ thờ...">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
            </div>

            <div class="header-actions">
                <a href="checkout.php" class="action-btn cart-btn">
                    <i class="fas fa-shopping-bag"></i><span id="cartCount">0</span>
                </a>
                 <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="user-dropdown">
                        <div class="action-btn user-btn dropdown-toggle">
                            <i class="fas fa-user-circle"></i> 
                            <span><?php echo htmlspecialchars($_SESSION['ho_ten'] ?? 'Tài khoản'); ?></span>
                            <i class="fas fa-chevron-down arrow-icon"></i>
                        </div>
                        <ul class="dropdown-menu-content">
                            <li><a href="thongtintaikhoan.php"><i class="fas fa-address-card"></i> Xem tài khoản</a></li>
                            <?php if (isset($_SESSION['vai_tro']) && $_SESSION['vai_tro'] === 'admin'): ?>
                                <li><a href="admin/admin_quanly_sanpham.php" class="admin-route"><i class="fas fa-user-shield"></i> Trang admin</a></li>
                            <?php endif; ?>
                            <li class="menu-divider"></li>
                            <li><a href="dangxuat.php" style="color: #EF4444;"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="dangnhap.php" class="action-btn user-btn">
                        <i class="fas fa-user-circle"></i> <span>Tài khoản</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <nav class="header-nav">
            <a href="index.php">Trang chủ</a>
            <a href="index.php#products" class="active">Sản phẩm trưng bày</a>
            <a href="story.php">Câu chuyện nghề</a>
            <a href="lienhe.php">Liên hệ </a>
        </nav>
    </header>


    <div class="product-detail-container">
        <div class="detail-img-box">
            <img src="<?php echo $anh_sp; ?>" alt="<?php echo $ten_sp; ?>">
        </div>

        <div class="detail-info-box">
            <h1><?php echo $ten_sp; ?></h1>
            <div class="price"><?php echo $formatPrice; ?></div>
            
            <ul class="spec-list">
                <li><b><i class="fas fa-palette"></i> Loại men:</b> <?php echo htmlspecialchars($sanpham['chatlieu'] ?? 'Đang cập nhật'); ?></li>
                <li><b><i class="fas fa-map-marker-alt"></i> Xuất xứ:</b> <?php echo htmlspecialchars($sanpham['xuatsu'] ?? 'Bát Tràng - Việt Nam'); ?></li>
                <li><b><i class="fas fa-boxes"></i> Tình trạng:</b> 
                    <?php echo ($sanpham['soluong_kho'] > 0) ? '<span style="color:#2ECC71; font-weight:bold;">Còn hàng ('.$sanpham['soluong_kho'].')</span>' : '<span style="color:#c92a2a; font-weight:bold;">Hết hàng</span>'; ?>
                </li>
            </ul>

            <div style="font-size: 15px; color: #666; line-height: 1.6; margin-bottom: 25px;">
                <i>"<?php echo htmlspecialchars($sanpham['mota_ngan'] ?? 'Tác phẩm gốm sứ tinh xảo, phù hợp làm quà tặng hoặc trưng bày phong thủy.'); ?>"</i>
            </div>

            <div class="action-group">
                <button class="btn-add-cart" onclick="alert('Tính năng thêm giỏ hàng đang hoàn thiện!')"><i class="fas fa-cart-plus"></i> Thêm vào giỏ</button>
                <button class="btn-buy-now" onclick="alert('Tính năng thanh toán đang hoàn thiện!')"><i class="fas fa-bolt"></i> Mua ngay</button>
            </div>
            
            <div class="policy-box">
                <p><i class="fas fa-shield-alt"></i> Giao hàng toàn quốc. Đền bù 100% nếu nứt vỡ do vận chuyển.</p>
                <p><i class="fas fa-sync"></i> Đổi trả miễn phí trong 7 ngày nếu lỗi từ nghệ nhân.</p>
            </div>
        </div>
    </div>

    <div class="long-description-container">
        <h2 class="section-title">Câu Chuyện Tác Phẩm</h2>
        <div class="content">
            <?php 
                // In ra nội dung chi tiết. Nếu trong DB chưa có thì hiển thị câu mặc định
                if (!empty($sanpham['noidung_chitiet'])) {
                    echo nl2br(htmlspecialchars($sanpham['noidung_chitiet']));
                } else {
                    echo "<p>Chất đất làm nên cốt gốm, ngọn lửa làm nên men gốm, nhưng chính tâm hồn người nghệ nhân mới thổi hồn vào tác phẩm. <strong>" . $ten_sp . "</strong> trải qua hàng chục giờ nung trong lò củi ở nhiệt độ 1300 độ C, tạo nên lớp men hỏa biến độc bản không trùng lặp.</p><p>Sản phẩm không chỉ là một vật dụng vô tri, mà là một mảnh ghép văn hóa, mang theo vượng khí phong thủy tốt lành cho gia chủ sở hữu.</p>";
                }
            ?>
        </div>
    </div>

    <?php if ($result_rel && $result_rel->num_rows > 0): ?>
    <div class="related-products-container">
        <h2 class="section-title">Có Thể Bạn Sẽ Thích</h2>
        <div class="grid">
            <?php 
                while ($sp_lienquan = $result_rel->fetch_assoc()) { 
                    $anh_rel = !empty($sp_lienquan['hinhanh']) ? 'images/' . $sp_lienquan['hinhanh'] : 'https://via.placeholder.com/300x300';
            ?>
                <div class="card">
                    <a href="chitiet.php?id=<?php echo $sp_lienquan['id']; ?>" style="text-decoration: none; color: inherit;">
                        <div class="card-img">
                            <img src="<?php echo $anh_rel; ?>" alt="<?php echo htmlspecialchars($sp_lienquan['ten']); ?>">
                        </div>
                        <h3><?php echo htmlspecialchars($sp_lienquan['ten']); ?></h3>
                        <div class="price"><?php echo number_format($sp_lienquan['gia'], 0, ',', '.'); ?>đ</div>
                    </a>
                </div>
            <?php } ?>
        </div>
    </div>
    <?php endif; ?>

    <footer>
        <p> &copy; <?php echo date("Y"); ?> Gốm Sứ Mộc. Giữ gìn hồn cốt tinh hoa.</p>
    </footer>

</body>
</html>