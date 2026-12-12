
<?php
session_start();
require_once "../config/database.php";

$maDon = filter_var(
    $_POST['MaDon'] ?? null,
    FILTER_VALIDATE_INT
);

$phuongThuc = $_POST['PhuongThuc'] ?? '';

if (!$maDon ||
    !in_array($phuongThuc, ['Tiền mặt', 'Chuyển khoản'], true)) {
    die("Thông tin thanh toán không hợp lệ.");
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT * FROM DONHANG
         WHERE MaDon = ? FOR UPDATE"
    );
    $stmt->execute([$maDon]);
    $don = $stmt->fetch();

    if (!$don || $don['TrangThai'] !== 'Chờ thanh toán') {
        throw new Exception("Đơn hàng không thể thanh toán.");
    }

    // Lưu thanh toán
    $stmt = $pdo->prepare(
        "INSERT INTO THANHTOAN
         (MaDon, PhuongThuc, SoTien, TrangThai)
         VALUES (?, ?, ?, 'Thành công')"
    );

    $stmt->execute([
        $maDon,
        $phuongThuc,
        $don['TongTien']
    ]);

    // Cập nhật đơn hàng
    $stmt = $pdo->prepare(
        "UPDATE DONHANG
         SET TrangThai = 'Đã thanh toán'
         WHERE MaDon = ?"
    );

    $stmt->execute([$maDon]);

    // Tạo hóa đơn
    $soHoaDon = 'HD' . date('YmdHis') . $maDon;

    $stmt = $pdo->prepare(
        "INSERT INTO HOADON (MaDon, SoHoaDon)
         VALUES (?, ?)"
    );

    $stmt->execute([$maDon, $soHoaDon]);

    $pdo->commit();

    header(
        "Location:../invoices/chitiethoadon.php?id=" . $maDon
    );
    exit;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("Lỗi thanh toán: " .
        htmlspecialchars($e->getMessage()));
}
?>
