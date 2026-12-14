<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Chỉ cho phép Admin và Warehouse Staff
$role = $_SESSION['user']['VaiTro'] ?? 'Staff';
if (!in_array($role, ['Admin', 'Warehouse Staff'], true)) {
    header('Location: ../index.php');
    exit;
}

// 2. Kết nối CSDL từ danhmuc_kho/config/database.php
$base_url = '../';
if (file_exists(__DIR__ . '/config/database.php')) {
    require_once __DIR__ . '/config/database.php';
}

// Nếu dự án dùng mysqli ($conn) mà chưa có $pdo thì tự tạo $pdo từ $conn
if (!isset($pdo) && isset($conn) && $conn instanceof mysqli) {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;dbname=qlcuahang;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

$thongbao = '';
$loaiThongBao = 'success';
$nguoiNhap = $_SESSION['user']['HoTen'] ?? ($_SESSION['user']['TenDangNhap'] ?? $role);

// 3. Xử lý lưu phiếu nhập & cộng dồn SoLuong vào bảng kho
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($pdo)) {
    $maKho = (int)($_POST['ma_kho'] ?? 0);
    $soLuongNhap = (int)($_POST['so_luong_nhap'] ?? 0);
    $donGiaNhap = (float)($_POST['don_gia_nhap'] ?? 0);
    $ghiChu = trim($_POST['ghi_chu'] ?? '');

    if ($maKho <= 0 || $soLuongNhap <= 0) {
        $thongbao = 'Vui lòng chọn mặt hàng và nhập số lượng lớn hơn 0.';
        $loaiThongBao = 'error';
    } else {
        try {
            $pdo->beginTransaction();

            $stmtInsert = $pdo->prepare("
                INSERT INTO phieunhaphang (MaKho, SoLuongNhap, DonGiaNhap, NguoiNhap, GhiChu)
                VALUES (:ma_kho, :sl, :don_gia, :nguoi_nhap, :ghi_chu)
            ");
            $stmtInsert->execute([
                ':ma_kho'     => $maKho,
                ':sl'         => $soLuongNhap,
                ':don_gia'    => $donGiaNhap,
                ':nguoi_nhap' => $nguoiNhap,
                ':ghi_chu'    => $ghiChu !== '' ? $ghiChu : null,
            ]);

            $stmtUpdate = $pdo->prepare("
                UPDATE kho
                SET SoLuong = COALESCE(SoLuong, 0) + :sl,
                    CapNhatLuc = NOW()
                WHERE MaKho = :ma_kho
            ");
            $stmtUpdate->execute([
                ':sl'     => $soLuongNhap,
                ':ma_kho' => $maKho,
            ]);

            $pdo->commit();
            $thongbao = "Đã nhập thêm +{$soLuongNhap} vào kho thành công!";
            $loaiThongBao = 'success';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $thongbao = 'Lỗi khi lưu phiếu nhập: ' . $e->getMessage();
            $loaiThongBao = 'error';
        }
    }
}

// 4. Lấy danh sách mặt hàng trong bảng kho & lịch sử nhập
$dsMatHang = [];
$dsPhieuNhap = [];

if (isset($pdo)) {
    $stmtHang = $pdo->query("SELECT MaKho, TenMatHang, SoLuong, DonVi FROM kho ORDER BY TenMatHang ASC");
    $dsMatHang = $stmtHang ? $stmtHang->fetchAll(PDO::FETCH_ASSOC) : [];

    $stmtPhieu = $pdo->query("
        SELECT pn.MaPN, pn.MaKho, pn.SoLuongNhap, pn.DonGiaNhap, pn.NgayNhap, pn.NguoiNhap, pn.GhiChu,
               k.TenMatHang, k.DonVi
        FROM phieunhaphang pn
        LEFT JOIN kho k ON pn.MaKho = k.MaKho
        ORDER BY pn.MaPN DESC
        LIMIT 20
    ");
    $dsPhieuNhap = $stmtPhieu ? $stmtPhieu->fetchAll(PDO::FETCH_ASSOC) : [];
}

// 5. Cấu hình menu trái đồng bộ hệ thống
$allowed = [
    'Admin'           => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Nhập hàng', 'Đơn hàng', 'Thanh toán', 'Hóa đơn', 'Thống kê doanh thu', 'Quản lý tài khoản'],
    'Manager'         => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff'           => ['Trang chủ', 'Đơn hàng', 'Thanh toán'],
    'Warehouse Staff' => ['Trang chủ', 'Danh mục & kho', 'Nhập hàng'],
];

$menus = $allowed[$role] ?? ['Trang chủ'];
$currentMenu = 'Nhập hàng';

require_once '../config/layout_header.php';
?>

<style>
  .nh-wrap {
    max-width: 1100px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 20px;
  }
  .nh-card {
    background: #ffffff;
    border-radius: 14px;
    padding: 24px 28px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
  }
  .nh-title {
    margin: 0 0 18px;
    font-size: 20px;
    color: #1d5c73;
    border-bottom: 2px solid #e2e8f0;
    padding-bottom: 10px;
  }
  .nh-alert {
    padding: 12px 16px;
    border-radius: 8px;
    font-weight: 600;
    margin-bottom: 16px;
    font-size: 14px;
  }
  .nh-alert.success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
  }
  .nh-alert.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
  }
  .nh-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
  }
  .nh-field label {
    display: block;
    font-size: 13.5px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
  }
  .nh-field select,
  .nh-field input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 14px;
    box-sizing: border-box;
    background: #f8fafc;
  }
  .nh-field select:focus,
  .nh-field input:focus {
    outline: none;
    background: #ffffff;
    border-color: #1d5c73;
    box-shadow: 0 0 0 3px rgba(29, 92, 115, 0.12);
  }
  .quick-qty-group {
    display: flex;
    gap: 6px;
    margin-top: 8px;
    flex-wrap: wrap;
  }
  .btn-quick {
    border: 1px solid #cbd5e1;
    background: #f1f5f9;
    color: #1d5c73;
    font-weight: 600;
    font-size: 12.5px;
    padding: 4px 10px;
    border-radius: 6px;
    cursor: pointer;
  }
  .btn-quick:hover {
    background: #1d5c73;
    color: #ffffff;
    border-color: #1d5c73;
  }
  .nh-footer-bar {
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
  }
  .nh-total {
    font-size: 15px;
    font-weight: 700;
    color: #1d5c73;
  }
  .btn-nh-save {
    background: #1d5c73;
    color: #ffffff;
    border: none;
    padding: 10px 22px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
  }
  .btn-nh-save:hover {
    background: #16485a;
  }
  .nh-table-wrap {
    overflow-x: auto;
  }
  .nh-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
  }
  .nh-table th {
    background: #1d5c73;
    color: #ffffff;
    padding: 10px 12px;
    text-align: left;
  }
  .nh-table td {
    padding: 10px 12px;
    border-bottom: 1px solid #e2e8f0;
  }
  .nh-right {
    text-align: right !important;
  }
