<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth/login.php');
    exit;
}

// THÊM KHÁCH HÀNG
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $hoTen  = trim($_POST['HoTen'] ?? '');
    $sdt    = trim($_POST['SDT'] ?? '');
    $diaChi = trim($_POST['DiaChi'] ?? '');

    if ($hoTen !== '') {
        $stmt = $pdo->prepare('INSERT INTO KHACHHANG (HoTen, SDT, DiaChi) VALUES (?, ?, ?)');
        $stmt->execute([$hoTen, $sdt, $diaChi]);
    }
    header('Location: khachhang.php');
    exit;
}

// SỬA KHÁCH HÀNG
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $maKH   = (int)($_POST['MaKH'] ?? 0);
    $hoTen  = trim($_POST['HoTen'] ?? '');
    $sdt    = trim($_POST['SDT'] ?? '');
    $diaChi = trim($_POST['DiaChi'] ?? '');

    if ($maKH > 0 && $hoTen !== '') {
        $stmt = $pdo->prepare('UPDATE KHACHHANG SET HoTen = ?, SDT = ?, DiaChi = ? WHERE MaKH = ?');
        $stmt->execute([$hoTen, $sdt, $diaChi, $maKH]);
    }
    header('Location: khachhang.php');
    exit;
}

// XÓA KHÁCH HÀNG
if (isset($_GET['delete'])) {
    $maKH = (int)$_GET['delete'];
    if ($maKH > 0) {
        $stmt = $pdo->prepare('DELETE FROM KHACHHANG WHERE MaKH = ?');
        $stmt->execute([$maKH]);
    }
    header('Location: khachhang.php');
    exit;
}

// LẤY DỮ LIỆU ĐỂ SỬA
$editRow = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT MaKH, HoTen, SDT, DiaChi FROM KHACHHANG WHERE MaKH = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editRow = $stmt->fetch(PDO::FETCH_ASSOC);
}

// LẤY DANH SÁCH KHÁCH HÀNG
$stmt = $pdo->query('SELECT MaKH, HoTen, SDT, DiaChi FROM KHACHHANG ORDER BY MaKH DESC');
$dsKhachHang = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý khách hàng</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <h2>Quản lý khách hàng</h2>
    <nav>
        <a href="index.php">Trang chủ</a> |
        <a href="danhmuc.php">Danh mục</a> |
        <a href="khachhang.php">Khách hàng</a> |
        <a href="nhanvien.php">Nhân viên</a> |
        <a href="auth/logout.php">Đăng xuất</a>
    </nav>

    <form method="POST">
        <input type="hidden" name="MaKH" value="<?= htmlspecialchars((string)($editRow['MaKH'] ?? '')) ?>">
        <input type="text" name="HoTen" placeholder="Họ tên khách hàng" required value="<?= htmlspecialchars($editRow['HoTen'] ?? '') ?>">
        <input type="text" name="SDT" placeholder="Số điện thoại" value="<?= htmlspecialchars($editRow['SDT'] ?? '') ?>">
        <input type="text" name="DiaChi" placeholder="Địa chỉ" value="<?= htmlspecialchars($editRow['DiaChi'] ?? '') ?>">
        <?php if ($editRow): ?>
            <button type="submit" name="update">Cập nhật</button>
            <a href="khachhang.php">Hủy</a>
        <?php else: ?>
            <button type="submit" name="add">Thêm khách hàng</button>
        <?php endif; ?>
    </form>

    <table border="1" cellpadding="6">
        <tr>
            <th>Mã KH</th>
            <th>Họ tên</th>
            <th>Số điện thoại</th>
            <th>Địa chỉ</th>
            <th>Thao tác</th>
        </tr>
        <?php foreach ($dsKhachHang as $row): ?>
        <tr>
            <td><?= (int)$row['MaKH'] ?></td>
            <td><?= htmlspecialchars($row['HoTen']) ?></td>
            <td><?= htmlspecialchars($row['SDT'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['DiaChi'] ?? '') ?></td>
            <td>
                <a href="khachhang.php?edit=<?= (int)$row['MaKH'] ?>">Sửa</a> |
                <a href="khachhang.php?delete=<?= (int)$row['MaKH'] ?>" onclick="return confirm('Xóa khách hàng này?')">Xóa</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>