<?php
session_start();
require 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Kiểm tra trùng username với cả admin và reader
    $stmt1 = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
    $stmt1->execute([$username]);
    $stmt2 = $pdo->prepare("SELECT id FROM readers WHERE username = ?");
    $stmt2->execute([$username]);

    if ($stmt1->fetch() || $stmt2->fetch()) {
        $error = "Tên đăng nhập này đã có người sử dụng!";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO readers (username, password, full_name, phone) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $hash, $full_name, $phone]);
        $success = "Đăng ký thành công! Bạn có thể đăng nhập ngay bây giờ.";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký Thẻ Độc Giả</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">
<div style="max-width: 420px; margin: 60px auto;" class="card">
    <h2 style="margin-bottom: 15px; text-align: center;">Đăng Ký Tài Khoản Độc Giả</h2>
    <?php if ($error): ?><div class="alert"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?>
        <div style="padding: 12px; border-radius: 5px; margin-bottom: 15px; background: #d1fae5; color: #065f46;">
            <?= $success ?> <a href="login.php" style="font-weight: bold;">Đăng nhập</a>
        </div>
    <?php endif; ?>
    <form method="POST">
        <div style="margin-bottom: 12px;"><label>Họ và tên:</label><input type="text" name="full_name" style="width:100%" required></div>
        <div style="margin-bottom: 12px;"><label>Số điện thoại:</label><input type="text" name="phone" style="width:100%" required></div>
        <div style="margin-bottom: 12px;"><label>Tên đăng nhập:</label><input type="text" name="username" style="width:100%" required></div>
        <div style="margin-bottom: 16px;"><label>Mật khẩu:</label><input type="password" name="password" style="width:100%" required></div>
        <button type="submit" class="btn btn-success" style="width: 100%;">Tạo tài khoản</button>
    </form>
    <p style="margin-top: 15px; text-align: center; font-size: 14px;">
        Đã có tài khoản? <a href="login.php">Quay lại Đăng nhập</a>
    </p>
</div>
</body>
</html>