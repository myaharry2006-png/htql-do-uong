<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth/login.php');
    exit;
}

$error = '';

// THÊM DANH MỤC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $tenDM = trim($_POST['TenDM'] ?? '');
    $moTa  = trim($_POST['MoTa'] ?? '');

    if ($tenDM !== '') {
        try {
            $stmt = $pdo->prepare('INSERT INTO DANHMUC (TenDM, MoTa) VALUES (?, ?)');
            $stmt->execute([$tenDM, $moTa !== '' ? $moTa : null]);
            header('Location: Categories.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Tên danh mục đã tồn tại hoặc lỗi dữ liệu!';
        }
    }
}

// SỬA DANH MỤC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $maDM  = (int)($_POST['MaDM'] ?? 0);
    $tenDM = trim($_POST['TenDM'] ?? '');
    $moTa  = trim($_POST['MoTa'] ?? '');

    if ($maDM > 0 && $tenDM !== '') {
        try {
            $stmt = $pdo->prepare('UPDATE DANHMUC SET TenDM = ?, MoTa = ? WHERE MaDM = ?');
            $stmt->execute([$tenDM, $moTa !== '' ? $moTa : null, $maDM]);
            header('Location: Categories.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Tên danh mục bị trùng với danh mục khác!';
        }
    }
}

// XÓA DANH MỤC
if (isset($_GET['delete'])) {
    $maDM = (int)$_GET['delete'];
    if ($maDM > 0) {
        try {
            $stmt = $pdo->prepare('DELETE FROM DANHMUC WHERE MaDM = ?');
            $stmt->execute([$maDM]);
            header('Location: Categories.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Không thể xóa danh mục đang có sản phẩm liên kết!';
        }
    }
}

// LẤY DỮ LIỆU ĐỂ SỬA
$editRow = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT MaDM, TenDM, MoTa FROM DANHMUC WHERE MaDM = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editRow = $stmt->fetch(PDO::FETCH_ASSOC);
}

// LẤY DANH SÁCH DANH MỤC
$stmt = $pdo->query('SELECT MaDM, TenDM, MoTa FROM DANHMUC ORDER BY MaDM DESC');
$dsDanhMuc = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý danh mục</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <h2>Quản lý danh mục</h2>
    <nav>
        <a href="index.php">Trang chủ</a> |
        <a href="Categories.php">Danh mục</a> |
        <a href="Customers.php">Khách hàng</a> |
        <a href="Employees.php">Nhân viên</a> |
        <a href="auth/logout.php">Đăng xuất</a>
    </nav>

    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="MaDM" value="<?= htmlspecialchars((string)($editRow['MaDM'] ?? '')) ?>">
        <input type="text" name="TenDM" placeholder="Tên danh mục" required value="<?= htmlspecialchars($editRow['TenDM'] ?? '') ?>">
        <input type="text" name="MoTa" placeholder="Mô tả" value="<?= htmlspecialchars($editRow['MoTa'] ?? '') ?>">
        <?php if ($editRow): ?>
            <button type="submit" name="update">Cập nhật</button>
            <a href="Categories.php">Hủy</a>
        <?php else: ?>
            <button type="submit" name="add">Thêm danh mục</button>
        <?php endif; ?>
    </form>

    <table border="1" cellpadding="6">
        <tr>
            <th>Mã DM</th>
            <th>Tên danh mục</th>
            <th>Mô tả</th>
            <th>Thao tác</th>
        </tr>
        <?php foreach ($dsDanhMuc as $row): ?>
        <tr>
            <td><?= (int)$row['MaDM'] ?></td>
            <td><?= htmlspecialchars($row['TenDM']) ?></td>
            <td><?= htmlspecialchars($row['MoTa'] ?? '') ?></td>
            <td>
                <a href="Categories.php?edit=<?= (int)$row['MaDM'] ?>">Sửa</a> |
                <a href="Categories.php?delete=<?= (int)$row['MaDM'] ?>" onclick="return confirm('Xóa danh mục này?')">Xóa</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
