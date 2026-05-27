<?php
// FILE: checkout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';
global $conn;

// --- 1. LUỒNG HỦY ĐƠN HÀNG NHANH ---
if (isset($_GET['cancel_order'])) {
    $id_huy = intval($_GET['cancel_order']);
    
    $check = $conn->query("SELECT id FROM donhang WHERE id = $id_huy AND trangthai = 'Mới'");
    if ($check && $check->num_rows > 0) {
        $sql_items = "SELECT idsanpham, soluong FROM chitietdonhang WHERE iddonhang = $id_huy";
        $res_items = $conn->query($sql_items);
        if ($res_items) {
            while ($item = $res_items->fetch_assoc()) {
                $conn->query("UPDATE sanpham SET soluong_kho = soluong_kho + " . intval($item['soluong']) . " WHERE id = " . intval($item['idsanpham']));
            }
        }
        $conn->query("DELETE FROM chitietdonhang WHERE iddonhang = $id_huy");
        $conn->query("DELETE FROM donhang WHERE id = $id_huy");
    }
    header("Location: checkout.php");
    exit();
}

// --- 2. LUỒNG TỰ ĐỘNG ĐIỀN THÔNG TIN TÀI KHOẢN ---
$txt_hoten = '';
$txt_sdt = '';
$txt_diachi = '';

if (isset($_SESSION['user_id']) && isset($_SESSION['vai_tro']) && $_SESSION['vai_tro'] === 'client') {
    $id_kh = intval($_SESSION['user_id']);
    $res_kh = $conn->query("SELECT hoten, sdt, diachi FROM khachhang WHERE id = $id_kh");
    if ($res_kh && $res_kh->num_rows > 0) {
        $kh = $res_kh->fetch_assoc();
        $txt_hoten = $kh['hoten'] ?? '';
        $txt_sdt = $kh['sdt'] ?? '';
        $txt_diachi = $kh['diachi'] ?? '';
    }
}

