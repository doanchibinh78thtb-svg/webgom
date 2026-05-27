<?php
// FILE: xuly_taikhoan.php
require_once 'connect.php';
global $conn;

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. XỬ LÝ ĐĂNG NHẬP
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Bước 1: Tìm trong bảng Khách hàng trước
    $stmt = $conn->prepare("SELECT id, hoten, matkhau FROM khachhang WHERE tendangnhap = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $user = $res->fetch_assoc();
        // Kiểm tra mật khẩu (Sử dụng password_verify nếu mã hóa, hoặc so sánh chuỗi tùy Đức)
        if ($password === $user['matkhau'] || password_verify($password, $user['matkhau'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['ho_ten'] = $user['hoten'];
            $_SESSION['vai_tro'] = 'client';
            header("Location: index.php");
            exit;
        } else {
            header("Location: index.php?error=wrong_pass");
            exit;
        }
    }

    // Bước 2: Nếu không phải Khách hàng, tìm trong bảng Nhân viên/Admin
    $stmt_nv = $conn->prepare("SELECT id, hoten, matkhau, vai_tro FROM nhanvien WHERE tendangnhap = ?");
    $stmt_nv->bind_param("s", $username);
    $stmt_nv->execute();
    $res_nv = $stmt_nv->get_result();

    if ($res_nv->num_rows > 0) {
        $nv = $res_nv->fetch_assoc();
        if ($password === $nv['matkhau']) {
            $_SESSION['user_id'] = $nv['id'];
            $_SESSION['ho_ten'] = $nv['hoten'];
            $_SESSION['vai_tro'] = $nv['vai_tro']; // 'admin' hoặc 'staff'
            
            // Điều hướng đúng khu vực làm việc
            if ($nv['vai_tro'] === 'admin') {
                header("Location: tkadmin.php");
            } else {
                header("Location: tkNV.php");
            }
            exit;
        } else {
            header("Location: index.php?error=wrong_pass");
            exit;
        }
    }

    header("Location: index.php?error=not_found");
    exit;
}

// 2. XỬ LÝ ĐĂNG KÝ
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoten = trim($_POST['reg_hoten']);
    $email = trim($_POST['reg_email']);
    $user  = trim($_POST['reg_user']);
    $pass  = $_POST['reg_pass'];
    $repass = $_POST['reg_repass'];

    if ($pass !== $repass) {
        header("Location: index.php?error=pass_mismatch");
        exit;
    }

    // Kiểm tra Email hoặc Username trùng
    $stmt_check = $conn->prepare("SELECT id FROM khachhang WHERE email = ? OR tendangnhap = ?");
    $stmt_check->bind_param("ss", $email, $user);
    $stmt_check->execute();
    if ($stmt_check->get_result()->num_rows > 0) {
        header("Location: index.php?error=email_exists");
        exit;
    }

    // Tiến hành chèn tài khoản mới tinh an toàn
    $stmt_ins = $conn->prepare("INSERT INTO khachhang (hoten, email, tendangnhap, matkhau) VALUES (?, ?, ?, ?)");
    $stmt_ins->bind_param("ssss", $hoten, $email, $user, $pass);
    
    if ($stmt_ins->execute()) {
        $_SESSION['user_id'] = $conn->insert_id;
        $_SESSION['ho_ten'] = $hoten;
        $_SESSION['vai_tro'] = 'client';
        header("Location: index.php");
    } else {
        header("Location: index.php?error=failed");
    }
    exit;
}