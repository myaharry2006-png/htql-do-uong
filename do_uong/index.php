<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/ketnoi.php';
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}

$user = $_SESSION['user'];
$role = $user['VaiTro'] ?? 'Staff';
$base_url = '/htql_do_uong/QLCuaHang';
$menuRoutes = [
    'Trang chủ'          => '../index.php',
    'Quản lý đồ uống'   => 'index.php',
    'Danh mục & kho'     => '../danhmuc_kho/config/Categories.php',
     'Nhập hàng'         => $base_url . '/danhmuc_kho/nhaphang.php',
    'Đơn hàng'           => '../donhang_thanhtoan/orders/taodonhang.php',
    'Thống kê doanh thu' => '../donhang_thanhtoan/reports/thongkedoanhthu.php',
    'Hóa đơn'            => '../donhang_thanhtoan/invoices/danhsachhoadon.php',
    'Thanh toán'         => '../donhang_thanhtoan/payments/thanhtoan.php',
   'Quản lý tài khoản' => $base_url . '/auth/users.php',
];

$allowed = [
    'Admin'           => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho','Nhập hàng', 'Đơn hàng', 'Thanh toán', 'Hóa đơn', 'Thống kê doanh thu', 'Quản lý tài khoản'],
    'Manager'         => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff'           => ['Trang chủ', 'Đơn hàng', 'Thanh toán'],
    'Warehouse Staff' => ['Trang chủ', 'Danh mục & kho','Nhập hàng'],
];

$menus = $allowed[$role] ?? ['Trang chủ'];
$currentMenu = 'Quản lý đồ uống';

// Lấy danh sách đồ uống cho ô tìm kiếm xổ xuống
$dsDoUongChon = [];
$resDS = $conn->query("SELECT MaDoUong, TenDoUong FROM doduong ORDER BY TenDoUong ASC");
if ($resDS) {
    while ($item = $resDS->fetch_assoc()) {
        $dsDoUongChon[] = $item;
    }
}

$sql = "SELECT d.MaDoUong, d.MaDM, dm.TenDM, d.TenDoUong, d.MoTa, d.DonGia, d.DonViTinh, d.HinhAnh, d.TrangThai
        FROM doduong d
        LEFT JOIN danhmuc dm ON d.MaDM = dm.MaDM
        ORDER BY d.MaDoUong DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Quản lý cửa hàng đồ uống</title>
  <link rel="stylesheet" href="../assets/style.css">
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
    body, .main-content, main, .layout .page-wrap {
      background-color: #faf8f5 !important;
    }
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
      box-shadow: 0 2px 8px rgba(0,0,0,0.04);
      border: 1px solid #ece8e1;
    }
    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      margin-bottom: 18px;
      flex-wrap: wrap;
    }
    .search-form {
      display: flex;
      gap: 8px;
      align-items: center;
      flex-wrap: wrap;
    }
    .search-form select {
      width: auto;
      min-width: 220px;
      padding: 8px 12px;
      border-radius: 7px;
      border: 1px solid #cbd5e1;
      background: #fff;
      color: #243047;
      font-size: 13px;
    }
    .btn-add,
    .btn-edit,
    .btn-del,
    .search-form .btn-search {
      display: inline-block;
      width: auto;
      margin-top: 0;
      padding: 7px 14px;
      text-decoration: none;
      border-radius: 7px;
      font-size: 13px;
      line-height: 1.4;
      border: none;
      cursor: pointer;
    }
    .btn-add {
      background: #844522;
      color: #fff;
      font-weight: 600;
    }
    .btn-add:hover {
      background: #6f472b;
    }
    .search-form .btn-search {
      background: #0f766e;
      color: #fff;
      font-weight: 600;
    }
    .search-form .btn-search:hover {
      background: #115e59;
    }
    .btn-edit {
      background: #2980b9;
      color: #fff;
    }
    .btn-del {
      background: #c0392b;
      color: #fff;
    }
    .drink-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px;
    }
    .drink-table th {
      background-color: #e2e8f0;
      color: #334155;
      text-align: left;
      padding: 10px 12px;
      font-weight: 600;
      border-bottom: 1px solid #cbd5e1;
    }
    .drink-table td {
      padding: 10px 12px;
      border-bottom: 1px solid #f1f5f9;
      color: #1f2937;
      vertical-align: middle;
    }
    .drink-table tr:nth-child(even) td {
      background-color: #fcfbfa;
    }
    .actions,
    td.price-col {
      white-space: nowrap;
    }
    .cell-anh img {
      width: 56px;
      height: 56px;
      object-fit: cover;
      border-radius: 8px;
      display: block;
    }
  </style>
