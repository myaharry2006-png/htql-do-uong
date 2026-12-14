<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists(__DIR__ . '/database.php')) {
    require_once __DIR__ . '/database.php';
} elseif (file_exists(__DIR__ . '/../config/database.php')) {
    require_once __DIR__ . '/../config/database.php';
} elseif (file_exists(__DIR__ . '/../../config/database.php')) {
    require_once __DIR__ . '/../../config/database.php';
}

if (!isset($pdo) && isset($conn) && ($conn instanceof mysqli)) {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=qlcuahang;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

$loginPath = file_exists(__DIR__ . '/../auth/login.php')
    ? '../auth/login.php'
    : (file_exists(__DIR__ . '/../../auth/login.php') ? '../../auth/login.php' : '../login.php');

$logoutPath = file_exists(__DIR__ . '/../auth/logout.php')
    ? '../auth/logout.php'
    : (file_exists(__DIR__ . '/../../auth/logout.php') ? '../../auth/logout.php' : '../logout.php');

$homePath = '../../index.php';
$drinksPath = '../../do_uong/index.php';

if (!isset($_SESSION['user'])) {
    header('Location: ' . $loginPath);
    exit;
}

$user = $_SESSION['user'];
$role = $user['VaiTro'] ?? 'Staff';

$error = '';
$success = '';

// Đảm bảo bảng DANHMUC có cột LoaiDM ('do_uong' | 'nguyen_lieu')
try {
    $cols = $pdo->query("SHOW COLUMNS FROM DANHMUC LIKE 'LoaiDM'")->fetchAll(PDO::FETCH_ASSOC);
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE DANHMUC ADD COLUMN LoaiDM VARCHAR(20) NOT NULL DEFAULT 'do_uong' AFTER MoTa");
    }
} catch (Throwable $e) {
    // Bỏ qua nếu không có quyền ALTER hoặc cột đã tồn tại
}

// Đảm bảo bảng kho tồn tại
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS kho (
            MaKho INT AUTO_INCREMENT PRIMARY KEY,
            TenMatHang VARCHAR(150) NOT NULL,
            MaDM INT NULL,
            SoLuong INT NOT NULL DEFAULT 0,
            DonVi VARCHAR(30) NOT NULL DEFAULT 'Phần',
            GhiChu VARCHAR(255) NULL,
            CapNhatLuc TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (Throwable $e) {
    // Bỏ qua nếu bảng đã có cấu trúc riêng
}

// DÁN ĐOẠN NÀY VÀO ĐÂY (dòng 71):
try {
    $colsKho = $pdo->query("SHOW COLUMNS FROM kho LIKE 'MucToiThieu'")->fetchAll(PDO::FETCH_ASSOC);
    if (empty($colsKho)) {
        $pdo->exec("ALTER TABLE kho ADD COLUMN MucToiThieu INT NOT NULL DEFAULT 5 AFTER SoLuong");
    }
} catch (Throwable $e) {
}


function normalizeLoaiDM(string $loai): string {
    return $loai === 'nguyen_lieu' ? 'nguyen_lieu' : 'do_uong';
}

if (isset($_GET['msg'])) {
    $messages = [
        'dm_added'    => 'Đã thêm danh mục mới thành công!',
        'dm_updated'  => 'Đã cập nhật danh mục thành công!',
        'dm_deleted'  => 'Đã xóa danh mục thành công!',
        'kho_saved'   => 'Đã lưu thông tin kho hàng thành công!',
        'kho_deleted' => 'Đã xóa mục kho hàng thành công!',
    ];
    $success = $messages[$_GET['msg']] ?? '';
}

// ==================== THÊM / SỬA / XÓA DANH MỤC (ĐỒ UỐNG & NGUYÊN LIỆU) ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_dm'])) {
    $tenDM  = trim($_POST['TenDM'] ?? '');
    $moTa   = trim($_POST['MoTa'] ?? '');
    $loaiDM = normalizeLoaiDM((string)($_POST['LoaiDM'] ?? 'do_uong'));

    if ($tenDM === '') {
        $error = 'Vui lòng nhập tên danh mục!';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO DANHMUC (TenDM, MoTa, LoaiDM) VALUES (?, ?, ?)');
            $stmt->execute([$tenDM, $moTa !== '' ? $moTa : null, $loaiDM]);
            header('Location: Categories.php?msg=dm_added');
            exit;
        } catch (PDOException $e) {
            $error = 'Tên danh mục đã tồn tại hoặc lỗi dữ liệu!';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_dm'])) {
    $maDM   = (int)($_POST['MaDM'] ?? 0);
    $tenDM  = trim($_POST['TenDM'] ?? '');
    $moTa   = trim($_POST['MoTa'] ?? '');
    $loaiDM = normalizeLoaiDM((string)($_POST['LoaiDM'] ?? 'do_uong'));

    if ($maDM <= 0 || $tenDM === '') {
        $error = 'Vui lòng nhập đầy đủ tên danh mục!';
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE DANHMUC SET TenDM = ?, MoTa = ?, LoaiDM = ? WHERE MaDM = ?');
            $stmt->execute([$tenDM, $moTa !== '' ? $moTa : null, $loaiDM, $maDM]);
            header('Location: Categories.php?msg=dm_updated');
            exit;
        } catch (PDOException $e) {
            $error = 'Tên danh mục bị trùng với danh mục khác!';
        }
    }
}

