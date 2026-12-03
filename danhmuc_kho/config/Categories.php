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

$loginPath = file_exists(__DIR__ . '/../auth/login.php')
    ? '../auth/login.php'
    : '../../auth/login.php';

$logoutPath = file_exists(__DIR__ . '/../auth/logout.php')
    ? '../auth/logout.php'
    : '../../auth/logout.php';

$homePath = file_exists(__DIR__ . '/../index.php')
    ? '../index.php'
    : '../../index.php';

$drinksPath = file_exists(__DIR__ . '/../../do_uong/index.php')
    ? '../../do_uong/index.php'
    : '../do_uong/index.php';

if (!isset($_SESSION['user'])) {
    header('Location: ' . $loginPath);
    exit;
}

$error = '';
$success = '';

// Đảm bảo bảng kho tồn tại (nếu chưa có trong CSDL qlcuahang)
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
    // Bỏ qua nếu không có quyền tạo bảng hoặc bảng đã có cấu trúc riêng
}

if (isset($_GET['msg'])) {
    $messages = [
        'dm_added'   => 'Đã thêm danh mục mới thành công!',
        'dm_updated' => 'Đã cập nhật danh mục thành công!',
        'dm_deleted' => 'Đã xóa danh mục thành công!',
        'kho_saved'  => 'Đã lưu thông tin kho hàng thành công!',
        'kho_deleted'=> 'Đã xóa mục kho hàng thành công!',
    ];
    $success = $messages[$_GET['msg']] ?? '';
}

