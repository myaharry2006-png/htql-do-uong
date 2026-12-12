<?php
session_start();

// Kiểm tra đăng nhập & quyền Admin
$user = $_SESSION['user'] ?? null;
$role = $user['VaiTro'] ?? ($_SESSION['role'] ?? '');
if (!$user || $role !== 'Admin') {
    header('Location: ../index.php');
    exit;
}

// Kết nối CSDL (nếu file kết nối của bạn tên khác db.php thì sửa lại tên file ở dòng dưới)
require_once dirname(__DIR__) . '/config/database.php';

$thongBao = '';
$loaiTB = 'success';

// Xử lý Thêm / Sửa / Xóa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $hoTen = trim($_POST['HoTen'] ?? '');
        $gioiTinh = trim($_POST['GioiTinh'] ?? '');
        $sdt = trim($_POST['SDT'] ?? '');
        $email = trim($_POST['Email'] ?? '');
        $tenDN = trim($_POST['TenDangNhap'] ?? '');
        $matKhau = $_POST['MatKhau'] ?? '';
        $vaiTro = $_POST['VaiTro'] ?? 'Staff';

        if ($hoTen === '' || $tenDN === '' || $matKhau === '') {
            $thongBao = 'Vui lòng nhập đầy đủ Họ tên, Tên đăng nhập và Mật khẩu.';
            $loaiTB = 'error';
        } else {
            // Kiểm tra trùng tên đăng nhập
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM nhanvien WHERE TenDangNhap = ?");
            $stmt->execute([$tenDN]);
            if ($stmt->fetchColumn() > 0) {
                $thongBao = 'Tên đăng nhập đã tồn tại!';
                $loaiTB = 'error';
            } else {
                $hash = password_hash($matKhau, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO nhanvien (HoTen, GioiTinh, SDT, Email, TenDangNhap, MatKhau, VaiTro) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $hoTen,
                    $gioiTinh !== '' ? $gioiTinh : null,
                    $sdt !== '' ? $sdt : null,
                    $email !== '' ? $email : null,
                    $tenDN,
                    $hash,
                    $vaiTro
                ]);
                $thongBao = 'Thêm tài khoản thành công!';
            }
        }
    } elseif ($action === 'edit') {
        $maNV = (int)($_POST['MaNV'] ?? 0);
        $hoTen = trim($_POST['HoTen'] ?? '');
        $gioiTinh = trim($_POST['GioiTinh'] ?? '');
        $sdt = trim($_POST['SDT'] ?? '');
        $email = trim($_POST['Email'] ?? '');
        $vaiTro = $_POST['VaiTro'] ?? 'Staff';
        $matKhauMoi = $_POST['MatKhau'] ?? '';

        if ($maNV > 0 && $hoTen !== '') {
            if ($matKhauMoi !== '') {
                $hash = password_hash($matKhauMoi, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE nhanvien SET HoTen = ?, GioiTinh = ?, SDT = ?, Email = ?, VaiTro = ?, MatKhau = ? WHERE MaNV = ?");
                $stmt->execute([
                    $hoTen,
                    $gioiTinh !== '' ? $gioiTinh : null,
                    $sdt !== '' ? $sdt : null,
                    $email !== '' ? $email : null,
                    $vaiTro,
                    $hash,
                    $maNV
                ]);
            } else {
                $stmt = $pdo->prepare("UPDATE nhanvien SET HoTen = ?, GioiTinh = ?, SDT = ?, Email = ?, VaiTro = ? WHERE MaNV = ?");
                $stmt->execute([
                    $hoTen,
                    $gioiTinh !== '' ? $gioiTinh : null,
                    $sdt !== '' ? $sdt : null,
                    $email !== '' ? $email : null,
                    $vaiTro,
                    $maNV
                ]);
            }
            $thongBao = 'Cập nhật tài khoản thành công!';
        }
    } elseif ($action === 'delete') {
        $maNV = (int)($_POST['MaNV'] ?? 0);
        $currentId = (int)($user['MaNV'] ?? 0);
        if ($maNV === $currentId) {
            $thongBao = 'Không thể tự xóa tài khoản đang đăng nhập!';
            $loaiTB = 'error';
        } elseif ($maNV > 0) {
            $stmt = $pdo->prepare("DELETE FROM nhanvien WHERE MaNV = ?");
            $stmt->execute([$maNV]);
            $thongBao = 'Đã xóa tài khoản!';
        }
    }
}

// Lấy thông tin tài khoản cần sửa (nếu có)
$editUser = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM nhanvien WHERE MaNV = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editUser = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Lấy danh sách tài khoản
$dsNhanVien = $pdo->query("SELECT * FROM nhanvien ORDER BY MaNV ASC")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Quản lý tài khoản - Tiệm Trà Mơ';
$currentMenu = 'Quản lý tài khoản';
require_once dirname(__DIR__) . '/config/layout_header.php';
?>

