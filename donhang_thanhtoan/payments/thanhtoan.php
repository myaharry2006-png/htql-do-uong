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
$role = $_SESSION['user']['VaiTro'] ?? 'Staff';

$allowed = [
    'Admin'           => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho','Nhập hàng', 'Đơn hàng', 'Thanh toán', 'Hóa đơn', 'Thống kê doanh thu', 'Quản lý tài khoản'],
    'Manager'         => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff'           => ['Trang chủ', 'Đơn hàng', 'Thanh toán'],
    'Warehouse Staff' => ['Trang chủ', 'Danh mục & kho','Nhập hàng'],
];

$menus = $allowed[$role] ?? ['Trang chủ'];
$currentMenu = ($role === 'Manager') ? 'Đơn hàng' : 'Thanh toán';
?>

<?php require_once '../../config/layout_header.php'; ?>
<style>
  .pay-panel {
    background: #fff;
    border-radius: 14px;
    padding: 24px 28px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
    max-width: 850px;
    margin: 0 auto;
  }
  .pay-title {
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
  .info-box p {
    margin: 4px 0;
  }
  .pay-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
    font-size: 14px;
  }
  .pay-table th {
    background: #1d5c73;
    color: #fff;
    padding: 11px 12px;
    text-align: left;
  }
  .pay-table td {
    padding: 11px 12px;
    border-bottom: 1px solid #e2e8f0;
  }
  .pay-table tr:nth-child(even) {
    background: #f8fafc;
  }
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
    margin-bottom: 20px;
  }
  .pay-method {
    margin-bottom: 22px;
    font-size: 14px;
  }
  .pay-method label {
    display: block;
    font-weight: 600;
    color: #334155;
    margin-bottom: 8px;
  }
  .pay-method select {
    width: 100%;
    max-width: 320px;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 14px;
    background: #fff;
  }
  .qr-box {
    display: none;
    text-align: center;
    background: #f8fafc;
    padding: 18px;
    border-radius: 10px;
    border: 1px dashed #1d5c73;
    margin-bottom: 20px;
  }
  .qr-box img {
    max-width: 240px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  }
  .btn-pay {
    width: 100%;
    background: #16a34a;
    color: #fff;
    padding: 13px 24px;
    border-radius: 8px;
    font-weight: 700;
    border: none;
    cursor: pointer;
    font-size: 15px;
  }
  .btn-pay:hover {
    background: #15803d;
  }
</style>

<div class="pay-panel">
  <h2 class="pay-title">THANH TOÁN ĐƠN HÀNG</h2>

  <div class="info-box">
    <p>Mã đơn: DH<?= $don['MaDon'] ?></p>
    <p>Khách hàng: <?= htmlspecialchars($don['HoTen'] ?? 'Khách lẻ') ?></p>
  </div>

  <table class="pay-table">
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

  <div class="total-box">
    <span>Tổng tiền:</span>
    <span><?= number_format($don['TongTien']) ?>đ</span>
  </div>

  <form action="xulythanhtoan.php" method="POST">
    <input type="hidden" name="MaDon" value="<?= $don['MaDon'] ?>">

    <div class="pay-method">
      <label for="phuongThuc">Phương thức thanh toán:</label>
      <select name="PhuongThuc" id="phuongThuc" required>
        <option value="Tiền mặt">Tiền mặt</option>
        <option value="Chuyển khoản">Chuyển khoản</option>
      </select>
    </div>

    <div id="qrBox" class="qr-box">
      <p style="margin: 0 0 10px; font-weight: 600; color: #1d5c73;">Quét mã QR để thanh toán</p>
      <img
        src="https://img.vietqr.io/image/BIDV-8864025914-compact2.png?amount=<?= (int)$don['TongTien'] ?>&addInfo=Thanh%20toan%20DH<?= $don['MaDon'] ?>&accountName=TIEM%20TRA%20MO"
        alt="Mã QR chuyển khoản"
      >
      <p style="margin: 10px 0 0; font-size: 13px; color: #475569;">
        Số tiền: <strong><?= number_format($don['TongTien']) ?>đ</strong> |
        Nội dung: <strong>Thanh toan DH<?= $don['MaDon'] ?></strong>
      </p>
    </div>

    <button type="submit" class="btn-pay">Xác nhận thanh toán</button>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const selectPT = document.getElementById('phuongThuc');
  const qrBox = document.getElementById('qrBox');

  function toggleQR() {
    if (!selectPT || !qrBox) return;
    qrBox.style.display = (selectPT.value === 'Chuyển khoản') ? 'block' : 'none';
  }

  selectPT.addEventListener('change', toggleQR);
  toggleQR();
});
</script>