
<?php
session_start();
require_once "../config/database.php";

$donTam = $_SESSION['don_hang_tam'] ?? null;

// Kiểm tra nhân viên đăng nhập
$maNV = $_SESSION['MaNV']
    ?? $_SESSION['user_id']
    ?? ($_SESSION['user']['MaNV'] ?? null)
    ?? ($_SESSION['user']['id'] ?? null)
    ?? ($_SESSION['user']['MaNhanVien'] ?? null)
    ?? 1;

if (!$maNV || !$donTam) {
    die("Phiên làm việc không hợp lệ. Vui lòng tạo lại đơn.");
}

try {
    $pdo->beginTransaction();

    $tongTien = 0;
    $chiTietMoi = [];

    // Kiểm tra lại giá và trạng thái đồ uống
    foreach ($donTam['ChiTiet'] as $item) {

        $stmt = $pdo->prepare(
            "SELECT MaDoUong, DonGia, TenDoUong
             FROM DODUONG
             WHERE MaDoUong = ? AND TrangThai = 'Đang bán'
             FOR UPDATE"
        );

        $stmt->execute([$item['MaDoUong']]);
        $drink = $stmt->fetch();

        if (!$drink) {
            throw new Exception("Một đồ uống đã ngừng bán.");
        }

        $thanhTien = $drink['DonGia'] * $item['SoLuong'];
        $tongTien += $thanhTien;

        $chiTietMoi[] = [
            'MaDoUong' => $drink['MaDoUong'],
            'DonGia' => $drink['DonGia'],
            'SoLuong' => $item['SoLuong'],
            'ThanhTien' => $thanhTien
        ];
    }

    // Kiểm tra nhân viên
    $stmt = $pdo->prepare(
        "SELECT MaNV FROM NHANVIEN WHERE MaNV = ?"
    );
    $stmt->execute([$maNV]);

    if (!$stmt->fetch()) {
        throw new Exception("Không tìm thấy nhân viên.");
    }

    // Tạo đơn hàng
    $stmt = $pdo->prepare(
        "INSERT INTO DONHANG
         (MaNV, MaKH, TongTien, TrangThai, GhiChu)
         VALUES (?, ?, ?, 'Chờ thanh toán', ?)"
    );

    $stmt->execute([
        $maNV,
        $donTam['MaKH'],
        $tongTien,
        $donTam['GhiChu']
    ]);

    $maDon = $pdo->lastInsertId();

    // Lưu chi tiết đơn hàng
    $stmt = $pdo->prepare(
        "INSERT INTO CHITIETDONHANG
         (MaDon, MaDoUong, SoLuong, DonGiaBan, ThanhTien)
         VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($chiTietMoi as $item) {
        $stmt->execute([
            $maDon,
            $item['MaDoUong'],
            $item['SoLuong'],
            $item['DonGia'],
            $item['ThanhTien']
        ]);
    }

    $pdo->commit();

    unset($_SESSION['don_hang_tam']);

    header("Location:../payments/thanhtoan.php?id=" . $maDon);
    exit;

} catch (Exception $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("Lỗi tạo đơn hàng: " .
        htmlspecialchars($e->getMessage()));
}
?>
