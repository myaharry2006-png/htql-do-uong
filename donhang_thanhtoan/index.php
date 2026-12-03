
<?php
require_once "ketnoi.php";

$sql = "SELECT * FROM douong ORDER BY id DESC";
$result = $conn->query($sql);

if (!$result) {
    die("Loi truy van: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý cửa hàng đồ uống</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h1>QUẢN LÝ CỬA HÀNG ĐỒ UỐNG</h1>

    <div class="toolbar">
        <form action="timkiem.php" method="GET">
            <input type="text" name="keyword"
                   placeholder="Nhập mã hoặc tên đồ uống">
            <button type="submit">Tìm kiếm</button>
        </form>

        <a href="them.php" class="btn-add">
            + Thêm đồ uống
        </a>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Mã đồ uống</th>
                <th>Tên đồ uống</th>
                <th>Giá bán</th>
                <th>Số lượng</th>
                <th>Danh mục</th>
                <th>Thao tác</th>
            </tr>
        </thead>

        <tbody>
        <?php while ($row = $result->fetch_assoc()) { ?>
            <tr>
                <td><?= htmlspecialchars($row['id']) ?></td>
                <td><?= htmlspecialchars($row['ma_do_uong']) ?></td>
                <td><?= htmlspecialchars($row['ten_do_uong']) ?></td>
                <td><?= number_format($row['gia']) ?> VNĐ</td>
                <td><?= htmlspecialchars($row['so_luong']) ?></td>
                <td><?= htmlspecialchars($row['danh_muc']) ?></td>
                <td>
                    <a class="btn-edit"
                       href="sua.php?id=<?= $row['id'] ?>">
                       Sửa
                    </a>

                    <form action="xoa.php" method="POST"
                          class="delete-form"
                          onsubmit="return confirm('Bạn có chắc muốn xóa?')">
                        <input type="hidden" name="id"
                               value="<?= $row['id'] ?>">
                        <button class="btn-delete" type="submit">
                            Xóa
                        </button>
                    </form>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>

    <p class="footer">Hệ thống quản lý cửa hàng đồ uống</p>
</div>

</body>
</html>

<?php $conn->close(); ?>
