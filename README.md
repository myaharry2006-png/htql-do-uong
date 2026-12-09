# HỆ THỐNG QUẢN LÝ ĐỒ UỐNG (HTQL ĐỒ UỐNG)

## 1. Giới thiệu dự án

Hệ thống quản lý đồ uống là ứng dụng hỗ trợ quản lý thực đơn, danh mục đồ uống, kho/nguyên liệu, đơn hàng, thanh toán, hóa đơn và thống kê doanh thu cho cửa hàng đồ uống.

Hệ thống cho phép nhân viên / người dùng thao tác tra cứu, tìm kiếm đồ uống, lập đơn hàng, thanh toán và theo dõi thông tin.

Quản trị viên có thể quản lý tài khoản, phân quyền người dùng, quản lý danh mục, đồ uống, khách hàng, nhân viên, kho, xem thống kê doanh thu và báo cáo.

## 2. Thành viên và phân công nhiệm vụ

| Thành viên | Phân công chức năng |
| :--- | :--- |
| Trịnh Phan Hoài Nam  | Thiết kế cơ sở dữ liệu; thiết kế giao diện quản lý đơn hàng và thống kê; lập trình quản lý đơn hàng, thanh toán, hóa đơn và thống kê doanh thu; thiết kế Test Case quản trị và bảo mật |
| Đặng Thị Mỹ Hạnh  | Khảo sát hiện trạng; thiết kế giao diện trang chủ; thiết kế cơ sở dữ liệu, kết nối database, đăng nhập và phân quyền |
| Nguyễn Thị Như Quỳnh  | Phân tích yêu cầu hệ thống; thiết kế giao diện quản lý đồ uống; chức năng tìm kiếm; lập trình quản lý đồ uống (thêm, sửa, xóa, tìm kiếm) |
| Phạm Anh Phú  | Phân tích thiết kế sơ đồ hệ thống; thiết kế giao diện quản lý danh mục và kho; lập trình quản lý danh mục, khách hàng và nhân viên; thiết kế Test Case yêu cầu và người dùng |

Các thành viên phối hợp thực hiện phân tích giao diện, tích hợp hệ thống, kiểm thử và sửa lỗi.

## 3. Công nghệ sử dụng

- HTML5
- CSS3
- JavaScript
- PHP
- MySQL / MariaDB
- XAMPP
- Git và GitHub
- Visual Studio Code

## 4. Yêu cầu môi trường

Trước khi chạy dự án, cần cài đặt:

- XAMPP
- Visual Studio Code
- Git
- Trình duyệt Chrome, Edge, Firefox hoặc Safari

## 5. Hướng dẫn cài đặt dự án

### 5.1. Khởi động XAMPP

Khởi động hai dịch vụ:

- Apache
- MySQL

### 5.2. Tải mã nguồn từ GitHub

Đối với Windows, mở Terminal:

```bash
cd C:\xampp\htdocs
```

