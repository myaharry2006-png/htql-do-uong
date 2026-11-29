<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth/login.php');
    exit;
}

// THÊM NHÂN VIÊN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $hoTen       = trim($_POST['HoTen'] ?? '');
    $tenDangNhap = trim($_POST['TenDangNhap'] ?? '');
    $matKhau     = $_POST['MatKhau'] ?? '';
    $vaiTro      = trim($_POST['VaiTro'] ?? 'NhanVien');

    if ($hoTen !== '' && $tenDangNhap !== '' && $matKhau !== '') {
        $stmt = $pdo->prepare('INSERT INTO NHANVIEN (HoTen, TenDangNhap, MatKhau, VaiTro) VALUES (?, ?, ?, ?)');
        $stmt->execute([$hoTen, $tenDangNhap, $matKhau, $vaiTro]);
    }
    header('Location: nhanvien.php');
    exit;
}

// SỬA NHÂN VIÊN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $maNV        = (int)($_POST['MaNV'] ?? 0);
    $hoTen       = trim($_POST['HoTen'] ?? '');
    $tenDangNhap = trim($_POST['TenDangNhap'] ?? '');
    $matKhau     = $_POST['MatKhau'] ?? '';
    $vaiTro      = trim($_POST['VaiTro'] ?? 'NhanVien');

    if ($maNV > 0 && $hoTen !== '' && $tenDangNhap !== '') {
        if ($matKhau !== '') {
            $stmt = $pdo->prepare('UPDATE NHANVIEN SET HoTen = ?, TenDangNhap = ?, MatKhau = ?, VaiTro = ? WHERE MaNV = ?');
            $stmt->execute([$hoTen, $tenDangNhap, $matKhau, $vaiTro, $maNV]);
        } else {
            $stmt = $pdo->prepare('UPDATE NHANVIEN SET HoTen = ?, TenDangNhap = ?, VaiTro = ? WHERE MaNV = ?');
            $stmt->execute([$hoTen, $tenDangNhap, $vaiTro, $maNV]);
        }
    }
    header('Location: nhanvien.php');
    exit;
}

// XÓA NHÂN VIÊN
if (isset($_GET['delete'])) {
    $maNV = (int)$_GET['delete'];
    if ($maNV > 0) {
        $stmt = $pdo->prepare('DELETE FROM NHANVIEN WHERE MaNV = ?');
        $stmt->execute([$maNV]);
    }
    header('Location: nhanvien.php');
    exit;
}

// LẤY DỮ LIỆU ĐỂ SỬA
$editRow = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT MaNV, HoTen, TenDangNhap, VaiTro FROM NHANVIEN WHERE MaNV = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editRow = $stmt->fetch(PDO::FETCH_ASSOC);
}

// LẤY DANH SÁCH NHÂN VIÊN
$stmt = $pdo->query('SELECT MaNV, HoTen, TenDangNhap, VaiTro FROM NHANVIEN ORDER BY MaNV DESC');
$dsNhanVien = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý nhân viên</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <h2>Quản lý nhân viên</h2>
    <nav>
        <a href="index.php">Trang chủ</a> |
        <a href="danhmuc.php">Danh mục</a> |
        <a href="khachhang.php">Khách hàng</a> |
        <a href="nhanvien.php">Nhân viên</a> |
        <a href="auth/logout.php">Đăng xuất</a>
    </nav>

    <form method="POST">
        <input type="hidden" name="MaNV" value="<?= htmlspecialchars((string)($editRow['MaNV'] ?? '')) ?>">
        <input type="text" name="HoTen" placeholder="Họ tên nhân viên" required value="<?= htmlspecialchars($editRow['HoTen'] ?? '') ?>">
        <input type="text" name="TenDangNhap" placeholder="Tên đăng nhập" required value="<?= htmlspecialchars($editRow['TenDangNhap'] ?? '') ?>">
        <input type="password" name="MatKhau" placeholder="<?= $editRow ? 'Mật khẩu mới (để trống nếu giữ nguyên)' : 'Mật khẩu' ?>" <?= $editRow ? '' : 'required' ?>>
        <select name="VaiTro">
            <option value="NhanVien" <?= (($editRow['VaiTro'] ?? '') === 'NhanVien') ? 'selected' : '' ?>>Nhân viên</option>
            <option value="QuanLy" <?= (($editRow['VaiTro'] ?? '') === 'QuanLy') ? 'selected' : '' ?>>Quản lý</option>
        </select>
        <?php if ($editRow): ?>
            <button type="submit" name="update">Cập nhật</button>
            <a href="nhanvien.php">Hủy</a>
        <?php else: ?>
            <button type="submit" name="add">Thêm nhân viên</button>
        <?php endif; ?>
    </form>

    <table border="1" cellpadding="6">
        <tr>
            <th>Mã NV</th>
            <th>Họ tên</th>
            <th>Tên đăng nhập</th>
            <th>Vai trò</th>
            <th>Thao tác</th>
        </tr>
        <?php foreach ($dsNhanVien as $row): ?>
        <tr>
            <td><?= (int)$row['MaNV'] ?></td>
            <td><?= htmlspecialchars($row['HoTen']) ?></td>
            <td><?= htmlspecialchars($row['TenDangNhap']) ?></td>
            <td><?= htmlspecialchars($row['VaiTro']) ?></td>
            <td>
                <a href="nhanvien.php?edit=<?= (int)$row['MaNV'] ?>">Sửa</a> |
                <a href="nhanvien.php?delete=<?= (int)$row['MaNV'] ?>" onclick="return confirm('Xóa nhân viên này?')">Xóa</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>