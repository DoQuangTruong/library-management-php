<?php
require 'config/database.php';
include 'includes/header.php';

$error = '';

// 1. Admin tạo phiếu mượn trực tiếp
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_borrow'])) {
    $book_id = (int)$_POST['book_id'];
    $name = trim($_POST['borrower_name']);
    $phone = trim($_POST['borrower_phone']);
    $due_date = $_POST['due_date'];

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT quantity FROM books WHERE id = ? FOR UPDATE");
        $stmt->execute([$book_id]);
        $qty = $stmt->fetchColumn();

        if ($qty > 0) {
            $pdo->prepare("INSERT INTO borrow_records (book_id, borrower_name, borrower_phone, borrow_date, due_date, status) VALUES (?, ?, ?, CURDATE(), ?, 'borrowed')")
                ->execute([$book_id, $name, $phone, $due_date]);
            $pdo->prepare("UPDATE books SET quantity = quantity - 1 WHERE id = ?")->execute([$book_id]);
            $pdo->commit();
            header("Location: borrow.php");
            exit();
        } else {
            $pdo->rollBack();
            $error = "Sách này hiện đã hết trong kho!";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Có lỗi xảy ra khi tạo phiếu mượn.";
    }
}

// 2. Admin duyệt yêu cầu mượn từ độc giả
if (isset($_GET['approve_id'])) {
    $record_id = (int)$_GET['approve_id'];
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT book_id FROM borrow_records WHERE id = ? AND status = 'pending'");
        $stmt->execute([$record_id]);
        $book_id = $stmt->fetchColumn();

        if ($book_id) {
            $qtyStmt = $pdo->prepare("SELECT quantity FROM books WHERE id = ? FOR UPDATE");
            $qtyStmt->execute([$book_id]);
            if ($qtyStmt->fetchColumn() > 0) {
                $pdo->prepare("UPDATE borrow_records SET status = 'borrowed', borrow_date = CURDATE() WHERE id = ?")->execute([$record_id]);
                $pdo->prepare("UPDATE books SET quantity = quantity - 1 WHERE id = ?")->execute([$book_id]);
            } else {
                $error = "Không thể duyệt vì sách trong kho đã hết!";
            }
        }
        $pdo->commit();
        if (!$error) { header("Location: borrow.php"); exit(); }
    } catch (Exception $e) {
        $pdo->rollBack();
    }
}

// 3. Admin từ chối yêu cầu
if (isset($_GET['reject_id'])) {
    $record_id = (int)$_GET['reject_id'];
    $pdo->prepare("UPDATE borrow_records SET status = 'rejected' WHERE id = ? AND status = 'pending'")->execute([$record_id]);
    header("Location: borrow.php");
    exit();
}

// 4. Admin xác nhận trả sách
if (isset($_GET['return_id'])) {
    $record_id = (int)$_GET['return_id'];
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT book_id FROM borrow_records WHERE id = ? AND status = 'borrowed'");
        $stmt->execute([$record_id]);
        $book_id = $stmt->fetchColumn();

        if ($book_id) {
            $pdo->prepare("UPDATE borrow_records SET status = 'returned', return_date = CURDATE() WHERE id = ?")->execute([$record_id]);
            $pdo->prepare("UPDATE books SET quantity = quantity + 1 WHERE id = ?")->execute([$book_id]);
        }
        $pdo->commit();
        header("Location: borrow.php");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
    }
}

$available_books = $pdo->query("SELECT id, title, quantity FROM books WHERE quantity > 0")->fetchAll();
$records = $pdo->query("SELECT r.*, b.title FROM borrow_records r JOIN books b ON r.book_id = b.id ORDER BY FIELD(r.status, 'pending', 'borrowed', 'returned', 'rejected'), r.id DESC")->fetchAll();
?>

<div class="card">
    <h3 style="margin-bottom: 12px;">Tạo Phiếu Mượn Trực Tiếp Tại Quầy</h3>
    <?php if ($error): ?><div class="alert"><?= $error ?></div><?php endif; ?>
    <form method="POST" style="display: flex; gap: 10px; flex-wrap: wrap;">
        <select name="book_id" required style="flex: 2;">
            <option value="">-- Chọn sách cho mượn --</option>
            <?php foreach ($available_books as $ab): ?>
                <option value="<?= $ab['id'] ?>"><?= htmlspecialchars($ab['title']) ?> (Còn: <?= $ab['quantity'] ?>)</option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="borrower_name" placeholder="Họ tên độc giả" required style="flex: 1;">
        <input type="text" name="borrower_phone" placeholder="Số điện thoại" required style="flex: 1;">
        <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
        <button type="submit" name="create_borrow" class="btn btn-primary">Xác nhận mượn</button>
    </form>
</div>

<div class="card">
    <h3 style="margin-bottom: 12px;">Quản Lý Yêu Cầu & Phiếu Mượn / Trả</h3>
    <table>
        <thead>
            <tr>
                <th>Độc Giả</th>
                <th>SĐT</th>
                <th>Tên Sách</th>
                <th>Ngày Mượn</th>
                <th>Hạn Trả</th>
                <th>Trạng Thái</th>
                <th>Thao Tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($records as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['borrower_name']) ?></td>
                <td><?= htmlspecialchars($r['borrower_phone']) ?></td>
                <td><?= htmlspecialchars($r['title']) ?></td>
                <td><?= $r['borrow_date'] ?></td>
                <td><?= $r['due_date'] ?></td>
                <td>
                    <?php if ($r['status'] === 'pending'): ?>
                        <span class="badge badge-warning">Chờ duyệt</span>
                    <?php elseif ($r['status'] === 'borrowed'): ?>
                        <span class="badge" style="background:#dbeafe; color:#1e40af;">Đang mượn</span>
                    <?php elseif ($r['status'] === 'returned'): ?>
                        <span class="badge badge-success">Đã trả (<?= $r['return_date'] ?>)</span>
                    <?php else: ?>
                        <span class="badge" style="background:#fee2e2; color:#991b1b;">Đã từ chối</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($r['status'] === 'pending'): ?>
                        <a href="borrow.php?approve_id=<?= $r['id'] ?>" class="btn btn-primary" style="padding: 4px 8px;">Duyệt</a>
                        <a href="borrow.php?reject_id=<?= $r['id'] ?>" class="btn btn-danger" style="padding: 4px 8px;">Từ chối</a>
                    <?php elseif ($r['status'] === 'borrowed'): ?>
                        <a href="borrow.php?return_id=<?= $r['id'] ?>" class="btn btn-success" style="padding: 4px 10px;">Trả sách</a>
                    <?php else: ?>
                        <span style="color: #9ca3af;">Hoàn tất</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>