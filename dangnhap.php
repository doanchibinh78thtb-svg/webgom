<?php
// FILE: dangnhap.php (Bản chuẩn hóa: Đăng nhập bằng cả Tên đăng nhập hoặc Email)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'connect.php';
global $conn;

// --- PHẦN 1: XỬ LÝ ĐĂNG NHẬP CHUẨN ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // ĐỒNG BỘ: Chuyển sang bắt biến chung $taikhoan (nhận cả username hoặc email)
    $taikhoan = trim($_POST['taikhoan'] ?? '');
    $matkhau = trim($_POST['matkhau'] ?? '');

    if (empty($taikhoan) || empty($matkhau)) {
        echo json_encode(['status' => 'error', 'message' => 'Vui lòng điền đầy đủ tài khoản và mật khẩu!']);
        exit;
    }

    // Nhánh 1: Rà soát trong bảng quản trị nội bộ trước (Admin & Staff)
    $sql_qt = "SELECT id, hoten, vai_tro, matkhau FROM quantri WHERE email = ?";
    $stmt_qt = $conn->prepare($sql_qt);
    $stmt_qt->bind_param("s", $taikhoan);
    $stmt_qt->execute();
    $res_qt = $stmt_qt->get_result();

    if ($res_qt && $res_qt->num_rows > 0) {
        $user = $res_qt->fetch_assoc();
        if ($matkhau === $user['matkhau']) { 
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['ho_ten'] = $user['hoten']; 
            $_SESSION['vai_tro'] = $user['vai_tro']; 
            
            if ($user['vai_tro'] === 'admin') {
                echo json_encode([
                    'status' => 'success',
                    'redirect_url' => 'admin/admin_bdieukhien.php',
                    'message' => 'Xin chào Quản trị viên! Đang vào hệ thống...'
                ]);
            } else if ($user['vai_tro'] === 'staff') {
                echo json_encode([
                    'status' => 'success',
                    'redirect_url' => 'nv/nv_bdieukhien.php',
                    'message' => 'Xin chào Nhân viên! Đang vào trang nghiệp vụ...'
                ]);
            }
            exit;
        }
    }

    // Nhánh 2: Tìm tiếp sang bảng khách hàng (Chấp nhận cả email HOẶC tendangnhap)
    $sql_kh = "SELECT id, hoten, matkhau FROM khachhang WHERE email = ? OR tendangnhap = ?";
    $stmt_kh = $conn->prepare($sql_kh);
    $stmt_kh->bind_param("ss", $taikhoan, $taikhoan); // Bắn biến $taikhoan vào cả 2 vị trí dấu hỏi chấm
    $stmt_kh->execute();
    $res_kh = $stmt_kh->get_result();

    if ($res_kh && $res_kh->num_rows > 0) {
        $user_kh = $res_kh->fetch_assoc();
        if ($matkhau === $user_kh['matkhau']) {
            $_SESSION['user_id'] = $user_kh['id'];
            $_SESSION['ho_ten'] = $user_kh['hoten']; 
            $_SESSION['vai_tro'] = 'client'; 
            
            echo json_encode([
                'status' => 'success',
                'redirect_url' => 'index.php',
                'message' => 'Đăng nhập thành công! Đang quay lại cửa hàng...'
            ]);
            exit;
        }
    }

    // Nhánh 3: Không khớp tài khoản nào
    echo json_encode(['status' => 'error', 'message' => 'Tài khoản hoặc mật khẩu không chính xác!']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập Hệ Thống Gốm Sứ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .btn-back-home {
            position: absolute; top: 20px; left: 20px; display: inline-flex; align-items: center; gap: 8px;
            color: #8B4513; text-decoration: none; font-weight: 600; font-size: 14px; padding: 10px 18px;
            border: 1px solid #E6DFD3; border-radius: 4px; background: #ffffff; box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: 0.3s ease; z-index: 999;
        }
        .btn-back-home:hover { background: #FAF7F2; color: #A0522D; border-color: #8B4513; transform: translateX(-3px); }  
        :root { --mau-chu-dao: #8B5A2B; --mau-chu-dao-hover: #6E4720; --nen-gradient: linear-gradient(135deg, #F5F2EB 0%, #E6DFD3 100%); --mau-chu: #2C2520; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body { background: var(--nen-gradient); min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .login-container { background: #ffffff; width: 100%; max-width: 420px; padding: 40px 35px; border-radius: 16px; box-shadow: 0 10px 30px rgba(44, 37, 32, 0.08); border: 1px solid rgba(230, 223, 211, 0.5); }
        .login-header { text-align: center; margin-bottom: 30px; }
        .login-header .logo-icon { font-size: 42px; color: var(--mau-chu-dao); margin-bottom: 12px; }
        .login-header h2 { font-size: 24px; color: var(--mau-chu); font-weight: 700; margin-bottom: 6px; }
        .login-header p { font-size: 14px; color: #8A827C; }
        .alert-box { background: #FDF2F2; color: #EC4899; padding: 12px 15px; border-radius: 8px; font-size: 14px; font-weight: 500; margin-bottom: 20px; border-left: 4px solid #EF4444; display: none; align-items: center; gap: 10px; }
        .form-group { margin-bottom: 22px; position: relative; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--mau-chu); margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .input-wrapper { position: relative; }
        .input-wrapper i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #A39A94; font-size: 16px; }
        .form-control { width: 100%; padding: 14px 16px 14px 45px; font-size: 15px; border: 1px solid #DDD7CD; border-radius: 10px; color: var(--mau-chu); background-color: #FAFAf9; outline: none; transition: all 0.2s ease; }
        .form-control:focus { border-color: var(--mau-chu-dao); background-color: #ffffff; }
        .btn-login { width: 100%; padding: 14px; background: var(--mau-chu-dao); color: #ffffff; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 10px; }
        .btn-login:hover { background: var(--mau-chu-dao-hover); box-shadow: 0 4px 12px rgba(139, 90, 43, 0.25); }
        .btn-login:disabled { background: #CBB9A8; cursor: not-allowed; }
        .login-footer { margin-top: 25px; text-align: center; font-size: 14px; color: #666; }
        .login-footer a { color: var(--mau-chu-dao); text-decoration: none; font-weight: 600; }
        .spinner { animation: spin 1s linear infinite; display: none; }
        @keyframes spin { 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>

    <a href="index.php" class="btn-back-home">
        <i class="fas fa-arrow-left"></i> Quay về trang chủ
    </a>

    <div class="login-container">
        <div class="login-header">
            <div class="logo-icon"><i class="fa-solid fa-mortar-pestle"></i></div>
            <h2>Tinh Hoa Gốm Sứ</h2>
            <p>Đăng nhập hệ thống phân quyền</p>
        </div>

        <div class="alert-box" id="alertBox">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span id="errorMsg"></span>
        </div>

        <form id="loginForm">
            <div class="form-group">
                <label for="taikhoan">Tên đăng nhập hoặc Email</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" id="taikhoan" name="taikhoan" class="form-control" placeholder="Nhập username hoặc hòm thư email..." required>
                </div>
            </div>

            <div class="form-group">
                <label for="matkhau">Mật khẩu</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="matkhau" name="matkhau" class="form-control" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn-login" id="btnSubmit">
                <i class="fa-solid fa-circle-notch spinner" id="loginSpinner"></i>
                <span id="btnText">Đăng Nhập</span>
            </button>
        </form>

        <div class="login-footer">
            Chưa có tài khoản khách hàng? <a href="dangky.php">Đăng ký ngay</a>
        </div>
    </div>

<script>
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault(); 

    const form = this;
    const alertBox = document.getElementById('alertBox');
    const errorMsg = document.getElementById('errorMsg');
    const btnSubmit = document.getElementById('btnSubmit');
    const spinner = document.getElementById('loginSpinner');
    const btnText = document.getElementById('btnText');

    alertBox.style.display = 'none';
    const formData = new FormData(form);

    btnSubmit.disabled = true;
    spinner.style.display = 'inline-block';
    btnText.innerText = 'Đang xác thực...';

    fetch('dangnhap.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            btnText.innerText = 'Thành công! Chuyển hướng...';
            setTimeout(() => {
                window.location.href = data.redirect_url;
            }, 800);
        } else {
            btnSubmit.disabled = false;
            spinner.style.display = 'none';
            btnText.innerText = 'Đăng Nhập';
            
            errorMsg.innerText = data.message;
            alertBox.style.display = 'flex';
        }
    })
    .catch(error => {
        btnSubmit.disabled = false;
        spinner.style.display = 'none';
        btnText.innerText = 'Đăng Nhập';
        errorMsg.innerText = 'Đường truyền máy chủ gặp sự cố kỹ thuật!';
        alertBox.style.display = 'flex';
    });
});
</script>
</body>
</html>