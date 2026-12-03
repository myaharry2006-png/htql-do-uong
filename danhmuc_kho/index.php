<?php
session_start();
require_once __DIR__ . '/database.php';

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

$totalDrinks = (int)$pdo->query("SELECT COUNT(*) FROM doduong")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM donhang")->fetchColumn();
$totalCategories = (int)$pdo->query("SELECT COUNT(*) FROM danhmuc")->fetchColumn();

$menuRoutes = [
    'Trang chủ'         => 'index.php',
    'Quản lý đồ uống'  => 'do_uong/index.php',
    'Danh mục & kho'    => 'danhmuc_kho/config/Categories.php',
    'Đơn hàng'          => 'donhang_thanhtoan/orders/danhsachdonhang.php',
    'Thanh toán'        => 'donhang_thanhtoan/payments/thanhtoan.php',
    'Hóa đơn'          => 'donhang_thanhtoan/invoices/chitiethoadon.php',
    'Thống kê doanh thu'  => 'donhang_thanhtoan/reports/thongkedoanhthu.php',
    'Quản lý tài khoản' => file_exists(__DIR__ . '/auth/users.php') ? 'auth/users.php' : '#'
];

$allowed = [
    'Admin' => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng','Thanh toán','Hóa đơn', 'Thống kê doanh thu', 'Quản lý tài khoản'],
    'Manager' => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff' => ['Trang chủ', 'Đơn hàng','Thanh toán'],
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
  <title>Trang chủ - QLCuaHang</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    .menu-item a {
      display: block;
      color: inherit;
      text-decoration: none;
      width: 100%;
      height: 100%;
    }
    .menu-item.active {
      font-weight: 700;
      opacity: 1;
    }
  </style>
</head>
<body>
  <header class="topbar">
    <strong>QLCuaHang</strong>
    <div>Xin chào, <?= htmlspecialchars((string)($user['HoTen'] ?? '')) ?> · <?= htmlspecialchars((string)$role) ?>
      <a class="logout" href="auth/logout.php">Đăng xuất</a>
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

      <section class="stats">
        <article class="stat-card"><span>Tổng số đồ uống</span><strong><?= $totalDrinks ?></strong></article>
        <article class="stat-card"><span>Tổng số đơn hàng</span><strong><?= $totalOrders ?></strong></article>
        <article class="stat-card"><span>Danh mục đồ uống</span><strong><?= $totalCategories ?></strong></article>
      </section>

      <section class="panel">
        <h2>Thông tin tài khoản</h2>
        <p><b>Họ tên:</b> <?= htmlspecialchars((string)($user['HoTen'] ?? '')) ?></p>
        <p><b>Tên đăng nhập:</b> <?= htmlspecialchars((string)($user['TenDangNhap'] ?? '')) ?></p>
        <p><b>Vai trò:</b> <?= htmlspecialchars((string)$role) ?></p>
      </section>
    </main>
  </div>
</body>
</html>