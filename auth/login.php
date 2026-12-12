<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['user'])) {
    header('Location: ../index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenDangNhap = trim($_POST['TenDangNhap'] ?? '');
    $matKhau = $_POST['MatKhau'] ?? '';

    if ($tenDangNhap === '' || $matKhau === '') {
        $error = 'Vui lòng nhập tên đăng nhập và mật khẩu.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT MaNV, HoTen, TenDangNhap, MatKhau, VaiTro
             FROM NHANVIEN WHERE TenDangNhap = ? LIMIT 1'
        );
        $stmt->execute([$tenDangNhap]);
        $user = $stmt->fetch();

        if ($user && password_verify($matKhau, $user['MatKhau'])) {
            session_regenerate_id(true);
            unset($user['MatKhau']);
            $_SESSION['user'] = $user;
            header('Location: ../index.php');
            exit;
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập - Tiệm Trà Mơ</title>
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body.login-page {
      background-color: #f4f1ea;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }

    .login-wrapper {
      display: flex;
      width: 900px;
      max-width: 95%;
      min-height: 540px;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
    }

    /* Cột trái - Tông xanh đen */
    .login-left {
      flex: 1;
      background-color: #1c2833;
      color: #ffffff;
      padding: 40px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .brand-name {
      font-size: 16px;
      font-weight: 700;
      letter-spacing: 1px;
      color: #e5e7eb;
    }

    .slogan {
      font-size: 26px;
      line-height: 1.3;
      margin-top: 20px;
      font-weight: 600;
    }

    .sub-slogan {
      font-size: 13px;
      color: #9ca3af;
      margin-top: 10px;
      line-height: 1.5;
    }

    .illustration-box {
      background-color: #3f473e;
      border-radius: 12px;
      padding: 30px 20px;
      display: flex;
      justify-content: center;
      align-items: flex-end;
      gap: 15px;
      margin: 30px 0;
      height: 160px;
    }

    .shape { width: 55px; border-radius: 8px; }
    .shape-1 { height: 75px; background-color: #c69c6d; }
    .shape-2 { height: 100px; background-color: #7d4928; }
    .shape-3 { height: 65px; background-color: #a6b858; }

    .footer-tags {
      font-size: 11px;
      color: #9ca3af;
      letter-spacing: 0.5px;
    }

    /* Cột phải - Tông kem & Nâu đất */
    .login-right {
      flex: 1.1;
      background-color: #faf8f5;
      padding: 50px 45px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .login-right h2 {
      font-size: 24px;
      color: #1f2937;
      margin-bottom: 6px;
    }

    .subtitle {
      font-size: 13px;
      color: #6b7280;
      margin-bottom: 25px;
    }

    .alert {
      background-color: #fee2e2;
      color: #991b1b;
      padding: 10px 14px;
      border-radius: 6px;
      font-size: 13px;
      margin-bottom: 16px;
      border: 1px solid #fecaca;
    }

    .form-group {
      margin-bottom: 18px;
    }

    .form-group label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: #374151;
      margin-bottom: 6px;
    }

    .form-group input {
      width: 100%;
      padding: 11px 14px;
      border: 1px solid #e5e7eb;
      border-radius: 6px;
      background-color: #ffffff;
      font-size: 14px;
      outline: none;
    }

    .form-group input:focus {
      border-color: #844522;
    }

    .btn-login {
      width: 100%;
      padding: 12px;
      background-color: #844522;
      color: #ffffff;
      border: none;
      border-radius: 6px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 8px;
    }

    .btn-login:hover {
      background-color: #6b3619;
    }

    .note {
      text-align: center;
      font-size: 12px;
      color: #6b7280;
      margin-top: 20px;
    }
  </style>
</head>
<body class="login-page">
  <main class="login-wrapper">
    <!-- Cột trái -->
    <div class="login-left">
      <div>
        <div class="brand-name">TIỆM TRÀ MƠ</div>
        <h1 class="slogan">Mỗi ngày một hương vị<br>đầy cảm hứng.</h1>
        <p class="sub-slogan">Hệ thống quản lý cửa hàng đồ uống đơn giản, trực quan và hiệu quả.</p>
      </div>

      <div style="margin: 25px 0; text-align: center;">
  <label for="upload-banner" style="cursor: pointer; display: block;" title="Bấm để chọn ảnh">
    <img id="preview-banner" src="../assets/drink-banner.jpg" alt="Bấm để chọn ảnh"
         style="width: 100%; height: 180px; object-fit: cover; border-radius: 12px;">
  </label>
  <input type="file" id="upload-banner" accept="image/*" style="display: none;">
</div>

      <div class="footer-tags">ĐỒ UỐNG THÀNH PHẨM • ĐƠN HÀNG • DOANH THU</div>
    </div>

    <!-- Cột phải -->
    <div class="login-right">
      <h2>Chào mừng trở lại!</h2>
      <p class="subtitle">Đăng nhập để tiếp tục quản lý cửa hàng</p>

      <?php if ($error): ?>
        <div class="alert"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post">
        <div class="form-group">
          <label>Tên đăng nhập</label>
          <input name="TenDangNhap" type="text" required autocomplete="username"
                 placeholder="Nhập tên đăng nhập"
                 value="<?= htmlspecialchars($_POST['TenDangNhap'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label>Mật khẩu</label>
          <input name="MatKhau" type="password" required autocomplete="current-password"
                 placeholder="••••••••••">
        </div>

        <button type="submit" class="btn-login">ĐĂNG NHẬP</button>
      </form>

      <p class="note">Bạn chưa có tài khoản? Liên hệ quản trị viên.</p>
    </div>
  </main>
  <script>
  const input = document.getElementById('upload-banner');
  const preview = document.getElementById('preview-banner');

  // Giữ lại ảnh đã chọn nếu lỡ bấm F5 tải lại trang
  const savedImg = localStorage.getItem('login_banner');
  if (savedImg) preview.src = savedImg;

  input.addEventListener('change', function () {
    const file = this.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = function (e) {
        preview.src = e.target.result;
        localStorage.setItem('login_banner', e.target.result);
      };
      reader.readAsDataURL(file);
    }
  });
</script>
</body>
</html>