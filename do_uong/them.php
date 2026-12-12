<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/ketnoi.php';
}

$thongbao = "";

// 1. Danh sách danh mục lấy từ bảng danhmuc
$dsDanhMuc = [];
$resDM = $conn->query("SELECT * FROM danhmuc ORDER BY MaDM ASC");
if ($resDM) {
    while ($dm = $resDM->fetch_assoc()) {
        $dsDanhMuc[] = $dm;
    }
}

// 2. Danh sách tên đồ uống gợi ý + tên có sẵn trong bảng doduong
$dsTenGoiY = [
    "Cà phê đen đá",
    "Cà phê sữa đá",
    "Bạc xỉu",
    "Trà đào cam sả",
    "Trà vải",
    "Trà sữa trân châu đường đen",
    "Hồng trà sữa",
    "Nước ép cam",
    "Nước ép dứa",
    "Nước suối đóng chai"
];
$resTen = $conn->query("SELECT DISTINCT TenDoUong FROM doduong WHERE TenDoUong IS NOT NULL AND TenDoUong <> '' ORDER BY TenDoUong ASC");
if ($resTen) {
    while ($r = $resTen->fetch_assoc()) {
        $dsTenGoiY[] = $r["TenDoUong"];
    }
}
$dsTenGoiY = array_values(array_unique($dsTenGoiY));

// 3. Danh sách mô tả gợi ý
$dsMoTaGoiY = [
    "Đậm vị cà phê truyền thống, thơm nhẹ",
    "Vị ngọt béo hài hòa, dễ uống",
    "Thanh mát, chua ngọt tự nhiên",
    "Thơm mùi trà, topping dai giòn",
    "Giải khát mát lạnh, ít ngọt"
];

// 4. Danh sách đơn giá gợi ý (VNĐ)
$dsGiaGoiY = [15000, 20000, 25000, 29000, 30000, 35000, 39000, 45000, 50000];

// 5. Danh sách đơn vị tính
$dsDonVi = ["Ly", "Chai", "Lon", "Phần", "Bình", "Hộp"];

// 6. Danh sách ảnh có sẵn trong các thư mục ảnh
$dsHinhAnh = [];
foreach ([__DIR__ . "/../assets/images", __DIR__ . "/../assets", __DIR__ . "/assets", __DIR__ . "/images"] as $dir) {
    if (is_dir($dir)) {
        foreach (glob($dir . "/*.{jpg,jpeg,png,webp,gif,JPG,JPEG,PNG,WEBP,GIF}", GLOB_BRACE) as $file) {
            $dsHinhAnh[] = basename($file);
        }
    }
}
$dsHinhAnh = array_values(array_unique($dsHinhAnh));

// 7. Danh sách trạng thái
$dsTrangThai = ["Đang bán", "Hết hàng", "Ngừng bán"];

// Giá trị hiện tại khi submit / render
$maDMChon = (int)($_POST["MaDM_select"] ?? 0);
$maDMTay = (int)($_POST["MaDM_input"] ?? 0);
$maDM = $maDMTay > 0 ? $maDMTay : $maDMChon;

$tenChon = trim($_POST["TenDoUong_select"] ?? "");
$tenTay = trim($_POST["TenDoUong_input"] ?? "");
$tenDoUong = $tenTay !== "" ? $tenTay : $tenChon;

$moTaChon = trim($_POST["MoTa_select"] ?? "");
$moTaTay = trim($_POST["MoTa_input"] ?? "");
$moTa = $moTaTay !== "" ? $moTaTay : $moTaChon;

$giaChon = trim($_POST["DonGia_select"] ?? "");
$giaTay = trim($_POST["DonGia_input"] ?? "");
$donGia = $giaTay !== "" ? $giaTay : $giaChon;

$donViChon = trim($_POST["DonViTinh_select"] ?? "Ly");
$donViTay = trim($_POST["DonViTinh_input"] ?? "");
$donViTinh = $donViTay !== "" ? $donViTay : $donViChon;

$anhChon = trim($_POST["HinhAnh_select"] ?? "");
$anhTay = trim($_POST["HinhAnh_input"] ?? "");
$hinhAnh = $anhTay !== "" ? $anhTay : $anhChon;

