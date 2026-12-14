<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF'] ?? '');
$current_uri  = $_SERVER['REQUEST_URI'] ?? '';
$base_url     = '/htql_do_uong/QLCuaHang';

$headerUser   = $_SESSION['user'] ?? null;
$headerName   = is_array($headerUser) ? (string)($headerUser['HoTen'] ?? 'Quản trị viên') : 'Quản trị viên';
$headerRole   = is_array($headerUser) ? (string)($headerUser['VaiTro'] ?? 'Admin') : 'Admin';
$headerLogout = $base_url . '/auth/logout.php';

$headerMenuRoutes = $menuRoutes ?? [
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
$headerMenus      = $menus ?? array_keys($headerMenuRoutes);
$headerActiveMenu = $currentMenu ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle ?? 'Tiệm Trà Mơ') ?></title>
  <link rel="stylesheet" href="<?= htmlspecialchars($base_url) ?>/assets/style.css">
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
    body, .main-content, main, .layout .page-wrap, .layout .content {
      background-color: #faf8f5 !important;
    }
    .layout .content,
    .layout .page-wrap {
      flex: 1;
      padding: 30px;
      min-width: 0;
    }
    .page-title {
      font-size: 28px;
      font-weight: 700;
      color: #1c2833;
      margin: 0 0 6px;
    }
    .page-subtitle {
      color: #718096;
      margin: 0 0 20px;
      font-size: 14px;
    }
    .dash-panel {
      background: #ffffff;
      border-radius: 10px;
      padding: 18px 20px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
      border: 1px solid #ece8e1;
    }
  </style>
</head>
<body>
  <header class="topbar">
    <strong>TIỆM TRÀ MƠ</strong>
    <div>Xin chào, <?= htmlspecialchars($headerName) ?> · <?= htmlspecialchars($headerRole) ?>
      <a class="logout" href="<?= htmlspecialchars($headerLogout) ?>">Đăng xuất</a>
    </div>
  </header>

  <div class="layout">
    <aside class="sidebar">
      <h3>MENU</h3>
      <?php foreach ($headerMenus as $menu): ?>
        <?php
          $href = $headerMenuRoutes[$menu] ?? '#';
          $isActive = ($menu === $headerActiveMenu);
        ?>
        <div class="menu-item<?= $isActive ? ' active' : '' ?>">
          <a href="<?= htmlspecialchars($href) ?>"><?= htmlspecialchars($menu) ?></a>
        </div>
      <?php endforeach; ?>
    </aside>

    <main class="content">