<style>
    .acc-wrap { padding: 20px; }
    .acc-grid { display: grid; grid-template-columns: 340px 1fr; gap: 20px; align-items: start; }
    .acc-card { background: #fff; border-radius: 10px; padding: 18px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    .acc-card h3 { margin: 0 0 14px; font-size: 17px; color: #1e3a5f; }
    .form-group { margin-bottom: 12px; }
    .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #333; }
    .form-group input, .form-group select { width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; box-sizing: border-box; }
    .btn-save { width: 100%; padding: 10px; background: #1e3a5f; color: #fff; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
    .btn-save:hover { background: #162c47; }
    .btn-cancel { display: block; text-align: center; margin-top: 8px; padding: 8px; background: #e2e8f0; color: #333; border-radius: 6px; text-decoration: none; font-size: 14px; }
    .acc-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .acc-table th, .acc-table td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; text-align: left; }
    .acc-table th { background: #1e3a5f; color: #fff; }
    .badge { padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: 600; background: #e0f2fe; color: #0369a1; }
    .btn-edit { padding: 4px 10px; background: #0284c7; color: #fff; border-radius: 4px; text-decoration: none; font-size: 12px; }
    .btn-del { padding: 4px 10px; background: #dc2626; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; }
    .alert { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
    .alert.success { background: #dcfce7; color: #166534; }
    .alert.error { background: #fee2e2; color: #991b1b; }
</style>

<div class="acc-wrap">
    <h2 style="margin: 0 0 16px; color: #1e3a5f;">Quản lý tài khoản nhân viên</h2>

    <?php if ($thongBao !== ''): ?>
        <div class="alert <?= $loaiTB ?>"><?= htmlspecialchars($thongBao) ?></div>
    <?php endif; ?>

    <div class="acc-grid">
        <!-- Form Thêm / Sửa -->
        <div class="acc-card">
            <h3><?= $editUser ? 'Sửa tài khoản #' . $editUser['MaNV'] : 'Thêm tài khoản mới' ?></h3>
            <form method="POST">
                <input type="hidden" name="action" value="<?= $editUser ? 'edit' : 'add' ?>">
                <?php if ($editUser): ?>
                    <input type="hidden" name="MaNV" value="<?= $editUser['MaNV'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Họ và tên *</label>
                    <input type="text" name="HoTen" required value="<?= htmlspecialchars($editUser['HoTen'] ?? '') ?>">
                </div>

                <?php if (!$editUser): ?>
                <div class="form-group">
                    <label>Tên đăng nhập *</label>
                    <input type="text" name="TenDangNhap" required>
                </div>
                <?php endif; ?>

                <div class="form-group">
                    <label><?= $editUser ? 'Mật khẩu mới (để trống nếu không đổi)' : 'Mật khẩu *' ?></label>
                    <input type="password" name="MatKhau" <?= $editUser ? '' : 'required' ?>>
                </div>

                <div class="form-group">
                    <label>Vai trò</label>
                    <?php $curRole = $editUser['VaiTro'] ?? 'Staff'; ?>
                    <select name="VaiTro">
                        <option value="Admin" <?= $curRole === 'Admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="Manager" <?= $curRole === 'Manager' ? 'selected' : '' ?>>Manager</option>
                        <option value="Staff" <?= $curRole === 'Staff' ? 'selected' : '' ?>>Staff</option>
                        <option value="Warehouse Staff" <?= $curRole === 'Warehouse Staff' ? 'selected' : '' ?>>Warehouse Staff</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Giới tính</label>
                    <?php $curSex = $editUser['GioiTinh'] ?? ''; ?>
                    <select name="GioiTinh">
                        <option value="">-- Chọn --</option>
                        <option value="Nam" <?= $curSex === 'Nam' ? 'selected' : '' ?>>Nam</option>
                        <option value="Nữ" <?= $curSex === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input type="text" name="SDT" value="<?= htmlspecialchars($editUser['SDT'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="Email" value="<?= htmlspecialchars($editUser['Email'] ?? '') ?>">
                </div>

                <button type="submit" class="btn-save"><?= $editUser ? 'Lưu thay đổi' : '+ Thêm tài khoản' ?></button>
                <?php if ($editUser): ?>
                    <a href="users.php" class="btn-cancel">Hủy sửa</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Bảng danh sách -->
        <div class="acc-card">
            <h3>Danh sách tài khoản (<?= count($dsNhanVien) ?>)</h3>
            <table class="acc-table">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Họ tên</th>
                        <th>Tên đăng nhập</th>
                        <th>Vai trò</th>
                        <th>SĐT</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dsNhanVien as $nv): ?>
                    <tr>
                        <td>#<?= $nv['MaNV'] ?></td>
                        <td><?= htmlspecialchars($nv['HoTen']) ?></td>
                        <td><?= htmlspecialchars($nv['TenDangNhap']) ?></td>
                        <td><span class="badge"><?= htmlspecialchars($nv['VaiTro']) ?></span></td>
                        <td><?= htmlspecialchars($nv['SDT'] ?? '-') ?></td>
                        <td>
                            <a class="btn-edit" href="users.php?edit=<?= $nv['MaNV'] ?>">Sửa</a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Xóa tài khoản này?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="MaNV" value="<?= $nv['MaNV'] ?>">
                                <button type="submit" class="btn-del">Xóa</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>