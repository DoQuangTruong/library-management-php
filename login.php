<?php
session_start();
require 'config/database.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}
if (isset($_SESSION['reader_id'])) {
    header("Location: reader.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // 1. Kiểm tra bảng admins trước
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        header("Location: index.php");
        exit();
    }

    // 2. Nếu không phải admin, kiểm tra bảng readers
    $stmtReader = $pdo->prepare("SELECT * FROM readers WHERE username = ?");
    $stmtReader->execute([$username]);
    $reader = $stmtReader->fetch();

    if ($reader && password_verify($password, $reader['password'])) {
        $_SESSION['reader_id'] = $reader['id'];
        $_SESSION['reader_name'] = $reader['full_name'];
        $_SESSION['reader_phone'] = $reader['phone'];
        header("Location: reader.php");
        exit();
    }

    $error = "Tên đăng nhập hoặc mật khẩu không chính xác!";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập Hệ Thống Thư Viện</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">
<div style="max-width: 400px; margin: 80px auto;" class="card">
    <h2 style="margin-bottom: 15px; text-align: center;">Đăng Nhập Thư Viện</h2>
    <?php if ($error): ?><div class="alert"><?= $error ?></div><?php endif; ?>
    <form method="POST">
        <div style="margin-bottom: 12px;">
            <label>Tên đăng nhập:</label>
            <input type="text" name="username" placeholder="Admin hoặc Độc giả" style="width: 100%; margin-top: 5px;" required>
        </div>
        <div style="margin-bottom: 16px;">
            <label>Mật khẩu:</label>
            <input type="password" name="password" style="width: 100%; margin-top: 5px;" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%;">Đăng nhập</button>
    </form>
    <p style="margin-top: 15px; text-align: center; font-size: 14px;">
        Bạn là độc giả mới? <a href="register.php" style="font-weight: bold; color: #059669;">Đăng ký thẻ thư viện</a>
    </p>
</div>
</body>
</html>