<?php
// FILE: payos.php (Bản All-In-One sạch lỗi chính tả & Đồng bộ tối cao)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';
require_once 'vendor/autoload.php'; 

use PayOS\PayOS;

header('Content-Type: application/json');

// --- KHỐI AJAX 1: TIẾP NHẬN YÊU CẦU THAY ĐỔI GIỎ HÀNG KHÔNG TẢI LẠI TRANG ---
$input = json_decode(file_get_contents('php://input'), true);

if (isset($input['action'])) {
    $action = $input['action'];
    $id_sp = intval($input['id_sp'] ?? 0);

    if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }

    // Luồng A: Thêm từ nút "Thêm vào giỏ" (Hỗ trợ cả trang chủ lẫn số lượng động ở trang chi tiết)
    if ($action === 'add' && $id_sp > 0) {
        // Bắt số lượng truyền sang, nếu không có (như ở trang chủ) thì mặc định là 1
        $qty_to_add = isset($input['quantity']) ? intval($input['quantity']) : 1;
        if ($qty_to_add <= 0) { $qty_to_add = 1; }

        $res = $conn->query("SELECT id, ten, gia, hinhanh FROM sanpham WHERE id = $id_sp");
        if ($res && $res->num_rows > 0) {
            $sp = $res->fetch_assoc();
            if (isset($_SESSION['cart'][$id_sp])) {
                // Thay vì += 1, chúng ta cộng với số lượng thực tế khách chọn
                $_SESSION['cart'][$id_sp]['quantity'] += $qty_to_add;
            } else {
                $_SESSION['cart'][$id_sp] = [
                    'id' => intval($sp['id']),
                    'name' => $sp['ten'],
                    'price' => intval($sp['gia']),
                    'image' => $sp['hinhanh'],
                    'quantity' => $qty_to_add // Gán số lượng ban đầu
                ];
            }
            echo json_encode(['status' => 'success', 'cart' => array_values($_SESSION['cart'])]);
            exit;
        }
    }

    // Luồng B: Ấn nút cộng (+) trừ (-) thay đổi số lượng ở trang thanh toán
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

    // Luồng C: Ấn nút Thùng rác xóa bỏ hoàn toàn sản phẩm khỏi Session PHP
    if ($action === 'remove' && $id_sp > 0) {
        if (isset($_SESSION['cart'][$id_sp])) {
            unset($_SESSION['cart'][$id_sp]);
        }
        echo json_encode(['status' => 'success', 'cart' => array_values($_SESSION['cart'])]);
        exit;
    }
}

// --- KHỐI 2: KHỞI TẠO ĐƠN HÀNG VÀ KẾT NỐI API CỔNG PAYOS ---
$PAYOS_CLIENT_ID     = "8bebff7e-e7dd-4811-9b1c-1e60f53a2e02";
$PAYOS_API_KEY       = "b44c4c68-0f2c-476f-85fe-b189f047d816";
$PAYOS_CHECKSUM_KEY  = "b57ce196d7eeda0bf36c03a170dc7aede564f0e6d854c5832274021747d9919f";

$payOS = new PayOS($PAYOS_CLIENT_ID, $PAYOS_API_KEY, $PAYOS_CHECKSUM_KEY);

if (empty($input)) {
    echo json_encode(['status' => 'error', 'message' => 'Dữ liệu gói tin đơn đặt hàng trống!']);
    exit;
}

$is_repay = isset($input['order_id']) && intval($input['order_id']) > 0;

