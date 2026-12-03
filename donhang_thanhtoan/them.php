
<?php
require_once "ketnoi.php";

$thongbao = "";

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
        $thongbao = "Giá và số lượng không hợp lệ!";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO douong
            (ma_do_uong, ten_do_uong, gia, so_luong, danh_muc)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param("ssdis",
            $ma, $ten, $gia, $soluong, $danhmuc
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
</head>
<body>
<div class="form-container">
    <h2>THÊM ĐỒ UỐNG</h2>

    <p class="error"><?= htmlspecialchars($thongbao) ?></p>

    <form method="POST">
        <label>Mã đồ uống</label>
        <input type="text" name="ma_do_uong" required>

        <label>Tên đồ uống</label>
        <input type="text" name="ten_do_uong" required>

        <label>Giá bán (VNĐ)</label>
        <input type="number" name="gia" min="0"
               step="0.01" required>

        <label>Số lượng</label>
        <input type="number" name="so_luong" min="0" required>

        <label>Danh mục</label>
        <input type="text" name="danh_muc" required>

        <button type="submit">Lưu đồ uống</button>
        <a href="index.php" class="btn-back">Quay lại</a>
    </form>
</div>
</body>
</html>
