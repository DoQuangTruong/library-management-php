<?php
session_start();
require 'config/database.php';

if (!isset($_SESSION['reader_id'])) {
    header("Location: login.php");
    exit();
}

$reader_id = $_SESSION['reader_id'];
$msg = '';

// Xử lý độc giả gửi yêu cầu mượn sách
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_borrow'])) {
    $book_id = (int)$_POST['book_id'];
    $due_date = $_POST['due_date'];

    // Kiểm tra xem độc giả đã gửi yêu cầu cuốn này mà chưa trả chưa
    $check = $pdo->prepare("SELECT id FROM borrow_records WHERE reader_id = ? AND book_id = ? AND status IN ('pending', 'borrowed')");
    $check->execute([$reader_id, $book_id]);

    if ($check->fetch()) {
        $msg = "<div class='alert'>Bạn đang mượn hoặc đã gửi yêu cầu mượn cuốn sách này rồi!</div>";
    } else {
        $stmt = $pdo->prepare("INSERT INTO borrow_records (reader_id, book_id, borrower_name, borrower_phone, borrow_date, due_date, status) VALUES (?, ?, ?, ?, CURDATE(), ?, 'pending')");
        $stmt->execute([$reader_id, $book_id, $_SESSION['reader_name'], $_SESSION['reader_phone'], $due_date]);
        $msg = "<div style='padding:12px; background:#d1fae5; color:#065f46; border-radius:5px; margin-bottom:15px;'>Đã gửi yêu cầu mượn sách! Vui lòng chờ thủ thư duyệt.</div>";
    }
}

// Độc giả tự hủy yêu cầu khi đang ở trạng thái pending
if (isset($_GET['cancel_id'])) {
    $cancel_id = (int)$_GET['cancel_id'];
    $pdo->prepare("DELETE FROM borrow_records WHERE id = ? AND reader_id = ? AND status = 'pending'")
        ->execute([$cancel_id, $reader_id]);
    header("Location: reader.php");
    exit();
}

// Tìm kiếm sách
$search = trim($_GET['search'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM books WHERE title LIKE ? OR author LIKE ? OR category LIKE ? ORDER BY id DESC");
$stmt->execute(["%$search%", "%$search%", "%$search%"]);
$books = $stmt->fetchAll();

// Lịch sử mượn cá nhân của độc giả
$my_records = $pdo->prepare("SELECT r.*, b.title FROM borrow_records r JOIN books b ON r.book_id = b.id WHERE r.reader_id = ? ORDER BY r.id DESC");
$my_records->execute([$reader_id]);
$histories = $my_records->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cổng Thông Tin Độc Giả</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="main-page">
<nav class="navbar" style="background: #065f46;">
    <div><strong>THƯ VIỆN TRỰC TUYẾN - CỔNG ĐỘC GIẢ</strong></div>
    <div>
        <span style="color: #a7f3d0;">Độc giả: <?= htmlspecialchars($_SESSION['reader_name']) ?></span>
        <a href="logout.php" style="color: #fca5a5;">Đăng xuất</a>
    </div>
</nav>

<div class="container">
    <?= $msg ?>

    <!-- Phần 1: Tra cứu & Đăng ký mượn sách -->
    <div class="card">
        <div class="toolbar">
            <h3>Danh Mục Sách Thư Viện</h3>
            <form method="GET" style="display: flex; gap: 8px;">
                <input type="text" name="search" placeholder="Tìm tên sách, tác giả..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">Tìm kiếm</button>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Tên Sách</th>
                    <th>Tác Giả</th>
                    <th>Thể Loại</th>
                    <th>Tình Trạng Kho</th>
                    <th>Đăng Ký Mượn</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $b): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($b['title']) ?></strong></td>
                    <td><?= htmlspecialchars($b['author']) ?></td>
                    <td><?= htmlspecialchars($b['category']) ?></td>
                    <td>
                        <?php if ($b['quantity'] > 0): ?>
                            <span class="badge badge-success">Còn <?= $b['quantity'] ?> cuốn</span>
                        <?php else: ?>
                            <span class="badge badge-warning">Tạm hết</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($b['quantity'] > 0): ?>
                            <form method="POST" style="display: flex; gap: 6px; align-items: center;">
                                <input type="hidden" name="book_id" value="<?= $b['id'] ?>">
                                <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required style="padding: 4px 8px;">
                                <button type="submit" name="request_borrow" class="btn btn-primary" style="padding: 5px 10px;">Mượn sách</button>
                            </form>
                        <?php else: ?>
                            <span style="color: #9ca3af;">Không khả dụng</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Phần 2: Lịch sử mượn sách của cá nhân -->
    <div class="card">
        <h3 style="margin-bottom: 12px;">Lịch Sử & Trạng Thái Mượn Sách Của Tôi</h3>
        <table>
            <thead>
                <tr>
                    <th>Tên Sách</th>
                    <th>Ngày Đăng Ký</th>
                    <th>Hạn Trả</th>
                    <th>Trạng Thái</th>
                    <th>Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($histories as $h): ?>
                <tr>
                    <td><?= htmlspecialchars($h['title']) ?></td>
                    <td><?= $h['borrow_date'] ?></td>
                    <td><?= $h['due_date'] ?></td>
                    <td>
                        <?php if ($h['status'] === 'pending'): ?>
                            <span class="badge badge-warning">Chờ thủ thư duyệt</span>
                        <?php elseif ($h['status'] === 'borrowed'): ?>
                            <span class="badge" style="background:#dbeafe; color:#1e40af;">Đang mượn</span>
                        <?php elseif ($h['status'] === 'returned'): ?>
                            <span class="badge badge-success">Đã trả (<?= $h['return_date'] ?>)</span>
                        <?php else: ?>
                            <span class="badge" style="background:#fee2e2; color:#991b1b;">Bị từ chối</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($h['status'] === 'pending'): ?>
                            <a href="reader.php?cancel_id=<?= $h['id'] ?>" class="btn btn-danger" style="padding: 4px 10px;" onclick="return confirm('Hủy yêu cầu mượn cuốn này?')">Hủy yêu cầu</a>
                        <?php else: ?>
                            <span style="color: #9ca3af;">--</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>