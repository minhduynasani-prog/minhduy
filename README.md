# Quản lý sự kiện

Ứng dụng PHP kết nối MySQL từ máy chủ hosting. GitHub chỉ lưu mã nguồn; không thể dùng GitHub làm máy chủ chạy ứng dụng PHP hoặc kết nối trực tiếp từ GitHub tới MySQL của InfinityFree.

## Cấu hình InfinityFree

1. Đổi mật khẩu MySQL nếu mật khẩu đã được chia sẻ ở nơi công khai.
2. Trong Client Area của InfinityFree, mở **MySQL Databases** và lấy đúng MySQL hostname, database name, username và mật khẩu.
3. Tạo `db_config.php` dựa trên `db_config.example.php`, điền thông tin thật và tải file này lên cùng thư mục với `api.php` trên hosting. File này bị `.gitignore` loại khỏi Git; không commit hoặc gửi mật khẩu lên GitHub.
4. Tải `api.php` và `index.html` lên thư mục website trên InfinityFree. Truy cập website qua tên miền hosting để PHP chạy trên máy chủ có quyền kết nối MySQL.
5. Đảm bảo các bảng ứng dụng cần dùng đã được tạo trong database. Trang đọc các bảng được khai báo trong `api.php`.

Nếu kết nối lỗi, kiểm tra lại hostname, database name và username trong **MySQL Databases**; không dùng hostname `localhost` trừ khi bảng điều khiển của hosting ghi như vậy.
