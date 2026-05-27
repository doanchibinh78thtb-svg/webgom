// FILE: checkout.js (Bản sửa lỗi dứt điểm không xóa được sản phẩm & Đồng bộ AJAX toàn phần)

document.addEventListener('DOMContentLoaded', function() {
    
    // Đọc mảng dữ liệu sạch từ trình duyệt
    window.getCartData = function() {
        var stored = localStorage.getItem('cart_guest'); 
        return stored ? JSON.parse(stored) : [];
    }

    renderCheckoutCart();

    // Hàm thiết kế và in danh sách sản phẩm ra màn hình thanh toán
    function renderCheckoutCart() {
        const currentCart = window.getCartData();
        const container = document.getElementById('checkoutCartList');
        
        // Cập nhật số lượng hiển thị trên bong bóng Header
        const cartCountEl = document.getElementById('cartCount');
        if (cartCountEl) {
            const totalItems = currentCart.reduce((sum, item) => sum + parseInt(item.quantity || 1), 0);
            cartCountEl.innerText = totalItems;
        }

        if (!container) return;
        if (currentCart.length === 0) {
            container.innerHTML = `
                <div style="text-align: center; padding: 40px 20px;">
                    <i class="fas fa-shopping-basket" style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                    <p style="color: #888; font-size: 15px;">Giỏ hàng của bạn đang trống rỗng.</p>
                    <a href="index.php" style="color:brown; font-weight:bold; text-decoration:underline;">Quay lại trang chủ để chọn thêm gốm</a>
                </div>`;
            if(document.getElementById('tempTotal')) document.getElementById('tempTotal').innerText = '0đ';
            if(document.getElementById('finalTotal')) document.getElementById('finalTotal').innerText = '0đ';
            return;
        }

        let html = '';
        let totalBill = 0;

        currentCart.forEach((item) => {
            const price = parseInt(item.price);
            const qty = parseInt(item.quantity || 1);
            const subTotal = price * qty;
            totalBill += subTotal;

            let imgSrc = item.image ? (item.image.includes('http') ? item.image : 'images/' + item.image) : 'https://via.placeholder.com/60';

            html += `
            <div class="cart-item-checkout" style="display: flex; gap: 15px; padding: 15px 0; border-bottom: 1px dashed #ddd; align-items: center;">
                <img src="${imgSrc}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #eee;">
                <div style="flex: 1;">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div style="font-weight: bold; font-size: 14px; color: #333;">${item.name}</div>
                        
                        <button type="button" onclick="removeItemAjax(${item.id})" style="border: none; background: transparent; color: #bbb; cursor: pointer; font-size: 14px;">
                            <i class="fas fa-trash-alt" style="color: #ea5455;"></i>
                        </button>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 6px;">
                        
                        <div style="display: flex; align-items: center; gap: 4px;">
                            <button type="button" onclick="updateQtyAjax(${item.id}, ${qty - 1})" style="padding: 2px 8px; border: 1px solid #ccc; background: #f5f5f5; cursor: pointer; font-weight: bold; border-radius: 3px;">-</button>
                            <input type="number" value="${qty}" min="1" onchange="updateQtyAjax(${item.id}, this.value)" style="width: 38px; text-align: center; border: 1px solid #ccc; padding: 2px; font-weight: bold; border-radius: 3px;">
                            <button type="button" onclick="updateQtyAjax(${item.id}, ${qty + 1})" style="padding: 2px 8px; border: 1px solid #ccc; background: #f5f5f5; cursor: pointer; font-weight: bold; border-radius: 3px;">+</button>
                        </div>
                        
                        <div style="color: red; font-weight: bold; font-size: 14px;">${subTotal.toLocaleString('vi-VN')}đ</div>
                    </div>
                </div>
            </div>`;
        });

        container.innerHTML = html;
        if(document.getElementById('tempTotal')) document.getElementById('tempTotal').innerText = totalBill.toLocaleString('vi-VN') + 'đ';
        if(document.getElementById('finalTotal')) document.getElementById('finalTotal').innerText = totalBill.toLocaleString('vi-VN') + 'đ';
    }

    window.renderCheckoutCart = renderCheckoutCart;

    // HÀM AJAX 1: Tăng hoặc giảm số lượng món đồ
    window.updateQtyAjax = function(id_sp, quantity) {
        const targetQty = parseInt(quantity);
        if (targetQty <= 0) {
            window.removeItemAjax(id_sp);
            return;
        }

        fetch('payos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'update_qty', id_sp: id_sp, quantity: targetQty })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                localStorage.setItem('cart_guest', JSON.stringify(data.cart));
                renderCheckoutCart();
            }
        });
    }

    // HÀM AJAX 2: Bấm thùng rác xóa sạch món đồ ra khỏi hệ thống
    window.removeItemAjax = function(id_sp) {
        fetch('payos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'remove', id_sp: id_sp })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                localStorage.setItem('cart_guest', JSON.stringify(data.cart));
                renderCheckoutCart();
            }
        });
    }

    // KHỐI LẮNG NGHE LỆNH GỬI ĐƠN HÀNG ĐỂ TẠO LINK QUÉT MÃ QR PAYOS
    const checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            e.preventDefault(); 

            const currentCart = window.getCartData();
            if (currentCart.length === 0) {
                Swal.fire('Giỏ hàng trống', 'Vui lòng chọn sản phẩm trước khi thanh toán!', 'warning');
                return;
            }

            const totalText = document.getElementById('finalTotal').innerText;
            const totalAmount = parseInt(totalText.replace(/\D/g, ''));

            const orderPayload = {
                hoten: document.getElementById('hoten').value,
                sdt: document.getElementById('sdt').value,
                diachi: document.getElementById('diachi').value,
                ghichu: document.getElementById('ghichu').value,
                payment: document.querySelector('input[name="payment"]:checked').value,
                items: currentCart,
                total: totalAmount
            };

            Swal.fire({ title: 'Đang khởi tạo đơn hàng...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

            fetch('payos.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderPayload)
            })
            .then(response => response.json())
            .then(data => {
                Swal.close();
                if (data.status === 'success') {
                    localStorage.removeItem('cart_guest');
                    // Gửi lệnh xóa Session giỏ hàng PHP sau khi mua đồ thành công
                    fetch('payos.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'update_qty', id_sp: 0, quantity: 0 })
                    })
                    .then(() => { window.location.href = data.redirect_url; });
                } else {
                    Swal.fire('Thất bại', data.message, 'error');
                }
            })
            .catch(error => {
                Swal.close();
                Swal.fire('Lỗi kết nối', 'Không thể kết nối đến máy chủ cổng PayOS!', 'error');
            });
        });
    }
});