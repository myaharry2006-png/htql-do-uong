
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
$role = $_SESSION['user']['VaiTro'] ?? 'Staff';

$allowed = [
    'Admin'           => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho','Nhập hàng', 'Đơn hàng', 'Thanh toán', 'Hóa đơn', 'Thống kê doanh thu', 'Quản lý tài khoản'],
    'Manager'         => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff'           => ['Trang chủ', 'Đơn hàng', 'Thanh toán'],
    'Warehouse Staff' => ['Trang chủ', 'Danh mục & kho','Nhập hàng'],
];

$menus = $allowed[$role] ?? ['Trang chủ'];
$currentMenu = ($role === 'Manager') ? 'Đơn hàng' : 'Hóa đơn';
?>
<?php require_once '../../config/layout_header.php'; ?>
<style>
  .invoice-panel {
    background: #fff;
    border-radius: 14px;
    padding: 28px 32px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
    max-width: 820px;
    margin: 0 auto;
  }
  .invoice-header {
    text-align: center;
    border-bottom: 2px dashed #cbd5e1;
    padding-bottom: 16px;
    margin-bottom: 20px;
  }
  .invoice-header h2 {
    margin: 0 0 6px;
    color: #1d5c73;
    font-size: 22px;
    letter-spacing: 0.5px;
  }
  .invoice-header p {
    margin: 0;
    color: #64748b;
    font-size: 13px;
    font-weight: 600;
  }
  .invoice-meta {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px 20px;
    background: #f8fafc;
    border-left: 4px solid #1d5c73;
    padding: 14px 18px;
    border-radius: 8px;
    margin-bottom: 22px;
    font-size: 14px;
  }
  .invoice-meta p {
    margin: 2px 0;
    color: #1e293b;
  }
  .invoice-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
    font-size: 14px;
  }
  .invoice-table th {
    background: #1d5c73;
    color: #fff;
    padding: 11px 12px;
    text-align: left;
  }
  .invoice-table td {
    padding: 11px 12px;
    border-bottom: 1px solid #e2e8f0;
    color: #1e293b;
  }
  .invoice-table tr:nth-child(even) {
    background: #f8fafc;
  }
  .invoice-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fef3c7;
    color: #92400e;
    padding: 14px 18px;
    border-radius: 10px;
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 16px;
  }
  .invoice-thanks {
    text-align: center;
    font-style: italic;
    color: #475569;
    margin: 14px 0 22px;
    font-size: 14px;
  }
  .invoice-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
  }
  .btn-print {
    background: #1d5c73;
    color: #fff !important;
    padding: 10px 18px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    border: none;
    cursor: pointer;
  }
  .btn-print:hover {
    background: #16485a;
  }
  .btn-back-inv {
    background: #e2e8f0;
    color: #334155 !important;
    padding: 10px 18px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
  }
  .btn-back-inv:hover {
    background: #cbd5e1;
  }

  @media print {
    .btn-print, .btn-back-inv, .invoice-actions {
      display: none !important;
    }
    .invoice-panel {
      box-shadow: none !important;
      max-width: 100% !important;
      padding: 0 !important;
    }
  }
</style>



<div class="invoice-panel">

    <div class="invoice-header">
  <h2>HÓA ĐƠN THANH TOÁN</h2>
  <h3>QUẢN LÝ CỬA HÀNG ĐỒ UỐNG</h3>
</div>

   <div class="invoice-meta">
  <p>Số hóa đơn: <?= htmlspecialchars($hd['SoHoaDon']) ?></p>
  <p>Khách hàng: <?= htmlspecialchars($hd['HoTen'] ?? 'Khách lẻ') ?></p>
  <p>Nhân viên: <?= htmlspecialchars($hd['TenNhanVien']) ?></p>
  <p>Ngày lập: <?= htmlspecialchars($hd['NgayHoaDon']) ?></p>
  <p>Phương thức: <?= htmlspecialchars($tt['PhuongThuc'] ?? '') ?></p>
</div>

    
<table class="invoice-table">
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

   <div class="invoice-total">
  <span>Tổng tiền:</span>
  <span><?= number_format($hd['TongTien']) ?>đ</span>
</div>

    <div class="invoice-actions">
  <a class="btn-print" href="inhoadon.php?id=<?= $id ?>">
    In hóa đơn
  </a>
 <a class="btn-back-inv" href="danhsachhoadon.php">
    Quay lại
  </a>
</div>

</body>
</html>
