<?php
session_start();
require_once "../config/database.php";

date_default_timezone_set('Asia/Ho_Chi_Minh');
$now = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
$mocThoiGianThuc = $now->format('d/m/Y H:i:s');
$ngayThuc        = $now->format('Y-m-d');
$thangThuc       = $now->format('m');
$namThuc         = $now->format('Y');

$loai  = $_GET['loai'] ?? $_POST['loai'] ?? 'ngay';
$ngay  = !empty($_GET['ngay']) ? $_GET['ngay'] : (!empty($_POST['ngay']) ? $_POST['ngay'] : $ngayThuc);
$thang = !empty($_GET['thang']) ? $_GET['thang'] : $thangThuc;
$nam   = !empty($_GET['nam']) ? $_GET['nam'] : $namThuc;

if (!in_array($loai, ['ngay', '7ngay', 'thang', 'nam'], true)) {
    $loai = 'ngay';
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay)) {
    $ngay = $ngayThuc;
}

if (!ctype_digit((string)$thang) || (int)$thang < 1 || (int)$thang > 12) {
    $thang = $thangThuc;
}

if (!preg_match('/^\d{4}$/', (string)$nam)) {
    $nam = $namThuc;
}

$tongDoanhThu = 0;
$tongSoDon = 0;
$nhan = [];
$giaTri = [];
$duLieu = [];

