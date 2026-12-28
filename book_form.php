<?php
require 'config/database.php';
include 'includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$book = ['isbn' => '', 'title' => '', 'author' => '', 'category' => '', 'quantity' => 1];
$error = '';

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$id]);
    $book = $stmt->fetch() ?: $book;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isbn = trim($_POST['isbn']);
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $category = trim($_POST['category']);
    $quantity = (int)$_POST['quantity'];

    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE books SET isbn=?, title=?, author=?, category=?, quantity=? WHERE id=?");
            $stmt->execute([$isbn, $title, $author, $category, $quantity, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO books (isbn, title, author, category, quantity) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$isbn, $title, $author, $category, $quantity]);
        }
        header("Location: index.php");
        exit();
    } catch (PDOException $e) {
        $error = "Mã ISBN đã tồn tại hoặc dữ liệu không hợp lệ!";
    }
}
?>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <h2 style="margin-bottom: 15px;"><?= $id > 0 ? 'Cập Nhật Thông Tin Sách' : 'Thêm Sách Mới' ?></h2>
    <?php if ($error): ?><div class="alert"><?= $error ?></div><?php endif; ?>
    <form method="POST">
        <div style="margin-bottom: 12px;"><label>Mã ISBN:</label><input type="text" name="isbn" value="<?= htmlspecialchars($book['isbn']) ?>" style="width:100%" required></div>
        <div style="margin-bottom: 12px;"><label>Tên sách:</label><input type="text" name="title" value="<?= htmlspecialchars($book['title']) ?>" style="width:100%" required></div>
        <div style="margin-bottom: 12px;"><label>Tác giả:</label><input type="text" name="author" value="<?= htmlspecialchars($book['author']) ?>" style="width:100%" required></div>
        <div style="margin-bottom: 12px;"><label>Thể loại:</label><input type="text" name="category" value="<?= htmlspecialchars($book['category']) ?>" style="width:100%" required></div>
        <div style="margin-bottom: 16px;"><label>Số lượng tồn kho:</label><input type="number" name="quantity" value="<?= $book['quantity'] ?>" min="0" style="width:100%" required></div>
        <button type="submit" class="btn btn-success">Lưu Dữ Liệu</button>
        <a href="index.php" class="btn btn-secondary">Hủy bỏ</a>
    </form>
</div>

<?php include 'includes/footer.php'; ?>