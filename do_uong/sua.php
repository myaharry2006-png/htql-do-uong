<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/ketnoi.php';
}

$id = (int)($_GET['id'] ?? $_GET['MaDoUong'] ?? $_POST['MaDoUong'] ?? 0);
if ($id <= 0) {
    header("Location: index.php");
    exit;
}

$thongbao = "";

// Lấy danh sách danh mục
$dsDanhMuc = [];
$resDM = $conn->query("SELECT * FROM danhmuc ORDER BY MaDM ASC");
if ($resDM) {
    while ($dm = $resDM->fetch_assoc()) {
        $dsDanhMuc[] = $dm;
    }
}

// Lấy thông tin đồ uống từ bảng doduong
$stmtGet = $conn->prepare("SELECT * FROM doduong WHERE MaDoUong = ? LIMIT 1");
$stmtGet->bind_param("i", $id);
$stmtGet->execute();
$resGet = $stmtGet->get_result();
$doUong = $resGet ? $resGet->fetch_assoc() : null;

if (!$doUong) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $maDM = (int)($_POST["MaDM"] ?? 0);
    $tenDoUong = trim($_POST["TenDoUong"] ?? "");
    $moTa = trim($_POST["MoTa"] ?? "");
    $donGia = $_POST["DonGia"] ?? "";
    $donViTinh = trim($_POST["DonViTinh"] ?? "");
    $hinhAnh = trim($_POST["HinhAnh"] ?? "");
    $trangThai = trim($_POST["TrangThai"] ?? "Đang bán");

    if ($maDM <= 0 || $tenDoUong === "" || $donGia === "" || $donViTinh === "" || $trangThai === "") {
        $thongbao = "Vui lòng nhập đầy đủ danh mục, tên đồ uống, đơn giá, đơn vị tính và trạng thái!";
    } elseif (!is_numeric($donGia) || (float)$donGia < 0) {
        $thongbao = "Đơn giá không hợp lệ!";
    } else {
        $giaNum = (float)$donGia;
        $moTaVal = ($moTa === "") ? null : $moTa;
        $hinhAnhVal = ($hinhAnh === "") ? null : $hinhAnh;

        $stmtUpd = $conn->prepare(
            "UPDATE doduong
             SET MaDM = ?, TenDoUong = ?, MoTa = ?, DonGia = ?, DonViTinh = ?, HinhAnh = ?, TrangThai = ?
             WHERE MaDoUong = ?"
        );
        $stmtUpd->bind_param(
            "issdsssi",
            $maDM,
            $tenDoUong,
            $moTaVal,
            $giaNum,
            $donViTinh,
            $hinhAnhVal,
            $trangThai,
            $id
        );

        if ($stmtUpd->execute()) {
            header("Location: index.php");
            exit;
        } else {
            $thongbao = "Lỗi cập nhật: " . $stmtUpd->error;
        }
    }

    $doUong["MaDM"] = $maDM;
    $doUong["TenDoUong"] = $tenDoUong;
    $doUong["MoTa"] = $moTa;
    $doUong["DonGia"] = $donGia;
    $doUong["DonViTinh"] = $donViTinh;
    $doUong["HinhAnh"] = $hinhAnh;
    $doUong["TrangThai"] = $trangThai;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa đồ uống</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .field-group { margin-bottom: 14px; }
        .field-group label { display: block; font-weight: 600; margin-bottom: 6px; }
        .field-group input, .field-group select { width: 100%; padding: 8px 10px; box-sizing: border-box; }
        .error { color: #c0392b; font-weight: 600; }
    </style>
</head>
<body>
<div class="form-container">
    <h2>SỬA ĐỒ UỐNG (#<?= htmlspecialchars((string)$id) ?>)</h2>

    <?php if ($thongbao !== ""): ?>
        <p class="error"><?= htmlspecialchars($thongbao) ?></p>
    <?php endif; ?>

    <form method="POST" action="sua.php?id=<?= $id ?>">
        <input type="hidden" name="MaDoUong" value="<?= $id ?>">

        <div class="field-group">
            <label>Danh mục</label>
            <select name="MaDM" required>
                <option value="">-- Chọn danh mục --</option>
                <?php foreach ($dsDanhMuc as $dm): ?>
                    <?php $idDM = (int)($dm['MaDM'] ?? 0); ?>
                    <?php $tenDM = $dm['TenDM'] ?? $dm['TenDanhMuc'] ?? ('Danh mục #' . $idDM); ?>
                    <option value="<?= $idDM ?>" <?= ((int)($doUong['MaDM'] ?? 0) === $idDM) ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$tenDM) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field-group">
            <label>Tên đồ uống</label>
            <input type="text" name="TenDoUong" value="<?= htmlspecialchars((string)($doUong['TenDoUong'] ?? '')) ?>" required>
        </div>

        <div class="field-group">
            <label>Mô tả</label>
            <input type="text" name="MoTa" value="<?= htmlspecialchars((string)($doUong['MoTa'] ?? '')) ?>">
        </div>

        <div class="field-group">
            <label>Đơn giá (VNĐ)</label>
            <input type="number" name="DonGia" min="0" step="100" value="<?= htmlspecialchars((string)($doUong['DonGia'] ?? 0)) ?>" required>
        </div>

        <div class="field-group">
            <label>Đơn vị tính</label>
            <input type="text" name="DonViTinh" value="<?= htmlspecialchars((string)($doUong['DonViTinh'] ?? 'Ly')) ?>" required>
        </div>

        <div class="field-group">
            <label>Hình ảnh</label>
            <input type="text" name="HinhAnh" value="<?= htmlspecialchars((string)($doUong['HinhAnh'] ?? '')) ?>">
        </div>

        <div class="field-group">
            <label>Trạng thái</label>
            <?php $ttHienTai = (string)($doUong['TrangThai'] ?? 'Đang bán'); ?>
            <select name="TrangThai">
                <option value="Đang bán" <?= $ttHienTai === 'Đang bán' ? 'selected' : '' ?>>Đang bán</option>
                <option value="Hết hàng" <?= $ttHienTai === 'Hết hàng' ? 'selected' : '' ?>>Hết hàng</option>
                <option value="Ngừng bán" <?= $ttHienTai === 'Ngừng bán' ? 'selected' : '' ?>>Ngừng bán</option>
            </select>
        </div>

        <button type="submit">Cập nhật</button>
        <a href="index.php" class="btn-back">Quay lại</a>
    </form>
</div>
</body>
</html>