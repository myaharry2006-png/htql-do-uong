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

$stmt = $conn->prepare("DELETE FROM doduong WHERE MaDoUong = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: index.php");
    exit;
} else {
    echo "Lỗi xóa đồ uống: " . htmlspecialchars($stmt->error);
}