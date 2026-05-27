<?php
// FILE: ai_chat.php (Bản chuẩn hóa dứt điểm - Kết nối Gemini API vĩnh viễn)
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    require_once 'connect.php';
    global $conn;

    if (!$conn) {
        throw new Exception("Kết nối cơ sở dữ liệu quanly_gomsu thất bại!");
    }

    // 1. Nhận tin nhắn từ phía Khung chat gửi lên
    $dataInput = json_decode(file_get_contents('php://input'), true);
    $user_msg = isset($dataInput['message']) ? trim($dataInput['message']) : '';

    if (empty($user_msg)) {
        throw new Exception("Nội dung câu hỏi của khách đang bị trống!");
    }

    // 2. 🔥 CHIÊU CONTEXT INJECTION: Bóc danh sách sản phẩm thực tế làm "Phao thi"
    $sql_sp = "SELECT ten, gia, chatlieu, xuatsu FROM sanpham ORDER BY id DESC LIMIT 20";
    $result_sp = $conn->query($sql_sp);

    $danh_sach_phao = "";
    if ($result_sp && $result_sp->num_rows > 0) {
        $stt = 1;
        while ($row = $result_sp->fetch_assoc()) {
            $danh_sach_phao .= "{$stt}. Tên tác phẩm: {$row['ten']} - Giá: " . number_format($row['gia'], 0, ',', '.') . "đ - Chất liệu/Men: {$row['chatlieu']} - Nơi chế tác: {$row['xuatsu']}\n";
            $stt++;
        }
    } else {
        $danh_sach_phao = "Hiện tại cửa hàng đang cập nhật thêm tác phẩm gốm mới.";
    }

    // ========================================================
    // 🔥 CẤU HÌNH ĐÃ ĐƯỢC KHỚP KHÍT 100% VỚI KÊNH KHẢ DỤNG CỦA GOOGLE
    // ========================================================
    $apiKey = "AIzaSyCTuuNdBUmacYjfoRhu-GfK80_38WbH1Ao"; // Key xịn của Đức bro
    
    $apiVersion = "v1beta";                // Cổng kết nối thử nghiệm ổn định
    $modelName  = "gemini-flash-latest";   // 🎯 ĐÃ FIX: Tên mô hình khớp đét với bảng dò kênh Google cấp quyền

    $url = "https://generativelanguage.googleapis.com/" . $apiVersion . "/models/" . $modelName . ":generateContent?key=" . $apiKey;
    // ========================================================

    // 4. 🔥 CHIÊU PROMPT ENGINEERING: Nạp lệnh tối cao bắt AI nhập vai chuyên gia
    $system_instruction = "Bạn là 'Mộc Trợ Lý' - Robot AI chuyên tư vấn phong thủy và bán hàng của cửa hàng 'Gốm Sứ Mộc'.\n\n";
    $system_instruction .= "QUY TẮC ĐÁP ỨNG BẮT BUỘC:\n";
    $system_instruction .= "1. Luôn trả lời bằng tiếng Việt thân thiện, nhã nhặn, dạ thưa lễ phép với khách hàng.\n";
    $system_instruction .= "2. Chuyên tư vấn chọn bình gốm nghệ thuật, ấm chén, đồ thờ cúng hợp mệnh phong thủy Kim, Mộc, Thủy, Hỏa, Thổ.\n";
    $system_instruction .= "3. ĐÂY LÀ DANH SÁCH SẢN PHẨM THỰC TẾ TRONG KHO CỦA TIỆM:\n" . $danh_sach_phao . "\n";
    $system_instruction .= "Hãy ưu tiên dùng danh sách trên để tư vấn, đọc đúng tên và báo chính xác giá tiền cho khách. Tuyệt đối không tự bịa ra sản phẩm và giá tiền nằm ngoài danh sách này.\n";
    $system_instruction .= "4. Nếu khách hỏi những câu không liên quan đến gốm sứ phong thủy (như giải toán, viết code, chính trị...), hãy từ chối lịch sự: 'Dạ, Mộc Trợ Lý chỉ am hiểu về gốm sứ và phong thủy thôi ạ, mong quý khách thông cảm!'\n\n";
    $system_instruction .= "CÂU HỎI CỦA KHÁCH HÀNG: " . $user_msg;
    $prompt = "Bạn là 'Mộc Trợ Lý' - AI tư vấn phong thủy và bán hàng của cửa hàng 'Gốm Sứ Mộc'.\n";
    $prompt .= "1. Hãy thưa gửi lịch sự, tư vấn đồ gốm hợp mệnh (Kim/Mộc/Thủy/Hỏa/Thổ).\n";
    
    $prompt .= "2. BẮT BUỘC: Trả lời thật ngắn gọn, cô đọng, tối đa chỉ từ 2 đến 3 câu ngắn. Tuyệt đối không viết thành đoạn văn dài dòng để vừa vặn khung chat nhỏ.\n";
    
    $prompt .= "3. Sản phẩm thực tế tại cửa hàng:\n" . $danh_sach_phao . "\n";
    $prompt .= "4. Ưu tiên tư vấn sản phẩm trên và báo đúng giá. Từ chối câu hỏi không liên quan gốm sứ phong thủy.\n";
    $prompt .= "Khách hỏi: " . $user_msg;
    $payload = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $system_instruction]
                ]
            ]
        ]
    ];

    // 5. Tiến hành gọi đường truyền cURL sang server Google API
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    // 🛡️ BẬT LỆNH VƯỢT RÀO SSL chạy trên Localhost máy Acer Predator
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

    $response = curl_exec($ch);
    
    if (curl_errno($ch)) {
        throw new Exception("Lỗi kết nối mạng cURL: " . curl_error($ch));
    }
    curl_close($ch);

    $res_arr = json_decode($response, true);

    // 6. Bẫy lỗi trả về từ server Google
    if (isset($res_arr['error'])) {
        throw new Exception("Lỗi từ Google API công bố: " . $res_arr['error']['message']);
    }

    // 7. Bóc tách văn bản trả lời thành công
    if (isset($res_arr['candidates'][0]['content']['parts'][0]['text'])) {
        $ai_reply = $res_arr['candidates'][0]['content']['parts'][0]['text'];
        echo json_encode(['status' => 'success', 'reply' => $ai_reply], JSON_UNESCAPED_UNICODE);
    } else {
        throw new Exception("Không thể bóc tách cấu trúc câu chữ phản hồi từ Gemini!");
    }

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'reply' => "⚠️ Úi, lỗi rồi Đức bro ơi! Chi tiết: " . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
exit();