<div class="pre-footer">
    <div class="pre-footer-container">
        <div class="pf-col">
            <h4>Liên hệ với chúng tôi</h4>
            <p>Liên hệ trực tiếp với chúng tôi qua email hoặc bạn có thể ghé thăm xưởng gốm.</p>
        </div>
        <div class="pf-col">
            <h4>Chính sách và điều khoản</h4>
            <p>Các chính sách mua hàng, đổi trả và vận chuyển áp dụng tại Gốm Sứ Mộc.</p>
        </div>
        <div class="pf-col">
            <h4>Đăng ký nhận thông tin</h4>
            <p>Đừng bỏ lỡ các bộ sưu tập men mới nhất và chương trình ưu đãi từ chúng tôi.</p>
        </div>
        <div class="pf-col">
            <h4>Quyền lợi thành viên</h4>
            <p>Chương trình khách hàng thân thiết với nhiều đặc quyền và ưu đãi riêng biệt.</p>
        </div>
    </div>
</div>

<footer class="main-footer">
    <div class="footer-container">
        <div class="footer-col brand-col">
            <a href="index.php" class="footer-logo"><i class="fas fa-gopuram"></i> GỐM SỨ MỘC</a>
            <p class="since">SINCE 2015</p>
        </div>

        <div class="footer-col">
            <h4>TRỤ SỞ CHÍNH</h4>
            <p class="company-name">Công ty TNHH Gốm Sứ Mộc</p>
            <p>Số 123 Đường Gốm, Làng nghề Bát Tràng, Huyện Gia Lâm, Thành phố Hà Nội, Việt Nam</p>
            <p>Điện thoại: (+84) 987 654 321</p>
            <a href="#" class="map-link"><i class="fas fa-map-marker-alt"></i> Xem bản đồ</a>
        </div>

        <div class="footer-col">
            <h4>XƯỞNG CHẾ TÁC</h4>
            <p class="company-name">Xưởng Gốm Mộc Gia</p>
            <p>Khu Công Nghiệp Làng Nghề Bát Tràng, Thành phố Hà Nội, Việt Nam</p>
            <p>Điện thoại: (+84) 123 456 789</p>
            <a href="#" class="map-link"><i class="fas fa-map-marker-alt"></i> Xem bản đồ</a>
        </div>

        <div class="footer-col">
            <h4>LIÊN HỆ</h4>
            <p>Hotline: (+84) 987 654 321</p>
            <p>Email: hotro@gomsumoc.com</p>
            <div class="social-links">
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
                <a href="#"><i class="fab fa-facebook-f"></i></a>
            </div>
            </div>
    </div>

   <style>
    /* ================= CẤU HÌNH GIAO DIỆN TRÊN PC ================= */
    .fixed-contact-sidebar {
        position: fixed !important; /* Ép buộc cố định tọa độ */
        top: 50% !important;
        right: 0 !important;
        transform: translateY(-50%) !important; /* Căn giữa dọc màn hình */
        z-index: 99999 !important; /* Đẩy lên tầng cao nhất, không cho khối nào đè lên */
        display: flex !important;
        flex-direction: column !important;
        width: 70px !important;
        box-shadow: -2px 0 10px rgba(0, 0, 0, 0.15) !important;
        box-sizing: border-box !important;
    }

    .sidebar-item {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 12px 5px !important;
        background-color: #8b4513 !important; /* Màu nâu đất nung chuẩn Gốm Mộc */
        color: #ffffff !important;
        text-decoration: none !important;
        font-family: 'Segoe UI', Tahoma, sans-serif !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.15) !important;
        transition: all 0.3s ease !important;
        text-align: center !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }

    .sidebar-item:first-child { border-top-left-radius: 8px !important; }
    .sidebar-item:last-child { border-bottom-left-radius: 8px !important; border-bottom: none !important; }

    .sidebar-item i {
        font-size: 20px !important;
        margin-bottom: 6px !important;
        display: inline-block !important;
    }

    .sidebar-item span {
        display: block !important;
        font-size: 10px !important;
        letter-spacing: 0.5px !important;
    }

    .zalo-icon-wrapper {
        font-size: 11px !important;
        font-weight: 800 !important;
        background: #ffffff !important;
        color: #8b4513 !important;
        width: 24px !important;
        height: 24px !important;
        border-radius: 50% !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin-bottom: 6px !important;
        font-family: Arial, sans-serif !important;
    }

    /* Hiệu ứng trượt nhẹ sang trái khi di chuột vào (Chỉ chạy trên PC) */
    @media (min-width: 769px) {
        .sidebar-item:hover {
            background-color: #2c362a !important; /* Đổi sang màu rêu tối cổ kính */
            padding-right: 10px !important;
        }
    }

    /* ================= CẤU HÌNH RESPONSIVE TRÊN MOBILE (DƯỚI 768PX) ================= */
    @media (max-width: 768px) {
        .fixed-contact-sidebar {
            top: auto !important;
            bottom: 0 !important; /* Ghim chặt đáy màn hình điện thoại */
            right: 0 !important;
            left: 0 !important;
            transform: none !important;
            width: 100% !important; /* Trải dài full màn hình di động */
            flex-direction: row !important; /* Xếp hàng ngang thay vì hàng dọc */
            height: 60px !important;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.15) !important;
        }

        .sidebar-item {
            flex: 1 !important; /* Chia đều 4 nút bằng nhau theo chiều ngang */
            height: 100% !important;
            border-bottom: none !important;
            border-right: 1px solid rgba(255, 255, 255, 0.15) !important; /* Đường kẻ đứng ngăn cách */
            padding: 8px 2px !important;
            font-size: 10px !important;
        }

        .sidebar-item:first-child { border-top-left-radius: 0 !important; }
        .sidebar-item:last-child { border-bottom-left-radius: 0 !important; border-right: none !important; }

        .sidebar-item i { font-size: 18px !important; margin-bottom: 3px !important; }
        .zalo-icon-wrapper { width: 22px !important; height: 22px !important; margin-bottom: 3px !important; font-size: 10px !important; }
    }
</style>

<div class="fixed-contact-sidebar">
    <a href="index.php" class="sidebar-item">
        <i class="fas fa-home"></i>
        <span>Trang chủ</span>
    </a>
    <a href="tel:0778823896" class="sidebar-item hotline-btn">
        <i class="fas fa-phone-alt"></i>
        <span>Hotline</span>
    </a>
    <a href="https://zalo.me/0778823896" target="_blank" class="sidebar-item zalo-btn">
        <div class="zalo-icon-wrapper">Zalo</div>
        <span>Zalo</span>
    </a>
    <a href="https://m.me/gomsumoc" target="_blank" class="sidebar-item">
        <i class="fab fa-facebook-messenger"></i>
        <span>Messenger</span>
    </a>
</div>
</footer>