# Hệ Thống Quản Lý Thư Viện (Library Management System)

Ứng dụng web quản lý hoạt động thư viện được phát triển bằng **PHP (PDO)** và **MySQL**, áp dụng mô hình cơ sở dữ liệu quan hệ và giao dịch an toàn (Database Transaction).

## Tính Năng Chính
- **Xác thực & Bảo mật:** Đăng nhập quản trị viên sử dụng Session và mã hóa mật khẩu `password_hash` (Bcrypt); toàn bộ truy vấn sử dụng PDO Prepared Statements chống SQL Injection.
- **Bảng điều khiển (Dashboard):** Thống kê theo thời gian thực tổng số đầu sách, tổng số bản lưu kho và số lượng phiếu đang cho mượn.
- **Quản lý kho sách (CRUD):** Thêm mới, cập nhật thông tin, xóa đầu sách theo mã ISBN; hỗ trợ tìm kiếm đa trường và lọc theo thể loại.
- **Nghiệp vụ Mượn / Trả sách:** Tạo phiếu mượn và xác nhận trả sách tích hợp **MySQL Transaction**, tự động trừ/cộng số lượng tồn kho chính xác.

## Cấu Trúc Cơ Sở Dữ Liệu
- `admins`: Lưu trữ thông tin tài khoản quản trị.
- `books`: Quản lý danh mục đầu sách và số lượng tồn kho.
- `borrow_records`: Lưu lịch sử mượn trả, liên kết khóa ngoại (`FOREIGN KEY`) với bảng `books`.

## Hướng Dẫn Cài Đặt Cục Bộ
1. Clone hoặc tải mã nguồn về thư mục `htdocs` của **XAMPP**.
2. Mở **phpMyAdmin**, tạo cơ sở dữ liệu và import tệp `database/library_db.sql`.
3. Kiểm tra cấu hình kết nối tại `config/database.php`.
4. Truy cập `http://localhost/quanly_thuvien` (Tài khoản mặc định: `admin` / Mật khẩu: `123456`).
##Video demo vận hành
https://drive.google.com/file/d/1riaGhZZF6Ssp62RGQSknmrpgybMloKbx/view?usp=sharing
