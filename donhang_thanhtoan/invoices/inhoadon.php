
<?php
session_start();
require_once  "../config/database.php";

$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id) {
    die("Mã đơn hàng không hợp lệ.");
}

// Lấy thông tin hóa đơn
$sql = "SELECT
            h.MaHD,
            h.SoHoaDon,
            h.NgayLap AS NgayHoaDon,
            d.MaDon,
            d.TongTien,
            d.TrangThai,
            k.HoTen AS TenKhachHang,
            k.SDT,
            nv.HoTen AS TenNhanVien
        FROM HOADON h
        JOIN DONHANG d ON h.MaDon = d.MaDon
        LEFT JOIN KHACHHANG k ON d.MaKH = k.MaKH
        JOIN NHANVIEN nv ON d.MaNV = nv.MaNV
        WHERE d.MaDon = ?
        AND d.TrangThai = 'Đã thanh toán'";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$hd = $stmt->fetch();

if (!$hd) {
    die("Không tìm thấy hóa đơn hoặc đơn hàng chưa thanh toán.");
}

// Lấy chi tiết đồ uống
$sql = "SELECT
            c.SoLuong,
            c.DonGiaBan,
            c.ThanhTien,
            u.TenDoUong
        FROM CHITIETDONHANG c
        JOIN DODUONG u ON c.MaDoUong = u.MaDoUong
        WHERE c.MaDon = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$chiTiet = $stmt->fetchAll();

// Lấy thông tin thanh toán
$sql = "SELECT PhuongThuc, ThoiGianTT
        FROM THANHTOAN
        WHERE MaDon = ?
        AND TrangThai = 'Thành công'
        ORDER BY ThoiGianTT DESC
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$thanhToan = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>In hóa đơn</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>
        .hoa-don {
            max-width: 750px;
            margin: 30px auto;
            padding: 30px;
            background: white;
            border: 1px solid #ccc;
        }

        .hoa-don h2,
        .hoa-don .cam-on {
            text-align: center;
        }

        .hoa-don table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .hoa-don th,
        .hoa-don td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: center;
        }

        .tong-tien {
            text-align: right;
            margin-top: 20px;
        }

        .nut-in {
            text-align: center;
            margin: 20px;
        }


        @media print {
            body {
                background: white;
            }

            .hoa-don {
                border: none;
                margin: 0 auto;
                box-shadow: none;
            }

            .nut-in {
                display: none;
            }
            .invoice-footer-actions {
    margin-top: 18px;
    display: flex;
    justify-content: center;
    gap: 12px;
    flex-wrap: wrap;
  }
  .btn-create-order {
    display: inline-block;
    padding: 9px 18px;
    background: #16a34a;
    color: #fff;
    text-decoration: none;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 600;
  }
  .btn-create-order:hover {
    background: #15803d;
  }
  .invoice-footer-actions {
    display: none !important;
  }
        }
    </style>
</head>

<body>

<div class="hoa-don">

    <h2>HÓA ĐƠN THANH TOÁN</h2>

    <h3 class="cam-on">TIỆM TRÀ MƠ</h3>

    <hr>

    <p>
        Số hóa đơn:
        <strong><?= htmlspecialchars($hd['SoHoaDon']) ?></strong>
    </p>

    <p>
        Mã đơn hàng: DH<?= $hd['MaDon'] ?>
    </p>

    <p>
        Ngày lập:
        <?= htmlspecialchars($hd['NgayHoaDon']) ?>
    </p>

    <p>
        Khách hàng:
        <?= htmlspecialchars($hd['TenKhachHang'] ?? 'Khách lẻ') ?>
    </p>

    <p>
        Số điện thoại:
        <?= htmlspecialchars($hd['SDT'] ?? 'Không có') ?>
    </p>

    <p>
        Nhân viên:
        <?= htmlspecialchars($hd['TenNhanVien']) ?>
    </p>

    <p>
        Phương thức thanh toán:
        <?= htmlspecialchars($thanhToan['PhuongThuc'] ?? 'Không có') ?>
    </p>

    <table>

        <thead>
            <tr>
                <th>STT</th>
                <th>Tên đồ uống</th>
                <th>Số lượng</th>
                <th>Đơn giá</th>
                <th>Thành tiền</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($chiTiet as $i => $item): ?>

            <tr>
                <td><?= $i + 1 ?></td>

                <td>
                    <?= htmlspecialchars($item['TenDoUong']) ?>
                </td>

                <td><?= $item['SoLuong'] ?></td>

                <td>
                    <?= number_format($item['DonGiaBan']) ?>đ
                </td>

                <td>
                    <?= number_format($item['ThanhTien']) ?>đ
                </td>
            </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

    <div class="tong-tien">

        <h3>
            Tổng tiền:
            <?= number_format($hd['TongTien']) ?>đ
        </h3>

    </div>

    <hr>

    <p class="cam-on">
        Cảm ơn quý khách và hẹn gặp lại!
    </p>

</div>

<div class="nut-in">
  <button type="button" onclick="window.print(); window.location.href='../orders/taodonhang.php';">
    In hóa đơn
  </button>

  <a href="chitietthoadon.php?id=<?= $hd['MaDon'] ?>">
    Quay lại hóa đơn
  </a>

  <a href="../orders/taodonhang.php">
    Tạo đơn hàng
  </a>
</div>

</body>
</html>
