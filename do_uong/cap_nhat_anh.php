<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/ketnoi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Phương thức không hợp lệ']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0 || empty($_FILES['anh']['name'])) {
    echo json_encode(['ok' => false, 'msg' => 'Thiếu mã đồ uống hoặc file ảnh']);
    exit;
}

if ($_FILES['anh']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['ok' => false, 'msg' => 'Lỗi tải file']);
    exit;
}

$ext = strtolower(pathinfo($_FILES['anh']['name'], PATHINFO_EXTENSION));
$cho_phep = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
if (!in_array($ext, $cho_phep, true)) {
    echo json_encode(['ok' => false, 'msg' => 'Chỉ nhận file ảnh jpg, jpeg, png, webp, gif']);
    exit;
}

$thu_muc = __DIR__ . '/../assets/images/';
if (!is_dir($thu_muc)) {
    mkdir($thu_muc, 0777, true);
}

$ten_file = 'douong_' . $id . '_' . time() . '.' . $ext;
$dich = $thu_muc . $ten_file;

if (!move_uploaded_file($_FILES['anh']['tmp_name'], $dich)) {
    echo json_encode(['ok' => false, 'msg' => 'Không lưu được ảnh vào thư mục']);
    exit;
}

$db = $conn ?? ($connect ?? null);
if (!$db) {
    echo json_encode(['ok' => false, 'msg' => 'Không tìm thấy biến kết nối CSDL trong ketnoi.php']);
    exit;
}

$stmt = $db->prepare("UPDATE doduong SET HinhAnh = ? WHERE MaDoUong = ?");
if (!$stmt) {
    echo json_encode(['ok' => false, 'msg' => 'Lỗi SQL: ' . $db->error]);
    exit;
}
$stmt->bind_param("si", $ten_file, $id);
$stmt->execute();

echo json_encode([
    'ok' => true,
    'url' => '../assets/images/' . $ten_file . '?v=' . time()
]);