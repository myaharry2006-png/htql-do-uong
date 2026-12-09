HỆ THỐNG QUẢN LÝ ĐỒ UỐNG (HTQL ĐỒ UỐNG)
1. Giới thiệu dự án
Hệ thống quản lý đồ uống là ứng dụng hỗ trợ quản lý thực đơn, danh mục đồ uống, kho/nguyên liệu, đơn hàng, thanh toán, hóa đơn và thống kê doanh thu cho cửa hàng đồ uống.
Hệ thống cho phép nhân viên / người dùng thao tác tra cứu, tìm kiếm đồ uống, lập đơn hàng, thanh toán và theo dõi thông tin. Quản trị viên có thể quản lý tài khoản, phân quyền người dùng, quản lý danh mục, đồ uống, khách hàng, nhân viên, kho, xem thống kê doanh thu và báo cáo.
2. Thành viên và phân công nhiệm vụ
Thành viên
Phân công chức năng
Trịnh Phan Hoài Nam (TN)
Thiết kế cơ sở dữ liệu; thiết kế giao diện quản lý đơn hàng và thống kê; lập trình quản lý đơn hàng, thanh toán, hóa đơn và thống kê doanh thu; thiết kế Test Case quản trị và bảo mật
Đặng Thị Mỹ Hạnh (M)
Khảo sát hiện trạng; thiết kế giao diện trang chủ; thiết kế cơ sở dữ liệu, kết nối database, đăng nhập và phân quyền
Nguyễn Thị Như Quỳnh (QN)
Phân tích yêu cầu hệ thống; thiết kế giao diện quản lý đồ uống; chức năng tìm kiếm; lập trình quản lý đồ uống (thêm, sửa, xóa, tìm kiếm)
Phạm Anh Phú (AP)
Phân tích thiết kế sơ đồ hệ thống; thiết kế giao diện quản lý danh mục và kho; lập trình quản lý danh mục, khách hàng và nhân viên; thiết kế Test Case yêu cầu và người dùng

