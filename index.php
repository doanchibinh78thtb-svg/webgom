<?php
// FILE: index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';
global $conn;

$sql = "SELECT * FROM sanpham ORDER BY id DESC LIMIT 8";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gốm Sứ Mộc - Tinh Hoa Nghệ Thuật</title>
    <link rel="stylesheet" href="st.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   
</head>
<body>

    <header>
        <div class="header-main">
            <a href="index.php" class="logo"><i class="fas fa-gopuram"></i> Gốm Sứ Mộc</a>

            <div class="search-wrapper">
                <form id="searchForm" class="search-box" autocomplete="off">
                    <input type="text" id="searchInput" placeholder="Tìm tác phẩm gốm sứ, ấm chén, đồ thờ...">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
                <div id="searchDropdown" class="search-dropdown-menu"></div>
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
                                <li><a href="admin/admin_quanly_sanpham.php" class="admin-route"><i class="fas fa-user-shield"></i> Quay lại trang admin</a></li>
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
            <a href="index.php" class="active">Trang chủ</a>
            <a href="#products">Sản phẩm trưng bày</a>
            <a href="story.php">Câu chuyện nghề</a>
            <a href="lienhe.php">Liên hệ </a>
        </nav>
    </header>

    <section class="hero">
        <div class="bg-slides">
            <div class="bg-slide slide-1"></div>
            <div class="bg-slide slide-2"></div>
            <div class="bg-slide slide-3"></div>
        </div>
        <div class="hero-content">
            <h1>Tinh Hoa Gốm Việt</h1>
            <p>Đánh thức vẻ đẹp không gian nhà bạn bằng những tác phẩm mộc mạc, chế tác thủ công.</p>
            <a href="#products" class="btn">Khám Phá Bộ Sưu Tập</a>
        </div>
    </section>

    <section id="products" class="products">
        <h2 id="productsTitle">Tác Phẩm Nổi Bật</h2>
        <div id="searchSubTitle"></div>

        <div class="grid" id="productGrid">
            <?php 
            if ($result && $result->num_rows > 0) {
                while ($sanpham = $result->fetch_assoc()) { 
                    $anh_sp = !empty($sanpham['hinhanh']) ? 'images/' . $sanpham['hinhanh'] : 'https://via.placeholder.com/300x300?text=Gom+Su';
            ?>
                <div class="card">
                    <a href="chitiet.php?id=<?php echo $sanpham['id']; ?>" style="text-decoration: none; color: inherit; display: block;">
                        <div class="card-img">
                            <img src="<?php echo $anh_sp; ?>" alt="<?php echo htmlspecialchars($sanpham['ten']); ?>">
                        </div>
                        <h3><?php echo htmlspecialchars($sanpham['ten']); ?></h3>
                        <div class="meta-info">
                            <span><b>Men:</b> <?php echo htmlspecialchars($sanpham['chatlieu'] ?? 'Cổ truyền'); ?></span>
                            <span><b>Xuất xứ:</b> <?php echo htmlspecialchars($sanpham['xuatsu'] ?? 'Bát Tràng'); ?></span>
                        </div>
                        <div class="price"><?php echo number_format($sanpham['gia'], 0, ',', '.'); ?>đ</div>
                    </a>
                    <button class="btn" onclick="buyNowAjax(event, <?php echo $sanpham['id']; ?>)">Thêm vào giỏ</button>
                </div>
            <?php 
                } 
            } else {
                echo "<p style='grid-column: 1/-1; text-align:center; color:#999; padding: 40px 0;'>Chưa có tác phẩm gốm nào. Hãy vào Admin thêm nhé!</p>";
            }
            ?>
        </div>
    </section>

    <footer>
        <p> &copy; <?php echo date("Y"); ?> Gốm Sứ Mộc. Giữ gìn hồn cốt tinh hoa.</p>
    </footer>

    <div id="aiChatBubble" onclick="toggleAiChat()" style="position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; background: #8B5A2B; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 26px; cursor: pointer; box-shadow: 0 4px 15px rgba(0,0,0,0.3); z-index: 9999; transition: all 0.3s ease;">
        <i class="fas fa-robot"></i>
    </div>

    <div id="aiChatBox" style="position: fixed; bottom: 105px; right: 30px; width: 360px; height: 480px; background: white; border-radius: 12px; box-shadow: 0 5px 25px rgba(0,0,0,0.25); display: flex; flex-direction: column; z-index: 9999; border: 1px solid #E6DFD3; overflow: hidden; display: none; font-family: sans-serif;">
        <div style="background: #2C2520; color: white; padding: 15px; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-magic" style="color: #E6DFD3;"></i>
                <div>
                    <div style="font-weight: bold; font-size: 15px;">Mộc Trợ Lý AI</div>
                    <div style="font-size: 11px; color: #A39A94;"><i class="fas fa-circle" style="color:#2ECC71; font-size:9px;"></i> Chuyên gia Phong Thủy Đồ Gốm</div>
                </div>
            </div>
            <i class="fas fa-times" onclick="toggleAiChat()" style="cursor: pointer; opacity: 0.8;"></i>
        </div>
        <div id="aiChatBody" style="flex: 1; padding: 15px; overflow-y: auto; background: #FAF7F2; display: flex; flex-direction: column; gap: 12px; font-size: 14px;">
            <div style="align-self: flex-start; background: #E6DFD3; color: #2C2520; padding: 10px 14px; border-radius: 14px 14px 14px 2px; max-width: 80%; line-height: 1.4;">
                Dạ, Gốm Sứ Mộc xin chào quý khách! Em là Mộc Trợ Lý. Quý khách cần tư vấn chọn bình gốm, ấm chén hợp cung mệnh phong thủy hay thông tin tác phẩm nào cứ bảo em nhé! 🙏
            </div>
        </div>
        <div style="padding: 10px; background: white; border-top: 1px solid #E6DFD3; display: flex; gap: 8px;">
            <input type="text" id="aiChatInput" placeholder="Hỏi về mệnh phong thủy, giá bình gốm..." style="flex: 1; padding: 10px; border: 1px solid #CCC; border-radius: 20px; outline: none; font-size: 13px;">
            <button onclick="sendMsgToAi()" style="background: #8B5A2B; color: white; border: none; width: 36px; height: 36px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const currentUserId = <?php echo isset($_SESSION['user_id']) ? json_encode($_SESSION['user_id']) : 'null'; ?>;
