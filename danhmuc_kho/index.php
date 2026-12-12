<?php
session_start();

if (file_exists(__DIR__ . '/../config/database.php')) {
    require_once __DIR__ . '/../config/database.php';
} elseif (file_exists(__DIR__ . '/config/database.php')) {
    require_once __DIR__ . '/config/database.php';
} elseif (file_exists(__DIR__ . '/database.php')) {
    require_once __DIR__ . '/database.php';
}

if (!isset($pdo) && isset($conn) && ($conn instanceof mysqli)) {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=qlcuahang;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

if (!isset($_SESSION['user'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user = $_SESSION['user'];
$role = $user['VaiTro'] ?? 'Staff';

$totalDrinks = 0;
$totalOrders = 0;
$totalCategories = 0;

if (isset($pdo)) {
    $totalDrinks = (int)$pdo->query("SELECT COUNT(*) FROM doduong")->fetchColumn();
    $totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM donhang")->fetchColumn();
    $totalCategories = (int)$pdo->query("SELECT COUNT(*) FROM danhmuc")->fetchColumn();
}

$menuRoutes = [
    'Trang chủ'          => '../index.php',
    'Quản lý đồ uống'   => '../do_uong/index.php',
    'Danh mục & kho'     => 'index.php',
    'Đơn hàng'           => '../donhang_thanhtoan/orders/taodonhang.php',
    'Thanh toán'         => '../donhang_thanhtoan/payments/thanhtoan.php',
    'Hóa đơn'            => '../donhang_thanhtoan/invoices/danhsachhoadon.php',
    'Thống kê doanh thu' => '../donhang_thanhtoan/reports/thongkedoanhthu.php',
    'Quản lý tài khoản'  => file_exists(__DIR__ . '/../auth/users.php') ? '../auth/users.php' : '#'
];

$allowed = [
    'Admin'           => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thanh toán', 'Hóa đơn', 'Thống kê doanh thu', 'Quản lý tài khoản'],
    'Manager'         => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff'           => ['Trang chủ', 'Đơn hàng', 'Thanh toán'],
    'Warehouse Staff' => ['Trang chủ', 'Danh mục & kho']
];

$menus = $allowed[$role] ?? ['Trang chủ'];
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trang chủ - Tiệm Trà Mơ</title>
  <link rel="stylesheet" href="../assets/style.css">
  <style>
    body, .main-content, main, .content {
      background: linear-gradient(180deg, #faf8f5 0%, #f3efe8 100%) !important;
      color: #1f2937;
    }

    .topbar {
      background: linear-gradient(90deg, #0f766e 0%, #115e59 55%, #164e63 100%);
      box-shadow: 0 3px 12px rgba(15, 23, 42, 0.14);
    }

    .sidebar {
      background: linear-gradient(180deg, #164e63 0%, #0f3d4e 100%);
      box-shadow: 2px 0 12px rgba(15, 23, 42, 0.08);
    }

    .sidebar h3 {
      color: #fde68a;
      letter-spacing: 0.8px;
      font-size: 13px;
      margin-bottom: 12px;
    }

    .menu-item {
      transition: transform 0.18s ease, background 0.18s ease;
    }

    .menu-item:hover {
      background: rgba(255, 255, 255, 0.18);
      transform: translateX(3px);
    }

    .menu-item a {
      display: block;
      color: #f8fafc;
      text-decoration: none;
      width: 100%;
      height: 100%;
    }

    .menu-item.active {
      background: linear-gradient(90deg, #d97706 0%, #b45309 100%);
      font-weight: 700;
      color: #ffffff;
      box-shadow: 0 4px 10px rgba(217, 119, 6, 0.35);
    }

    .content h1 {
      font-size: 28px;
      font-weight: 700;
      color: #1c2833;
      margin: 0 0 6px;
    }

    .content p.muted {
      margin: 0 0 22px;
      font-size: 14px;
      color: #6b7280;
    }

    .dash-stats {
      display: grid;
      grid-template-columns: repeat(3, minmax(150px, 1fr));
      gap: 18px;
      margin-bottom: 22px;
    }

    .dash-card {
      background: #ffffff;
      border-radius: 12px;
      padding: 20px 22px;
      box-shadow: 0 6px 18px rgba(28, 40, 51, 0.06);
      border: 1px solid #ece6dc;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .dash-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 24px rgba(28, 40, 51, 0.1);
    }

    .dash-card.c-brown  {
      border-top: 4px solid #844522;
      background: linear-gradient(180deg, #fffaf6 0%, #ffffff 42%);
    }

    .dash-card.c-orange {
      border-top: 4px solid #d97706;
      background: linear-gradient(180deg, #fffbeb 0%, #ffffff 42%);
    }

    .dash-card.c-green  {
      border-top: 4px solid #15803d;
      background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 42%);
    }

    .dash-card .label {
      font-size: 12px;
      color: #6b7280;
      text-transform: uppercase;
      font-weight: 700;
      letter-spacing: 0.4px;
    }

    .dash-card .value {
      font-size: 28px;
      font-weight: 800;
      margin-top: 8px;
    }

    .dash-card.c-brown .value  { color: #844522; }
    .dash-card.c-orange .value { color: #d97706; }
    .dash-card.c-green .value  { color: #15803d; }

    .dash-panel {
      background: #ffffff;
      border-radius: 12px;
      padding: 20px 24px;
      box-shadow: 0 6px 18px rgba(28, 40, 51, 0.06);
      border: 1px solid #ece6dc;
      border-left: 5px solid #0f766e;
    }

    .dash-panel h2 {
      font-size: 17px;
      color: #0f766e;
      margin: 0 0 14px;
      padding-bottom: 8px;
      border-bottom: 1px solid #f1ece4;
    }

    .dash-panel p {
      margin: 8px 0;
      font-size: 14px;
      color: #1f2937;
    }

    .dash-panel b {
      color: #164e63;
    }

    .content button,
    .content .btn {
      width: auto;
      margin-top: 0;
    }

    @media (max-width: 700px) {
      .dash-stats {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <strong>TIỆM TRÀ MƠ</strong>
    <div>Xin chào, <?= htmlspecialchars((string)($user['HoTen'] ?? '')) ?> · <?= htmlspecialchars((string)$role) ?>
      <a class="logout" href="../auth/logout.php">Đăng xuất</a>
    </div>
  </header>

  <div class="layout">
    <aside class="sidebar">
      <h3>MENU</h3>
      <?php foreach ($menus as $menu): ?>
        <?php
          $href = $menuRoutes[$menu] ?? '#';
          $isActive = ($menu === 'Trang chủ' && $currentPage === 'index.php');
        ?>
        <div class="menu-item<?= $isActive ? ' active' : '' ?>">
          <a href="<?= htmlspecialchars($href) ?>"><?= htmlspecialchars($menu) ?></a>
        </div>
      <?php endforeach; ?>
    </aside>

    <main class="content">
      <h1>Trang chủ hệ thống</h1>
      <p class="muted">Tổng quan hoạt động cửa hàng đồ uống</p>

      <section class="dash-stats">
        <article class="dash-card c-brown">
          <div class="label">Tổng số đồ uống</div>
          <div class="value"><?= $totalDrinks ?></div>
        </article>
        <article class="dash-card c-orange">
          <div class="label">Tổng số đơn hàng</div>
          <div class="value"><?= $totalOrders ?></div>
        </article>
        <article class="dash-card c-green">
          <div class="label">Danh mục đồ uống</div>
          <div class="value"><?= $totalCategories ?></div>
        </article>
      </section>

      <section class="dash-panel">
        <h2>Thông tin tài khoản</h2>
        <p><b>Họ tên:</b> <?= htmlspecialchars((string)($user['HoTen'] ?? '')) ?></p>
        <p><b>Tên đăng nhập:</b> <?= htmlspecialchars((string)($user['TenDangNhap'] ?? '')) ?></p>
        <p><b>Vai trò:</b> <?= htmlspecialchars((string)$role) ?></p>
      </section>
    </main>
  </div>
</body>
</html>