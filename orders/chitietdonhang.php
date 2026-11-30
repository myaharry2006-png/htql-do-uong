
<?php
session_start();
require_once "../config/database.php";

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if (!$id) die("Mã đơn không hợp lệ.");

$sql = "SELECT d.*, k.HoTen
        FROM DONHANG d
        LEFT JOIN KHACHHANG k ON d.MaKH = k.MaKH
        WHERE d.MaDon = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$don = $stmt->fetch();

if (!$don) die("Không tìm thấy đơn hàng.");

$stmt = $pdo->prepare(
    "SELECT c.*, d.TenDoUong
     FROM CHITIETDONHANG c
     JOIN DODUONG d ON c.MaDoUong = d.MaDoUong
     WHERE c.MaDon = ?"
);

$stmt->execute([$id]);
$chiTiet = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết đơn hàng</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container">

<h2>CHI TIẾT ĐƠN HÀNG</h2>

<p>Mã đơn: DH<?= $don['MaDon'] ?></p>

<p>Ngày lập: <?= $don['NgayLap'] ?></p>

<p>Khách hàng:
    <?= htmlspecialchars($don['HoTen'] ?? 'Khách lẻ') ?>
</p>

<p>Trạng thái: <?= htmlspecialchars($don['TrangThai']) ?></p>

<table>
    <tr>
        <th>Tên đồ uống</th>
        <th>Số lượng</th>
        <th>Đơn giá</th>
        <th>Thành tiền</th>
    </tr>

    <?php foreach ($chiTiet as $item): ?>
    <tr>
        <td><?= htmlspecialchars($item['TenDoUong']) ?></td>
        <td><?= $item['SoLuong'] ?></td>
        <td><?= number_format($item['DonGiaBan']) ?>đ</td>
        <td><?= number_format($item['ThanhTien']) ?>đ</td>
    </tr>
    <?php endforeach; ?>
</table>

<h3>Tổng tiền: <?= number_format($don['TongTien']) ?>đ</h3>

<a href="danhsachdonhang.php">Quay lại danh sách</a>

<?php if ($don['TrangThai'] === 'Chờ thanh toán'): ?>
    <a href="../payments/thanhtoan.php?id=<?= $id ?>">
        Thanh toán
    </a>
<?php endif; ?>

<?php if ($don['TrangThai'] === 'Đã thanh toán'): ?>
    <a href="../invoices/chitiethoadon.php?id=<?= $id ?>">
        Xem hóa đơn
    </a>
<?php endif; ?>

</div>
</body>
</html>