</head>
<body>
  <header class="topbar">
    <strong>TIỆM TRÀ MƠ</strong>
    <div>Xin chào, <?= htmlspecialchars((string)($user['HoTen'] ?? 'Quản trị viên')) ?> · <?= htmlspecialchars((string)$role) ?>
      <a class="logout" href="../logout.php">Đăng xuất</a>
    </div>
  </header>

  <div class="layout">
    <aside class="sidebar">
      <h3>MENU</h3>
      <?php foreach ($menus as $menu): ?>
        <?php
          $href = $menuRoutes[$menu] ?? '#';
          $isActive = ($menu === $currentMenu);
        ?>
        <div class="menu-item<?= $isActive ? ' active' : '' ?>">
          <a href="<?= htmlspecialchars($href) ?>"><?= htmlspecialchars($menu) ?></a>
        </div>
      <?php endforeach; ?>
    </aside>

    <div class="page-wrap">
      <h1 class="page-title">Quản lý đồ uống</h1>
      <p class="page-subtitle">Danh sách và quản lý các món đồ uống trong cửa hàng</p>

      <div class="dash-panel">
        <div class="top-bar">
          <form action="timkiem.php" method="GET" class="search-form">
            <select name="q">
              <option value="">-- Chọn đồ uống cần tìm --</option>
              <?php foreach ($dsDoUongChon as $du): ?>
                <?php $tenDU = (string)($du['TenDoUong'] ?? ''); ?>
                <option value="<?= htmlspecialchars($tenDU) ?>">
                  <?= htmlspecialchars($tenDU) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-search">Tìm kiếm</button>
          </form>

          <a href="them.php" class="btn-add">+ Thêm đồ uống</a>
        </div>

        <table class="drink-table">
          <thead>
            <tr>
              <th>Mã đồ uống</th>
              <th>Danh mục</th>
              <th>Tên đồ uống</th>
            
              <th>Đơn giá</th>
              <th>Đơn vị tính</th>
              <th>Hình ảnh</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
              <?php while ($row = $result->fetch_assoc()): ?>
                <?php $ma = (int)($row['MaDoUong'] ?? 0); ?>
                <tr>
                  <td><?= htmlspecialchars((string)$ma) ?></td>
                  <td><?= htmlspecialchars((string)($row['TenDM'] ?? ('Mã #' . ($row['MaDM'] ?? '')))) ?></td>
                  <td><?= htmlspecialchars((string)($row['TenDoUong'] ?? '')) ?></td>
                  
                  <td class="price-col"><?= number_format((float)($row['DonGia'] ?? 0), 0, ',', '.') ?>đ</td>
                  <td><?= htmlspecialchars((string)($row['DonViTinh'] ?? '')) ?></td>
                  <td class="cell-anh" data-id="<?= $ma ?>" style="cursor: pointer;" title="Bấm để chọn hoặc đổi ảnh">
                    <?php if (!empty($row['HinhAnh'])): ?>
                      <img src="../assets/images/<?= htmlspecialchars((string)$row['HinhAnh']) ?>" alt="<?= htmlspecialchars((string)$row['TenDoUong']) ?>">
                    <?php else: ?>
                      <span style="color: #718096; font-size: 12px;">+ Thêm ảnh</span>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars((string)($row['TrangThai'] ?? '')) ?></td>
                  <td class="actions">
                    <a class="btn-edit" href="sua.php?id=<?= $ma ?>">Sửa</a>
                    <a class="btn-del" href="xoa.php?id=<?= $ma ?>"
                       onclick="return confirm('Bạn có chắc muốn xóa đồ uống này không?');">Xóa</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="9" style="text-align:center;">Chưa có đồ uống nào!</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <input type="file" id="inputAnhNhanh" accept="image/*" style="display: none;">
  <script>
  (() => {
    const inputFile = document.getElementById('inputAnhNhanh');
    let cellDangChon = null;

    document.querySelectorAll('.cell-anh').forEach(td => {
      td.addEventListener('click', () => {
        cellDangChon = td;
        inputFile.value = '';
        inputFile.click();
      });
    });

    inputFile.addEventListener('change', async () => {
      if (!inputFile.files.length || !cellDangChon) return;
      const id = cellDangChon.dataset.id;
      const formData = new FormData();
      formData.append('id', id);
      formData.append('anh', inputFile.files[0]);

      try {
        const res = await fetch('cap_nhat_anh.php', {
          method: 'POST',
          body: formData
        });
        const text = await res.text();
        let data;
        try {
          data = JSON.parse(text);
        } catch (e) {
          alert('Server phản hồi không phải JSON:\n' + text);
          return;
        }

        if (data.ok) {
          cellDangChon.innerHTML = `<img src="${data.url}" alt="Ảnh đồ uống">`;
        } else {
          alert(data.msg || 'Cập nhật ảnh thất bại');
        }
      } catch (err) {
        alert('Lỗi gửi yêu cầu: ' + err.message);
      }
    });
  })();
  </script>
</body>
</html>