
<?php
session_start();
require_once "../config/database.php";

date_default_timezone_set('Asia/Ho_Chi_Minh');
$loai  = $_GET['loai'] ?? $_POST['loai'] ?? 'ngay';
$ngay  = !empty($_GET['ngay']) ? $_GET['ngay'] : (!empty($_POST['ngay']) ? $_POST['ngay'] : date('Y-m-d'));
$thang = !empty($_GET['thang']) ? $_GET['thang'] : date('m');
$nam   = !empty($_GET['nam']) ? $_GET['nam'] : date('Y');

if (!in_array($loai, ['ngay', 'thang', 'nam'], true)) {
    $loai = 'ngay';
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) {
    $ngay = date('d-m-Y');
}

if (!ctype_digit((string)$thang) ||
    (int)$thang < 1 || (int)$thang > 12) {
    $thang = date('m');
}

if (!preg_match('/^\d{4}$/', (string)$nam)) {
    $nam = date('Y');
}

if ($loai === 'ngay') {

    $sql = "SELECT DATE(NgayLap) AS MocThoiGian,
                   COUNT(*) AS SoDon,
                   SUM(TongTien) AS DoanhThu
            FROM DONHANG
            WHERE TrangThai = 'Đã thanh toán'
            AND DATE(NgayLap) = ?
            GROUP BY DATE(NgayLap)";

    $params = [$ngay];

} elseif ($loai === 'thang') {

    $sql = "SELECT DATE(NgayLap) AS MocThoiGian,
                   COUNT(*) AS SoDon,
                   SUM(TongTien) AS DoanhThu
            FROM DONHANG
            WHERE TrangThai = 'Đã thanh toán'
            AND MONTH(NgayLap) = ?
            AND YEAR(NgayLap) = ?
            GROUP BY DATE(NgayLap)
            ORDER BY MocThoiGian";

    $params = [(int)$thang, (int)$nam];

} else {

    $sql = "SELECT MONTH(NgayLap) AS MocThoiGian,
                   COUNT(*) AS SoDon,
                   SUM(TongTien) AS DoanhThu
            FROM DONHANG
            WHERE TrangThai = 'Đã thanh toán'
            AND YEAR(NgayLap) = ?
            GROUP BY MONTH(NgayLap)
            ORDER BY MocThoiGian";

    $params = [(int)$nam];
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$duLieu = $stmt->fetchAll();

$tongDoanhThu = 0;
$tongSoDon = 0;
$nhan = [];
$giaTri = [];

foreach ($duLieu as $item) {

    $tongDoanhThu += $item['DoanhThu'];
    $tongSoDon += $item['SoDon'];

    if ($loai === 'nam') {
        $nhan[] = 'Tháng ' . $item['MocThoiGian'];
    } else {
        $nhan[] = date(
            'd/m',
            strtotime($item['MocThoiGian'])
        );
    }

    $giaTri[] = (float)$item['DoanhThu'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thống kê doanh thu</title>
    <link rel="stylesheet" href="../assets/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<div class="container">

<h2>THỐNG KÊ DOANH THU</h2>

<form method="GET">

    <label>Thống kê theo:</label>

    <select name="loai" onchange="this.form.submit()">
        <option value="ngay" <?= $loai == 'ngay' ? 'selected' : '' ?>>
            Ngày
        </option>

        <option value="thang" <?= $loai == 'thang' ? 'selected' : '' ?>>
            Tháng
        </option>

        <option value="nam" <?= $loai == 'nam' ? 'selected' : '' ?>>
            Năm
        </option>
    </select>

    <?php if ($loai === 'ngay'): ?>

        <input type="date" name="ngay"
               value="<?= htmlspecialchars($ngay) ?>">

    <?php elseif ($loai === 'thang'): ?>

        <select name="thang">
            <?php for ($i = 1; $i <= 12; $i++): ?>
                <option value="<?= $i ?>"
                    <?= (int)$thang === $i ? 'selected' : '' ?>>
                    Tháng <?= $i ?>
                </option>
            <?php endfor; ?>
        </select>

        <input type="number" name="nam"
               value="<?= htmlspecialchars($nam) ?>">

    <?php else: ?>

        <input type="number" name="nam"
               value="<?= htmlspecialchars($nam) ?>">

    <?php endif; ?>

    <button type="submit">Xem thống kê</button>

</form>

<br>

<div class="thong-ke-box">

    <h3>Tổng doanh thu</h3>

    <h2><?= number_format($tongDoanhThu) ?>đ</h2>

    <p>Số đơn: <?= $tongSoDon ?></p>

</div>

<h3>BIỂU ĐỒ DOANH THU</h3>

<canvas id="bieudo"></canvas>

<h3>BẢNG THỐNG KÊ DOANH THU</h3>

<table>
    <tr>
        <th>Ngày / Tháng</th>
        <th>Số đơn</th>
        <th>Doanh thu</th>
    </tr>

    <?php foreach ($duLieu as $item): ?>
    <tr>
        <td>
            <?php
            if ($loai === 'nam') {
                echo 'Tháng ' . $item['MocThoiGian'];
            } else {
                echo date(
                    'd/m/Y',
                    strtotime($item['MocThoiGian'])
                );
            }
            ?>
        </td>

        <td><?= $item['SoDon'] ?></td>

        <td><?= number_format($item['DoanhThu']) ?>đ</td>
    </tr>
    <?php endforeach; ?>

</table>

</div>

<script>
const ctx = document.getElementById('bieudo');

new Chart(ctx, {
    type: 'bar',

    data: {
        labels: <?= json_encode($nhan) ?>,

        datasets: [{
            label: 'Doanh thu (VNĐ)',
            data: <?= json_encode($giaTri) ?>,
            backgroundColor: '#78A6DF'
        }]
    },

    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

</body>
</html>
