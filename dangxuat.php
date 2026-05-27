
<?php
// FILE: dangxuat.php (Xử lý xóa Session đăng nhập an toàn)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset($_SESSION['user_id']);
unset($_SESSION['hoten']);
unset($_SESSION['vai_tro']);


header("Location: index.php?status=logout_success");
exit();
?>