if ($loai === 'ngay') {
    $dtChon = new DateTime($ngay, new DateTimeZone('Asia/Ho_Chi_Minh'));
    $dtHomQua = clone $dtChon;
    $dtHomQua->modify('-1 day');
    $ngayHomQua = $dtHomQua->format('Y-m-d');

    $sql = "SELECT DATE(NgayLap) AS NgayDon,
                   COUNT(*) AS SoDon,
                   SUM(TongTien) AS DoanhThu
            FROM DONHANG
            WHERE TrangThai = 'Đã thanh toán'
              AND DATE(NgayLap) IN (?, ?)
            GROUP BY DATE(NgayLap)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ngayHomQua, $ngay]);
    $rows = $stmt->fetchAll();

    $mapNgay = [
        $ngayHomQua => ['SoDon' => 0, 'DoanhThu' => 0.0],
        $ngay       => ['SoDon' => 0, 'DoanhThu' => 0.0],
    ];

    foreach ($rows as $r) {
        $k = $r['NgayDon'];
        if (isset($mapNgay[$k])) {
            $mapNgay[$k]['SoDon'] = (int)$r['SoDon'];
            $mapNgay[$k]['DoanhThu'] = (float)$r['DoanhThu'];
        }
    }

    $duLieu = [
        [
            'ngay_raw'  => $ngayHomQua,
            'label'     => $dtHomQua->format('d/m'),
            'table_lbl' => $dtHomQua->format('d/m/Y') . ' (Hôm trước)',
            'SoDon'     => $mapNgay[$ngayHomQua]['SoDon'],
            'DoanhThu'  => $mapNgay[$ngayHomQua]['DoanhThu'],
        ],
        [
            'ngay_raw'  => $ngay,
            'label'     => $dtChon->format('d/m'),
            'table_lbl' => $dtChon->format('d/m/Y') . ' (Đã chọn)',
            'SoDon'     => $mapNgay[$ngay]['SoDon'],
            'DoanhThu'  => $mapNgay[$ngay]['DoanhThu'],
        ],
    ];

    $tongSoDon = $mapNgay[$ngay]['SoDon'];
    $tongDoanhThu = $mapNgay[$ngay]['DoanhThu'];

    foreach ($duLieu as $item) {
        $nhan[] = $item['label'];
        $giaTri[] = (float)$item['DoanhThu'];
    }
} elseif ($loai === '7ngay') {
    $dtKetThuc = new DateTime($ngay, new DateTimeZone('Asia/Ho_Chi_Minh'));
    $dtBatDau  = clone $dtKetThuc;
    $dtBatDau->modify('-6 days');

    $ngayBatDau  = $dtBatDau->format('Y-m-d');
    $ngayKetThuc = $dtKetThuc->format('Y-m-d');

    $sql = "SELECT DATE(NgayLap) AS NgayDon,
                   COUNT(*) AS SoDon,
                   SUM(TongTien) AS DoanhThu
            FROM DONHANG
            WHERE TrangThai = 'Đã thanh toán'
              AND DATE(NgayLap) BETWEEN ? AND ?
            GROUP BY DATE(NgayLap)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ngayBatDau, $ngayKetThuc]);
    $rows = $stmt->fetchAll();

    $mapNgay = [];
    $cursor = clone $dtBatDau;
    for ($i = 0; $i < 7; $i++) {
        $key = $cursor->format('Y-m-d');
        $mapNgay[$key] = [
            'label'     => $cursor->format('d/m'),
            'table_lbl' => $cursor->format('d/m/Y'),
            'SoDon'     => 0,
            'DoanhThu'  => 0.0,
        ];
        $cursor->modify('+1 day');
    }

    foreach ($rows as $r) {
        $k = $r['NgayDon'];
        if (isset($mapNgay[$k])) {
            $mapNgay[$k]['SoDon'] = (int)$r['SoDon'];
            $mapNgay[$k]['DoanhThu'] = (float)$r['DoanhThu'];
        }
    }

    foreach ($mapNgay as $dayItem) {
        $duLieu[] = $dayItem;
        $tongSoDon += $dayItem['SoDon'];
        $tongDoanhThu += $dayItem['DoanhThu'];
        $nhan[] = $dayItem['label'];
        $giaTri[] = (float)$dayItem['DoanhThu'];
    }
} elseif ($loai === 'thang') {
    $thangHienTai = (int)$thang;
    $namHienTai   = (int)$nam;

    $thangTruoc = $thangHienTai - 1;
    $namTruoc   = $namHienTai;
    if ($thangTruoc < 1) {
        $thangTruoc = 12;
        $namTruoc   = $namHienTai - 1;
    }

    $sql = "SELECT YEAR(NgayLap) AS Nam,
                   MONTH(NgayLap) AS Thang,
                   COUNT(*) AS SoDon,
                   SUM(TongTien) AS DoanhThu
            FROM DONHANG
            WHERE TrangThai = 'Đã thanh toán'
              AND (
                    (YEAR(NgayLap) = ? AND MONTH(NgayLap) = ?)
                 OR (YEAR(NgayLap) = ? AND MONTH(NgayLap) = ?)
              )
            GROUP BY YEAR(NgayLap), MONTH(NgayLap)
            ORDER BY YEAR(NgayLap) ASC, MONTH(NgayLap) ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$namTruoc, $thangTruoc, $namHienTai, $thangHienTai]);
    $rows = $stmt->fetchAll();

    $mapThang = [
        $namTruoc . '-' . $thangTruoc   => ['SoDon' => 0, 'DoanhThu' => 0.0],
        $namHienTai . '-' . $thangHienTai => ['SoDon' => 0, 'DoanhThu' => 0.0],
    ];

    foreach ($rows as $r) {
        $key = (int)$r['Nam'] . '-' . (int)$r['Thang'];
        if (isset($mapThang[$key])) {
            $mapThang[$key]['SoDon'] = (int)$r['SoDon'];
            $mapThang[$key]['DoanhThu'] = (float)$r['DoanhThu'];
        }
    }

    $duLieu = [
        [
            'label'     => 'Tháng ' . $thangTruoc . '/' . $namTruoc,
            'table_lbl' => 'Tháng ' . $thangTruoc . '/' . $namTruoc . ' (Tháng trước)',
            'SoDon'     => $mapThang[$namTruoc . '-' . $thangTruoc]['SoDon'],
            'DoanhThu'  => $mapThang[$namTruoc . '-' . $thangTruoc]['DoanhThu'],
        ],
        [
            'label'     => 'Tháng ' . $thangHienTai . '/' . $namHienTai,
            'table_lbl' => 'Tháng ' . $thangHienTai . '/' . $namHienTai . ' (Đã chọn)',
            'SoDon'     => $mapThang[$namHienTai . '-' . $thangHienTai]['SoDon'],
            'DoanhThu'  => $mapThang[$namHienTai . '-' . $thangHienTai]['DoanhThu'],
        ],
    ];

    $tongSoDon = $mapThang[$namHienTai . '-' . $thangHienTai]['SoDon'];
    $tongDoanhThu = $mapThang[$namHienTai . '-' . $thangHienTai]['DoanhThu'];

    foreach ($duLieu as $item) {
        $nhan[] = $item['label'];
        $giaTri[] = (float)$item['DoanhThu'];
    }
} else {
    $sql = "SELECT MONTH(NgayLap) AS MocThoiGian,
                   COUNT(*) AS SoDon,
                   SUM(TongTien) AS DoanhThu
            FROM DONHANG
            WHERE TrangThai = 'Đã thanh toán'
              AND YEAR(NgayLap) = ?
            GROUP BY MONTH(NgayLap)
            ORDER BY MocThoiGian";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$nam]);
    $rows = $stmt->fetchAll();

    foreach ($rows as $r) {
        $soDonThang = (int)$r['SoDon'];
        $doanhThuThang = (float)$r['DoanhThu'];
        $lbl = 'Tháng ' . (int)$r['MocThoiGian'];

        $duLieu[] = [
            'label'     => $lbl,
            'table_lbl' => $lbl,
            'SoDon'     => $soDonThang,
            'DoanhThu'  => $doanhThuThang,
        ];

        $tongSoDon += $soDonThang;
        $tongDoanhThu += $doanhThuThang;
        $nhan[] = $lbl;
        $giaTri[] = $doanhThuThang;
    }
}
$role = $_SESSION['user']['VaiTro'] ?? 'Staff';