// --- 3. BIẾN ĐỒNG BỘ SESSION TRÊN SERVER SANG JAVASCRIPT ---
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
    <title>Thanh Toán Đơn Hàng - Gốm Sứ Mộc</title>
    <link rel="stylesheet" href="st.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .checkout-container { max-width: 1200px; margin: 40px auto; padding: 0 20px; display: flex; gap: 30px; }
        .checkout-left { flex: 1.3; background: #ffffff; padding: 30px; border-radius: 8px; border: 1px solid #E6DFD3; }
        .checkout-right { flex: 1; background: #ffffff; padding: 30px; border-radius: 8px; border: 1px solid #E6DFD3; height: fit-content; }
        .form-title { color: var(--mau-dat-set); font-size: 20px; font-weight: 700; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #E6DFD3; }
        .inp-group { margin-bottom: 18px; }
        .inp-group label { display: block; font-weight: 600; margin-bottom: 6px; color: #444; font-size: 14px; }
        .inp-group input, .inp-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; outline: none; font-size: 14px; box-sizing: border-box; }
        .inp-group input:focus, .inp-group textarea:focus { border-color: var(--mau-dat-set); }
        .payment-methods { display: flex; flex-direction: column; gap: 10px; margin-top: 10px; }
        .method-item { display: flex; align-items: center; gap: 10px; padding: 12px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; }
        .method-item input { width: auto; }
        .cart-item-checkout { display: flex; gap: 15px; padding: 15px 0; border-bottom: 1px dashed #E6DFD3; align-items: center; }
        .cart-item-checkout img { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd; }
        .btn-submit-order { width: 100%; background: var(--mau-dat-set); color: white; padding: 15px; border: none; border-radius: 4px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 20px; transition: 0.3s; }
        .btn-submit-order:hover { background: var(--mau-dat-nung); }
    </style>
</head>
<body>

    <header>
        <div class="header-main">
            <a href="index.php" class="logo"><i class="fas fa-gopuram"></i> Gốm Sứ Mộc</a>
            <form action="index.php" method="GET" class="search-box">
                <input type="text" name="search" placeholder="Tìm tác phẩm gốm sứ...">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
            
            <div class="header-actions">
                <a href="checkout.php" class="action-btn cart-btn"><i class="fas fa-shopping-bag"></i><span id="cartCount">0</span></a>
                <?php if (isset($_SESSION['user_id']) && isset($_SESSION['vai_tro']) && $_SESSION['vai_tro'] === 'client'): ?>
                    <a href="thongtintaikhoan.php" class="action-btn user-btn">
                        <i class="fas fa-user-circle"></i> <span><?php echo htmlspecialchars($_SESSION['ho_ten']); ?></span>
                    </a>
                <?php else: ?>
                    <a href="dangnhap.php" class="action-btn user-btn">
                        <i class="fas fa-user-circle"></i> <span>Tài khoản</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <nav class="header-nav">
            <a href="index.php">Trang chủ</a>
            <a href="index.php#products">Sản phẩm trưng bày</a>
            <a href="#">Câu chuyện nghề</a>
            <a href="lienhe.php">Liên hệ </a>
        </nav>
    </header>

    <div class="checkout-container">
        <div class="checkout-left">
            <div class="form-title"><i class="fas fa-truck"></i> Thông Tin Giao Nhận Hàng</div>
            <form id="checkoutForm">
                <div class="inp-group">
                    <label>Họ và tên người nhận <span style="color:red;">*</span></label>
                    <input type="text" id="hoten" required value="<?php echo htmlspecialchars($txt_hoten); ?>" placeholder="Ví dụ: Nguyễn Văn A">
                </div>
                <div class="inp-group">
                    <label>Số điện thoại liên lạc <span style="color:red;">*</span></label>
                    <input type="tel" id="sdt" required value="<?php echo htmlspecialchars($txt_sdt); ?>" placeholder="Ví dụ: 0912345xxx">
                </div>
                <div class="inp-group">
                    <label>Địa chỉ nhận hàng chính xác <span style="color:red;">*</span></label>
                    <input type="text" id="diachi" required value="<?php echo htmlspecialchars($txt_diachi); ?>" placeholder="Số nhà, tên đường, xã/phường, tỉnh thành...">
                </div>
                <div class="inp-group">
                    <label>Ghi chú đơn hàng (Nếu có)</label>
                    <textarea id="ghichu" rows="3" placeholder="Ghi chú thời gian giao hoặc nhắc nhở: Hàng gốm sứ dễ vỡ xin nhẹ tay..."></textarea>
                </div>

                <div class="form-title" style="margin-top: 30px;"><i class="fas fa-credit-card"></i> Phương Thức Thanh Toán</div>
                <div class="payment-methods">
                    <label class="method-item">
                        <input type="radio" name="payment" value="COD" checked>
                        <span><i class="fas fa-money-bill-wave" style="color: #28a745;"></i> Thanh toán tiền mặt khi nhận hàng (COD)</span>
                    </label>
                    <label class="method-item">
                        <input type="radio" name="payment" value="banking">
                        <span><i class="fas fa-university" style="color: #007bff;"></i> Chuyển khoản QR-Code Online (Cổng PayOS bảo mật)</span>
                    </label>
                </div>

                <button type="submit" class="btn-submit-order">XÁC NHẬN ĐẶT HÀNG NGAY</button>
            </form>
        </div>

        <div class="checkout-right">
            <div class="form-title"><i class="fas fa-shopping-basket"></i> Đơn Hàng Của Bạn</div>
            
            <div id="checkoutCartList">
                <p style="text-align: center; color: #999; padding: 20px 0;">Giỏ hàng đang trống...</p>
            </div>

            <div style="margin-top: 25px; border-top: 2px solid var(--mau-dat-set); padding-top: 15px;">
                <div style="display: flex; justify-content: space-between; font-size: 15px; margin-bottom: 8px;">
                    <span>Tạm tính giá hàng:</span>
                    <span id="tempTotal" style="font-weight: 600;">0đ</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 15px; margin-bottom: 8px; color: #777;">
                    <span>Phí đóng gói bảo vệ gốm:</span>
                    <span style="color: green; font-weight: 600;">Miễn phí</span>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 20px; font-weight: bold; margin-top: 15px; color: var(--mau-do-gia);">
                    <span>TỔNG CỘNG TIỀN:</span>
                    <span id="finalTotal">0đ</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // SỬA LỖI ĐỒNG BỘ: Cấu hình key động chuẩn xác 100% theo tài khoản đăng nhập
        const currentUserId = <?php echo isset($_SESSION['user_id']) ? json_encode($_SESSION['user_id']) : 'null'; ?>;
        const cartStorageKey = currentUserId ? 'cart_user_' + currentUserId : 'cart_guest';

        // Ép dữ liệu từ Session PHP nạp thẳng vào LocalStorage để chống rỗng khi vừa vào trang
        const phpCartData = <?php echo $cart_json; ?>;
        if (phpCartData && phpCartData.length > 0) {
            localStorage.setItem(cartStorageKey, JSON.stringify(phpCartData));
        }

        document.addEventListener('DOMContentLoaded', function() {
            renderCheckoutCart();

            function renderCheckoutCart() {
                // Đọc đúng key động đã được đồng bộ
                let localCart = JSON.parse(localStorage.getItem(cartStorageKey)) || [];
                let container = document.getElementById('checkoutCartList');
                let countEl = document.getElementById('cartCount');
                
                if(countEl) {
                    countEl.innerText = localCart.reduce((sum, item) => sum + parseInt(item.quantity || 1), 0);
                }

                if (localCart.length === 0) {
                    container.innerHTML = '<p style="text-align: center; color: #999; padding: 40px 0;">Giỏ hàng trống. Quay lại lựa đồ gốm nhé bro!</p>';
                    document.getElementById('tempTotal').innerText = '0đ';
                    document.getElementById('finalTotal').innerText = '0đ';
                    return;
                }

                let html = '';
                let total = 0;

                localCart.forEach((item) => {
                    let price = parseInt(item.price);
                    let qty = parseInt(item.quantity || 1);
                    total += price * qty;
                    let src = item.image ? (item.image.includes('http') ? item.image : 'images/' + item.image) : 'https://via.placeholder.com/60';

                    html += `
                    <div class="cart-item-checkout">
                        <img src="${src}" alt="${item.name}">
                        <div style="flex: 1;">
                            <div style="font-weight: bold; font-size: 14px; color: #333;">${item.name}</div>
                            <div style="display: flex; align-items: center; gap: 6px; margin-top: 6px;">
                                <button type="button" onclick="updateCheckoutQty(${item.id}, ${qty - 1})" style="padding: 1px 6px; border: 1px solid #ccc; background: #f9f9f9; cursor: pointer; border-radius:3px; font-weight:bold;">-</button>
                                <span style="font-size: 13px; color: #333; font-weight: bold; min-width: 15px; text-align: center;">${qty}</span>
                                <button type="button" onclick="updateCheckoutQty(${item.id}, ${qty + 1})" style="padding: 1px 6px; border: 1px solid #ccc; background: #f9f9f9; cursor: pointer; border-radius:3px; font-weight:bold;">+</button>
                            </div>
                        </div>
                        <div style="font-weight: bold; color: var(--mau-do-gia); text-align: right;">
                            ${(price * qty).toLocaleString('vi-VN')}đ
                            <br>
                            <span onclick="removeCheckoutItem(${item.id})" style="color: #ea5455; font-size: 15px; cursor: pointer; display: inline-block; margin-top: 6px;" title="Xóa tác phẩm">
                                <i class="fas fa-trash-alt"></i>
                            </span>
                        </div>
                    </div>
                    `;
                });

                container.innerHTML = html;
                document.getElementById('tempTotal').innerText = total.toLocaleString('vi-VN') + 'đ';
                document.getElementById('finalTotal').innerText = total.toLocaleString('vi-VN') + 'đ';
            }

            window.updateCheckoutQty = function(id, newQty) {
                if (newQty <= 0) {
                    window.removeCheckoutItem(id);
                    return;
                }
                fetch('payos.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update_qty', id_sp: id, quantity: newQty })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        localStorage.setItem(cartStorageKey, JSON.stringify(data.cart));
                        renderCheckoutCart();
                    }
                });
            }

            window.removeCheckoutItem = function(id) {
                fetch('payos.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'remove', id_sp: id })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        localStorage.setItem(cartStorageKey, JSON.stringify(data.cart));
                        renderCheckoutCart();
                    }
                });
            }

            document.getElementById('checkoutForm').addEventListener('submit', function(e) {
                e.preventDefault();
                let localCart = JSON.parse(localStorage.getItem(cartStorageKey)) || [];

                if (localCart.length === 0) {
                    Swal.fire('Thông báo', 'Giỏ hàng đang trống, vui lòng chọn đồ gốm trước!', 'warning');
                    return;
                }

                let totalText = document.getElementById('finalTotal').innerText;
                let totalAmount = parseInt(totalText.replace(/\D/g, ''));

                let orderData = {
                    hoten: document.getElementById('hoten').value,
                    sdt: document.getElementById('sdt').value,
                    diachi: document.getElementById('diachi').value,
                    ghichu: document.getElementById('ghichu').value,
                    payment: document.querySelector('input[name="payment"]:checked').value,
                    items: localCart,
                    total: totalAmount
                };

                Swal.fire({ title: 'Đang xử lý đơn hàng...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

                fetch('payos.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(orderData)
                })
                .then(res => res.json())
                .then(data => {
                    Swal.close();
                    if (data.status === 'success') {
                        localStorage.removeItem(cartStorageKey);
                        fetch('payos.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'update_qty', id_sp: 0, quantity: 0 })
                        })
                        .then(() => { window.location.href = data.redirect_url; });
                    } else {
                        Swal.fire('Lỗi đặt hàng', data.message, 'error');
                    }
                })
                .catch(err => {
                    Swal.close();
                    Swal.fire('Thất bại', 'Đường truyền máy chủ gặp sự cố, thử lại sau!', 'error');
                });
            });
        });
    </script>
</body>
</html>