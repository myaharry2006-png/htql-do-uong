
<?php
session_start();
require_once "../config/database.php";

// Lấy danh sách đồ uống đang bán
$sql = "SELECT * FROM DODUONG
        WHERE TrangThai = 'Đang bán'
        ORDER BY TenDoUong";

$doUong = $pdo->query($sql)->fetchAll();

// Lấy danh sách khách hàng
$sql = "SELECT * FROM KHACHHANG ORDER BY HoTen";
$khachHang = $pdo->query($sql)->fetchAll();
// Lấy danh mục đồ uống
$dsDanhMuc = $pdo->query("
    SELECT DISTINCT dm.* 
    FROM DANHMUC dm 
    INNER JOIN DODUONG du ON dm.MaDM = du.MaDM 
    WHERE du.TrangThai = 'Đang bán'
    ORDER BY dm.TenDM ASC
")->fetchAll(PDO::FETCH_ASSOC);
$base_url = '/htql_do_uong/QLCuaHang';
// Gắn khung menu hệ thống
$menuRoutes = [
    'Trang chủ'            => '../../index.php',
    'Quản lý đồ uống'      => '../../do_uong/index.php',
    'Danh mục & kho'       => '../../danhmuc_kho/config/Categories.php',
      'Nhập hàng'         =>  '../../danhmuc_kho/nhaphang.php',
    'Đơn hàng'             => 'taodonhang.php',
    'Thống kê doanh thu'   => '../reports/thongkedoanhthu.php',
    'Hóa đơn'              => '../invoices/danhsachhoadon.php',
    'Thanh toán'           => '../payments/thanhtoan.php',
    'Quản lý tài khoản' => $base_url . '/auth/users.php',
];
$role = $_SESSION['user']['VaiTro'] ?? ($_SESSION['role'] ?? 'Staff');
$allowed = [
    'Admin'           => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho','Nhập hàng', 'Đơn hàng', 'Thanh toán', 'Hóa đơn', 'Thống kê doanh thu','Quản lý tài khoản'],
    'Manager'         => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff'           => ['Trang chủ', 'Đơn hàng', 'Thanh toán'],
    'Warehouse Staff' => ['Trang chủ', 'Danh mục & kho','Nhập hàng'],
];
$menus = $allowed[$role] ?? ['Trang chủ', 'Đơn hàng'];
$currentMenu = 'Đơn hàng';
require_once dirname(__DIR__, 2) . '/config/layout_header.php';
?>
<style>
  .order-wrap {
    display: grid;
    grid-template-columns: 190px 1fr 310px;
    gap: 16px;
    align-items: start;
  }
  .cat-panel {
    background: #5c3317;
    color: #fff;
    border-radius: 14px;
    padding: 14px 10px;
  }
  .cat-panel h3 { margin: 0 0 10px 8px; font-size: 15px; }
  .cat-btn {
    display: block;
    width: 100%;
    text-align: left;
    background: transparent;
    border: none;
    color: #f9efe6;
    padding: 9px 12px;
    border-radius: 9px;
    cursor: pointer;
    font-size: 13.5px;
    margin-bottom: 4px;
  }
  .cat-btn.active, .cat-btn:hover {
    background: #f5e6d3;
    color: #4a2511;
    font-weight: 700;
  }
  .search-box {
    width: 100%;
    padding: 10px 16px;
    border-radius: 999px;
    border: 1px solid #d8c3ad;
    margin-bottom: 14px;
    font-size: 14px;
    box-sizing: border-box;
  }
  .drink-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
  }
  .drink-card {
    background: #fff;
    border-radius: 12px;
    padding: 10px;
    text-align: center;
    box-shadow: 0 2px 6px rgba(0,0,0,0.06);
    border: 1px solid #efe6dc;
  }
  .drink-card img {
    width: 100%;
    height: 110px;
    object-fit: cover;
    border-radius: 8px;
  }
  .drink-name { font-size: 13.5px; font-weight: 700; margin: 8px 0 4px; color: #3b2314; }
  .drink-price { font-size: 13px; font-weight: 700; color: #844522; margin-bottom: 8px; }
  .btn-add {
    background: #5c3317;
    color: #fff;
    border: none;
    border-radius: 999px;
    padding: 6px 14px;
    font-size: 12.5px;
    cursor: pointer;
  }
  .cart-panel {
    background: #fff;
    border-radius: 14px;
    padding: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #e2e8f0;
  }
  .cart-panel h3 { margin: 0 0 12px; font-size: 16px; color: #3b2314; }
  .cart-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px dashed #e5d5c5;
    font-size: 13px;
  }
  .qty-ctrl button {
    width: 24px; height: 24px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    border-radius: 6px;
    cursor: pointer;
    color: #3b2314 !important;
    font-weight: bold !important;
    padding: 0 !important;
}
  .cart-total {
    display: flex;
    justify-content: space-between;
    font-weight: 700;
    font-size: 15px;
    margin: 14px 0;
    color: #5c3317;
  }
  .form-field { width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 10px; box-sizing: border-box; }
  .btn-submit {
    width: 100%;
    background: #5c3317;
    color: #fff;
    border: none;
    border-radius: 999px;
    padding: 11px;
    font-weight: 700;
    cursor: pointer;
  }
  @media (max-width: 1150px) { .drink-grid { grid-template-columns: repeat(3, 1fr); } }
  @media (max-width: 900px) { .order-wrap { grid-template-columns: 1fr; } }
</style>

<div class="order-wrap">
  <!-- 1. Danh mục bên trái -->
  <aside class="cat-panel">
    <h3>Danh mục</h3>
    <button type="button" class="cat-btn active" onclick="filterCat(0, this)">Tất cả</button>
    <?php foreach ($dsDanhMuc as $dm): ?>
      <button type="button" class="cat-btn" onclick="filterCat(<?= (int)$dm['MaDM'] ?>, this)">
        <?= htmlspecialchars((string)$dm['TenDM']) ?>
      </button>
    <?php endforeach; ?>
  </aside>

  <!-- 2. Tìm kiếm & Lưới đồ uống ở giữa -->
  <main>
    <input type="text" id="searchDrink" class="search-box" placeholder="Tìm kiếm đồ uống..." oninput="filterDrinks()">
    <div class="drink-grid" id="drinkGrid">
      <?php foreach ($doUong as $mon): ?>
        <?php
          $id  = (int)$mon['MaDoUong'];
          $dm  = (int)($mon['MaDM'] ?? 0);
          $ten = htmlspecialchars((string)$mon['TenDoUong'], ENT_QUOTES);
          $gia = (int)$mon['DonGia'];
          $anh = htmlspecialchars((string)($mon['HinhAnh'] ?? ''));
        ?>
        <div class="drink-card" data-dm="<?= $dm ?>" data-name="<?= mb_strtolower($ten, 'UTF-8') ?>">
       <img src="<?= $anh !== '' ? '../../assets/images/' . ltrim($anh, '/') : '../../assets/no-image.png' ?>" alt="<?= $ten ?>">
          <div class="drink-name"><?= $ten ?></div>
          <div class="drink-price"><?= number_format($gia, 0, ',', '.') ?>đ</div>
          <button type="button" class="btn-add" onclick="addCart(<?= $id ?>, '<?= $ten ?>', <?= $gia ?>)">+ Thêm</button>
        </div>
      <?php endforeach; ?>
    </div>
  </main>

  <!-- 3. Giỏ hàng & Form tạo đơn bên phải -->
  <aside class="cart-panel">
    <form action="xacnhandonhang.php" method="POST" id="orderForm">
      <h3>Giỏ hàng (<span id="cartCount">0</span>)</h3>

      <label style="font-size:13px; font-weight:600;">Khách hàng:</label>
      <select name="MaKH" class="form-field">
        <option value="">Khách lẻ</option>
        <?php foreach ($khachHang as $kh): ?>
          <option value="<?= (int)$kh['MaKH'] ?>">
            <?= htmlspecialchars((string)$kh['HoTen']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <div id="cartList" style="min-height: 80px; color:#64748b; font-size:13px;">
        Chưa có sản phẩm nào trong giỏ!
      </div>
      <div id="hiddenInputs"></div>

      <div class="cart-total">
        <span>Tổng cộng:</span>
        <span id="cartTotal">0đ</span>
      </div>

      <input type="text" name="GhiChu" class="form-field" placeholder="Ghi chú đơn hàng...">
      <button type="submit" class="btn-submit">Tạo đơn hàng</button>
    </form>
  </aside>
</div>

<script>
  let currentCat = 0;
  let cart = [];

  function filterCat(dmId, btn) {
    currentCat = dmId;
    document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterDrinks();
  }

  function filterDrinks() {
    const q = document.getElementById('searchDrink').value.trim().toLowerCase();
    document.querySelectorAll('.drink-card').forEach(card => {
      const matchCat = currentCat === 0 || Number(card.dataset.dm) === currentCat;
      const matchName = card.dataset.name.includes(q);
      card.style.display = (matchCat && matchName) ? '' : 'none';
    });
  }

  function addCart(id, name, price) {
    const item = cart.find(i => i.id === id);
    if (item) item.qty += 1;
    else cart.push({ id, name, price, qty: 1 });
    renderCart();
  }

  function changeQty(id, delta) {
    cart = cart.map(i => i.id === id ? { ...i, qty: i.qty + delta } : i).filter(i => i.qty > 0);
    renderCart();
  }

  function renderCart() {
    const list = document.getElementById('cartList');
    const hidden = document.getElementById('hiddenInputs');
    const count = document.getElementById('cartCount');
    const total = document.getElementById('cartTotal');

    const sumQty = cart.reduce((s, i) => s + i.qty, 0);
    const sumMoney = cart.reduce((s, i) => s + i.qty * i.price, 0);
    count.textContent = sumQty;
    total.textContent = sumMoney.toLocaleString('vi-VN') + 'đ';

    if (cart.length === 0) {
      list.innerHTML = 'Chưa có sản phẩm nào trong giỏ!';
      hidden.innerHTML = '';
      return;
    }

    list.innerHTML = cart.map(i => `
      <div class="cart-row">
        <div>
          <strong>${i.name}</strong><br>
          <span>${i.price.toLocaleString('vi-VN')}đ</span>
        </div>
        <div class="qty-ctrl">
          <button type="button" onclick="changeQty(${i.id}, -1)">-</button>
          <span style="margin:0 6px; font-weight:700;">${i.qty}</span>
          <button type="button" onclick="changeQty(${i.id}, 1)">+</button>
        </div>
      </div>
    `).join('');

    hidden.innerHTML = cart.map(i =>
      `<input type="hidden" name="SoLuong[${i.id}]" value="${i.qty}">`
    ).join('');
  }
</script>
</body>
</html>