$allowed = [
    'Admin'           => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho','Nhập hàng', 'Đơn hàng', 'Thanh toán', 'Hóa đơn', 'Thống kê doanh thu', 'Quản lý tài khoản'],
    'Manager'         => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff'           => ['Trang chủ', 'Đơn hàng', 'Thanh toán'],
    'Warehouse Staff' => ['Trang chủ', 'Danh mục & kho','Nhập hàng'],
];

$menus = $allowed[$role] ?? ['Trang chủ'];
$currentMenu = 'Thống kê doanh thu';
?>

<?php require_once '../../config/layout_header.php'; ?>
<style>
  .report-panel {
    background: #fff;
    border-radius: 14px;
    padding: 24px 28px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
    max-width: 1050px;
    margin: 0 auto;
  }
  .report-header {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    border-bottom: 2px solid #e2e8f0;
    padding-bottom: 12px;
    margin-bottom: 20px;
  }
  .report-title {
    margin: 0;
    color: #1d5c73;
    font-size: 21px;
  }
  .realtime-badge {
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    color: #334155;
    font-size: 13px;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 999px;
  }
  .filter-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-left: 4px solid #1d5c73;
    padding: 16px 18px;
    border-radius: 10px;
    margin-bottom: 22px;
  }
  .filter-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 150px;
  }
  .filter-group label {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
  }
  .filter-group select,
  .filter-group input {
    padding: 9px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 14px;
    background: #fff;
    color: #0f172a;
    height: 39px;
    box-sizing: border-box;
  }
  .btn-filter {
    background: #1d5c73;
    color: #fff;
    border: none;
    padding: 0 20px;
    border-radius: 8px;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
    height: 39px;
  }
  .btn-filter:hover {
    background: #154557;
  }
  .summary-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 24px;
  }
  .summary-card {
    border-radius: 12px;
    padding: 18px 20px;
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .summary-card.revenue {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fde68a;
  }
  .summary-card.orders {
    background: #e0f2fe;
    color: #075985;
    border: 1px solid #bae6fd;
  }
  .summary-card span {
    font-size: 13px;
    font-weight: 600;
  }
  .summary-card strong {
    font-size: 24px;
    font-weight: 800;
  }
  .chart-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 24px;
  }
  .chart-box h3,
  .table-section h3 {
    margin: 0 0 14px;
    font-size: 15px;
    color: #1d5c73;
    text-transform: uppercase;
    letter-spacing: 0.4px;
  }
  .chart-canvas-wrap {
    position: relative;
    height: 320px;
    width: 100%;
  }
  .report-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    background: #fff;
  }
  .report-table th {
    background: #1d5c73;
    color: #fff;
    padding: 11px 12px;
    text-align: left;
  }
  .report-table td {
    padding: 11px 12px;
    border-bottom: 1px solid #e2e8f0;
    color: #1e293b;
  }
  .report-table tr:nth-child(even) {
    background: #f8fafc;
  }
  .empty-row {
    text-align: center;
    color: #64748b;
    padding: 18px !important;
  }