</style>

<div class="nh-wrap">
  <div class="nh-card">
    <h2 class="nh-title">NHẬP HÀNG VÀO KHO</h2>

    <?php if ($thongbao !== ''): ?>
      <div class="nh-alert <?= htmlspecialchars($loaiThongBao) ?>">
        <?= htmlspecialchars($thongbao) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="nh-grid">
        <div class="nh-field">
          <label for="ma_kho">Mặt hàng trong kho</label>
          <select name="ma_kho" id="ma_kho" required>
            <option value="">-- Chọn mặt hàng --</option>
            <?php foreach ($dsMatHang as $hang): ?>
              <option value="<?= (int)$hang['MaKho'] ?>">
                <?= htmlspecialchars($hang['TenMatHang']) ?> (Tồn: <?= (int)($hang['SoLuong'] ?? 0) ?> <?= htmlspecialchars($hang['DonVi'] ?? '') ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="nh-field">
          <label for="so_luong_nhap">Số lượng nhập</label>
          <input type="number" name="so_luong_nhap" id="so_luong_nhap" min="1" value="1" required>
          <div class="quick-qty-group">
            <button type="button" class="btn-quick" onclick="setQty(1)">+1</button>
            <button type="button" class="btn-quick" onclick="setQty(5)">+5</button>
            <button type="button" class="btn-quick" onclick="setQty(10)">+10</button>
            <button type="button" class="btn-quick" onclick="setQty(20)">+20</button>
          </div>
        </div>

        <div class="nh-field">
          <label for="don_gia_nhap">Đơn giá nhập (VNĐ)</label>
          <input type="number" name="don_gia_nhap" id="don_gia_nhap" min="0" step="500" value="0">
        </div>

        <div class="nh-field">
          <label for="ghi_chu">Ghi chú</label>
          <input type="text" name="ghi_chu" id="ghi_chu" placeholder="VD: Nhập sáng ca 1...">
        </div>
      </div>

      <div class="nh-footer-bar">
        <div class="nh-total">
          Thành tiền dự kiến: <span id="thanh_tien_preview">0 đ</span>
        </div>
        <button type="submit" class="btn-nh-save">Lưu phiếu nhập</button>
      </div>
    </form>
  </div>

  <div class="nh-card">
    <h2 class="nh-title">LỊCH SỬ NHẬP HÀNG GẦN ĐÂY</h2>
    <div class="nh-table-wrap">
      <table class="nh-table">
        <thead>
          <tr>
            <th>Mã phiếu</th>
            <th>Mặt hàng</th>
            <th class="nh-right">Số lượng</th>
            <th class="nh-right">Đơn giá</th>
            <th class="nh-right">Thành tiền</th>
            <th>Người nhập</th>
            <th>Ngày nhập</th>
            <th>Ghi chú</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($dsPhieuNhap)): ?>
            <tr>
              <td colspan="8" style="text-align:center; color:#64748b;">Chưa có phiếu nhập nào.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($dsPhieuNhap as $pn): ?>
              <?php $thanhTien = (int)$pn['SoLuongNhap'] * (float)$pn['DonGiaNhap']; ?>
              <tr>
                <td>#PN<?= (int)$pn['MaPN'] ?></td>
                <td><?= htmlspecialchars($pn['TenMatHang'] ?? ('Mã #' . $pn['MaKho'])) ?></td>
                <td class="nh-right">+<?= (int)$pn['SoLuongNhap'] ?> <?= htmlspecialchars($pn['DonVi'] ?? '') ?></td>
                <td class="nh-right"><?= number_format((float)$pn['DonGiaNhap'], 0, ',', '.') ?> đ</td>
                <td class="nh-right"><?= number_format($thanhTien, 0, ',', '.') ?> đ</td>
                <td><?= htmlspecialchars($pn['NguoiNhap'] ?? '-') ?></td>
                <td><?= htmlspecialchars($pn['NgayNhap'] ?? '') ?></td>
                <td><?= htmlspecialchars($pn['GhiChu'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
  const qtyInput = document.getElementById('so_luong_nhap');
  const priceInput = document.getElementById('don_gia_nhap');
  const totalText = document.getElementById('thanh_tien_preview');

  function updateTotal() {
    const qty = Math.max(0, parseInt(qtyInput.value || '0', 10));
    const price = Math.max(0, parseFloat(priceInput.value || '0'));
    const total = qty * price;
    totalText.textContent = total.toLocaleString('vi-VN') + ' đ';
  }

  function setQty(val) {
    qtyInput.value = val;
    updateTotal();
  }

  qtyInput.addEventListener('input', updateTotal);
  priceInput.addEventListener('input', updateTotal);
  updateTotal();
</script>

<?php
if (file_exists('../config/layout_footer.php')) {
    require_once '../config/layout_footer.php';
}
?>