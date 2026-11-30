
<?php
require_once "ketnoi.php";

$keyword = trim($_GET["keyword"] ?? "");

$stmt = $conn->prepare(
    "SELECT * FROM douong
     WHERE ma_do_uong LIKE ? OR ten_do_uong LIKE ?
     ORDER BY id DESC"
);

$search = "%" . $keyword . "%";
$stmt->bind_param("ss", $search, $search);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tìm kiếm đồ uống</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h1>KẾT QUẢ TÌM KIẾM ĐỒ UỐNG</h1>

    <form action="timkiem.php" method="GET">
        <input type="text" name="keyword"
            value="<?= htmlspecialchars($keyword) ?>"
            placeholder="Nhập mã hoặc tên đồ uống">
        <button type="submit">Tìm kiếm</button>
        <a href="index.php" class="btn-back">Quay lại</a>
    </form>

    <table>
        <tr>
            <th>ID</th>
            <th>Mã đồ uống</th>
            <th>Tên đồ uống</th>
            <th>Giá bán</th>
            <th>Số lượng</th>
            <th>Danh mục</th>
        </tr>

        <?php if ($result->num_rows > 0) { ?>
            <?php while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?= htmlspecialchars($row['id']) ?></td>
                    <td><?= htmlspecialchars($row['ma_do_uong']) ?></td>
                    <td><?= htmlspecialchars($row['ten_do_uong']) ?></td>
                    <td><?= number_format($row['gia']) ?> VNĐ</td>
                    <td><?= htmlspecialchars($row['so_luong']) ?></td>
                    <td><?= htmlspecialchars($row['danh_muc']) ?></td>
                </tr>
            <?php } ?>
        <?php } else { ?>
            <tr>
                <td colspan="6">Không tìm thấy đồ uống phù hợp!</td>
            </tr>
        <?php } ?>
    </table>
</div>
</body>
</html>