$trangThaiChon = trim($_POST["TrangThai_select"] ?? "Đang bán");
$trangThaiTay = trim($_POST["TrangThai_input"] ?? "");
$trangThai = $trangThaiTay !== "" ? $trangThaiTay : $trangThaiChon;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($maDM <= 0 || $tenDoUong === "" || $donGia === "" || $donViTinh === "" || $trangThai === "") {
        $thongbao = "Vui lòng chọn hoặc nhập đầy đủ Danh mục, Tên đồ uống, Đơn giá, Đơn vị tính và Trạng thái!";
    } elseif (!is_numeric($donGia) || (float)$donGia < 0) {
        $thongbao = "Đơn giá không hợp lệ!";
    } else {
        $giaNum = (float)$donGia;
        $moTaVal = ($moTa === "") ? null : $moTa;
        $hinhAnhVal = ($hinhAnh === "") ? null : $hinhAnh;

        $stmt = $conn->prepare(
            "INSERT INTO doduong (MaDM, TenDoUong, MoTa, DonGia, DonViTinh, HinhAnh, TrangThai)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "issdsss",
            $maDM,
            $tenDoUong,
            $moTaVal,
            $giaNum,
            $donViTinh,
            $hinhAnhVal,
            $trangThai
        );

        if ($stmt->execute()) {
            header("Location: index.php");
            exit;
        } else {
            $thongbao = "Lỗi thêm: " . $stmt->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm đồ uống</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .field-group { margin-bottom: 14px; }
        .field-group label { display: block; font-weight: 600; margin-bottom: 6px; }
        .field-group select, .field-group input { width: 100%; padding: 8px 10px; box-sizing: border-box; margin-bottom: 6px; }
        .error { color: #c0392b; font-weight: 600; }
    </style>
</head>
<body>
<div class="form-container">
    <h2>THÊM ĐỒ UỐNG</h2>

    <?php if ($thongbao !== ""): ?>
        <p class="error"><?= htmlspecialchars($thongbao) ?></p>
    <?php endif; ?>

    <form method="POST">
        <!-- 1. Danh mục -->
        <div class="field-group">
            <label>Danh mục</label>
            <select name="MaDM_select">
                <option value="">-- Chọn danh mục --</option>
                <?php foreach ($dsDanhMuc as $dm): ?>
                    <?php $idDM = (int)($dm['MaDM'] ?? 0); ?>
                    <?php $tenDM = $dm['TenDM'] ?? $dm['TenDanhMuc'] ?? ('Danh mục #' . $idDM); ?>
                    <option value="<?= $idDM ?>" <?= $maDMChon === $idDM ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$tenDM) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="MaDM_input" min="1" value="<?= $maDMTay > 0 ? htmlspecialchars((string)$maDMTay) : '' ?>" placeholder="Hoặc nhập mã danh mục (nếu không chọn ở trên)">
        </div>

        <!-- 2. Tên đồ uống -->
        <div class="field-group">
            <label>Tên đồ uống</label>
            <select name="TenDoUong_select">
                <option value="">-- Chọn tên đồ uống --</option>
                <?php foreach ($dsTenGoiY as $ten): ?>
                    <option value="<?= htmlspecialchars($ten) ?>" <?= $tenChon === $ten ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ten) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="TenDoUong_input" value="<?= htmlspecialchars($tenTay) ?>" placeholder="Hoặc nhập tên đồ uống mới">
        </div>

        <!-- 3. Mô tả -->
        <div class="field-group">
            <label>Mô tả</label>
            <select name="MoTa_select">
                <option value="">-- Chọn mô tả gợi ý --</option>
                <?php foreach ($dsMoTaGoiY as $mt): ?>
                    <option value="<?= htmlspecialchars($mt) ?>" <?= $moTaChon === $mt ? 'selected' : '' ?>>
                        <?= htmlspecialchars($mt) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="MoTa_input" value="<?= htmlspecialchars($moTaTay) ?>" placeholder="Hoặc nhập mô tả riêng (không bắt buộc)">
        </div>

        <!-- 4. Đơn giá -->
        <div class="field-group">
            <label>Đơn giá (VNĐ)</label>
            <select name="DonGia_select">
                <option value="">-- Chọn mức giá --</option>
                <?php foreach ($dsGiaGoiY as $gia): ?>
                    <option value="<?= $gia ?>" <?= $giaChon === (string)$gia ? 'selected' : '' ?>>
                        <?= number_format($gia, 0, ',', '.') ?> đ
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="DonGia_input" min="0" step="100" value="<?= htmlspecialchars($giaTay) ?>" placeholder="Hoặc nhập giá bán khác (VNĐ)">
        </div>

        <!-- 5. Đơn vị tính -->
        <div class="field-group">
            <label>Đơn vị tính</label>
            <select name="DonViTinh_select">
                <?php foreach ($dsDonVi as $dv): ?>
                    <option value="<?= htmlspecialchars($dv) ?>" <?= $donViChon === $dv ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dv) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="DonViTinh_input" value="<?= htmlspecialchars($donViTay) ?>" placeholder="Hoặc nhập đơn vị khác">
        </div>

        <!-- 6. Hình ảnh -->
        <div class="field-group">
            <label>Hình ảnh</label>
            <select name="HinhAnh_select">
                <option value="">-- Chọn file ảnh có sẵn --</option>
                <?php foreach ($dsHinhAnh as $img): ?>
                    <option value="<?= htmlspecialchars($img) ?>" <?= $anhChon === $img ? 'selected' : '' ?>>
                        <?= htmlspecialchars($img) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="HinhAnh_input" value="<?= htmlspecialchars($anhTay) ?>" placeholder="Hoặc nhập tên file ảnh (VD: caphe.jpg)">
        </div>

        <!-- 7. Trạng thái -->
        <div class="field-group">
            <label>Trạng thái</label>
            <select name="TrangThai_select">
                <?php foreach ($dsTrangThai as $tt): ?>
                    <option value="<?= htmlspecialchars($tt) ?>" <?= $trangThaiChon === $tt ? 'selected' : '' ?>>
                        <?= htmlspecialchars($tt) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="TrangThai_input" value="<?= htmlspecialchars($trangThaiTay) ?>" placeholder="Hoặc nhập trạng thái khác">
        </div>

        <button type="submit">Lưu đồ uống</button>
        <a href="index.php" class="btn-back">Quay lại</a>
    </form>
</div>
</body>
</html>