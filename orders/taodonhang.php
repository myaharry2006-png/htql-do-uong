
<?php
session_start();
require_once "../config/database.php";

// Lấy danh sách đồ uống đang bán
$sql = "SELECT * FROM DODUONG
        WHERE TrangThai = 'Đang bán'
        ORDER BY TenDoUong";

$doUong = $pdo->query($sql)->fetchAll();

// Lấy danh sách khách hàng
$sql = "SELECT * FROM KHACHHANG ORDER BY HoTen";
$khachHang = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tạo đơn hàng</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="container">

    <h2>TẠO ĐƠN HÀNG</h2>

    <form action="xacnhandonhang.php" method="POST">

        <label>Khách hàng:</label>

        <select name="MaKH">
            <option value="">Khách lẻ</option>

            <?php foreach ($khachHang as $kh): ?>
                <option value="<?= $kh['MaKH'] ?>">
                    <?= htmlspecialchars($kh['HoTen']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <h3>Danh sách đồ uống</h3>

        <table>
            <thead>
                <tr>
                    <th>Tên đồ uống</th>
                    <th>Đơn giá</th>
                    <th>Số lượng</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($doUong as $item): ?>

                <tr>
                    <td>
                        <?= htmlspecialchars($item['TenDoUong']) ?>
                    </td>

                    <td>
                        <?= number_format($item['DonGia']) ?>đ
                    </td>

                    <td>
                        <input
                            type="number"
                            name="SoLuong[<?= $item['MaDoUong'] ?>]"
                            min="0"
                            value="0"
                            class="so-luong"
                            data-gia="<?= $item['DonGia'] ?>"
                        >
                    </td>

                    <td class="thanh-tien">0đ</td>
                </tr>

            <?php endforeach; ?>

            </tbody>
        </table>

        <br>

        <label>Ghi chú:</label>
        <input type="text" name="GhiChu">

        <h3>
            Tổng tiền:
            <span id="tongTien">0đ</span>
        </h3>

        <button type="submit" class="btn">
            Tạo đơn hàng
        </button>

    </form>

</div>

<script>
const inputs = document.querySelectorAll(".so-luong");

function tinhTien() {
    let tong = 0;

    inputs.forEach(input => {
        let gia = Number(input.dataset.gia);
        let sl = Number(input.value);

        if (sl < 0 || !Number.isInteger(sl)) {
            sl = 0;
            input.value = 0;
        }

        let thanhTien = gia * sl;
        tong += thanhTien;

        input.closest("tr").querySelector(".thanh-tien")
            .textContent = thanhTien.toLocaleString("vi-VN") + "đ";
    });

    document.getElementById("tongTien").textContent =
        tong.toLocaleString("vi-VN") + "đ";
}

inputs.forEach(input => {
    input.addEventListener("input", tinhTien);
});
</script>

</body>
</html>