// ==================== DANH MỤC ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_dm'])) {
    $tenDM = trim($_POST['TenDM'] ?? '');
    $moTa  = trim($_POST['MoTa'] ?? '');

    if ($tenDM === '') {
        $error = 'Vui lòng nhập tên danh mục!';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO DANHMUC (TenDM, MoTa) VALUES (?, ?)');
            $stmt->execute([$tenDM, $moTa !== '' ? $moTa : null]);
            header('Location: Categories.php?msg=dm_added');
            exit;
        } catch (PDOException $e) {
            $error = 'Tên danh mục đã tồn tại hoặc lỗi dữ liệu!';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_dm'])) {
    $maDM  = (int)($_POST['MaDM'] ?? 0);
    $tenDM = trim($_POST['TenDM'] ?? '');
    $moTa  = trim($_POST['MoTa'] ?? '');

    if ($maDM <= 0 || $tenDM === '') {
        $error = 'Vui lòng nhập đầy đủ tên danh mục!';
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE DANHMUC SET TenDM = ?, MoTa = ? WHERE MaDM = ?');
            $stmt->execute([$tenDM, $moTa !== '' ? $moTa : null, $maDM]);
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
        $stmt = $pdo->prepare('SELECT MaDM, TenDM, MoTa FROM DANHMUC WHERE MaDM = ? LIMIT 1');
        $stmt->execute([$editId]);
        $editDM = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

$dsDanhMuc = $pdo->query('SELECT MaDM, TenDM, MoTa FROM DANHMUC ORDER BY MaDM DESC')->fetchAll(PDO::FETCH_ASSOC);

// ==================== KHO HÀNG ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_kho'])) {
    $maKho      = (int)($_POST['MaKho'] ?? 0);
    $tenMatHang = trim($_POST['TenMatHang'] ?? '');
    $maDM       = (int)($_POST['MaDM_Kho'] ?? 0);
    $soLuong    = (int)($_POST['SoLuong'] ?? 0);
    $donVi      = trim($_POST['DonVi'] ?? 'Phần');
    $ghiChu     = trim($_POST['GhiChu'] ?? '');

    if ($tenMatHang === '') {
        $error = 'Vui lòng nhập tên mặt hàng trong kho!';
    } elseif ($soLuong < 0) {
        $error = 'Số lượng tồn kho không được nhỏ hơn 0!';
    } else {
        try {
            if ($maKho > 0) {
                $stmt = $pdo->prepare('UPDATE kho SET TenMatHang = ?, MaDM = ?, SoLuong = ?, DonVi = ?, GhiChu = ? WHERE MaKho = ?');
                $stmt->execute([
                    $tenMatHang,
                    $maDM > 0 ? $maDM : null,
                    $soLuong,
                    $donVi !== '' ? $donVi : 'Phần',
                    $ghiChu !== '' ? $ghiChu : null,
                    $maKho
                ]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO kho (TenMatHang, MaDM, SoLuong, DonVi, GhiChu) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([
                    $tenMatHang,
                    $maDM > 0 ? $maDM : null,
                    $soLuong,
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

$tongDanhMuc = count($dsDanhMuc);
$tongMatHangKho = count($dsKho);
$tongTonKho = 0;
foreach ($dsKho as $item) {
    $tongTonKho += (int)($item['SoLuong'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý danh mục & kho - QLCuaHang</title>
    <style>
        :root {
            --bg: #f1f5f9;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #0284c7;
            --teal: #0d9488;
            --border: #e2e8f0;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
        }
        .topbar {
            background: linear-gradient(90deg, #0f172a 0%, #0369a1 55%, #0d9488 100%);
            color: #fff;
            padding: 14px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            box-shadow: 0 4px 14px rgba(2, 132, 199, 0.2);
        }
        .brand {
            font-size: 18px;
            font-weight: 700;
        }
        .nav-links {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }
        .nav-links a {
            color: #f8fafc;
            text-decoration: none;
            padding: 7px 13px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            background: rgba(255, 255, 255, 0.12);
            transition: all 0.2s ease;
        }
        .nav-links a:hover,
        .nav-links a.active {
            background: #ffffff;
            color: #0369a1;
            font-weight: 600;
        }
        .nav-links a.logout {
            background: rgba(239, 68, 68, 0.25);
            color: #fee2e2;
        }
        .nav-links a.logout:hover {
            background: #ef4444;
            color: #fff;
        }
        .container {
            max-width: 1160px;
            margin: 24px auto;
            padding: 0 16px 40px;
        }
        .header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }
        .header-row h2 {
            margin: 0;
            font-size: 24px;
        }
        .badges {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .badge {
            color: #fff;
            padding: 8px 15px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }
        .badge-blue { background: linear-gradient(135deg, #0284c7, #0ea5e9); }
        .badge-teal { background: linear-gradient(135deg, #0d9488, #14b8a6); }
        .badge-indigo { background: linear-gradient(135deg, #4f46e5, #6366f1); }
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-weight: 600;
            font-size: 14px;
        }
        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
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
            background: var(--card);
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
            border: 1px solid var(--border);
            margin-bottom: 20px;
        }
        .card-title {
            margin: 0 0 14px;
            font-size: 17px;
            font-weight: 700;
            color: #0369a1;
        }
        .card-title-kho {
            color: #0f766e;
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
        input[type="text"],
        input[type="number"],
        select {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid #cbd5e1;
            border-radius: 9px;
            font-size: 14px;
            background: #fff;
            outline: none;
        }
        input:focus, select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
        }
        .form-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn {
            border: none;
            border-radius: 9px;
            padding: 9px 15px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-add { background: linear-gradient(135deg, #0284c7, #0ea5e9); color: #fff; }
        .btn-kho { background: linear-gradient(135deg, #0d9488, #14b8a6); color: #fff; }
        .btn-cancel { background: #e2e8f0; color: #334155; }
        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }
        thead th {
            background: linear-gradient(90deg, #0284c7, #0369a1);
            color: #fff;
            text-align: left;
            padding: 10px 12px;
        }
        .table-kho thead th {
            background: linear-gradient(90deg, #0f766e, #0d9488);
        }
        tbody td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }
        tbody tr:nth-child(even) { background: #f8fafc; }
        tbody tr:hover { background: #e0f2fe; }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
        }
        .btn-edit { background: #fef3c7; color: #b45309; }
        .btn-del { background: #fee2e2; color: #b91c1c; }
        .empty-row { text-align: center; color: var(--muted); padding: 18px !important; }
        @media (max-width: 900px) {
            .two-col { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand">QLCuaHang · Danh mục & Kho</div>
        <nav class="nav-links">
            <a href="<?= htmlspecialchars($homePath) ?>">Trang chủ</a>
            <a href="<?= htmlspecialchars($drinksPath) ?>">Quản lý đồ uống</a>
            <a href="Categories.php" class="active">Danh mục & kho</a>
            <a href="<?= htmlspecialchars($logoutPath) ?>" class="logout">Đăng xuất</a>
        </nav>
    </header>

    <main class="container">
        <div class="header-row">
            <h2>Quản lý danh mục & kho hàng</h2>
            <div class="badges">
                <span class="badge badge-blue"><?= $tongDanhMuc ?> danh mục</span>
                <span class="badge badge-teal"><?= $tongMatHangKho ?> mặt hàng kho</span>
                <span class="badge badge-indigo">Tổng tồn: <?= $tongTonKho ?></span>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="two-col">
            <!-- CỘT DANH MỤC -->
            <div>
                <section class="card">
                    <h3 class="card-title"><?= $editDM ? 'Sửa danh mục #' . (int)$editDM['MaDM'] : 'Thêm danh mục' ?></h3>
                    <form method="POST" action="Categories.php" class="form-stack">
                        <input type="hidden" name="MaDM" value="<?= htmlspecialchars((string)($editDM['MaDM'] ?? '')) ?>">
                        <input type="text" name="TenDM" placeholder="Tên danh mục (VD: Trà sữa)" required value="<?= htmlspecialchars((string)($editDM['TenDM'] ?? '')) ?>">
                        <input type="text" name="MoTa" placeholder="Mô tả danh mục" value="<?= htmlspecialchars((string)($editDM['MoTa'] ?? '')) ?>">
                        <div class="form-actions">
                            <?php if ($editDM): ?>
                                <button type="submit" name="update_dm" class="btn btn-add">Cập nhật danh mục</button>
                                <a href="Categories.php" class="btn btn-cancel">Hủy</a>
                            <?php else: ?>
                                <button type="submit" name="add_dm" class="btn btn-add">+ Thêm danh mục</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

                <section class="card">
                    <h3 class="card-title">Danh sách danh mục</h3>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Mã</th>
                                    <th>Tên danh mục</th>
                                    <th>Mô tả</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($dsDanhMuc)): ?>
                                    <?php foreach ($dsDanhMuc as $row): ?>
                                    <tr>
                                        <td>#<?= (int)$row['MaDM'] ?></td>
                                        <td><strong><?= htmlspecialchars((string)$row['TenDM']) ?></strong></td>
                                        <td><?= htmlspecialchars((string)($row['MoTa'] ?? '')) ?></td>
                                        <td style="white-space: nowrap;">
                                            <a href="Categories.php?edit_dm=<?= (int)$row['MaDM'] ?>" class="btn-sm btn-edit">Sửa</a>
                                            <a href="Categories.php?delete_dm=<?= (int)$row['MaDM'] ?>" class="btn-sm btn-del" onclick="return confirm('Xóa danh mục này?')">Xóa</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="empty-row">Chưa có danh mục nào.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <!-- CỘT KHO HÀNG -->
            <div>
                <section class="card">
                    <h3 class="card-title card-title-kho"><?= $editKho ? 'Cập nhật kho #' . (int)$editKho['MaKho'] : 'Nhập / Thêm mặt hàng kho' ?></h3>
                    <form method="POST" action="Categories.php" class="form-stack">
                        <input type="hidden" name="MaKho" value="<?= htmlspecialchars((string)($editKho['MaKho'] ?? '')) ?>">
                        <input type="text" name="TenMatHang" placeholder="Tên nguyên liệu / mặt hàng trong kho (VD: Trân châu đen)" required value="<?= htmlspecialchars((string)($editKho['TenMatHang'] ?? '')) ?>">
                        <div class="form-row-2">
                            <select name="MaDM_Kho">
                                <option value="">-- Chọn danh mục --</option>
                                <?php foreach ($dsDanhMuc as $dm): ?>
                                    <?php $selectedDM = (int)($editKho['MaDM'] ?? 0) === (int)$dm['MaDM']; ?>
                                    <option value="<?= (int)$dm['MaDM'] ?>" <?= $selectedDM ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string)$dm['TenDM']) ?>
                                    </option>
                                <?php endforeach; ?>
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

                <section class="card">
                    <h3 class="card-title card-title-kho">Danh sách tồn kho</h3>
                    <div class="table-wrap">
                        <table class="table-kho">
                            <thead>
                                <tr>
                                    <th>Mặt hàng</th>
                                    <th>Danh mục</th>
                                    <th>Tồn</th>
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
                                        <td><strong><?= (int)$kho['SoLuong'] ?></strong> <?= htmlspecialchars((string)($kho['DonVi'] ?? '')) ?></td>
                                        <td style="white-space: nowrap;">
                                            <a href="Categories.php?edit_kho=<?= (int)$kho['MaKho'] ?>" class="btn-sm btn-edit">Sửa</a>
                                            <a href="Categories.php?delete_kho=<?= (int)$kho['MaKho'] ?>" class="btn-sm btn-del" onclick="return confirm('Xóa mục kho này?')">Xóa</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="empty-row">Chưa có mặt hàng nào trong kho.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </main>
</body>
</html>