Các thành viên phối hợp thực hiện phân tích giao diện, tích hợp hệ thống, kiểm thử và sửa lỗi.
3. Công nghệ sử dụng
HTML5
CSS3
JavaScript
PHP (cập nhật phiên bản thực tế của dự án, ví dụ: PHP 8.2)
MySQL / MariaDB
PDO (nếu có dùng trong mã nguồn)
Composer (nếu có thư viện bên thứ ba)
XAMPP
Git và GitHub
Visual Studio Code
4. Yêu cầu môi trường
Trước khi chạy dự án, cần cài đặt:
XAMPP
Visual Studio Code
Git
Composer (nếu dự án có sử dụng)
Trình duyệt Chrome, Edge, Firefox hoặc Safari
5. Hướng dẫn cài đặt dự án
5.1. Khởi động XAMPP
Khởi động hai dịch vụ:
Apache
MySQL
5.2. Tải mã nguồn từ GitHub
Đối với Windows, mở Terminal:
cd C:\xampp\htdocs
Đối với macOS:
cd /Applications/XAMPP/xamppfiles/htdocs
Clone dự án:
git clone https://github.com/myaharry2006-png/htql-do-uong.git QLCuaHang
Di chuyển vào thư mục dự án:
cd QLCuaHang
Chuyển sang nhánh phát triển (nếu có nhánh develop):
git switch develop
Lưu ý: Thành viên cần được cấp quyền truy cập repository nếu repository ở chế độ Private. Không đổi tên thư mục dự án nếu cấu hình đường dẫn đang cố định theo tên này.
5.3. Cài đặt thư viện Composer (nếu có file composer.json)
Chạy lệnh:
composer install
Sau khi cài đặt thành công, thư mục vendor sẽ được tạo tự động.
5.4. Tạo cơ sở dữ liệu
Truy cập:
http://localhost/phpmyadmin
Thực hiện:
Chọn tạo cơ sở dữ liệu mới.
Đặt tên cơ sở dữ liệu (ví dụ: qlcuahang — kiểm tra tên DB trong config/database.php của dự án).
Chọn utf8mb4_unicode_ci.
Chọn cơ sở dữ liệu vừa tạo.
Chọn Import (Nhập).
Import file database/qlcuahang.sql (hoặc file .sql tương ứng trong thư mục database).
Chỉ import vào cơ sở dữ liệu mới, chưa có dữ liệu.
5.5. Cấu hình kết nối cơ sở dữ liệu
Kiểm tra file config/database.php và các tham số kết nối cơ sở dữ liệu:
DB_HOST: 127.0.0.1
DB_PORT: 3306
DB_NAME: tên cơ sở dữ liệu đã tạo ở bước 5.4
DB_USER: root
DB_PASS: mật khẩu MySQL trên máy cá nhân
Đối với XAMPP mặc định, DB_PASS thường để trống.
5.5.1. Tạo thư mục lưu trữ hình ảnh (nếu dự án có upload ảnh đồ uống/avatar)
Do Git không quản lý các thư mục rỗng và dữ liệu người dùng tải lên, cần tạo các thư mục lưu trữ hình ảnh (nếu có) trước khi sử dụng và đảm bảo Apache có quyền đọc/ghi.
5.6. Truy cập website
Mở trình duyệt và truy cập đường dẫn trang chủ hoặc trang đăng nhập của dự án trên localhost (ví dụ: http://localhost/QLCuaHang/index.php hoặc http://localhost/QLCuaHang/auth/login.php).
6. Tài khoản kiểm thử
Cập nhật thông tin tài khoản theo dữ liệu khởi tạo trong file SQL của dự án:
6.1. Tài khoản quản trị viên
Email / Tên đăng nhập: (cập nhật từ DB/SQL)
Mật khẩu: (cập nhật từ DB/SQL)
Vai trò: Admin
6.2. Tài khoản nhân viên / người dùng
Email / Tên đăng nhập: (cập nhật từ DB/SQL)
Mật khẩu: (cập nhật từ DB/SQL)
Vai trò: Staff / User
Chỉ sử dụng các tài khoản này trong môi trường kiểm thử localhost, không sử dụng khi triển khai thật.
7. Hướng dẫn kiểm thử chức năng
STT
Chức năng
Tài khoản
1
Đăng nhập / Đăng xuất và phân quyền
Guest / User / Staff / Admin
2
Xem trang chủ và tra cứu đồ uống
User / Staff / Admin
3
Tìm kiếm đồ uống
User / Staff / Admin
4
Quản lý đồ uống (thêm, sửa, xóa, tìm kiếm)
Admin / Staff
5
Quản lý danh mục, khách hàng, nhân viên và kho
Admin / Staff
6
Quản lý đơn hàng, thanh toán và hóa đơn
Staff / Admin
7
Thống kê doanh thu và báo cáo
Admin

Khi phát hiện lỗi, thành viên cần ghi nhận:
Mã Test Case.
Tên chức năng.
Điều kiện kiểm thử.
Các bước thực hiện.
Kết quả mong đợi.
Kết quả thực tế.
Trạng thái Pass hoặc Fail.
Hình ảnh minh chứng nếu có.
8. Cấu hình gửi email (nếu hệ thống có chức năng gửi email)
Nếu hệ thống có sử dụng gửi email qua SMTP/PHPMailer, đọc cấu hình từ biến môi trường hoặc file cấu hình riêng tư, không ghi trực tiếp mật khẩu ứng dụng vào mã nguồn.
9. Quy trình quản lý mã nguồn
9.1. Các nhánh dự kiến
main: Phiên bản ổn định.
develop: Nhánh tích hợp và phát triển.
feature/...: Các nhánh tính năng của từng thành viên.
9.2. Quy trình làm việc
Cập nhật mã nguồn từ develop.
Tạo hoặc chuyển sang nhánh cá nhân.
Thực hiện chức năng hoặc sửa lỗi.
Kiểm thử chức năng.
Commit thay đổi.
Push lên nhánh cá nhân.
Tạo Pull Request vào develop.
Review mã nguồn.
Xử lý Merge Conflict nếu phát sinh.
Merge sau khi kiểm tra thành công.
Không push trực tiếp lên main khi chưa được nhóm thống nhất.
10. Quy định bảo mật
Không đưa lên GitHub:
Mật khẩu cá nhân.
Mật khẩu ứng dụng email.
GitHub Personal Access Token.
File .env hoặc file cấu hình chứa thông tin bí mật.
Dữ liệu khách hàng / nhân viên thật.
File sao lưu cơ sở dữ liệu thực tế.
11. Trạng thái dự án
Dự án đang trong giai đoạn phát triển, tích hợp, kiểm thử chức năng và hoàn thiện hệ thống.
12. Đơn vị thực hiện
(Cập nhật khoa, bộ môn hoặc lớp/nhóm thực hiện — ví dụ: Khoa Công nghệ thông tin, Trường Đại học Quy Nhơn.)
