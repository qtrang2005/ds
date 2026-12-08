# Ngôi Sao Cinema

## Chạy trên XAMPP

1. Giải nén thư mục `hethongcumrap` vào `htdocs`.
2. Bật Apache và MySQL.
3. Để dùng các tài khoản demo, mở phpMyAdmin, chọn tab **Nhập** và nhập `csdl/hethongcumrap.sql`. File tự tạo cơ sở dữ liệu `hethongcumrap`. Xem thông tin đăng nhập trong `csdl/Tai_Khoan_Mat_Khau_Ngoi_Sao.txt`.
4. Mở http://localhost/hethongcumrap/.

Nếu muốn tự đặt tài khoản quản trị khi cài mới, mở http://localhost/hethongcumrap/caidat.php trên một cơ sở dữ liệu trống. Trình cài đặt đọc cùng file SQL và bỏ qua tài khoản demo.

Nếu cần kiểm tra cấu hình PHP và kết nối MySQL, mở http://localhost/hethongcumrap/kiemtra.php.
