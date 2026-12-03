<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/ketnoi.php';
}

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
    <title>Quản lý cửa hàng đồ uống</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .page-wrap { max-width: 1150px; margin: 24px auto; padding: 20px; background: #fff; border-radius: 8px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; flex-wrap: wrap; }
        .search-form { display: flex; gap: 8px; align-items: center; }
        .search-form select { padding: 8px 12px; min-width: 220px; border-radius: 5px; border: 1px solid #ccc; }
        .btn-add, .btn-edit, .btn-del, .btn-search {
            display: inline-block; padding: 7px 12px; text-decoration: none; border-radius: 5px; font-size: 14px; border: none; cursor: pointer;
        }
        .btn-add { background: #6f472b; color: #fff; font-weight: 600; }
        .btn-search { background: #6f472b; color: #fff; }
        .btn-edit { background: #2980b9; color: #fff; }
        .btn-del { background: #c0392b; color: #fff; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 10px 12px; text-align: left; vertical-align: middle; }
        th { background: #6f472b; color: #fff; }
        tr:nth-child(even) { background: #faf7f4; }
        .actions { white-space: nowrap; }
    </style>
</head>
<body>
<div class="page-wrap">
    <h2 style="text-align:center; color:#6f472b; margin-top:0;">QUẢN LÝ CỬA HÀNG ĐỒ UỐNG</h2>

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

    <table>
        <thead>
            <tr>
                <th>Mã đồ uống</th>
                <th>Danh mục</th>
                <th>Tên đồ uống</th>
                <th>Mô tả</th>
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
                        <td><?= htmlspecialchars((string)($row['MoTa'] ?? '')) ?></td>
                        <td><?= number_format((float)($row['DonGia'] ?? 0), 0, ',', '.') ?> đ</td>
                        <td><?= htmlspecialchars((string)($row['DonViTinh'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($row['HinhAnh'] ?? '')) ?></td>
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
</body>
</html>