const cartStorageKey = currentUserId ? 'cart_user_' + currentUserId : 'cart_guest';

// Khởi tạo và đồng bộ dữ liệu giỏ hàng
document.addEventListener('DOMContentLoaded', function() {
    const phpCart = <?php echo isset($_SESSION['cart']) ? json_encode(array_values($_SESSION['cart'])) : '[]'; ?>;
    
    if (phpCart && phpCart.length > 0) {
        localStorage.setItem(cartStorageKey, JSON.stringify(phpCart));
    }

    let localCart = JSON.parse(localStorage.getItem(cartStorageKey)) || [];
    let badge = document.getElementById('cartCount');
    if(badge) {
        badge.innerText = localCart.reduce((sum, item) => sum + parseInt(item.quantity || 1), 0);
    }
});

function flyToCart(event) {
    const button = event.currentTarget || event.target;
    const container = button.closest('.card') || button.closest('.product-detail-container');
    if (!container) return;

    const img = container.querySelector('img');
    const cartIcon = document.querySelector('.cart-btn');
    if (!img || !cartIcon) return;

    const imgRect = img.getBoundingClientRect();
    const cartRect = cartIcon.getBoundingClientRect();

    const clone = img.cloneNode();
    clone.classList.add('flying-img');
    clone.style.top = imgRect.top + 'px';
    clone.style.left = imgRect.left + 'px';
    clone.style.width = imgRect.width + 'px';
    clone.style.height = imgRect.height + 'px';
    document.body.appendChild(clone);

    setTimeout(() => {
        clone.style.top = (cartRect.top + 10) + 'px';
        clone.style.left = (cartRect.left + 10) + 'px';
        clone.style.width = '20px';
        clone.style.height = '20px';
        clone.style.opacity = '0.2';
    }, 10);

    setTimeout(() => {
        clone.remove();
        cartIcon.classList.add('cart-bump');
        setTimeout(() => cartIcon.classList.remove('cart-bump'), 400);
    }, 800);
}

function buyNowAjax(event, id_sp) {
    if(event) event.preventDefault();

    if(event) flyToCart(event);

    const qtyInput = document.getElementById('buyQty');
    const qty = qtyInput ? parseInt(qtyInput.value) || 1 : 1;

    // 🔥 FIX ĐƯỜNG DẪN: Chuyển hoàn toàn sang gọi cart_api.php sạch lỗi 500
    fetch('cart_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'add', id_sp: id_sp, quantity: qty })
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success' && data.cart) {
            localStorage.setItem(cartStorageKey, JSON.stringify(data.cart));
            const totalItems = data.cart.reduce((sum, item) => sum + parseInt(item.quantity || 1), 0);
            
            setTimeout(() => {
                const badge = document.getElementById('cartCount');
                if(badge) {
                    badge.innerText = totalItems;
                }
            }, 800);
        }
    })
    .catch(err => console.error("Lỗi đồng bộ giỏ hàng:", err));
}

