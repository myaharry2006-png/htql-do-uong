<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth/login.php');
    exit;
}

$error = '';

// THÊM KHÁCH HÀNG
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $hoTen        = trim($_POST['HoTen'] ?? '');
    $sdt          = trim($_POST['SDT'] ?? '');
    $email        = trim($_POST['Email'] ?? '');
    $diemTichLuy  = (int)($_POST['DiemTichLuy'] ?? 0);

    if ($hoTen !== '') {
        try {
            $stmt = $pdo->prepare('INSERT INTO KHACHHANG (HoTen, SDT, Email, DiemTichLuy) VALUES (?, ?, ?, ?)');
            $stmt->execute([
                $hoTen,
                $sdt !== '' ? $sdt : null,
                $email !== '' ? $email : null,
                $diemTichLuy
            ]);
            header('Location: Customers.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Số điện thoại đã tồn tại trong hệ thống!';
        }
    }
}

// SỬA KHÁCH HÀNG
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $maKH         = (int)($_POST['MaKH'] ?? 0);
    $hoTen        = trim($_POST['HoTen'] ?? '');
    $sdt          = trim($_POST['SDT'] ?? '');
    $email        = trim($_POST['Email'] ?? '');
    $diemTichLuy  = (int)($_POST['DiemTichLuy'] ?? 0);

    if ($maKH > 0 && $hoTen !== '') {
        try {
            $stmt = $pdo->prepare('UPDATE KHACHHANG SET HoTen = ?, SDT = ?, Email = ?, DiemTichLuy = ? WHERE MaKH = ?');
            $stmt->execute([
                $hoTen,
                $sdt !== '' ? $sdt : null,
                $email !== '' ? $email : null,
                $diemTichLuy,
                $maKH
            ]);
            header('Location: Customers.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Số điện thoại bị trùng với khách hàng khác!';
        }
    }
}

// XÓA KHÁCH HÀNG
if (isset($_GET['delete'])) {
    $maKH = (int)$_GET['delete'];
    if ($maKH > 0) {
        try {
            $stmt = $pdo->prepare('DELETE FROM KHACHHANG WHERE MaKH = ?');
            $stmt->execute([$maKH]);
            header('Location: Customers.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Không thể xóa khách hàng đã có hóa đơn giao dịch!';
        }
    }
}

// LẤY DỮ LIỆU ĐỂ SỬA
$editRow = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT MaKH, HoTen, SDT, Email, DiemTichLuy FROM KHACHHANG WHERE MaKH = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editRow = $stmt->fetch(PDO::FETCH_ASSOC);
}

// LẤY DANH SÁCH KHÁCH HÀNG
$stmt = $pdo->query('SELECT MaKH, HoTen, SDT, Email, DiemTichLuy FROM KHACHHANG ORDER BY MaKH DESC');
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
        <a href="Categories.php">Danh mục</a> |
        <a href="Customers.php">Khách hàng</a> |
        <a href="Employees.php">Nhân viên</a> |
        <a href="auth/logout.php">Đăng xuất</a>
    </nav>

    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="MaKH" value="<?= htmlspecialchars((string)($editRow['MaKH'] ?? '')) ?>">
        <input type="text" name="HoTen" placeholder="Họ tên khách hàng" required value="<?= htmlspecialchars($editRow['HoTen'] ?? '') ?>">
        <input type="text" name="SDT" placeholder="Số điện thoại" value="<?= htmlspecialchars($editRow['SDT'] ?? '') ?>">
        <input type="email" name="Email" placeholder="Email" value="<?= htmlspecialchars($editRow['Email'] ?? '') ?>">
        <input type="number" name="DiemTichLuy" placeholder="Điểm tích lũy" min="0" value="<?= (int)($editRow['DiemTichLuy'] ?? 0) ?>">
        <?php if ($editRow): ?>
            <button type="submit" name="update">Cập nhật</button>
            <a href="Customers.php">Hủy</a>
        <?php else: ?>
            <button type="submit" name="add">Thêm khách hàng</button>
        <?php endif; ?>
    </form>

    <table border="1" cellpadding="6">
        <tr>
            <th>Mã KH</th>
            <th>Họ tên</th>
            <th>SĐT</th>
            <th>Email</th>
            <th>Điểm tích lũy</th>
            <th>Thao tác</th>
        </tr>
        <?php foreach ($dsKhachHang as $row): ?>
        <tr>
            <td><?= (int)$row['MaKH'] ?></td>
            <td><?= htmlspecialchars($row['HoTen']) ?></td>
            <td><?= htmlspecialchars($row['SDT'] ?? '') ?></td>
            <td><?= htmlspecialchars($row['Email'] ?? '') ?></td>
            <td><?= (int)$row['DiemTichLuy'] ?></td>
            <td>
                <a href="Customers.php?edit=<?= (int)$row['MaKH'] ?>">Sửa</a> |
                <a href="Customers.php?delete=<?= (int)$row['MaKH'] ?>" onclick="return confirm('Xóa khách hàng này?')">Xóa</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
