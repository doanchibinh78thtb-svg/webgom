<?php
// FILE: webhook.php (Bản tiếp nhận bản tin PayOS tự động cập nhật đơn hàng - Đã sửa lỗi nuốt số 0)
require_once 'connect.php';
require_once 'vendor/autoload.php';

// Cấu hình chìa khóa để xác thực chữ ký bản tin bảo mật
$PAYOS_CLIENT_ID     = "8bebff7e-e7dd-4811-9b1c-1e60f53a2e02";
$PAYOS_API_KEY       = "b44c4c68-0f2c-476f-85fe-b189f047d816";
$PAYOS_CHECKSUM_KEY  = "b57ce196d7eeda0bf36c03a170dc7aede564f0e6d854c5832274021747d9919f";

use PayOS\PayOS;
$payOS = new PayOS($PAYOS_CLIENT_ID, $PAYOS_API_KEY, $PAYOS_CHECKSUM_KEY);

// Báo ngay trạng thái 200 OK cho tổng đài PayOS
http_response_code(200);
echo json_encode(["success" => true]);

// Đọc gói bản tin giao dịch ngân hàng gửi về
$body = file_get_contents('php://input');
$data = json_decode($body, true);

if ($data) {
    try {
        // Kiểm tra chữ ký bảo mật chống hacker giả mạo hóa đơn
        $webhookData = $payOS->verifyPaymentWebhookData($data);
        $orderCode = (string)$webhookData['orderCode']; // Ép chặt về kiểu chuỗi ký tự
        
        // GIẢI PHÁP AN TOÀN: Đọc mô tả giao dịch "DH {id}" để lấy ID đơn hàng gốc, 
        // hoàn toàn không sợ bị thuật toán nuốt mất số 0 của chuỗi rand nữa!
        $description = $webhookData['description']; // Chuỗi trả về có dạng "DH 12"
        $orderId = intval(str_replace("DH ", "", $description));

        if ($orderId > 0) {
            // Tiến hành cập nhật trạng thái đơn hàng sang Đã thanh toán
            $trangthai_moi = "Đã thanh toán";
            $stmt = $conn->prepare("UPDATE donhang SET trangthai = ? WHERE id = ?");
            $stmt->bind_param("si", $trangthai_moi, $orderId);
            $stmt->execute();
            $stmt->close();
            
            // Ghi nhận lịch sử xử lý thành công để kiểm tra khi cần
            file_put_contents('success_webhook.txt', date('Y-m-d H:i:s') . " - Đơn hàng #$orderId đã cập nhật trạng thái Đã thanh toán.\n", FILE_APPEND);
        }

    } catch (\Throwable $th) {
        // Ghi log lỗi nếu xác thực thất bại
        file_put_contents('error_webhook.txt', date('Y-m-d H:i:s') . " - Lỗi xác thực: " . $th->getMessage() . "\n", FILE_APPEND);
    }
}
exit();
?>