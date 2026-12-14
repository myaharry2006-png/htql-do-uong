<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Nạp cấu hình kết nối CSDL (tự dò đường dẫn phổ biến trong dự án)
$dbCandidates = [
    __DIR__ . '/config/database.php',
    __DIR__ . '/config/db.php',
    __DIR__ . '/config/connect.php',
    __DIR__ . '/includes/db.php',
];
foreach ($dbCandidates as $dbFile) {
    if (file_exists($dbFile)) {
        require_once $dbFile;
        break;
    }
}

$base_url = '/htql_do_uong/QLCuaHang';

// Cấu hình route menu: đảm bảo "Đơn hàng" đi thẳng tới taodonhang.php
$menuRoutes = [
    'Trang chủ'          => $base_url . '/index.php',
    'Quản lý đồ uống'   => $base_url . '/do_uong/index.php',
    'Danh mục & kho'     => $base_url . '/danhmuc_kho/config/Categories.php',
     'Nhập hàng'         => $base_url . '/danhmuc_kho/nhaphang.php',
    'Đơn hàng'           => $base_url . '/donhang_thanhtoan/orders/taodonhang.php',
    'Thanh toán'         => $base_url . '/donhang_thanhtoan/payments/thanhtoan.php',
    'Hóa đơn'            => $base_url . '/donhang_thanhtoan/invoices/danhsachhoadon.php',
    'Thống kê doanh thu' => $base_url . '/donhang_thanhtoan/reports/thongkedoanhthu.php',
    'Quản lý tài khoản' => $base_url . '/auth/users.php',
];
$currentMenu = 'Trang chủ';
$pageTitle = 'Trang chủ - QLCuaHang';
$role = $_SESSION['user']['VaiTro'] ?? 'Staff';

$allowed = [
    'Admin'           => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho','Nhập hàng', 'Đơn hàng', 'Thanh toán', 'Hóa đơn', 'Thống kê doanh thu', 'Quản lý tài khoản'],
    'Manager'         => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff'           => ['Trang chủ', 'Đơn hàng', 'Thanh toán'],
    'Warehouse Staff' => ['Trang chủ', 'Danh mục & kho','Nhập hàng'],
];

$menus = $allowed[$role] ?? ['Trang chủ'];

// 2. Khởi tạo giá trị mặc định
$totalDrinks = 0;
$totalOrders = 0;
$todayRevenue = 0;
$featuredDrinks = [];
$last7Days = [];
$maxRevenue = 0;
$recentOrders = [];

// Khung 7 ngày gần nhất với nhãn ngày dd/mm
for ($i = 6; $i >= 0; $i--) {
    $ts = strtotime("-{$i} days");
    $ymd = date('Y-m-d', $ts);
    $last7Days[$ymd] = [
        'date_text' => date('d/m/Y', $ts),
        'label'     => date('d/m', $ts),
        'amount'    => 0,
    ];
}