// ========================================================
// 🔥 LIVE SEARCH DROP-DOWN
// ========================================================
const searchInputLive = document.getElementById('searchInput');
const searchDropdown = document.getElementById('searchDropdown');

if(searchInputLive && searchDropdown) {
    searchInputLive.addEventListener('keyup', function(e) {
        if(e.key === 'Enter') return; 

        let keyword = this.value.trim();
        if (keyword.length >= 2) {
            fetch(`search_api.php?search=${encodeURIComponent(keyword)}`)
                .then(response => response.json())
                .then(result => {
                    if (result.status === 'success') {
                        let htmlContent = '';

                        if (result.categories && result.categories.length > 0) {
                            htmlContent += `<div class="search-category-title">Từ khóa liên quan</div>`;
                            result.categories.forEach(dm => {
                                htmlContent += `
                                    <a href="#products" class="search-result-item" style="color: #2C2520;" onclick="document.getElementById('searchInput').value='${dm.ten}'; document.getElementById('searchForm').dispatchEvent(new Event('submit')); return false;">
                                        <i class="fas fa-search" style="margin-right: 10px; color: #ccc;"></i>
                                        Tìm sản phẩm trong <b>${dm.ten}</b>
                                    </a>
                                `;
                            });
                        }

                        if (result.products && result.products.length > 0) {
                            htmlContent += `<div class="search-category-title">Sản phẩm cụ thể</div>`;
                            result.products.forEach(sanpham => {
                                const imgPath = sanpham.hinhanh ? 'images/' + sanpham.hinhanh : 'https://via.placeholder.com/100?text=No+Img';
                                const formatPrice = new Intl.NumberFormat('vi-VN').format(sanpham.gia || 0) + 'đ';
                                htmlContent += `
                                    <a href="chitiet.php?id=${sanpham.id}" class="search-result-item">
                                        <img src="${imgPath}" class="search-result-img" alt="${sanpham.ten}">
                                        <div class="search-result-info">
                                            <h4>${sanpham.ten}</h4>
                                            <p class="search-result-price">${formatPrice}</p>
                                        </div>
                                    </a>
                                `;
                            });
                        }

                        if (htmlContent !== '') {
                            searchDropdown.innerHTML = htmlContent;
                            searchDropdown.style.display = 'block';
                        } else {
                            searchDropdown.innerHTML = '<div style="padding:15px; text-align:center; color:#999; font-size: 14px;">Không tìm thấy tác phẩm nào...</div>';
                            searchDropdown.style.display = 'block';
                        }
                    }
                })
                .catch(err => console.error("Lỗi:", err));
        } else {
            searchDropdown.style.display = 'none';
        }
    });

    document.addEventListener('click', function(e) {
        if (!searchInputLive.contains(e.target) && !searchDropdown.contains(e.target)) {
            searchDropdown.style.display = 'none';
        }
    });
}

// ========================================================
// 🔥 ẤN NÚT KÍNH LÚP HOẶC ẤN ENTER (ĐỔ RA LƯỚI BÊN DƯỚI)
// ========================================================
document.getElementById('searchForm').addEventListener('submit', function(e) {
    e.preventDefault(); 
    
    const keywords = document.getElementById('searchInput').value.trim();
    const gridContainer = document.getElementById('productGrid');
    const mainTitle = document.getElementById('productsTitle');
    const subTitle = document.getElementById('searchSubTitle');

    fetch(`search_api.php?search=${encodeURIComponent(keywords)}`)
    .then(response => response.json())
    .then(result => {
        if(result.status === 'success') {
            if(keywords !== '') {
                mainTitle.innerText = `Kết quả tìm kiếm cho: "${keywords}"`;
                subTitle.innerHTML = `<p style="text-align: center; margin-top: -15px; margin-bottom: 25px;"><a href="index.php" style="color: #8B5A2B; font-weight: 600; text-decoration: none;"><i class="fas fa-arrow-left"></i> Xóa bộ lọc, quay về tất cả sản phẩm</a></p>`;
            } else {
                mainTitle.innerText = "Tác Phẩm Nổi Bật";
                subTitle.innerHTML = "";
            }

            gridContainer.innerHTML = ""; 
            const productList = result.products || result.data || []; 

            if(productList.length > 0) {
                productList.forEach(sanpham => {
                    const imgPath = sanpham.hinhanh ? 'images/' + sanpham.hinhanh : 'https://via.placeholder.com/300x300?text=Gom+Su';
                    const formatPrice = new Intl.NumberFormat('vi-VN').format(sanpham.gia || 0) + 'đ';
                    
                    const cardHtml = `
                        <div class="card">
                            <a href="chitiet.php?id=${sanpham.id}" style="text-decoration: none; color: inherit; display: block;">
                                <div class="card-img">
                                    <img src="${imgPath}" alt="${sanpham.ten}">
                                </div>
                                <h3>${sanpham.ten}</h3>
                                <div class="meta-info">
                                    <span><b>Men:</b> ${sanpham.chatlieu || 'Cổ truyền'}</span>
                                    <span><b>Xuất xứ:</b> ${sanpham.xuatsu || 'Bát Tràng'}</span>
                                </div>
                                <div class="price">${formatPrice}</div>
                            </a>
                            <button class="btn" onclick="buyNowAjax(event, ${sanpham.id})">Thêm vào giỏ</button>
                        </div>
                    `;
                    gridContainer.insertAdjacentHTML('beforeend', cardHtml);
                });
            } else {
                gridContainer.innerHTML = `
                    <div style="grid-column: 1/-1; text-align:center; padding: 50px 0;">
                        <i class="fas fa-search-minus" style="font-size: 40px; color: #ccc; margin-bottom: 15px;"></i>
                        <p style="color:#666; font-size: 16px;">Không tìm thấy tác phẩm gốm sứ nào phù hợp với từ khóa của bạn!</p>
                    </div>`;
            }

            document.getElementById('products').scrollIntoView({ behavior: 'smooth' });
            if(searchDropdown) searchDropdown.style.display = 'none';
        }
    })
    .catch(err => console.error("Lỗi:", err));
});

