# QLNV — quản lý nhân viên bằng PHP thuần

Dự án BTL sử dụng PHP thuần theo MVC gọn, PDO, MySQL 8, Bootstrap 5 và JavaScript `fetch()`. Giao diện riêng dùng quy ước CSS BEM. CSDL có đúng **6 bảng**.

## Chạy trên máy này

1. Mở MySQL Workbench, kiểm tra schema `btl_quan_ly_nhan_vien` đã có 6 bảng. Nếu chưa có, mở và chạy [`database/schema.sql`](database/schema.sql).
2. Mở PowerShell trong thư mục dự án và chạy `./start.ps1`. Nhập mật khẩu MySQL `root` khi được hỏi. Mật khẩu chỉ nằm trong biến môi trường của tiến trình đang chạy; dự án không lưu mật khẩu.
3. Mở `http://127.0.0.1:8080`. Lần đầu, hệ thống hiện trang tạo tài khoản admin. Hãy đặt mật khẩu riêng của bạn.

PHP 8.4 x64 cần thiết đã được đặt trong `.runtime/php` trên máy này. Nếu chuyển dự án sang máy khác, cài PHP 8.2+ với `pdo_mysql`, `mbstring`, `fileinfo`, hoặc sao chép bản PHP phù hợp vào `.runtime/php`. Nếu MySQL dùng cổng hoặc tài khoản khác, đặt các biến môi trường `QLNV_DB_HOST`, `QLNV_DB_PORT`, `QLNV_DB_NAME`, `QLNV_DB_USER`, `QLNV_DB_PASSWORD`, hoặc tạo `config/local.php` theo `config/local.example.php`.

## Chức năng

- Đăng nhập, đổi mật khẩu, phân quyền admin/trưởng phòng/nhân viên, khóa tài khoản.
- Hồ sơ nhân viên, phòng ban, chức vụ; ảnh đại diện; tìm kiếm và lọc AJAX; kiểm tra mã/email/CCCD trùng.
- Check-in/check-out AJAX, lịch công cá nhân theo tháng, đi muộn, về sớm, tăng ca; chấm công hàng loạt và sửa công có lý do.
- Xin nghỉ nhiều ngày, phép năm/ốm/thai sản/không lương/việc riêng; duyệt đơn, theo dõi hạn mức phép năm.
- Tạo bảng lương nháp từ bảng công; thưởng, phụ cấp, khoản trừ, chi trả thai sản; đánh giá và kỷ luật tháng; duyệt và đánh dấu đã trả.
- Dashboard, báo cáo công tháng, xuất CSV.

## Cấu trúc

- `public/index.php`: điều hướng các route và kiểm tra CSRF.
- `app/Controllers`: nhận yêu cầu, kiểm tra quyền, gọi Model.
- `app/Models`: SQL và quy tắc nghiệp vụ.
- `app/Views`: giao diện HTML/PHP.
- `public/assets`: CSS BEM và JavaScript AJAX.
- `database/schema.sql`: cấu trúc MySQL.
- `database/seed_test_data.php`: bộ dữ liệu kiểm thử tổng hợp, chạy thủ công qua PHP CLI.

## Dữ liệu kiểm thử

CSDL trên máy này đã có 50 nhân viên, 8 phòng ban, 12 chức vụ, dữ liệu chấm công/nghỉ phép và phiếu lương. Tên, số điện thoại và địa chỉ là dữ liệu hư cấu; email dùng miền `example.test` để không gửi nhầm cho người thật. Tập dữ liệu có nhân viên đang làm/nghỉ việc, bán thời gian, đi muộn, tăng ca, nghỉ thai sản, đơn chờ duyệt/đã duyệt/từ chối và phiếu lương ở các trạng thái khác nhau.

Nếu cần tạo lại trên CSDL trống, đặt `QLNV_DB_PASSWORD` trong phiên PowerShell rồi chạy `.runtime/php/php.exe -c .runtime/php.ini database/seed_test_data.php`. Tập lệnh có thể chạy lại mà không nhân đôi hồ sơ hay dữ liệu chấm công.

## Quy tắc tính lương

Công chuẩn là số ngày từ thứ Hai đến thứ Sáu của tháng. Công có lương = ngày đi làm + ngày nghỉ được duyệt có lương, giới hạn tối đa bằng công chuẩn. Tăng ca lấy từ phút sau giờ kết thúc ca và tính hệ số **1,5**. Công thức trong [`app/Models/Payroll.php`](app/Models/Payroll.php):

`Thực nhận = lương cơ bản × công có lương / công chuẩn + tăng ca + chi trả thai sản + thưởng + phụ cấp − khoản trừ`.

Nghỉ thai sản được thống kê riêng; tiền chi trả thai sản được admin nhập vào phiếu lương nháp vì đề bài không có cấu hình chính sách hoặc dữ liệu bảo hiểm. Bảng lương đã duyệt/đã trả không thể tính lại. Quy tắc này dành cho bài tập, cần thay bằng quy định của đơn vị nếu sử dụng thực tế.

## Lưu ý

Ứng dụng chạy ở `127.0.0.1` để phát triển tại máy cá nhân. Cần cài đặt và cấu hình riêng nếu đưa lên máy chủ công khai.
