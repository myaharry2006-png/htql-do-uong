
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
$role = $_SESSION['user']['VaiTro'] ?? 'Staff';

$allowed = [
    'Admin'           => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho','Nhập hàng', 'Đơn hàng', 'Thanh toán', 'Hóa đơn', 'Thống kê doanh thu', 'Quản lý tài khoản'],
    'Manager'         => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff'           => ['Trang chủ', 'Đơn hàng', 'Thanh toán'],
    'Warehouse Staff' => ['Trang chủ', 'Danh mục & kho','Nhập hàng'],
];

$menus = $allowed[$role] ?? ['Trang chủ'];
$currentMenu = 'Đơn hàng';
?>

<?php require_once '../../config/layout_header.php'; ?>
<style>
  .confirm-panel {
    background: #fff;
    border-radius: 14px;
    padding: 24px 28px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
    max-width: 850px;
    margin: 0 auto;
  }
  .confirm-title {
    margin: 0 0 18px;
    color: #1d5c73;
    font-size: 20px;
    border-bottom: 2px solid #e2e8f0;
    padding-bottom: 12px;
  }
  .info-box {
    background: #f8fafc;
    border-left: 4px solid #1d5c73;
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
    line-height: 1.6;
  }
  .confirm-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
    font-size: 14px;
  }
  .confirm-table th {
    background: #1d5c73;
    color: #fff;
    padding: 11px 12px;
    text-align: left;
  }
  .confirm-table td {
    padding: 11px 12px;
    border-bottom: 1px solid #e2e8f0;
  }
  .confirm-table tr:nth-child(even) { background: #f8fafc; }
  .total-box {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fef3c7;
    color: #92400e;
    padding: 14px 18px;
    border-radius: 10px;
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 22px;
  }
  .btn-group {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
  }
  .btn-back {
    background: #e2e8f0;
    color: #334155 !important;
    padding: 11px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    border: none;
    cursor: pointer;
  }
  .btn-back:hover { background: #cbd5e1; }
  .btn-save {
    background: #16a34a;
    color: #fff;
    padding: 11px 24px;
    border-radius: 8px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    font-size: 15px;
  }
  .btn-save:hover { background: #15803d; }
</style>

<div class="confirm-panel">

    <h2 class="confirm-title">XÁC NHẬN THÔNG TIN ĐƠN HÀNG</h2>

   <div class="info-box">
    <p>Khách hàng: ... </p>
    <p>Ghi chú: <?= htmlspecialchars($ghiChu) ?></p>
</div>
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
   <table class="confirm-table">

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
