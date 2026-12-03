<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/ketnoi.php';
}

// Lấy danh sách đồ uống để đưa vào ô xổ xuống
$dsDoUongChon = [];
$resDS = $conn->query("SELECT MaDoUong, TenDoUong FROM doduong ORDER BY TenDoUong ASC");
if ($resDS) {
    while ($item = $resDS->fetch_assoc()) {
        $dsDoUongChon[] = $item;
    }
}

$q = trim($_GET['q'] ?? $_GET['tukhoa'] ?? $_GET['keyword'] ?? '');

$rows = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    if (ctype_digit($q)) {
        $ma = (int)$q;
        $stmt = $conn->prepare(
            "SELECT MaDoUong, MaDM, TenDoUong, MoTa, DonGia, DonViTinh, HinhAnh, TrangThai
             FROM doduong
             WHERE MaDoUong = ? OR TenDoUong LIKE ? OR MoTa LIKE ?
             ORDER BY MaDoUong DESC"
        );
        $stmt->bind_param("iss", $ma, $like, $like);
    } else {
        $stmt = $conn->prepare(
            "SELECT MaDoUong, MaDM, TenDoUong, MoTa, DonGia, DonViTinh, HinhAnh, TrangThai
             FROM doduong
             WHERE TenDoUong LIKE ? OR MoTa LIKE ?
             ORDER BY MaDoUong DESC"
        );
        $stmt->bind_param("ss", $like, $like);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
} else {
    $res = $conn->query(
        "SELECT MaDoUong, MaDM, TenDoUong, MoTa, DonGia, DonViTinh, HinhAnh, TrangThai
         FROM doduong
         ORDER BY MaDoUong DESC"
    );
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kết quả tìm kiếm đồ uống</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .page-wrap { max-width: 1100px; margin: 24px auto; padding: 20px; background: #fff; border-radius: 8px; }
        .search-bar { display: flex; gap: 8px; margin-bottom: 18px; flex-wrap: wrap; align-items: center; }
        .search-bar select { padding: 8px 12px; min-width: 240px; }
        .btn-search, .btn-back { padding: 8px 14px; border-radius: 5px; text-decoration: none; border: none; cursor: pointer; font-size: 14px; }
        .btn-search { background: #6f472b; color: #fff; }
        .btn-back { background: #666; color: #fff; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 10px 12px; text-align: center; }
        th { background: #6f472b; color: #fff; }
        tr:nth-child(even) { background: #faf7f4; }
    </style>
</head>
<body>
<div class="page-wrap">
    <h2 style="text-align:center; color:#6f472b; margin-top:0;">KẾT QUẢ TÌM KIẾM ĐỒ UỐNG</h2>

    <form action="timkiem.php" method="GET" class="search-bar">
        <select name="q">
            <option value="">-- Tất cả đồ uống --</option>
            <?php foreach ($dsDoUongChon as $du): ?>
                <?php $tenDU = (string)($du['TenDoUong'] ?? ''); ?>
                <?php $maDU = (string)($du['MaDoUong'] ?? ''); ?>
                <option value="<?= htmlspecialchars($tenDU) ?>" <?= ($q === $tenDU || $q === $maDU) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($tenDU) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-search">Tìm kiếm</button>
        <a href="index.php" class="btn-back">Quay lại</a>
    </form>

    <table>
        <thead>
            <tr>
                <th>Mã đồ uống</th>
                <th>Mã danh mục</th>
                <th>Tên đồ uống</th>
                <th>Đơn giá</th>
                <th>Đơn vị tính</th>
                <th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)($row['MaDoUong'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($row['MaDM'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($row['TenDoUong'] ?? '')) ?></td>
                        <td><?= number_format((float)($row['DonGia'] ?? 0), 0, ',', '.') ?> đ</td>
                        <td><?= htmlspecialchars((string)($row['DonViTinh'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($row['TrangThai'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">Không tìm thấy đồ uống phù hợp!</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>