</style>

<div class="report-panel">
  <div class="report-header">
    <h2 class="report-title">THỐNG KÊ DOANH THU</h2>
    <div class="realtime-badge">
      Thời gian thực: <span id="realtime-clock"><?= htmlspecialchars($mocThoiGianThuc) ?></span> (GMT+7)
    </div>
  </div>

  <form method="GET" class="filter-bar">
    <div class="filter-group">
      <label for="loai">Thống kê theo:</label>
      <select name="loai" id="loai" onchange="this.form.submit()">
        <option value="ngay" <?= $loai === 'ngay' ? 'selected' : '' ?>>Ngày</option>
        <option value="7ngay" <?= $loai === '7ngay' ? 'selected' : '' ?>>7 ngày qua</option>
        <option value="thang" <?= $loai === 'thang' ? 'selected' : '' ?>>Tháng</option>
        <option value="nam" <?= $loai === 'nam' ? 'selected' : '' ?>>Năm</option>
      </select>
    </div>

    <?php if ($loai === 'ngay' || $loai === '7ngay'): ?>
      <div class="filter-group">
        <label for="ngay"><?= $loai === '7ngay' ? 'Đến ngày:' : 'Chọn ngày:' ?></label>
        <input type="date" id="ngay" name="ngay" value="<?= htmlspecialchars($ngay) ?>">
      </div>
    <?php elseif ($loai === 'thang'): ?>
      <div class="filter-group">
        <label for="thang">Chọn tháng:</label>
        <select id="thang" name="thang">
          <?php for ($i = 1; $i <= 12; $i++): ?>
            <option value="<?= $i ?>" <?= (int)$thang === $i ? 'selected' : '' ?>>
              Tháng <?= $i ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="filter-group">
        <label for="nam">Năm:</label>
        <input type="number" id="nam" name="nam" min="2000" max="2100" value="<?= htmlspecialchars((string)$nam) ?>">
      </div>
    <?php else: ?>
      <div class="filter-group">
        <label for="nam">Chọn năm:</label>
        <input type="number" id="nam" name="nam" min="2000" max="2100" value="<?= htmlspecialchars((string)$nam) ?>">
      </div>
    <?php endif; ?>

    <button type="submit" class="btn-filter">Xem thống kê</button>
  </form>

  <div class="summary-grid">
    <div class="summary-card revenue">
      <span>Tổng doanh thu</span>
      <strong><?= number_format($tongDoanhThu) ?>đ</strong>
    </div>
    <div class="summary-card orders">
      <span>Số đơn</span>
      <strong><?= $tongSoDon ?></strong>
    </div>
  </div>

  <div class="chart-box">
    <h3>BIỂU ĐỒ DOANH THU</h3>
    <div class="chart-canvas-wrap">
      <canvas id="bieudo"></canvas>
    </div>
  </div>

  <div class="table-section">
    <h3>BẢNG THỐNG KÊ DOANH THU</h3>
    <table class="report-table">
      <thead>
        <tr>
          <th>Ngày / Tháng</th>
          <th>Số đơn</th>
          <th>Doanh thu</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($duLieu)): ?>
          <tr>
            <td colspan="3" class="empty-row">Không có dữ liệu doanh thu cho khoảng thời gian đã chọn.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($duLieu as $item): ?>
            <tr>
              <td><?= htmlspecialchars($item['table_lbl']) ?></td>
              <td><?= (int)$item['SoDon'] ?></td>
              <td><?= number_format((float)$item['DoanhThu']) ?>đ</td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const clockEl = document.getElementById('realtime-clock');
  if (clockEl) {
    setInterval(() => {
      const d = new Date();
      clockEl.textContent = d.toLocaleString('vi-VN', {
        timeZone: 'Asia/Ho_Chi_Minh',
        hour12: false
      });
    }, 1000);
  }

  const ctx = document.getElementById('bieudo');
  if (!ctx || typeof Chart === 'undefined') return;

  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($nhan, JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        label: 'Doanh thu (VNĐ)',
        data: <?= json_encode($giaTri) ?>,
        backgroundColor: '#1d5c73',
        borderRadius: 8,
        maxBarThickness: 60
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: true }
      },
      scales: {
        y: {
          beginAtZero: true
        }
      }
    }
  });
});
</script>