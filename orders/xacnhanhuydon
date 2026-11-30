
<?php
session_start();
require_once "../config/database.php";

$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id) {
    die("Mã đơn hàng không hợp lệ.");
}

// Lấy thông tin đơn hàng
$sql = "SELECT d.*, k.HoTen
        FROM DONHANG d
        LEFT JOIN KHACHHANG k ON d.MaKH = k.MaKH
        WHERE d.MaDon = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$don = $stmt->fetch();

if (!$don) {
    die("Không tìm thấy đơn hàng.");
}

if ($don['TrangThai'] !== 'Chờ thanh toán') {
    die("Chỉ có thể hủy đơn hàng đang chờ thanh toán.");
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xác nhận hủy đơn hàng</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h2>XÁC NHẬN HỦY ĐƠN HÀNG</h2>

    <p>
        Bạn có chắc chắn muốn hủy đơn hàng
        <strong>DH<?= $don['MaDon'] ?></strong>?
    </p>

    <p>
        Khách hàng:
        <?= htmlspecialchars($don['HoTen'] ?? 'Khách lẻ') ?>
    </p>

    <p>
        Ngày lập:
        <?= htmlspecialchars($don['NgayLap']) ?>
    </p>

    <p>
        Tổng tiền:
        <strong>
            <?= number_format($don['TongTien']) ?>đ
        </strong>
    </p>

    <p>
        Trạng thái:
        <?= htmlspecialchars($don['TrangThai']) ?>
    </p>

    <form action="xulyhuydon.php" method="POST">

        <input type="hidden"
               name="MaDon"
               value="<?= $don['MaDon'] ?>">

        <button type="submit"
                onclick="return confirm('Bạn chắc chắn muốn hủy đơn này?')">
            Xác nhận hủy
        </button>

        <a href="danhsachdonhang.php">
            <button type="button">Không, quay lại</button>
        </a>

    </form>

</div>

</body>
</html>