if (isset($pdo) && $pdo instanceof PDO) {
    // Tổng số đồ uống
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM DODUONG");
        $totalDrinks = (int)($stmt->fetchColumn() ?? 0);
    } catch (Throwable $e) {
        $totalDrinks = 0;
    }

    // Tổng số đơn hàng
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM DONHANG");
        $totalOrders = (int)($stmt->fetchColumn() ?? 0);
    } catch (Throwable $e) {
        $totalOrders = 0;
    }

    // Doanh thu hôm nay
    try {
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(TongTien), 0)
            FROM DONHANG
            WHERE DATE(NgayLap) = :today
            
      AND TrangThai = 'Đã thanh toán'
        ");
        $stmt->execute([':today' => $today]);
        $todayRevenue = (float)($stmt->fetchColumn() ?? 0);
    } catch (Throwable $e) {
        $todayRevenue = 0;
    }

    // Đồ uống nổi bật: lấy theo tổng số lượng bán chạy nhất
    $bestSellerQueries = [
        "
        SELECT
            du.MaDU,
            du.TenDoUong,
            du.DonGia,
            du.HinhAnh,
            COALESCE(SUM(ct.SoLuong), 0) AS TongBan
        FROM DODUONG du
        LEFT JOIN CHITIETDONHANG ct ON ct.MaDU = du.MaDU
        LEFT JOIN DONHANG dh ON dh.MaDon = ct.MaDon
            AND dh.TrangThai NOT LIKE '%hủy%'
            AND dh.TrangThai NOT LIKE '%Hủy%'
        WHERE du.TrangThai = 'Đang bán' OR du.TrangThai IS NULL OR du.TrangThai = ''
        GROUP BY du.MaDU, du.TenDoUong, du.DonGia, du.HinhAnh
        ORDER BY TongBan DESC, du.MaDU ASC
        LIMIT 4
        ",
        "
        SELECT
            du.MaDoUong AS MaDU,
            du.TenDoUong,
            du.DonGia,
            du.HinhAnh,
            COALESCE(SUM(ct.SoLuong), 0) AS TongBan
        FROM DODUONG du
        LEFT JOIN CHITIETDONHANG ct ON ct.MaDoUong = du.MaDoUong
        LEFT JOIN DONHANG dh ON dh.MaDon = ct.MaDon
            AND dh.TrangThai NOT LIKE '%hủy%'
            AND dh.TrangThai NOT LIKE '%Hủy%'
        WHERE du.TrangThai = 'Đang bán' OR du.TrangThai IS NULL OR du.TrangThai = ''
        GROUP BY du.MaDoUong, du.TenDoUong, du.DonGia, du.HinhAnh
        ORDER BY TongBan DESC, du.MaDoUong ASC
        LIMIT 4
        ",
    ];

    foreach ($bestSellerQueries as $sqlBest) {
        try {
            $stmt = $pdo->query($sqlBest);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $featuredDrinks = $rows;
                break;
            }
        } catch (Throwable $e) {
            // Thử câu truy vấn dự phòng kế tiếp
        }
    }

    if (empty($featuredDrinks)) {
        try {
            $stmt = $pdo->query("
                SELECT TenDoUong, DonGia, HinhAnh
                FROM DODUONG
                WHERE TrangThai = 'Đang bán' OR TrangThai IS NULL OR TrangThai = ''
                LIMIT 4
            ");
            $featuredDrinks = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $featuredDrinks = [];
        }
    }

    // Doanh thu 7 ngày gần nhất
    try {
        $startDate = date('Y-m-d', strtotime('-6 days'));
        $stmt = $pdo->prepare("
            SELECT DATE(NgayLap) AS Ngay, COALESCE(SUM(TongTien), 0) AS DoanhThu
            FROM DONHANG
            WHERE DATE(NgayLap) >= :start_date
              AND TrangThai NOT LIKE '%hủy%'
              AND TrangThai NOT LIKE '%Hủy%'
            GROUP BY DATE(NgayLap)
        ");
        $stmt->execute([':start_date' => $startDate]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $ngayKey = (string)($row['Ngay'] ?? '');
            if (isset($last7Days[$ngayKey])) {
                $last7Days[$ngayKey]['amount'] = (float)($row['DoanhThu'] ?? 0);
            }
        }
    } catch (Throwable $e) {
        // Giữ giá trị mặc định nếu lỗi truy vấn
    }

    foreach ($last7Days as $dayItem) {
        if ($dayItem['amount'] > $maxRevenue) {
            $maxRevenue = $dayItem['amount'];
        }
    }

    // Đơn hàng gần đây (5 đơn mới nhất)
    try {
        $stmt = $pdo->query("
            SELECT dh.MaDon, dh.NgayLap, dh.TongTien, dh.TrangThai, kh.HoTen
            FROM DONHANG dh
            LEFT JOIN KHACHHANG kh ON dh.MaKH = kh.MaKH
            ORDER BY dh.NgayLap DESC, dh.MaDon DESC
            LIMIT 5
        ");
        $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        $recentOrders = [];
    }
}

// 3. Nạp layout header nếu có
$headerFile = __DIR__ . '/config/layout_header.php';
if (file_exists($headerFile)) {
    require_once $headerFile;
} else {
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= htmlspecialchars($base_url) ?>/assets/style.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand">TIỆM TRÀ MƠ</div>
    <div class="menu-title">MENU</div>
    <ul class="menu-list">
      <?php foreach ($menuRoutes as $label => $url): ?>
        <li class="menu-item <?= $currentMenu === $label ? 'active' : '' ?>">
          <a href="<?= htmlspecialchars($url) ?>"><?= htmlspecialchars($label) ?></a>
        </li>
      <?php endforeach; ?>
    </ul>
  </aside>
  <main class="main-content">
<?php } ?>

<style>
  .dash-header {
    margin-bottom: 18px;
  }
  .dash-header h2 {
    margin: 0 0 4px 0;
    font-size: 22px;
  }
  .dash-header p {
    margin: 0;
    color: #64748b;
    font-size: 14px;
  }
  .dash-cards {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 20px;
  }
  .dash-card {
    background: #ffffff;
    border-radius: 10px;
    padding: 18px 20px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
    border-left: 5px solid #2563eb;
  }
  .dash-card.c-orange {
    border-left-color: #f97316;
  }
  .dash-card.c-green {
    border-left-color: #16a34a;
  }
  .dash-card .label {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 8px;
    text-transform: uppercase;
  }
  .dash-card .value {
    font-size: 26px;
    font-weight: 700;
    color: #0f172a;
  }
  .dash-middle {
    display: grid;
    grid-template-columns: 1.3fr 1fr;
    gap: 16px;
    margin-bottom: 20px;
  }
  .dash-panel {
    background: #ffffff;
    border-radius: 10px;
    padding: 18px 20px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
    margin-bottom: 20px;
  }
  .dash-middle .dash-panel {
    margin-bottom: 0;
  }
  .dash-panel h3 {
    margin: 0 0 14px 0;
    font-size: 17px;
  }
  .drink-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
  }
  .drink-box {
    width: 100%;
    aspect-ratio: 1 / 1;
    background: #f1f5f9;
    border-radius: 8px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 8px;
  }
  .drink-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .drink-name {
    font-weight: 600;
    font-size: 14px;
    color: #0f172a;
  }
  .drink-price {
    font-size: 13px;
    color: #16a34a;
    font-weight: 600;
    margin-top: 2px;
  }
  .chart-bars {
    height: 190px;
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 10px;
    padding-top: 16px;
    border-bottom: 1px solid #e2e8f0;
  }
  .bar-col {
    flex: 1;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
  }
  .bar {
    width: 100%;
    max-width: 34px;
    background: #2563eb;
    border-radius: 6px 6px 0 0;
    min-height: 2px;
    transition: height 0.25s ease;
  }
  .bar-day {
    margin-top: 8px;
    font-size: 12px;
    color: #475569;
  }
  .dash-table {
    width: 100%;
    border-collapse: collapse;
  }
  .dash-table th,
  .dash-table td {
    padding: 10px 12px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    font-size: 14px;
  }
  .status-done {
    color: #15803d;
    background: #dcfce7;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
  }
  .status-wait {
    color: #b45309;
    background: #fef3c7;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
  }
  @media (max-width: 900px) {
    .dash-cards,
    .dash-middle,
    .drink-grid {
      grid-template-columns: 1fr;
    }
  }
</style>

<div class="dash-header">
  <h2>Trang chủ hệ thống</h2>
  <p>Tổng quan hoạt động cửa hàng đồ uống</p>
</div>

<div class="dash-cards">
  <div class="dash-card">
    <div class="label">Tổng số đồ uống</div>
    <div class="value"><?= (int)$totalDrinks ?></div>
  </div>

  <div class="dash-card c-orange">
    <div class="label">Tổng số đơn hàng</div>
    <div class="value"><?= (int)$totalOrders ?></div>
  </div>

  <div class="dash-card c-green">
    <div class="label">Doanh thu hôm nay</div>
    <div class="value"><?= number_format((float)$todayRevenue, 0, ',', '.') ?>đ</div>
  </div>
</div>

<!-- Khu vực giữa: Đồ uống nổi bật (bán chạy) & Biểu đồ doanh thu 7 ngày -->
<div class="dash-middle">
  <div class="dash-panel">
    <h3>Đồ uống nổi bật</h3>
    <div class="drink-grid">
      <?php if (!empty($featuredDrinks)): ?>
        <?php foreach ($featuredDrinks as $drink): ?>
          <?php
            $tenMon = (string)($drink['TenDoUong'] ?? 'Đồ uống');
            $giaMon = (float)($drink['DonGia'] ?? 0);
            $hinhAnh = trim((string)($drink['HinhAnh'] ?? ''));
            $imgSrc = $hinhAnh !== ''
                ? (str_starts_with($hinhAnh, 'http') || str_starts_with($hinhAnh, '/')
                    ? $hinhAnh
                    : $base_url . '/assets/images/' . ltrim($hinhAnh, '/'))
                : '';
          ?>
          <div>
            <div class="drink-box">
              <?php if ($imgSrc !== ''): ?>
                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($tenMon) ?>">
              <?php endif; ?>
            </div>
            <div class="drink-name"><?= htmlspecialchars($tenMon) ?></div>
            <div class="drink-price"><?= number_format($giaMon, 0, ',', '.') ?>đ</div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p>Chưa có đồ uống nổi bật.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="dash-panel">
    <h3>Doanh thu 7 ngày gần nhất</h3>
    <div class="chart-bars">
      <?php foreach ($last7Days as $item): ?>
        <?php
          $amount = (float)($item['amount'] ?? 0);
          $heightPct = $maxRevenue > 0 ? (int)round(($amount / $maxRevenue) * 90) : 0;
          if ($amount > 0 && $heightPct < 12) {
              $heightPct = 12;
          }
        ?>
        <div class="bar-col" title="<?= htmlspecialchars((string)$item['date_text']) ?>: <?= number_format($amount, 0, ',', '.') ?>đ">
          <div class="bar" style="height: <?= $heightPct ?>%;"></div>
          <span class="bar-day"><?= htmlspecialchars((string)$item['label']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Bảng đơn hàng gần đây -->
<div class="dash-panel">
  <h3>Đơn hàng gần đây</h3>
  <table class="dash-table">
    <thead>
      <tr>
        <th>Mã đơn</th>
        <th>Khách hàng</th>
        <th>Ngày đặt</th>
        <th>Tổng tiền</th>
        <th>Trạng thái</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($recentOrders)): ?>
        <?php foreach ($recentOrders as $order): ?>
          <?php
            $maDon = 'DH' . (string)($order['MaDon'] ?? '');
            $khachHang = (string)($order['HoTen'] ?? 'Khách lẻ');
            $ngayDat = !empty($order['NgayLap']) ? date('d/m/Y', strtotime((string)$order['NgayLap'])) : '';
            $tongTien = (float)($order['TongTien'] ?? 0);
            $trangThai = (string)($order['TrangThai'] ?? '');

            $isDone = (
                mb_stripos($trangThai, 'hoàn thành', 0, 'UTF-8') !== false ||
                mb_stripos($trangThai, 'đã thanh toán', 0, 'UTF-8') !== false
            );
          ?>
          <tr>
            <td><?= htmlspecialchars($maDon) ?></td>
            <td><?= htmlspecialchars($khachHang) ?></td>
            <td><?= htmlspecialchars($ngayDat) ?></td>
            <td><?= number_format($tongTien, 0, ',', '.') ?>đ</td>
            <td>
              <span class="<?= $isDone ? 'status-done' : 'status-wait' ?>">
                <?= htmlspecialchars($trangThai) ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="5">Chưa có đơn hàng nào.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php
$footerFile = __DIR__ . '/config/layout_footer.php';
if (file_exists($footerFile)) {
    require_once $footerFile;
} elseif (!file_exists($headerFile)) {
?>
  </main>
</div>
</body>
</html>
  <?php } ?>
