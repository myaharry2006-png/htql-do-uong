
<?php
session_start();
require_once "../config/database.php";

$timKiem = trim($_GET['timKiem'] ?? '');

$sql = "SELECT d.MaDon, d.NgayLap, d.TongTien,
               d.TrangThai, k.HoTen
        FROM DONHANG d
        LEFT JOIN KHACHHANG k ON d.MaKH = k.MaKH
        WHERE CAST(d.MaDon AS CHAR) LIKE ?
           OR k.HoTen LIKE ?
        ORDER BY d.NgayLap DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute(["%$timKiem%", "%$timKiem%"]);
$donHangs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Danh sách đơn hàng</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container">

<h2>QUẢN LÝ ĐƠN HÀNG</h2>

<form method="GET">
    <input type="text" name="timKiem"
           placeholder="Tìm mã đơn / tên khách hàng"
           value="<?= htmlspecialchars($timKiem) ?>">

    <button type="submit">Tìm kiếm</button>
</form>

<br>

<table>
    <tr>
        <th>Mã đơn</th>
        <th>Khách hàng</th>
        <th>Tổng tiền</th>
        <th>Trạng thái</th>
        <th>Thao tác</th>
    </tr>

    <?php foreach ($donHangs as $don): ?>
    <tr>
        <td>DH<?= $don['MaDon'] ?></td>

        <td><?= htmlspecialchars($don['HoTen'] ?? 'Khách lẻ') ?></td>

        <td><?= number_format($don['TongTien']) ?>đ</td>

        <td><?= htmlspecialchars($don['TrangThai']) ?></td>

        <td>
            <a href="chitietdonhang.php?id=<?= $don['MaDon'] ?>">
                Chi tiết
            </a>

            <?php if ($don['TrangThai'] === 'Chờ thanh toán'): ?>
                |
                <a href="xacnhanhuydon.php?id=<?= $don['MaDon'] ?>">
                    Hủy đơn
                </a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>

</table>

<br>

<a href="taodonhang.php">Tạo đơn mới</a>

</div>
</body>
</html>
