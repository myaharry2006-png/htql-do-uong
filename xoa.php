
<?php
require_once "ketnoi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" ||
    !isset($_POST["id"]) ||
    !ctype_digit($_POST["id"])) {
    die("Yeu cau khong hop le!");
}

$id = (int)$_POST["id"];

$stmt = $conn->prepare("DELETE FROM douong WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: index.php");
    exit;
}

die("Loi xoa du lieu: " . $stmt->error);
?>
