<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';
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
            <form id="searchForm" class="search-box">
                <input type="text" id="searchInput" placeholder="Tìm tác phẩm gốm sứ...">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>
            <div class="header-actions">
                <a href="checkout.php" class="action-btn cart-btn"><i class="fas fa-shopping-bag"></i><span id="cartCount">0</span></a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php else: ?>
                    <a href="dangnhap.php" class="action-btn user-btn"><i class="fas fa-user-circle"></i> Tài khoản</a>
                <?php endif; ?>
            </div>
        </div>
        <nav class="header-nav">
            <a href="index.php">Trang chủ</a>
            <a href="index.php#products">Sản phẩm</a>
            <a href="story.php">Câu chuyện nghề</a>
            <a href="lienhe.php">Liên hệ</a>
        </nav>
    </header>