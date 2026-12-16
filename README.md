# Workly HR — bản gọn để học PHP

Dự án giữ ba nhiệm vụ Model, Controller và View bằng các hàm PHP. Mã được chia trong các thư mục controllers, models và views, kèm CSS và JavaScript. Các hàm được gọi trực tiếp, không cần cài thư viện.

```text
index.php             Điểm vào
config.php            Cấu hình MySQL
controllers/          request.php mở session và điều phối GET/POST
models/               database.php kết nối PDO và nạp các file truy vấn
views/                layout.php dựng khung HTML và nạp trang
assets/               CSS và JavaScript
database/             Cài đặt, schema và nâng cấp
docs/                 Tài liệu học
```



## Chạy

1. Bật MySQL trong XAMPP.
2. Sửa `config.php` nếu cấu hình DB khác mặc định.
3. Mở PowerShell tại thư mục dự án. Chạy trình cài khi cài mới, rồi chạy web.

```powershell
Set-Location -LiteralPath 'D:\Study\LTW\Quản Lý Nhân Viên'
& 'C:\xampp\php\php.exe' database/install.php
& 'C:\xampp\php\php.exe' -S localhost:8080
```

Mở http://localhost:8080. PHP 8.0+, extension pdo_mysql/mbstring, MySQL 8.0.16+ hoặc MariaDB 10.4+. Bản đã có DB tiếp tục dùng tài khoản hiện tại. Admin mẫu `admin` / `Admin@12345`, nhân viên mẫu `nhanvien` / `Nhanvien@12345`.

## Chức năng

- Trang khách giới thiệu và phòng ban công khai.
- Đăng nhập, đăng xuất, đổi mật khẩu, admin và nhân viên.
- Thêm/sửa/xóa nhân viên, phòng ban, chức vụ, tài khoản và bảng công.
- Mã nhân viên NV tự sinh, giữ mã khi sửa.
- AJAX cho thêm/sửa/xóa nhân viên. Tìm kiếm, lọc và chuyển trang dùng form GET/liên kết thường.
- Nhân viên tự chấm công và xem thông tin của mình.
- Quản lý ca, gán ca vào hồ sơ và chấm công ca ngày/qua đêm.
- Dashboard các số liệu và danh sách thành viên.
- Bấm tiêu đề cột ở bảng danh sách để sắp xếp tăng/giảm, giữ bộ lọc khi chuyển trang.

## Quy tắc cần biết

Mã NV lấy số lớn nhất cộng 1, có thể dùng lại số cao nhất đã bị xóa. Một tài khoản cho mỗi nhân viên. Xóa hồ sơ xóa cả tài khoản, bảng công theo CASCADE. Phòng ban/chức vụ đang dùng được FK bảo vệ. Chấm công theo ca được gán kể cả qua đêm, chưa trừ giờ nghỉ. Giới hạn đăng nhập theo session. Các file `.htaccess` bảo vệ file nội bộ khi dùng Apache. Máy chủ PHP phát triển nên chạy ở localhost.


## Ca làm việc

Admin mở **Quản lý ca** để thêm/sửa/xóa ca, sau đó chọn ca trong hồ sơ nhân viên. Mỗi hồ sơ có một ca cố định, hỗ trợ ca qua đêm; chưa hỗ trợ nhiều ca trong cùng ngày. Ca đã gán không xóa được; hãy chuyển nhân viên sang ca khác trước.

Nhân viên mở **Bảng công** để xem ca và vào/kết thúc ca. Chỉ cho vào trong khoảng ngày giờ ca (tính cả hai đầu); sau giờ bắt đầu là đi muộn. Giờ ra lưu thực tế, cho phép kết thúc sau giờ hết ca. Chưa tự tính tăng ca hoặc về sớm. Không tự tạo bản ghi vắng mặt khi chưa chấm công. Ngày công chỉ xuất hiện khi nhân viên thao tác hoặc admin nhập công.

Bản ghi công lưu tên ca, giờ bắt đầu/kết thúc riêng. Đổi ca hoặc sửa giờ ca chỉ áp dụng cho công mới; lịch sử giữ nguyên. Admin nhập công tự tính đúng giờ/đi muộn từ giờ vào và ca. Khi sửa công cùng nhân viên/ngày, giữ ca lịch sử; đổi nhân viên/ngày dùng ca hiện tại.

Nâng cấp bản cũ bằng `C:\xampp\php\php.exe database/upgrade-shifts.php` trước khi mở web. Hồ sơ cũ chưa có ca được gán ca mặc định 08:00–17:00; công cũ giữ nguyên giờ vào/ra/trạng thái, thêm mốc ca cũ và ngày giờ thực tế. Cài mới dùng `database/install.php` như thường.


### Ca qua đêm

Ca 22:00–08:00 kết thúc sáng hôm sau. `ngay_lam` tính theo ngày bắt đầu ca; bản ghi lưu `vao_luc` và `ra_luc` đầy đủ ngày giờ. Vào lúc 01:00 thuộc ca đêm hôm trước và được tính đi muộn. Kết thúc ca sau nửa đêm cập nhật cùng bản ghi, không tạo công mới. Khi nhập công thủ công, chọn ngày bắt đầu ca; giờ buổi sáng của ca đêm tự hiểu là hôm sau.

Schema cài mới chỉ còn 6 bảng đang sử dụng và không có chức năng xin nghỉ phép. Bảng đơn nghỉ cũ (nếu có) được giữ trong CSDL nâng cấp để tránh mất dữ liệu, ứng dụng không còn đọc/ghi bảng đó.

## Chạy trên máy trường sau khi tải từ Git

1. Tải ZIP của repository và giải nén vào C:\xampp\htdocs\workly. Đặt index.php trực tiếp trong thư mục workly.
2. Bật Apache và MySQL trong XAMPP.
3. Kiểm tra config.php theo tài khoản MySQL của máy trường. Mặc định là root, mật khẩu trống, cổng 3306.
4. Mở PowerShell tại thư mục workly rồi chạy lệnh cài:

    & 'C:\xampp\php\php.exe' database/install.php

5. Mở http://localhost/workly/ và đăng nhập tài khoản mẫu ở phần Chạy bên trên.

Cần PHP 8.0+ với pdo_mysql và mbstring, MariaDB 10.4+ hoặc MySQL 8.0.16+. Cài mới tạo dữ liệu mẫu. Muốn sử dụng hồ sơ hiện tại, xuất CSDL bằng phpMyAdmin trên máy cũ rồi nhập trên máy trường. Git lưu code và schema, dữ liệu đang chạy được lưu riêng trong MySQL.
