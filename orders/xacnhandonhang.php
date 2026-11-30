
<?php
session_start();
require_once "../config/database.php";
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location:../orders/taodonhang.php");
    exit;
}

$maKH = $_POST['MaKH'] ?? '';
$ghiChu = trim($_POST['GhiChu'] ?? '');
$soLuong = $_POST['SoLuong'] ?? [];

if ($maKH !== '') {
    $stmt = $pdo->prepare(
        "SELECT MaKH FROM KHACHHANG WHERE MaKH = ?"
    );
    $stmt->execute([$maKH]);

    if (!$stmt->fetch()) {
        die("Khách hàng không hợp lệ.");
    }
}

$chiTiet = [];
$tongTien = 0;

foreach ($soLuong as $maDoUong => $sl) {

    $maDoUong = filter_var($maDoUong, FILTER_VALIDATE_INT);
    $sl = filter_var($sl, FILTER_VALIDATE_INT);

    if (!$maDoUong || $sl === false || $sl < 0) {
        die("Số lượng không hợp lệ.");
    }

    if ($sl == 0) continue;

    $stmt = $pdo->prepare(
        "SELECT MaDoUong, TenDoUong, DonGia
         FROM DODUONG
         WHERE MaDoUong = ? AND TrangThai = 'Đang bán'"
    );

    $stmt->execute([$maDoUong]);
    $item = $stmt->fetch();

    if (!$item) {
        die("Đồ uống không tồn tại hoặc đã ngừng bán.");
    }

    $thanhTien = $item['DonGia'] * $sl;
    $tongTien += $thanhTien;

    $chiTiet[] = [
        'MaDoUong' => $item['MaDoUong'],
        'TenDoUong' => $item['TenDoUong'],
        'DonGia' => $item['DonGia'],
        'SoLuong' => $sl,
        'ThanhTien' => $thanhTien
    ];
}

if (empty($chiTiet)) {
    die("Bạn chưa chọn đồ uống.");
}

// Lưu thông tin tạm vào session
$_SESSION['don_hang_tam'] = [
    'MaKH' => $maKH ?: null,
    'GhiChu' => $ghiChu,
    'ChiTiet' => $chiTiet,
    'TongTien' => $tongTien
];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xác nhận đơn hàng</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="container">

    <h2>XÁC NHẬN THÔNG TIN ĐƠN HÀNG</h2>

    <p>
        Khách hàng:
        <?php
        if ($_SESSION['don_hang_tam']['MaKH']) {
            $stmt = $pdo->prepare(
                "SELECT HoTen FROM KHACHHANG WHERE MaKH = ?"
            );
            $stmt->execute([$maKH]);
            echo htmlspecialchars($stmt->fetchColumn());
        } else {
            echo "Khách lẻ";
        }
        ?>
    </p>

    <p>Ghi chú: <?= htmlspecialchars($ghiChu) ?></p>

    <table>
        <tr>
            <th>Tên đồ uống</th>
            <th>SL</th>
            <th>Đơn giá</th>
            <th>Thành tiền</th>
        </tr>

        <?php foreach ($chiTiet as $item): ?>
        <tr>
            <td><?= htmlspecialchars($item['TenDoUong']) ?></td>
            <td><?= $item['SoLuong'] ?></td>
            <td><?= number_format($item['DonGia']) ?>đ</td>
            <td><?= number_format($item['ThanhTien']) ?>đ</td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3>Tổng cộng: <?= number_format($tongTien) ?>đ</h3>

    <button onclick="location.href='taodonhang.php'">
        Quay lại sửa
    </button>

    <form action="xulytaodonhang.php" method="POST">
        <button type="submit">Xác nhận lưu đơn</button>
    </form>

</div>

</body>
</html>
