
<?php
session_start();
require_once "../config/database.php";

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if (!$id) {
    $stmtLast = $pdo->query("
        SELECT h.MaDon
        FROM hoadon h
        JOIN donhang d ON h.MaDon = d.MaDon
        WHERE d.TrangThai = 'Đã thanh toán'
        ORDER BY h.MaHD DESC
        LIMIT 1
    ");
    $id = $stmtLast->fetchColumn();
}

if (!$id) die("Không có hóa đơn nào đã thanh toán.");


$sql = "SELECT d.*, h.SoHoaDon, h.NgayLap AS NgayHoaDon,
               k.HoTen, k.SDT, nv.HoTen AS TenNhanVien
        FROM DONHANG d
        JOIN HOADON h ON d.MaDon = h.MaDon
        LEFT JOIN KHACHHANG k ON d.MaKH = k.MaKH
        JOIN NHANVIEN nv ON d.MaNV = nv.MaNV
        WHERE d.MaDon = ?
        AND d.TrangThai = 'Đã thanh toán'";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$hd = $stmt->fetch();

if (!$hd) die("Không tìm thấy hóa đơn.");

$stmt = $pdo->prepare(
    "SELECT c.*, d.TenDoUong
     FROM CHITIETDONHANG c
     JOIN DODUONG d ON c.MaDoUong = d.MaDoUong
     WHERE c.MaDon = ?"
);

$stmt->execute([$id]);
$chiTiet = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT PhuongThuc FROM THANHTOAN
     WHERE MaDon = ? AND TrangThai = 'Thành công'
     ORDER BY ThoiGianTT DESC LIMIT 1"
);
$stmt->execute([$id]);
$tt = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hóa đơn thanh toán</title>
    <link rel="stylesheet" href="../assets/style.css">

    <style>
        .hoa-don {
            max-width: 750px;
            margin: 30px auto;
            padding: 30px;
            background: white;
            border: 1px solid #ccc;
        }

        @media print {
            .khong-in { display: none; }
        }
    </style>
</head>

<body>

<div class="hoa-don">

    <h2 style="text-align:center">
        HÓA ĐƠN THANH TOÁN
    </h2>

    <h3 style="text-align:center">
        QUẢN LÝ CỬA HÀNG ĐỒ UỐNG
    </h3>

    <p>Số hóa đơn: <?= htmlspecialchars($hd['SoHoaDon']) ?></p>

    <p>Khách hàng:
        <?= htmlspecialchars($hd['HoTen'] ?? 'Khách lẻ') ?>
    </p>

    <p>Nhân viên:
        <?= htmlspecialchars($hd['TenNhanVien']) ?>
    </p>

    <p>Ngày lập: <?= htmlspecialchars($hd['NgayHoaDon']) ?></p>

    <p>Phương thức:
        <?= htmlspecialchars($tt['PhuongThuc'] ?? '') ?>
    </p>

    <table>
        <tr>
            <th>Đồ uống</th>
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

    <h3 style="text-align:right">
        Tổng tiền: <?= number_format($hd['TongTien']) ?>đ
    </h3>

    <p style="text-align:center">Cảm ơn quý khách!</p>
    <a class="khong-in"
        href="inhoadon.php?id=<?= $id ?>">
        In hóa đơn 
    </a>

    <a class="khong-in"
       href="../orders/danhsachdonhang.php">
        Quay lại
    </a>

</div>

</body>
</html>
