
<?php
session_start();
require_once "../config/database.php";

// Chỉ nhận dữ liệu POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: danhsachdonhang.php");
    exit;
}

$maDon = filter_var(
    $_POST['MaDon'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$maDon) {
    die("Mã đơn hàng không hợp lệ.");
}

try {
    $pdo->beginTransaction();

    // Kiểm tra và khóa đơn hàng
    $stmt = $pdo->prepare(
        "SELECT MaDon, TrangThai
         FROM DONHANG
         WHERE MaDon = ?
         FOR UPDATE"
    );

    $stmt->execute([$maDon]);
    $don = $stmt->fetch();

    if (!$don) {
        throw new Exception("Không tìm thấy đơn hàng.");
    }

    // Chỉ hủy đơn đang chờ thanh toán
    if ($don['TrangThai'] !== 'Chờ thanh toán') {
        throw new Exception(
            "Đơn hàng không thể hủy hoặc đã được xử lý."
        );
    }

    // Kiểm tra giao dịch thanh toán thành công
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM THANHTOAN
         WHERE MaDon = ?
         AND TrangThai = 'Thành công'"
    );

    $stmt->execute([$maDon]);

    if ($stmt->fetchColumn() > 0) {
        throw new Exception(
            "Đơn hàng đã thanh toán, không thể hủy."
        );
    }

    // Cập nhật trạng thái đơn hàng
    $stmt = $pdo->prepare(
        "UPDATE DONHANG
         SET TrangThai = 'Đã hủy'
         WHERE MaDon = ?"
    );

    $stmt->execute([$maDon]);

    $pdo->commit();

    echo "<script>
        alert('Hủy đơn hàng thành công!');
        window.location.href = 'danhsachdonhang.php';
    </script>";

    exit;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "<script>
        alert(" . json_encode($e->getMessage()) . ");
        window.location.href = 'danhsachdonhang.php';
    </script>";

    exit;
}
?>
