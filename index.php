<?php
require 'config/database.php';
include 'includes/header.php';

if (isset($_GET['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
    $stmt->execute([(int)$_GET['delete_id']]);
    header("Location: index.php");
    exit();
}

$total_titles = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$total_copies = $pdo->query("SELECT COALESCE(SUM(quantity), 0) FROM books")->fetchColumn();
$active_borrows = $pdo->query("SELECT COUNT(*) FROM borrow_records WHERE status = 'borrowed'")->fetchColumn();

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

$sql = "SELECT * FROM books WHERE (title LIKE :search OR author LIKE :search OR isbn LIKE :search)";
$params = ['search' => "%$search%"];

if ($category !== '') {
    $sql .= " AND category = :category";
    $params['category'] = $category;
}
$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$categories = $pdo->query("SELECT DISTINCT category FROM books")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="stats-grid">
    <div class="stat-card"><h3>Tổng đầu sách</h3><p><?= $total_titles ?></p></div>
    <div class="stat-card" style="border-color: #059669;"><h3>Số bản sách trong kho</h3><p><?= $total_copies ?></p></div>
    <div class="stat-card" style="border-color: #d97706;"><h3>Đang cho mượn</h3><p><?= $active_borrows ?></p></div>
</div>

<div class="card">
    <div class="toolbar">
        <form method="GET" style="display: flex; gap: 8px;">
            <input type="text" name="search" placeholder="Tìm tên sách, tác giả, ISBN..." value="<?= htmlspecialchars($search) ?>">
            <select name="category">
                <option value="">-- Tất cả thể loại --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Lọc dữ liệu</button>
        </form>
        <a href="book_form.php" class="btn btn-success">+ Thêm Sách Mới</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Mã ISBN</th>
                <th>Tên Sách</th>
                <th>Tác Giả</th>
                <th>Thể Loại</th>
                <th>Tồn Kho</th>
                <th>Hành Động</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($books as $b): ?>
            <tr>
                <td><strong><?= htmlspecialchars($b['isbn']) ?></strong></td>
                <td><?= htmlspecialchars($b['title']) ?></td>
                <td><?= htmlspecialchars($b['author']) ?></td>
                <td><?= htmlspecialchars($b['category']) ?></td>
                <td><?= $b['quantity'] ?></td>
                <td>
                    <a href="book_form.php?id=<?= $b['id'] ?>" class="btn btn-primary" style="padding: 4px 10px;">Sửa</a>
                    <a href="index.php?delete_id=<?= $b['id'] ?>" class="btn btn-danger" style="padding: 4px 10px;" onclick="return confirm('Xóa đầu sách này?')">Xóa</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>