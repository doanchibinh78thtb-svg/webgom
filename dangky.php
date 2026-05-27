<?php
// FILE: dangky.php (Gộp Giao Diện Xịn + Xử Lý Đăng Ký AJAX Đầy Đủ Trường tendangnhap)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';
global $conn;

// --- PHẦN 1: XỬ LÝ ĐĂNG KÝ (Khi có yêu cầu AJAX POST gửi lên) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $hoten  = trim($_POST['reg_hoten'] ?? '');
    $email  = trim($_POST['reg_email'] ?? '');
    $user   = trim($_POST['reg_user'] ?? ''); // Tên đăng nhập mới tinh
    $pass   = $_POST['reg_pass'] ?? '';
    $repass = $_POST['reg_repass'] ?? '';

    // Kiểm tra xem có bỏ trống trường nào không
    if (empty($hoten) || empty($email) || empty($user) || empty($pass) || empty($repass)) {
        echo json_encode(['status' => 'error', 'message' => 'Vui lòng điền đầy đủ tất cả các trường dữ liệu!']);
        exit;
    }

    // Kiểm tra mật khẩu nhập lại có khớp nhau không
    if ($pass !== $repass) {
        echo json_encode(['status' => 'error', 'message' => 'Mật khẩu nhập lại không khớp nhau, kiểm tra lại bro!']);
        exit;
    }

    // Kiểm tra xem Email hoặc Tên đăng nhập này đã bị ai đăng ký trước đó chưa
    $stmt_check = $conn->prepare("SELECT id FROM khachhang WHERE email = ? OR tendangnhap = ?");
    $stmt_check->bind_param("ss", $email, $user);
    $stmt_check->execute();
    if ($stmt_check->get_result()->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Tên đăng nhập hoặc Email này đã tồn tại trên hệ thống!']);
        exit;
    }

    // Tiến hành chèn dữ liệu tài khoản mới vào bảng khachhang
    $stmt_ins = $conn->prepare("INSERT INTO khachhang (hoten, email, tendangnhap, matkhau) VALUES (?, ?, ?, ?)");
    $stmt_ins->bind_param("ssss", $hoten, $email, $user, $pass);
    
    if ($stmt_ins->execute()) {
        // Đăng ký thành công -> Tự động kích hoạt Session đăng nhập luôn cho tiện
        $new_id = $stmt_ins->insert_id;
        $_SESSION['user_id'] = $new_id;
        $_SESSION['hoten'] = $hoten; 
        $_SESSION['vai_tro'] = 'client';
        
        echo json_encode([
            'status' => 'success',
            'redirect_url' => 'index.php?status=register_success',
            'message' => 'Tạo tài khoản thành công! Đang vào cửa hàng...'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Lỗi hệ thống CSDL, không thể đăng ký!']);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Ký Tài Khoản Mộc - Gốm Sứ Việt</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* NÚT QUAY VỀ TRANG CHỦ GÓC TRÁI CAO CẤP */
        .btn-back-home {
            position: absolute;
            top: 20px;
            left: 20px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #8B4513; 
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            padding: 10px 18px;
            border: 1px solid #E6DFD3;
            border-radius: 4px;
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: 0.3s ease;
            z-index: 999;
        }

        .btn-back-home:hover {
            background: #FAF7F2;
            color: #A0522D;     
            border-color: #8B4513;
            transform: translateX(-3px);
        }  
        
        /* BIẾN MÀU THƯƠNG HIỆU ĐỒNG BỘ */
        :root {
            --mau-chu-dao: #8B5A2B; 
            --mau-chu-dao-hover: #6E4720;
            --nen-gradient: linear-gradient(135deg, #F5F2EB 0%, #E6DFD3 100%);
            --mau-chu: #2C2520;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: var(--nen-gradient);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px; /* Tăng padding để co dãn form thoải mái */
        }

        .register-container {
            background: #ffffff;
            width: 100%;
            max-width: 460px;
            padding: 40px 35px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(44, 37, 32, 0.08);
            border: 1px solid rgba(230, 223, 211, 0.5);
        }

        .register-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .register-header .logo-icon {
            font-size: 42px;
            color: var(--mau-chu-dao);
            margin-bottom: 12px;
        }

        .register-header h2 {
            font-size: 24px;
            color: var(--mau-chu);
            font-weight: 700;
            margin-bottom: 6px;
        }

        .register-header p {
            font-size: 14px;
            color: #8A827C;
        }

        .alert-box {
            background: #FDF2F2;
            color: #EC4899;
            padding: 12px 15px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 20px;
            border-left: 4px solid #EF4444;
            display: none; 
            align-items: center;
            gap: 10px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--mau-chu);
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #A39A94;
            font-size: 16px;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px 12px 45px;
            font-size: 14px;
            border: 1px solid #DDD7CD;
            border-radius: 10px;
            color: var(--mau-chu);
            background-color: #FAFAf9;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            border-color: var(--mau-chu-dao);
            background-color: #ffffff;
            box-shadow: 0 0 0 4px rgba(139, 90, 43, 0.15);
        }

        .btn-register {
            width: 100%;
            padding: 14px;
            background: var(--mau-chu-dao);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .btn-register:hover {
            background: var(--mau-chu-dao-hover);
            box-shadow: 0 4px 12px rgba(139, 90, 43, 0.25);
        }

        .btn-register:disabled {
            background: #CBB9A8;
            cursor: not-allowed;
        }

        .register-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
            color: #666;
        }

        .register-footer a {
            color: var(--mau-chu-dao);
            text-decoration: none;
            font-weight: 600;
        }

        .register-footer a:hover {
            text-decoration: underline;
        }

        .spinner {
            animation: spin 1s linear infinite;
            display: none;
        }

        @keyframes spin {
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <a href="index.php" class="btn-back-home">
        <i class="fas fa-arrow-left"></i> Quay về trang chủ
    </a>

    <div class="register-container">
        <div class="register-header">
            <div class="logo-icon"><i class="fa-solid fa-gopuram"></i></div>
            <h2>Gia Nhập Thành Viên Mộc</h2>
            <p>Tạo tài khoản để theo dõi lịch sử đơn hàng</p>
        </div>

        <div class="alert-box" id="alertBox">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span id="errorMsg"></span>
        </div>

        <form id="registerForm">
            <div class="form-group">
                <label for="reg_hoten">Họ và tên của bạn</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" id="reg_hoten" name="reg_hoten" class="form-control" placeholder="Ví dụ: Đinh Anh Đức" required>
                </div>
            </div>

            <div class="form-group">
                <label for="reg_email">Hòm thư Email</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" id="reg_email" name="reg_email" class="form-control" placeholder="ducgomsu@gmail.com" required>
                </div>
            </div>

            <div class="form-group">
                <label for="reg_user">Tên đăng nhập mới</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-user-tag"></i>
                    <input type="text" id="reg_user" name="reg_user" class="form-control" placeholder="Tên đăng nhập viết liền không dấu..." required>
                </div>
            </div>

            <div class="form-group">
                <label for="reg_pass">Mật khẩu bảo mật</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="reg_pass" name="reg_pass" class="form-control" placeholder="Tối thiểu 6 ký tự..." required>
                </div>
            </div>

            <div class="form-group">
                <label for="reg_repass">Nhập lại mật khẩu</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-key"></i>
                    <input type="password" id="reg_repass" name="reg_repass" class="form-control" placeholder="Xác nhận lại mật khẩu chính xác..." required>
                </div>
            </div>

            <button type="submit" class="btn-register" id="btnSubmit">
                <i class="fa-solid fa-circle-notch spinner" id="registerSpinner"></i>
                <span id="btnText">Đăng Ký Tài Khoản</span>
            </button>
        </form>

        <div class="register-footer">
            Đã có tài khoản thành viên? <a href="dangnhap.php">Đăng nhập ngay</a>
        </div>
    </div>

<script>
document.getElementById('registerForm').addEventListener('submit', function(e) {
    e.preventDefault(); 

    const form = this;
    const alertBox = document.getElementById('alertBox');
    const errorMsg = document.getElementById('errorMsg');
    const btnSubmit = document.getElementById('btnSubmit');
    const spinner = document.getElementById('registerSpinner');
    const btnText = document.getElementById('btnText');

    alertBox.style.display = 'none';
    const formData = new FormData(form);

    btnSubmit.disabled = true;
    spinner.style.display = 'inline-block';
    btnText.innerText = 'Hệ thống đang xử lý tạo dữ liệu...';

    // Bắn gói tin POST lên chính file dangky.php hiện tại
    fetch('dangky.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            btnText.innerText = 'Thành công! Đang chuyển hướng...';
            setTimeout(() => {
                window.location.href = data.redirect_url;
            }, 800);
        } else {
            // Nhả phanh nút bấm nếu dính lỗi đầu vào
            btnSubmit.disabled = false;
            spinner.style.display = 'none';
            btnText.innerText = 'Đăng Ký Tài Khoản';
            
            errorMsg.innerText = data.message;
            alertBox.style.display = 'flex';
        }
    })
    .catch(error => {
        btnSubmit.disabled = false;
        spinner.style.display = 'none';
        btnText.innerText = 'Đăng Ký Tài Khoản';
        
        errorMsg.innerText = 'Không thể liên kết đến máy chủ cơ sở dữ liệu!';
        alertBox.style.display = 'flex';
    });
});
</script>

</body>
</html>