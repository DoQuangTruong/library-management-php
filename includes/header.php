<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hệ thống Quản lý Thư viện</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="main-page">
<nav class="navbar">
    <div><strong>LIBRARY MANAGER</strong></div>
    <div>
        <a href="index.php">Kho Sách</a>
        <a href="borrow.php">Mượn / Trả Sách</a>
        <span style="margin-left: 20px; color: #93c5fd;">Xin chào, <?= htmlspecialchars($_SESSION['admin_name']) ?></span>
        <a href="logout.php" style="color: #fca5a5;">Đăng xuất</a>
    </div>
</nav>
<div class="container">