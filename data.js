// FILE: data.js (Bản Rebuild Đầy Đủ - Thư Mục Mới)

// 1. CẤU HÌNH THÔNG BÁO POPUP NHANH (Toast) CỦA SWEETALERT2
const Toast = Swal.mixin({
    toast: true,
    position: 'top',             // Hiển thị ở giữa phía trên màn hình cho dễ nhìn
    showConfirmButton: false,    // Không cần bấm nút OK
    timer: 1500,                 // Tự ẩn sau 1.5 giây
    timerProgressBar: false      // Ẩn thanh chạy thời gian cho sạch giao diện
});

// 2. KHÓA LƯU TRỮ ĐỘC LẬP CHO GIỎ HÀNG
const myCartKey = 'cart_guest';

// 3. TẢI DỮ LIỆU GIỎ HÀNG BAN ĐẦU TỪ TRÌNH DUYỆT
let cart = JSON.parse(localStorage.getItem(myCartKey)) || [];

// --- HÀM 1: THÊM TÁC PHẨM GỐM SỨ VÀO GIỎ ---
function addToCart(productId, productName, productPrice, productImage, quantity = 1) {
    // Ép kiểu dữ liệu chuẩn số nguyên để tính toán không lỗi
    productId = parseInt(productId);
    productPrice = parseInt(productPrice);
    quantity = parseInt(quantity);

    // Kiểm tra xem món đồ gốm này đã nằm trong giỏ chưa
    const existingItem = cart.find(item => item.id === productId);

    if (existingItem) {
        // Nếu có rồi thì cộng dồn số lượng đặt
        existingItem.quantity += quantity;
    } else {
        // Nếu chưa có thì đẩy thực thể mới vào mảng
        cart.push({
            id: productId,
            name: productName,
            price: productPrice,
            image: productImage,
            quantity: quantity
        });
    }

    // Lưu lại vào trình duyệt và cập nhật giao diện ngay lập tức
    saveCart();
    updateCartUI();

    // Hiển thị thông báo thành công mộc mạc
    Toast.fire({
        icon: 'success',
        title: 'Đã thêm tác phẩm vào giỏ hàng!'
    });
}

// --- HÀM 2: XÓA SẢN PHẨM KHỎI GIỎ HÀNG (Có hỏi xác nhận) ---
function removeFromCart(productId) {
    productId = parseInt(productId);

    Swal.fire({
        title: 'Xác nhận xóa?',
        text: "Bạn muốn đưa tác phẩm này ra khỏi giỏ hàng của mình?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#8B4513', // Tông màu nâu đất của tiệm gốm
        cancelButtonColor: '#777',
        confirmButtonText: 'Đồng ý xóa',
        cancelButtonText: 'Hủy bỏ'
    }).then((result) => {
        if (result.isConfirmed) {
            // Lọc bỏ sản phẩm được chọn
            cart = cart.filter(item => item.id !== productId);
            saveCart();
            updateCartUI();
            
            // Nếu khách đang đứng ở trang checkout.php thì vẽ lại bảng tiền luôn
            if (typeof renderCheckoutCart === 'function') {
                renderCheckoutCart();
            }

            Toast.fire({
                icon: 'success',
                title: 'Đã xóa sản phẩm khỏi giỏ!'
            });
        }
    });
}

// --- HÀM 3: CẬP NHẬT SỐ LƯỢNG KHI KHÁCH ĐỔI SỐ TRÊN Ô NHẬP ---
function updateQuantity(productId, newQty) {
    productId = parseInt(productId);
    newQty = parseInt(newQty);

    const item = cart.find(item => item.id === productId);
    if (item) {
        if (newQty <= 0) {
            // Nếu hạ số lượng về 0 hoặc âm thì kích hoạt hàm xóa luôn
            removeFromCart(productId);
        } else {
            item.quantity = newQty;
            saveCart();
            updateCartUI();
            if (typeof renderCheckoutCart === 'function') {
                renderCheckoutCart();
            }
        }
    }
}

// --- HÀM 4: LƯU MẢNG GIỎ HÀNG VÀO LOCALSTORAGE ---
function saveCart() {
    localStorage.setItem(myCartKey, JSON.stringify(cart));
}

// --- HÀM 5: ĐẾM TỔNG MÓN ĐỒ VÀ ĐỔ CON SỐ LÊN BONG BÓNG TRÊN HEADER ---
function updateCartUI() {
    const cartCountEl = document.getElementById('cartCount');
    if (cartCountEl) {
        // Tính tổng số lượng của tất cả các món cộng lại
        const totalItems = cart.reduce((sum, item) => sum + parseInt(item.quantity || 1), 0);
        cartCountEl.innerText = totalItems;
    }
}

// TỰ ĐỘNG CHẠY ĐỂ QUÉT CON SỐ GIỎ HÀNG NGAY KHI KHÁCH VÀO WEB
document.addEventListener('DOMContentLoaded', function() {
    updateCartUI();
});