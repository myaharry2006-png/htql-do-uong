<?php
session_start();
require_once "../../config/database.php";

date_default_timezone_set('Asia/Ho_Chi_Minh');

$keyword = trim($_GET['q'] ?? '');
$ngayLoc = trim($_GET['ngay'] ?? '');

$sql = "SELECT h.MaHD, h.MaDon, h.SoHoaDon, h.NgayLap, d.TongTien, d.TrangThai
        FROM HOADON h
        JOIN DONHANG d ON h.MaDon = d.MaDon
        WHERE d.TrangThai = 'Đã thanh toán'";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (h.SoHoaDon LIKE ? OR CAST(h.MaDon AS CHAR) LIKE ? OR CAST(h.MaHD AS CHAR) LIKE ?)";
    $like = '%' . $keyword . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($ngayLoc !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngayLoc)) {
    $sql .= " AND DATE(h.NgayLap) = ?";
    $params[] = $ngayLoc;
}

$sql .= " ORDER BY h.MaHD DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$danhSachHoaDon = $stmt->fetchAll();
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
  .invoice-list-panel {
    background: #fff;
    border-radius: 14px;
    padding: 24px 28px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
    max-width: 1050px;
    margin: 0 auto;
  }
  .invoice-list-header {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    border-bottom: 2px solid #e2e8f0;
    padding-bottom: 12px;
    margin-bottom: 20px;
  }
  .invoice-list-title {
    margin: 0;
    color: #1d5c73;
    font-size: 21px;
  }
  .filter-invoice-bar {
    display: flex !important;
    flex-direction: row !important;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-left: 4px solid #1d5c73;
    padding: 14px 16px;
    border-radius: 10px;
    margin-bottom: 20px;
  }
  .filter-invoice-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 0 0 auto;
  }
  .filter-invoice-group input {
    height: 38px;
    width: 210px;
    padding: 0 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 14px;
    background: #fff;
  }
  .btn-search-inv {
    height: 38px;
    width: auto !important;
    flex: 0 0 auto !important;
    padding: 0 18px;
    background: #1d5c73;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
  }
  .btn-reset-inv {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 38px;
    width: auto !important;
    flex: 0 0 auto !important;
    padding: 0 14px;
    background: #e2e8f0;
    color: #1e293b;
    text-decoration: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    white-space: nowrap;
  }
  .invoice-table {
    width: 100%;
    border-collapse: collapse;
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
  .btn-view-inv {
    display: inline-block;
    padding: 6px 12px;
    background: #1d5c73;
    color: #fff;
    text-decoration: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
  }
  .btn-view-inv:hover {
    background: #154557;
  }
</style>

<div class="invoice-list-panel">
  <div class="invoice-list-header">
    <h2 class="invoice-list-title">DANH SÁCH HÓA ĐƠN</h2>
    <span>Tổng số hóa đơn: <strong><?= count($danhSachHoaDon) ?></strong></span>
  </div>

  <form method="GET" class="filter-invoice-bar">
    <div class="filter-invoice-group">
      <label for="q">Số hóa đơn / mã đơn:</label>
      <input type="text" id="q" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="VD: HD2026... hoặc mã">
    </div>
    <div class="filter-invoice-group">
      <label for="ngay">Ngày lập:</label>
      <input type="date" id="ngay" name="ngay" value="<?= htmlspecialchars($ngayLoc) ?>">
    </div>
    <button type="submit" class="btn-search-inv">Tìm kiếm</button>
    <a href="danhsachhoadon.php" class="btn-reset-inv">Đặt lại</a>
  </form>

  <table class="invoice-table">
    <thead>
      <tr>
        <th>Số hóa đơn</th>
        <th>Mã đơn</th>
        <th>Ngày lập</th>
        <th>Tổng tiền</th>
        <th>Trạng thái</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($danhSachHoaDon)): ?>
        <tr>
          <td colspan="6" style="text-align:center; color:#64748b; padding:18px;">
            Không tìm thấy hóa đơn phù hợp.
          </td>
        </tr>
      <?php else: ?>
        <?php foreach ($danhSachHoaDon as $hd): ?>
          <tr>
            <td><strong><?= htmlspecialchars((string)$hd['SoHoaDon']) ?></strong></td>
            <td>#<?= htmlspecialchars((string)$hd['MaDon']) ?></td>
            <td><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($hd['NgayLap']))) ?></td>
            <td><?= number_format((float)$hd['TongTien']) ?>đ</td>
            <td><?= htmlspecialchars($hd['TrangThai']) ?></td>
            <td>
              <a class="btn-view-inv" href="chitiethoadon.php?id=<?= urlencode((string)$hd['MaDon']) ?>">
                Xem hóa đơn
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>