<?php
session_start();
require_once "../../config/database.php";

$timKiem = trim($_GET['timKiem'] ?? '');

$sql = "SELECT d.MaDon, d.NgayLap, d.TongTien,
               d.TrangThai, k.HoTen
        FROM DONHANG d
        LEFT JOIN KHACHHANG k ON d.MaKH = k.MaKH
        WHERE CAST(d.MaDon AS CHAR) LIKE ?
           OR k.HoTen LIKE ?
        ORDER BY d.NgayLap DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute(["%$timKiem%", "%$timKiem%"]);
$donHangs = $stmt->fetchAll();

require_once '../../config/layout_header.php';
?>
<style>
  .dash-panel {
    background: #fff;
    border-radius: 12px;
    padding: 20px 24px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
  }
  .page-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
    flex-wrap: wrap;
    gap: 12px;
  }
  .page-top h2 {
    margin: 0;
    color: #1e3a4c;
    font-size: 20px;
  }
  .btn-create {
    background: #1d5c73;
    color: #fff !important;
    text-decoration: none;
    padding: 9px 16px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
  }
  .btn-create:hover { background: #16485a; }

  form[method="GET"] {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    gap: 10px !important;
    margin: 12px 0 18px 0 !important;
  }
  form[method="GET"] input[type="text"],
  form[method="GET"] input[type="search"] {
    box-sizing: border-box !important;
    height: 38px !important;
    line-height: 38px !important;
    width: 260px !important;
    max-width: 100%;
    margin: 0 !important;
    padding: 0 12px !important;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 14px;
    background: #fff;
    flex: 0 0 auto !important;
  }
  form[method="GET"] button[type="submit"],
  form[method="GET"] input[type="submit"] {
    box-sizing: border-box !important;
    height: 38px !important;
    line-height: 1 !important;
    width: auto !important;
    flex: 0 0 auto !important;
    margin: 0 !important;
    padding: 0 18px !important;
    background: #1d5c73;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
  }
  form[method="GET"] button[type="submit"]:hover {
    background: #154557;
  }

  .order-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
  }
  .order-table th {
    background: #f1f5f9;
    color: #334155;
    text-align: left;
    padding: 12px;
    border-bottom: 2px solid #e2e8f0;
  }
  .order-table td {
    padding: 12px;
    border-bottom: 1px solid #e2e8f0;
    color: #1e293b;
  }
  .order-table tr:hover { background: #f8fafc; }
</style>

<div class="dash-panel">
  <div class="page-top">
    <h2>QUẢN LÝ ĐƠN HÀNG</h2>
    <a href="taodonhang.php" class="btn-create">+ Tạo đơn mới</a>
  </div>

  <form method="GET" class="search-bar">
    <input type="text" name="timKiem"
           placeholder="Tìm mã đơn / tên khách hàng"
           value="<?= htmlspecialchars($timKiem) ?>">
    <button type="submit">Tìm kiếm</button>
  </form>

  <table class="order-table">
    <thead>
      <tr>
        <th>Mã đơn</th>
        <th>Khách hàng</th>
        <th>Tổng tiền</th>
        <th>Trạng thái</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($donHangs as $don): ?>
        <tr>
          <td>DH<?= (int)$don['MaDon'] ?></td>
          <td><?= htmlspecialchars($don['HoTen'] ?? 'Khách lẻ') ?></td>
          <td><?= number_format((float)$don['TongTien']) ?>đ</td>
          <td><?= htmlspecialchars($don['TrangThai']) ?></td>
          <td>
            <a href="chitietdonhang.php?id=<?= (int)$don['MaDon'] ?>">Chi tiết</a>
            <?php if ($don['TrangThai'] === 'Chờ thanh toán'): ?>
              |
              <a href="xacnhanhuydon.php?id=<?= (int)$don['MaDon'] ?>">Hủy đơn</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
</body>
</html>