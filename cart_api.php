<?php
// FILE: cart_api.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';
global $conn;

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['action'])) {
    echo json_encode(['status' => 'error', 'message' => 'Yêu cầu không hợp lệ!']);
    exit;
}

$action = $input['action'];
$id_sp = intval($input['id_sp'] ?? 0);

if (!isset($_SESSION['cart'])) { 
    $_SESSION['cart'] = []; 
}

// 1. Luồng THÊM sản phẩm (Dùng cho cả Trang chủ và Số lượng động ở trang Chi tiết)
if ($action === 'add' && $id_sp > 0) {
    $qty_to_add = isset($input['quantity']) ? intval($input['quantity']) : 1;
    if ($qty_to_add <= 0) { $qty_to_add = 1; }

    $sql = "SELECT id, ten, gia, hinhanh FROM sanpham WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_sp);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {
        $sp = $res->fetch_assoc();
        if (isset($_SESSION['cart'][$id_sp])) {
            $_SESSION['cart'][$id_sp]['quantity'] += $qty_to_add;
        } else {
            $_SESSION['cart'][$id_sp] = [
                'id' => intval($sp['id']),
                'name' => $sp['ten'],
                'price' => intval($sp['gia']),
                'image' => $sp['hinhanh'],
                'quantity' => $qty_to_add
            ];
        }
        echo json_encode(['status' => 'success', 'cart' => array_values($_SESSION['cart'])]);
        exit;
    }
}

// 2. Luồng CẬP NHẬT số lượng (Dùng tại trang checkout.php)
if ($action === 'update_qty' && $id_sp > 0) {
    $new_qty = intval($input['quantity'] ?? 1);
    if ($new_qty <= 0) {
        unset($_SESSION['cart'][$id_sp]);
    } else {
        $_SESSION['cart'][$id_sp]['quantity'] = $new_qty;
    }
    echo json_encode(['status' => 'success', 'cart' => array_values($_SESSION['cart'])]);
    exit;
}

// 3. Luồng XÓA sản phẩm khỏi giỏ
if ($action === 'remove' && $id_sp > 0) {
    if (isset($_SESSION['cart'][$id_sp])) {
        unset($_SESSION['cart'][$id_sp]);
    }
    echo json_encode(['status' => 'success', 'cart' => array_values($_SESSION['cart'])]);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Thao tác không được hỗ trợ']);
exit;