// --- KHỐI AI CHAT ---
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('status') === 'register_success') {
    Swal.fire({ icon: 'success', title: 'Chào mừng thành viên mới!', text: 'Tài khoản Gốm Sứ Mộc của bạn đã được kích hoạt thành công!', confirmButtonColor: '#8B5A2B' });
}

function toggleAiChat() {
    const chatBox = document.getElementById('aiChatBox');
    chatBox.style.display = (chatBox.style.display === 'none' || chatBox.style.display === '') ? 'flex' : 'none';
}

function sendMsgToAi() {
    const inputField = document.getElementById('aiChatInput');
    const msgText = inputField.value.trim();
    if (msgText === '') return;

    const chatBody = document.getElementById('aiChatBody');
    const userHtml = `<div style="align-self: flex-end; background: #8B5A2B; color: white; padding: 10px 14px; border-radius: 14px 14px 2px 14px; max-width: 80%; line-height: 1.4;">${msgText}</div>`;
    chatBody.insertAdjacentHTML('beforeend', userHtml);
    inputField.value = ''; 
    chatBody.scrollTop = chatBody.scrollHeight; 

    const loadId = 'ai_load_' + Date.now();
    const loadingHtml = `
        <div id="${loadId}" style="align-self: flex-start; background: #E6DFD3; color: #2C2520; padding: 10px 14px; border-radius: 14px 14px 14px 2px; max-width: 80%;">
            <i class="fas fa-spinner fa-spin"></i> Mộc Trợ Lý đang tính bấm quẻ...
        </div>`;
    chatBody.insertAdjacentHTML('beforeend', loadingHtml);
    chatBody.scrollTop = chatBody.scrollHeight;

    fetch('ai_chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: msgText })
    })
    .then(res => res.json())
    .then(data => {
        document.getElementById(loadId).remove();
        if (data.status === 'success') {
            const formattedReply = data.reply.replace(/\n/g, '<br>');
            const aiHtml = `<div style="align-self: flex-start; background: #E6DFD3; color: #2C2520; padding: 10px 14px; border-radius: 14px 14px 14px 2px; max-width: 80%; line-height: 1.4;">${formattedReply}</div>`;
            chatBody.insertAdjacentHTML('beforeend', aiHtml);
        } else {
            const errMsg = data.reply ? data.reply.replace(/\n/g, '<br>') : 'Lỗi hệ thống rồi bro ơi!';
            const errHtml = `<div style="align-self: flex-start; background: #FFD2D2; color: #D8000C; padding: 10px 14px; border-radius: 14px 14px 14px 2px; max-width: 80%; line-height: 1.4;">${errMsg}</div>`;
            chatBody.insertAdjacentHTML('beforeend', errHtml);
        }
        chatBody.scrollTop = chatBody.scrollHeight;
    })
    .catch(err => {
        document.getElementById(loadId).remove();
        chatBody.insertAdjacentHTML('beforeend', `<div style="align-self: flex-start; background: #FFD2D2; color: #D8000C; padding: 10px 14px; border-radius: 14px 14px 14px 2px; max-width: 80%; line-height: 1.4;">Lỗi mất kết nối máy chủ!</div>`);
    });
}
</script>
</body> 
</html>