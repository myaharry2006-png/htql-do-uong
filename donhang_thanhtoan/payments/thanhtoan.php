
<?php
session_start();
require_once "../config/database.php";

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    $stmtLast = $pdo->query("SELECT MaDon FROM donhang ORDER BY MaDon DESC LIMIT 1");
    $id = $stmtLast->fetchColumn();
}
if (!$id) die("Mã đơn không hợp lệ.");

$stmt = $pdo->prepare(
    "SELECT d.*, k.HoTen
     FROM DONHANG d
     LEFT JOIN KHACHHANG k ON d.MaKH = k.MaKH
     WHERE d.MaDon = ?"
);

$stmt->execute([$id]);
$don = $stmt->fetch();

if (!$don || $don['TrangThai'] !== 'Chờ thanh toán') {
    die("Đơn hàng không tồn tại hoặc đã được xử lý.");
}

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
    <title>Thanh toán</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h2>THANH TOÁN ĐƠN HÀNG</h2>

    <p>Mã đơn: DH<?= $don['MaDon'] ?></p>

    <p>
        Khách hàng:
        <?= htmlspecialchars($don['HoTen'] ?? 'Khách lẻ') ?>
    </p>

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

    <form action="xulythanhtoan.php" method="POST">

        <input type="hidden" name="MaDon"
               value="<?= $don['MaDon'] ?>">

        <label>Phương thức thanh toán:</label>

        <select name="PhuongThuc" required>
            <option value="Tiền mặt">Tiền mặt</option>
            <option value="Chuyển khoản">Chuyển khoản</option>
        </select>

        <br><br>

        <button type="submit">Xác nhận thanh toán</button>

    </form>

</div>

</body>
</html>