if ($is_repay) {
    $order_id = intval($input['order_id']);
    $res_dh = $conn->query("SELECT tongtien, trangthai, loai_dh FROM donhang WHERE id = $order_id");
    $dh = $res_dh->fetch_assoc();
    $total_amount = intval($dh['tongtien']);
    $loai_dh = $dh['loai_dh'];
    $payment_method = 'banking';
} else {
    $hoten           = isset($input['hoten']) ? trim($input['hoten']) : '';
    $sdt             = isset($input['sdt']) ? trim($input['sdt']) : '';
    $diachi          = isset($input['diachi']) ? trim($input['diachi']) : 'Mua tại quầy';
    $ghichu          = isset($input['ghichu']) ? trim($input['ghichu']) : '';
    $payment_method  = isset($input['payment']) ? trim($input['payment']) : 'banking'; 
    $items           = isset($input['items']) ? $input['items'] : [];
    $total_amount    = isset($input['total']) ? (int)$input['total'] : 0; 

    $loai_dh = 'Online'; $trangthai = 'Mới'; 
    if ((isset($_SESSION['vai_tro']) && $_SESSION['vai_tro'] === 'staff') || strpos($payment_method, '_pos') !== false) {
        $loai_dh = 'Tại quầy'; $trangthai = 'Đã thanh toán'; 
    }

    // Kiểm tra số lượng tồn kho thực tế trước khi cho phép đặt đơn
    foreach ($items as $item) {
        $id_sp = intval($item['id']);
        $sl_mua = intval($item['quantity'] ?? 1);
        $res = $conn->query("SELECT ten, soluong_kho FROM sanpham WHERE id = $id_sp");
        if ($res && $res->num_rows > 0) {
            $sp = $res->fetch_assoc();
            if ($sp['soluong_kho'] < $sl_mua) {
                echo json_encode(['status' => 'error', 'message' => "Tác phẩm '{$sp['ten']}' trong kho hiện chỉ còn {$sp['soluong_kho']} mẫu!"]);
                exit;
            }
        }
    }

    $id_kh = (isset($_SESSION['user_id']) && isset($_SESSION['vai_tro']) && $_SESSION['vai_tro'] === 'client') ? intval($_SESSION['user_id']) : null;
    $sql = "INSERT INTO donhang (idkhachhang, hoten, sdt, diachi, ghichu, tongtien, loai_dh, trangthai) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssiss", $id_kh, $hoten, $sdt, $diachi, $ghichu, $total_amount, $loai_dh, $trangthai);

    if ($stmt->execute()) {
        $order_id = $stmt->insert_id;
        foreach ($items as $item) {
            $id_sp = intval($item['id']);
            $sl_mua = intval($item['quantity'] ?? 1);
            $gia = intval($item['price']);
            $conn->query("INSERT INTO chitietdonhang (iddonhang, idsanpham, soluong, gialucdat) VALUES ($order_id, $id_sp, $sl_mua, $gia)");
            $conn->query("UPDATE sanpham SET soluong_kho = soluong_kho - $sl_mua WHERE id = $id_sp");
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Lỗi kết nối CSDL khi ghi nhận thông tin đơn hàng.']);
        exit;
    }
}

if ($loai_dh === 'Tại quầy') {
    echo json_encode(['status' => 'success', 'redirect_url' => 'admin_orders.php?status=success_pos&order_id=' . $order_id]);
    exit();
}

if ($payment_method == 'banking') {
    try {
        $YOUR_DOMAIN = "https://subsynodical-seamiest-synthia.ngrok-free.dev"; 
        $orderCode = intval(rand(100000, 999999) . $order_id); 
        $current_folder = basename(__DIR__);
        $data = [
            "orderCode"   => $orderCode,
            "amount"      => $total_amount,
            "description" => "DH " . $order_id,
            "items"       => [], 
            "returnUrl"   => $YOUR_DOMAIN . "/" . $current_folder . "/thongtintaikhoan.php?status=success",
            "cancelUrl"   => $YOUR_DOMAIN . "/" . $current_folder . "/checkout.php?cancel_order=" . $order_id
        ];
        $response = $payOS->createPaymentLink($data);
        echo json_encode(['status' => 'success', 'redirect_url' => $response['checkoutUrl']]);
    } catch (\Throwable $th) {
        echo json_encode(['status' => 'error', 'message' => 'Lỗi đồng bộ API. Không thể khởi tạo cổng ngân hàng PayOS.']);
    }
} else {
    echo json_encode(['status' => 'success', 'redirect_url' => 'thongtintaikhoan.php?order_id=' . $order_id . '&status=success_cod']);
}
exit();
?>