if (isset($_GET['delete_dm'])) {
    $maDM = (int)$_GET['delete_dm'];
    if ($maDM > 0) {
        try {
            $stmt = $pdo->prepare('DELETE FROM DANHMUC WHERE MaDM = ?');
            $stmt->execute([$maDM]);
            header('Location: Categories.php?msg=dm_deleted');
            exit;
        } catch (PDOException $e) {
            $error = 'Không thể xóa danh mục đang có đồ uống hoặc kho liên kết!';
        }
    }
}

$editDM = null;
if (isset($_GET['edit_dm'])) {
    $editId = (int)$_GET['edit_dm'];
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT MaDM, TenDM, MoTa, LoaiDM FROM DANHMUC WHERE MaDM = ? LIMIT 1');
        $stmt->execute([$editId]);
        $editDM = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

$stmtDMDoUong = $pdo->prepare("SELECT MaDM, TenDM, MoTa, LoaiDM FROM DANHMUC WHERE LoaiDM = 'do_uong' ORDER BY MaDM DESC");
$stmtDMDoUong->execute();
$dsDMDoUong = $stmtDMDoUong->fetchAll(PDO::FETCH_ASSOC);

$stmtDMNguyenLieu = $pdo->prepare("SELECT MaDM, TenDM, MoTa, LoaiDM FROM DANHMUC WHERE LoaiDM = 'nguyen_lieu' ORDER BY MaDM DESC");
$stmtDMNguyenLieu->execute();
$dsDMNguyenLieu = $stmtDMNguyenLieu->fetchAll(PDO::FETCH_ASSOC);

// ==================== KHO HÀNG ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_kho'])) {
    $maKho      = (int)($_POST['MaKho'] ?? 0);
    $tenMatHang = trim($_POST['TenMatHang'] ?? '');
    $maDM       = (int)($_POST['MaDM_Kho'] ?? 0);
    $soLuong    = (int)($_POST['SoLuong'] ?? 0);
    $donVi      = trim($_POST['DonVi'] ?? 'Phần');
    $ghiChu     = trim($_POST['GhiChu'] ?? '');
    $mucToiThieu = max(0, (int)($_POST['MucToiThieu'] ?? 5));
    if ($tenMatHang === '') {
        $error = 'Vui lòng nhập tên mặt hàng trong kho!';
    } elseif ($soLuong < 0) {
        $error = 'Số lượng tồn kho không được nhỏ hơn 0!';
    } else {
        try {
            if ($maKho > 0) {
$stmt = $pdo->prepare('UPDATE kho SET TenMatHang = ?, MaDM = ?, SoLuong = ?, MucToiThieu = ?, DonVi = ?, GhiChu = ? WHERE MaKho = ?');
$stmt->execute([
    $tenMatHang,
    $maDM > 0 ? $maDM : null,
    $soLuong,
    $mucToiThieu,
    $donVi !== '' ? $donVi : 'Phần',
    $ghiChu !== '' ? $ghiChu : null,
    $maKho
]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO kho (TenMatHang, MaDM, SoLuong, MucToiThieu, DonVi, GhiChu) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->execute([
    $tenMatHang,
    $maDM > 0 ? $maDM : null,
    $soLuong,
    $mucToiThieu,
    $donVi !== '' ? $donVi : 'Phần',
    $ghiChu !== '' ? $ghiChu : null
]);
            }
            header('Location: Categories.php?msg=kho_saved');
            exit;
        } catch (PDOException $e) {
            $error = 'Không thể lưu dữ liệu kho: ' . $e->getMessage();
        }
    }
}

if (isset($_GET['delete_kho'])) {
    $maKho = (int)$_GET['delete_kho'];
    if ($maKho > 0) {
        try {
            $stmt = $pdo->prepare('DELETE FROM kho WHERE MaKho = ?');
            $stmt->execute([$maKho]);
            header('Location: Categories.php?msg=kho_deleted');
            exit;
        } catch (PDOException $e) {
            $error = 'Không thể xóa mục kho này!';
        }
    }
}

$editKho = null;
if (isset($_GET['edit_kho'])) {
    $editKhoId = (int)$_GET['edit_kho'];
    if ($editKhoId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM kho WHERE MaKho = ? LIMIT 1');
        $stmt->execute([$editKhoId]);
        $editKho = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

$dsKho = [];
try {
    $dsKho = $pdo->query("
        SELECT k.*, dm.TenDM
        FROM kho k
        LEFT JOIN DANHMUC dm ON k.MaDM = dm.MaDM
        ORDER BY k.MaKho DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $dsKho = [];
}

$tongDMDoUong = count($dsDMDoUong);
$tongDMNguyenLieu = count($dsDMNguyenLieu);
$tongMatHangKho = count($dsKho);
$tongTonKho = 0;
foreach ($dsKho as $item) {
    $tongTonKho += (int)($item['SoLuong'] ?? 0);
}
$menuRoutes = [
    'Trang chủ'          => '../../index.php',
    'Quản lý đồ uống'   => '../../do_uong/index.php',
    'Danh mục & kho'     => 'Categories.php',
     'Nhập hàng'         => '../../danhmuc_kho/nhaphang.php',
    'Đơn hàng'           => '../../donhang_thanhtoan/orders/taodonhang.php',
    'Thống kê doanh thu' => '../../donhang_thanhtoan/reports/thongkedoanhthu.php',
    'Hóa đơn'            => '../../donhang_thanhtoan/invoices/danhsachhoadon.php',
    'Thanh toán'         => '../../donhang_thanhtoan/payments/thanhtoan.php',
];

$allowed = [
    'Admin'           => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho','Nhập hàng', 'Đơn hàng', 'Thanh toán', 'Hóa đơn', 'Thống kê doanh thu', 'Quản lý tài khoản'],
    'Manager'         => ['Trang chủ', 'Quản lý đồ uống', 'Danh mục & kho', 'Đơn hàng', 'Thống kê doanh thu'],
    'Staff'           => ['Trang chủ', 'Đơn hàng', 'Thanh toán'],
    'Warehouse Staff' => ['Trang chủ', 'Danh mục & kho','Nhập hàng'],
];

$menus = $allowed[$role] ?? ['Trang chủ', 'Danh mục & kho'];
$currentMenu = 'Danh mục & kho';

// Bây giờ mới gọi file layout dùng chung sau khi session_start() và header() đã chạy xong
require_once dirname(__DIR__, 2) . '/config/layout_header.php';
?>

<style>
  .header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 20px;
  }
  .badges {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
  }
  .badge {
    color: #ffffff;
    padding: 7px 13px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 600;
  }
  .badge-brown { background: #844522; }
  .badge-amber { background: #b45309; }
  .badge-teal  { background: #0f766e; }
  .badge-green { background: #15803d; }

  .alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-weight: 600;
    font-size: 14px;
  }
  .alert-error {
    background: #fef2f2;
    color: #c0392b;
    border: 1px solid #fecaca;
  }
  .alert-success {
    background: #f0fdf4;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }

  .two-col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    align-items: start;
  }
  .card {
    background: #ffffff;
    border-radius: 10px;
    padding: 18px 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    border: 1px solid #ece8e1;
    margin-bottom: 20px;
  }
  .card-title {
    margin: 0 0 14px;
    font-size: 17px;
    font-weight: 700;
    color: #1c2833;
  }
  .form-stack {
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .form-row-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }
  .form-stack input,
  .form-stack select {
    width: 100%;
    padding: 8px 12px;
    border-radius: 7px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #243047;
    font-size: 13.5px;
    box-sizing: border-box;
  }
  .form-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 2px;
  }
  .btn {
    display: inline-block;
    padding: 7px 14px;
    text-decoration: none;
    border-radius: 7px;
    font-size: 13px;
    line-height: 1.4;
    border: none;
    cursor: pointer;
    font-weight: 600;
  }
  .btn-du, .btn-nl {
    background: #844522;
    color: #ffffff;
  }
  .btn-du:hover, .btn-nl:hover {
    background: #6f472b;
  }
  .btn-kho {
    background: #0f766e;
    color: #ffffff;
  }
  .btn-kho:hover {
    background: #115e59;
  }
  .btn-cancel {
    background: #e2e8f0;
    color: #334155;
  }
  .table-wrap {
    overflow-x: auto;
  }
  .card table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
  }
  .card th {
    background-color: #e2e8f0;
    color: #334155;
    text-align: left;
    padding: 10px 12px;
    font-weight: 600;
    border-bottom: 1px solid #cbd5e1;
  }
  .card td {
    padding: 10px 12px;
    border-bottom: 1px solid #f1f5f9;
    color: #1f2937;
    vertical-align: middle;
  }
  .card tr:nth-child(even) td {
    background-color: #fcfbfa;
  }
  .btn-sm {
    display: inline-block;
    padding: 5px 10px;
    text-decoration: none;
    border-radius: 7px;
    font-size: 12px;
    line-height: 1.3;
    color: #ffffff;
  }
  .btn-edit {
    background: #2980b9;
  }
  .btn-del {
    background: #c0392b;
  }
  .empty-row {
    text-align: center;
    color: #718096;
    padding: 18px !important;
  }
  .status-badge { display: inline-block; padding: 4px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
.status-ok    { background: #dcfce7; color: #15803d; }
.status-low   { background: #fef3c7; color: #b45309; }
.status-out   { background: #fee2e2; color: #b91c1c; }
  @media (max-width: 960px) {
    .two-col { grid-template-columns: 1fr; }
  }
</style>

<div class="header-row">
    <div>
        <h1 class="page-title">Quản lý danh mục &amp; kho hàng</h1>
    </div>
    <div class="badges">
        <span class="badge badge-brown"><?= $tongDMDoUong ?> DM đồ uống</span>
        <span class="badge badge-amber"><?= $tongDMNguyenLieu ?> DM nguyên liệu</span>
        <span class="badge badge-teal"><?= $tongMatHangKho ?> mặt hàng kho</span>
        <span class="badge badge-green">Tổng tồn: <?= $tongTonKho ?></span>
    </div>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="two-col">
    <!-- CỘT TRÁI: 2 DANH MỤC (ĐỒ UỐNG & NGUYÊN LIỆU) -->
    <div>
        <?php if ($editDM): ?>
            <?php $editIsNL = (($editDM['LoaiDM'] ?? 'do_uong') === 'nguyen_lieu'); ?>
            <section class="card <?= $editIsNL ? 'card-nl' : 'card-du' ?>">
                <h3 class="card-title <?= $editIsNL ? 'card-title-nl' : '' ?>">
                    Sửa danh mục <?= $editIsNL ? 'nguyên liệu' : 'đồ uống' ?> #<?= (int)$editDM['MaDM'] ?>
                </h3>
                <form method="POST" action="Categories.php" class="form-stack">
                    <input type="hidden" name="MaDM" value="<?= (int)$editDM['MaDM'] ?>">
                    <input type="hidden" name="LoaiDM" value="<?= htmlspecialchars($editIsNL ? 'nguyen_lieu' : 'do_uong') ?>">
                    <input type="text" name="TenDM" required value="<?= htmlspecialchars((string)$editDM['TenDM']) ?>">
                   <input type="number" name="MucToiThieu" min="0" placeholder="Mức tối thiểu (báo sắp hết)" value="<?= htmlspecialchars((string)($editKho['MucToiThieu'] ?? '5')) ?>">
                    <div class="form-actions">
                        <button type="submit" name="update_dm" class="btn <?= $editIsNL ? 'btn-nl' : 'btn-du' ?>">Cập nhật danh mục</button>
                        <a href="Categories.php" class="btn btn-cancel">Hủy</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <!-- 1. DANH MỤC ĐỒ UỐNG -->
        <section class="card card-du">
            <h3 class="card-title">Danh mục đồ uống</h3>
            <form method="POST" action="Categories.php" class="form-stack" style="margin-bottom: 16px;">
                <input type="hidden" name="LoaiDM" value="do_uong">
                <div class="form-row-2">
                    <input type="text" name="TenDM" placeholder="Tên danh mục đồ uống (VD: Trà sữa)" required>
                    
                </div>
                <div class="form-actions">
                    <button type="submit" name="add_dm" class="btn btn-du">+ Thêm danh mục đồ uống</button>
                </div>
            </form>

            <div class="table-wrap">
                <table class="table-du">
                    <thead>
                        <tr>
                            <th>Mã</th>
                            <th>Tên danh mục</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($dsDMDoUong)): ?>
                            <?php foreach ($dsDMDoUong as $row): ?>
                            <tr>
                                <td>#<?= (int)$row['MaDM'] ?></td>
                                <td><strong><?= htmlspecialchars((string)$row['TenDM']) ?></strong></td>
                                <td style="white-space: nowrap;">
                                    <a href="Categories.php?edit_dm=<?= (int)$row['MaDM'] ?>" class="btn-sm btn-edit">Sửa</a>
                                    <a href="Categories.php?delete_dm=<?= (int)$row['MaDM'] ?>" class="btn-sm btn-del" onclick="return confirm('Xóa danh mục đồ uống này?')">Xóa</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="empty-row">Chưa có danh mục đồ uống nào.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- 2. DANH MỤC NGUYÊN LIỆU -->
        <section class="card card-nl">
            <h3 class="card-title card-title-nl">Danh mục nguyên liệu</h3>
            <form method="POST" action="Categories.php" class="form-stack" style="margin-bottom: 16px;">
                <input type="hidden" name="LoaiDM" value="nguyen_lieu">
                <div class="form-row-2">
                    <input type="text" name="TenDM" placeholder="Tên danh mục nguyên liệu (VD: Topping & Trân châu)" required>
                   
                </div>
                <div class="form-actions">
                    <button type="submit" name="add_dm" class="btn btn-nl">+ Thêm danh mục nguyên liệu</button>
                </div>
            </form>

            <div class="table-wrap">
                <table class="table-nl">
                    <thead>
                        <tr>
                            <th>Mã</th>
                            <th>Tên danh mục</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($dsDMNguyenLieu)): ?>
                            <?php foreach ($dsDMNguyenLieu as $row): ?>
                            <tr>
                                <td>#<?= (int)$row['MaDM'] ?></td>
                                <td><strong><?= htmlspecialchars((string)$row['TenDM']) ?></strong></td>
                                <td style="white-space: nowrap;">
                                    <a href="Categories.php?edit_dm=<?= (int)$row['MaDM'] ?>" class="btn-sm btn-edit">Sửa</a>
                                    <a href="Categories.php?delete_dm=<?= (int)$row['MaDM'] ?>" class="btn-sm btn-del" onclick="return confirm('Xóa danh mục nguyên liệu này?')">Xóa</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="empty-row">Chưa có danh mục nguyên liệu nào.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- CỘT PHẢI: KHO HÀNG -->
    <div>
        <section class="card card-kho">
            <h3 class="card-title card-title-kho"><?= $editKho ? 'Cập nhật kho #' . (int)$editKho['MaKho'] : 'Nhập / Thêm mặt hàng kho' ?></h3>
            <form method="POST" action="Categories.php" class="form-stack">
                <input type="hidden" name="MaKho" value="<?= htmlspecialchars((string)($editKho['MaKho'] ?? '')) ?>">
                <input type="text" name="TenMatHang" placeholder="Tên nguyên liệu / mặt hàng trong kho (VD: Trân châu đen)" required value="<?= htmlspecialchars((string)($editKho['TenMatHang'] ?? '')) ?>">
                <div class="form-row-2">
                    <select name="MaDM_Kho">
    <option value="">-- Chọn danh mục (Đồ uống / Nguyên liệu) --</option>
    
    <?php if (!empty($dsDMDoUong)): ?>
        <optgroup label="Danh mục đồ uống">
            <?php foreach ($dsDMDoUong as $dm): ?>
                <?php $selectedDM = (int)($editKho['MaDM'] ?? 0) === (int)$dm['MaDM']; ?>
                <option value="<?= (int)$dm['MaDM'] ?>" <?= $selectedDM ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string)$dm['TenDM']) ?>
                </option>
            <?php endforeach; ?>
        </optgroup>
    <?php endif; ?>

    <?php if (!empty($dsDMNguyenLieu)): ?>
        <optgroup label="Danh mục nguyên liệu">
            <?php foreach ($dsDMNguyenLieu as $dm): ?>
                <?php $selectedDM = (int)($editKho['MaDM'] ?? 0) === (int)$dm['MaDM']; ?>
                <option value="<?= (int)$dm['MaDM'] ?>" <?= $selectedDM ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string)$dm['TenDM']) ?>
                </option>
            <?php endforeach; ?>
        </optgroup>
    <?php endif; ?>
</select>
                    <input type="number" name="SoLuong" min="0" placeholder="Số lượng tồn" required value="<?= htmlspecialchars((string)($editKho['SoLuong'] ?? '0')) ?>">
                </div>
                <div class="form-row-2">
                    <input type="text" name="DonVi" placeholder="Đơn vị (VD: Kg, Gói, Chai)" value="<?= htmlspecialchars((string)($editKho['DonVi'] ?? 'Phần')) ?>">
                    <input type="text" name="GhiChu" placeholder="Ghi chú lô hàng / hạn dùng" value="<?= htmlspecialchars((string)($editKho['GhiChu'] ?? '')) ?>">
                </div>
                <div class="form-actions">
                    <?php if ($editKho): ?>
                        <button type="submit" name="save_kho" class="btn btn-kho">Lưu cập nhật kho</button>
                        <a href="Categories.php" class="btn btn-cancel">Hủy</a>
                    <?php else: ?>
                        <button type="submit" name="save_kho" class="btn btn-kho">+ Thêm vào kho</button>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card card-kho">
            <h3 class="card-title card-title-kho">Danh sách tồn kho</h3>
            <div style="margin-bottom: 10px;">
  <input
    type="text"
    id="searchKhoInput"
    placeholder="Tìm tên mặt hàng hoặc danh mục..."
    style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13.5px;"
  >
</div>
            <div class="table-wrap">
                <table class="table-kho">
                    <thead>
                        <tr>
                            <th>Mặt hàng</th>
                            <th>Danh mục NL</th>
                            <th>Tồn</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($dsKho)): ?>
                            <?php foreach ($dsKho as $kho): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars((string)$kho['TenMatHang']) ?></strong>
                                    <?php if (!empty($kho['GhiChu'])): ?>
                                        <div style="font-size: 12px; color: #64748b;"><?= htmlspecialchars((string)$kho['GhiChu']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars((string)($kho['TenDM'] ?? 'Chung')) ?></td>
                                <td><?= (int)($kho['SoLuong'] ?? 0) ?> <?= htmlspecialchars((string)($kho['DonVi'] ?? 'Phần')) ?></td>
                                <?php
  $sl  = (int)($kho['SoLuong'] ?? 0);
  $min = (int)($kho['MucToiThieu'] ?? 5);
  if ($sl <= 0) {
      $statusText = 'Hết hàng';
      $statusClass = 'status-out';
  } elseif ($sl <= $min) {
      $statusText = 'Sắp hết';
      $statusClass = 'status-low';
  } else {
      $statusText = 'Đủ hàng';
      $statusClass = 'status-ok';
  }
?>
<td><span class="status-badge <?= $statusClass ?>"><?= $statusText ?></span></td>
                                <td style="white-space: nowrap;">
                                    <a href="Categories.php?edit_kho=<?= (int)$kho['MaKho'] ?>" class="btn-sm btn-edit">Sửa</a>
                                    <a href="Categories.php?delete_kho=<?= (int)$kho['MaKho'] ?>" class="btn-sm btn-del" onclick="return confirm('Xóa mặt hàng kho này?')">Xóa</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="empty-row">Chưa có mặt hàng nào trong kho.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

    </main>
  </div>
  <script>
document.addEventListener('DOMContentLoaded', function () {
  const input = document.getElementById('searchKhoInput');
  const table = document.querySelector('.table-kho');
  if (!input || !table) return;

  input.addEventListener('input', function () {
    const keyword = this.value.trim().toLowerCase();
    const rows = table.querySelectorAll('tbody tr');

    rows.forEach(function (row) {
      if (row.querySelector('.empty-row')) return;
      const text = row.textContent.toLowerCase();
      row.style.display = text.includes(keyword) ? '' : 'none';
    });
  });
});
</script>
</body>
</html>