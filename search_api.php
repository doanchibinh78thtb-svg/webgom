<?php
// FILE: search_api.php (API xử lý tìm kiếm không tải lại trang)
header('Content-Type: application/json; charset=utf-8');
require_once 'connect.php'; 
global $conn;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$danhmuc_list = [];
$sanpham_list = [];

if (!empty($search)) {
    $search_param = "%" . $search . "%";

    // 1. TÌM KIẾM TRONG BẢNG DANH MỤC (Cột 'ten')
    $sql_dm = "SELECT id, ten FROM danhmuc WHERE ten LIKE ? LIMIT 3";
    $stmt_dm = $conn->prepare($sql_dm);
    $stmt_dm->bind_param("s", $search_param);
    $stmt_dm->execute();
    $result_dm = $stmt_dm->get_result();
    
    if ($result_dm && $result_dm->num_rows > 0) {
        while ($row = $result_dm->fetch_assoc()) {
            $danhmuc_list[] = $row;
        }
    }

    // 2. TÌM KIẾM TRONG BẢNG SẢN PHẨM (Cột 'ten', 'chatlieu', 'xuatsu')
    $sql_sp = "SELECT id, ten, gia, hinhanh, chatlieu, xuatsu FROM sanpham WHERE ten LIKE ? OR chatlieu LIKE ? OR xuatsu LIKE ? ORDER BY id DESC LIMIT 5";
    $stmt_sp = $conn->prepare($sql_sp);
    $stmt_sp->bind_param("sss", $search_param, $search_param, $search_param);
    $stmt_sp->execute();
    $result_sp = $stmt_sp->get_result();
    
    if ($result_sp && $result_sp->num_rows > 0) {
        while ($row = $result_sp->fetch_assoc()) {
            $sanpham_list[] = $row;
        }
    }
}

// Bắn dữ liệu về cho JavaScript
echo json_encode([
    'status' => 'success',
    'categories' => $danhmuc_list,
    'products' => $sanpham_list
], JSON_UNESCAPED_UNICODE);
exit();
?>