
<?php
require_once "ketnoi.php";

if (!isset($_GET["id"]) || !ctype_digit($_GET["id"])) {
    die("ID khong hop le!");
}

$id = (int)$_GET["id"];
$thongbao = "";

$stmt = $conn->prepare("SELECT * FROM douong WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    die("Khong tim thay do uong!");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ma = trim($_POST["ma_do_uong"]);
    $ten = trim($_POST["ten_do_uong"]);
    $gia = $_POST["gia"];
    $soluong = $_POST["so_luong"];
    $danhmuc = trim($_POST["danh_muc"]);

    if ($ma == "" || $ten == "" || $gia == "" ||
        $soluong == "" || $danhmuc == "") {
        $thongbao = "Vui lòng nhập đầy đủ thông tin!";
    } elseif (!is_numeric($gia) || $gia < 0 ||
              !ctype_digit($soluong) || $soluong < 0) {
        $thongbao = "Giá hoặc số lượng không hợp lệ!";
    } else {
        $update = $conn->prepare(
            "UPDATE douong SET
            ma_do_uong=?, ten_do_uong=?, gia=?,
            so_luong=?, danh_muc=?
            WHERE id=?"
        );

        $update->bind_param(
            "ssdisi", $ma, $ten, $gia,
            $soluong, $danhmuc, $id
        );

        if ($update->execute()) {
            header("Location: index.php");
            exit;
        } else {
            $thongbao = "Lỗi cập nhật: " . $update->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa đồ uống</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="form-container">
    <h2>CẬP NHẬT ĐỒ UỐNG</h2>

    <p class="error"><?= htmlspecialchars($thongbao) ?></p>

    <form method="POST">
        <label>Mã đồ uống</label>
        <input name="ma_do_uong" required
            value="<?= htmlspecialchars($row['ma_do_uong']) ?>">

        <label>Tên đồ uống</label>
        <input name="ten_do_uong" required
            value="<?= htmlspecialchars($row['ten_do_uong']) ?>">

        <label>Giá bán</label>
        <input type="number" name="gia" min="0" step="0.01"
            required value="<?= htmlspecialchars($row['gia']) ?>">

        <label>Số lượng</label>
        <input type="number" name="so_luong" min="0"
            required value="<?= htmlspecialchars($row['so_luong']) ?>">

        <label>Danh mục</label>
        <input name="danh_muc" required
            value="<?= htmlspecialchars($row['danh_muc']) ?>">

        <button type="submit">Cập nhật</button>
        <a href="index.php" class="btn-back">Quay lại</a>
    </form>
</div>
</body>
</html>