Đối với macOS:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs
```

Clone dự án:

```bash
git clone [https://github.com/myaharry2006-png/htql-do-uong.git](https://github.com/myaharry2006-png/htql-do-uong.git) QLCuaHang
```

Di chuyển vào thư mục dự án:

```bash
cd QLCuaHang
```

### 5.3. Tạo cơ sở dữ liệu
Truy cập:

```bash
Plaintext
http://localhost/phpmyadmin
```

Thực hiện:

1. Chọn tạo cơ sở dữ liệu mới.

2. Đặt tên cơ sở dữ liệu (ví dụ: qlcuahang — kiểm tra tên DB trong config/database.php của dự án).

3. Chọn utf8mb4_unicode_ci.

4. Chọn cơ sở dữ liệu vừa tạo.

5. Chọn Import (Nhập).

6. Import file database/qlcuahang.sql.

Chỉ import vào cơ sở dữ liệu mới, chưa có dữ liệu.

### 5.4. Cấu hình kết nối cơ sở dữ liệu
Kiểm tra file config/database.php và các tham số kết nối cơ sở dữ liệu:

DB_HOST: 127.0.0.1

DB_PORT: 3306

DB_NAME: tên cơ sở dữ liệu đã tạo ở bước 5.3

DB_USER: root

DB_PASS: mật khẩu MySQL trên máy cá nhân

Đối với XAMPP mặc định, DB_PASS thường để trống.

### 5.5. Truy cập website
Mở trình duyệt và truy cập đường dẫn trang chủ hoặc trang đăng nhập của dự án trên localhost:

Trang chủ: http://localhost:8080/htql_do_uong/QLCuaHang/index.php

Đăng nhập: http://localhost:8080/htql_do_uong/QLCuaHang/auth/login.php

## 6. Tài khoản kiểm thử
Cập nhật thông tin tài khoản theo dữ liệu khởi tạo trong file database/qlcuahang.sql:

### 6.1. Tài khoản quản trị viên
Email / Tên đăng nhập: (cập nhật từ DB/SQL)

Mật khẩu: (cập nhật từ DB/SQL)

Vai trò: Admin

### 6.2. Tài khoản nhân viên / người dùng
Email / Tên đăng nhập: (cập nhật từ DB/SQL)Mật khẩu: (cập nhật từ DB/SQL)Vai trò: Staff / UserChỉ sử dụng các tài khoản này trong môi trường kiểm thử localhost, không sử dụng khi triển khai thật.
## 7. Hướng dẫn kiểm thử chức năng

| STT | Chức năng | Tài khoản |
| :---: | :--- | :--- |
| 1 | Đăng nhập / Đăng xuất và phân quyền | Guest / User / Staff / Admin |
| 2 | Xem trang chủ và tra cứu đồ uống | User / Staff / Admin |
| 3 | Tìm kiếm đồ uống | User / Staff / Admin |
| 4 | Quản lý đồ uống (thêm, sửa, xóa, tìm kiếm) | Admin / Staff |
| 5 | Quản lý danh mục, khách hàng, nhân viên và kho | Admin / Staff |
| 6 | Quản lý đơn hàng, thanh toán và hóa đơn | Staff / Admin |
| 7 | Thống kê doanh thu và báo cáo | Admin |

Khi phát hiện lỗi, thành viên cần ghi nhận:

- Mã Test Case.
- Tên chức năng.
- Điều kiện kiểm thử.
- Các bước thực hiện.
- Kết quả mong đợi.
- Kết quả thực tế.
- Trạng thái Pass hoặc Fail.
- Hình ảnh minh chứng nếu có.

## 8. Quy trình quản lý mã nguồn
### 8.1. Các nhánh dự kiến
main: Phiên bản ổn định.

develop: Nhánh tích hợp và phát triển.

feature/...: Các nhánh tính năng của từng thành viên.

### 8.2. Quy trình làm việc
1. Cập nhật mã nguồn từ develop.

2. Tạo hoặc chuyển sang nhánh cá nhân.

3. Thực hiện chức năng hoặc sửa lỗi.

4. Kiểm thử chức năng.

5. Commit thay đổi.

6. Push lên nhánh cá nhân.

7. Tạo Pull Request vào develop.

8. Review mã nguồn.

9. Xử lý Merge Conflict nếu phát sinh.

10. Merge sau khi kiểm tra thành công.

Không push trực tiếp lên main khi chưa được nhóm thống nhất.

## 9. Quy định bảo mật
Không đưa lên GitHub:

- Mật khẩu cá nhân.

- Mật khẩu ứng dụng email.

- GitHub Personal Access Token.

- File .env hoặc file cấu hình chứa thông tin bí mật.

- Dữ liệu khách hàng / nhân viên thật.

- File sao lưu cơ sở dữ liệu thực tế.

## 10. Trạng thái dự án
Dự án đang trong giai đoạn phát triển, tích hợp, kiểm thử chức năng và hoàn thiện hệ thống.

## 11. Đơn vị thực hiện
Khoa Công nghệ thông tin - Trường Đại học Quy Nhơn
