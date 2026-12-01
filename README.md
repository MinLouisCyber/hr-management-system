# HR Management System

Hệ thống quản lý nhân sự viết bằng **PHP thuần theo mô hình MVC**. Ứng dụng hỗ trợ quản lý nhân viên, phòng ban, chức vụ, chấm công, nghỉ phép và bảng lương trên MySQL 8. Giao diện sử dụng Bootstrap 5; tìm kiếm và một số biểu mẫu dùng AJAX để cập nhật mà không tải lại toàn trang.

> **Phạm vi:** Dự án bài tập lớn. Các quy tắc lương và nghỉ phép được mô phỏng để học tập, chưa phải chính sách vận hành của một doanh nghiệp cụ thể.

## Mục lục

- [Tính năng](#tính-năng)
- [Công nghệ và yêu cầu](#công-nghệ-và-yêu-cầu)
- [Cài đặt](#cài-đặt)
- [Dữ liệu kiểm thử](#dữ-liệu-kiểm-thử)
- [Cấu trúc và luồng xử lý](#cấu-trúc-và-luồng-xử-lý)
- [Cơ sở dữ liệu](#cơ-sở-dữ-liệu)
- [Quy tắc tính lương](#quy-tắc-tính-lương)
- [Xử lý lỗi thường gặp](#xử-lý-lỗi-thường-gặp)

## Tính năng

| Phân hệ         | Chức năng                                                                                                                |
| --------------- | ------------------------------------------------------------------------------------------------------------------------ |
| Tài khoản       | Đăng nhập, đổi mật khẩu, khóa/mở tài khoản; phân quyền quản trị viên, quản lý và nhân viên.                              |
| Hồ sơ nhân viên | Thêm, sửa, xem hồ sơ; ảnh đại diện; tìm kiếm, lọc, phân trang và kiểm tra trùng mã/email/CCCD.                           |
| Tổ chức         | Quản lý phòng ban, chức vụ và người phụ trách phòng ban.                                                                 |
| Chấm công       | Check-in/check-out, lịch công cá nhân, đi muộn, về sớm, tăng ca, chấm công hàng loạt và điều chỉnh có lý do.             |
| Nghỉ phép       | Gửi đơn nhiều ngày, theo dõi phép năm, duyệt/từ chối đơn; hỗ trợ nghỉ ốm, thai sản, không lương và các loại nghỉ khác.   |
| Bảng lương      | Tạo phiếu lương từ bảng công; thưởng, phụ cấp, khoản trừ, chi trả thai sản; đánh giá, kỷ luật, duyệt và đánh dấu đã trả. |
| Báo cáo         | Dashboard, báo cáo theo kỳ và xuất CSV.                                                                                  |

Quản trị viên quản lý toàn hệ thống. Quản lý chỉ thao tác trên nhân viên thuộc phòng ban mình phụ trách. Nhân viên xem dữ liệu cá nhân, chấm công và gửi đơn nghỉ; quyền truy cập được kiểm tra tại máy chủ.

## Công nghệ và yêu cầu

- **PHP 8.2+** cùng các extension `pdo_mysql`, `mbstring`, `fileinfo`.
- **MySQL 8.0**; có thể dùng MySQL Workbench 8.0 CE để chạy schema.
- **Bootstrap 5**, CSS theo quy ước BEM, JavaScript thuần và `fetch()`.
- **PowerShell** cho script khởi động `start.ps1` trên Windows.

Không cần Composer cho các phần PHP của dự án. Thư mục `.runtime/` là PHP cục bộ, được Git bỏ qua; máy khác cần có PHP phù hợp trong `PATH` hoặc đặt bản PHP tương thích vào `.runtime/php/`.

## Cài đặt

### 1. Lấy mã nguồn

```powershell
git clone https://github.com/MinLouisCyber/hr-management-system.git
cd hr-management-system
```

Nếu đã có mã nguồn trên máy, mở PowerShell tại thư mục gốc dự án và thực hiện từ bước 2.

### 2. Tạo schema MySQL

Trong MySQL Workbench, kết nối MySQL 8.0, mở [database/schema.sql](database/schema.sql) và chạy **toàn bộ** script. Script tạo database `btl_quan_ly_nhan_vien` cùng 6 bảng; nó không tạo tài khoản đăng nhập.

### 3. Cấu hình kết nối

Cấu hình mặc định: máy chủ `127.0.0.1`, cổng `3306`, database `btl_quan_ly_nhan_vien`, người dùng `root`. Có hai cách thay đổi:

**Cách A — biến môi trường:** `QLNV_DB_HOST`, `QLNV_DB_PORT`, `QLNV_DB_NAME`, `QLNV_DB_USER`, `QLNV_DB_PASSWORD`. Nếu chỉ cần đổi mật khẩu, `start.ps1` có thể hỏi trực tiếp khi chạy.

**Cách B — cấu hình cục bộ:**

```powershell
Copy-Item config\local.example.php config\local.php
```

Sửa `config/local.php` theo MySQL trên máy. File này ghi đè cấu hình mặc định và được `.gitignore` loại khỏi Git. **Không commit mật khẩu hoặc dữ liệu truy cập thật.**

### 4. Chạy ứng dụng

```powershell
.\start.ps1
```

Mở [http://127.0.0.1:8080](http://127.0.0.1:8080). Lần đầu, khi bảng `users` còn trống, ứng dụng chuyển tới trang tạo tài khoản quản trị; sau đó đăng nhập bằng tài khoản vừa tạo. Dừng server bằng `Ctrl+C` trong PowerShell.

Script ưu tiên `.runtime/php/php.exe`; nếu không có thì dùng `php` trong `PATH`. Có thể kiểm tra PHP bằng `php -v` và `php -m`.

## Dữ liệu kiểm thử

Tùy chọn: sau khi tạo schema và cấu hình MySQL, chạy [database/seed_test_data.php](database/seed_test_data.php) bằng PHP CLI:

```powershell
php database/seed_test_data.php
```

Nếu dùng PHP trong `.runtime/`:

```powershell
.\.runtime\php\php.exe -c .\.runtime\php.ini database\seed_test_data.php
```

Script tạo dữ liệu **hư cấu** cho các luồng nhân viên, chấm công, nghỉ phép và lương; email dùng miền `example.test`. Chỉ chạy trên database phát triển/kiểm thử. Script không tạo tài khoản quản trị ban đầu.

## Cấu trúc và luồng xử lý

```text
app/
  Controllers/       Đọc request, kiểm tra quyền, gọi Model
  Models/            Truy vấn và quy tắc nghiệp vụ
  Views/             Giao diện PHP/HTML
  Core/              Xác thực, kết nối DB, render View, hàm dùng chung
config/              Cấu hình mặc định và mẫu cấu hình cục bộ
database/            Schema MySQL và script dữ liệu kiểm thử
public/
  index.php          Front controller và bảng route
  assets/            CSS, JavaScript, tài nguyên giao diện
start.ps1            Khởi động PHP development server
```

Ví dụ khi mở danh sách nhân viên:

```text
GET /index.php?route=employees
  → public/index.php chọn EmployeeController::index()
  → Controller đọc bộ lọc và kiểm tra quyền
  → Employee::search() truy vấn MySQL
  → View::render('employees/index', ...) tạo HTML
```

Khi tìm kiếm bằng AJAX, cùng Controller trả JSON để JavaScript cập nhật bảng. Các form ghi dữ liệu gửi `POST` và được kiểm tra CSRF.

## Cơ sở dữ liệu

Schema có **đúng 6 bảng**, định nghĩa tại [database/schema.sql](database/schema.sql):

| Bảng          | Dữ liệu chính                                             |
| ------------- | --------------------------------------------------------- |
| `departments` | Phòng ban và trưởng phòng.                                |
| `positions`   | Chức vụ và lương tham chiếu.                              |
| `employees`   | Hồ sơ, ca làm, lương cơ bản và chỉ tiêu phép năm.         |
| `users`       | Tài khoản, vai trò, trạng thái và liên kết tới nhân viên. |
| `attendance`  | Công theo ngày và các ngày thuộc đơn nghỉ.                |
| `payroll`     | Phiếu lương theo nhân viên/tháng, đánh giá và kỷ luật.    |

Mỗi nhân viên thuộc một phòng ban và một chức vụ. Một tài khoản có thể gắn với một nhân viên; tài khoản quản trị độc lập có thể không gắn nhân viên. Mỗi nhân viên có tối đa một bản ghi `attendance` cho một ngày và một phiếu `payroll` cho một tháng.

## Quy tắc tính lương

[Payroll::generate()](app/Models/Payroll.php) tính phiếu lương nháp từ dữ liệu chấm công:

- Công chuẩn: số ngày thứ Hai đến thứ Sáu trong tháng.
- Công có lương: ngày đi làm cộng ngày nghỉ đã duyệt có lương, tối đa bằng công chuẩn.
- Tăng ca: số phút được ghi nhận sau ngưỡng **30 phút**, tính với hệ số **1,5**.
- Nghỉ thai sản được thống kê riêng; khoản chi trả thai sản nhập trên phiếu lương nháp.

```text
Thực nhận = lương cơ bản × công có lương / công chuẩn
          + tiền tăng ca + chi trả thai sản + thưởng + phụ cấp − khoản trừ
```

Kết quả không âm. Phiếu đã duyệt hoặc đã trả không được tính lại. Quy tắc này phục vụ bài tập, không bao gồm đầy đủ thuế, bảo hiểm và chính sách lương thực tế.

## Xử lý lỗi thường gặp

| Hiện tượng                                                   | Cách kiểm tra                                                                              |
| ------------------------------------------------------------ | ------------------------------------------------------------------------------------------ |
| `php` không được nhận diện                                   | Cài PHP 8.2+ và thêm vào `PATH`, hoặc đặt PHP tại `.runtime/php/php.exe`.                  |
| Thiếu `pdo_mysql`, `mbstring` hoặc `fileinfo`                | Kiểm tra `php -m`; bật extension trong cấu hình PHP đang dùng.                             |
| Không kết nối được MySQL                                     | Kiểm tra dịch vụ MySQL, schema và thông tin trong biến môi trường hoặc `config/local.php`. |
| Cổng 8080 đã được sử dụng                                    | Dừng tiến trình đang dùng cổng trước khi chạy `start.ps1`.                                 |
| Sao chép `.runtime/` từ máy khác rồi PHP không tải extension | Sửa `extension_dir` trong `.runtime/php.ini` cho đúng đường dẫn hiện tại.                  |
