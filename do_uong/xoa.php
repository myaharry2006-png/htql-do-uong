<?php
require_once __DIR__ . '/../config/database.php';
if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/ketnoi.php';
}

$id = (int)($_GET['id'] ?? $_GET['MaDoUong'] ?? $_POST['id'] ?? $_POST['MaDoUong'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Kiểm tra xem đồ uống đã có trong chi tiết đơn hàng chưa
$checkStmt = $conn->prepare("SELECT COUNT(*) FROM chitietdonhang WHERE MaDoUong = ?");
$checkStmt->bind_param("i", $id);
$checkStmt->execute();
$checkStmt->bind_result($count);
$checkStmt->fetch();
$checkStmt->close();

if ($count > 0) {
    // Nếu đã có trong đơn hàng -> Chuyển sang Ngừng bán
    $stmt = $conn->prepare("UPDATE doduong SET TrangThai = 'Ngừng bán' WHERE MaDoUong = ?");
} else {
    // Nếu chưa từng bán -> Xóa hẳn khỏi database
    $stmt = $conn->prepare("DELETE FROM doduong WHERE MaDoUong = ?");
}
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: index.php");
    exit;
} else {
    echo "Lỗi xóa đồ uống: " . htmlspecialchars($stmt->error);
}