# Workly HR trên máy trường — SQLite

1. [Tải ZIP nhánh sqlite](https://github.com/ndtrinh1908/quan-ly-nhan-vien/archive/refs/heads/sqlite.zip). Giải nén vào thư mục có quyền ghi.
2. Nhấp đúp **Chay-Web.bat** và giữ cửa sổ đang chạy. Không cần bật Apache, MySQL hay import SQL.
3. Mở [http://127.0.0.1:8080](http://127.0.0.1:8080). Lần đầu truy cập tự tạo 6 bảng và 8 nhân viên mẫu. Nhấn Ctrl+C khi xong.

| Vai trò | Tên đăng nhập | Mật khẩu mẫu |
|---|---|---|
| Quản trị viên | admin | Admin@12345 |
| Nhân viên | nhanvien | Nhanvien@12345 |

Chỉ dùng ở máy cục bộ với dữ liệu thử. Admin mẫu là Nguyễn Đức Trình. Nhân viên mẫu là NV004. Ca mặc định 08:00–17:00 theo giờ Việt Nam. Để thử ngoài giờ này, đăng nhập admin, tạo ca phù hợp và gán cho NV004 trước khi đăng nhập nhân viên. Mỗi ngày bắt đầu ca chỉ có một bản ghi cho mỗi nhân viên.

## Nếu máy trường không cho chạy BAT

Mở PowerShell ngay trong thư mục có index.php và dùng PHP 8 trở lên.

```powershell
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8080
```

Nếu cổng bận, đổi 8080 thành 8081 trong cả lệnh và địa chỉ trình duyệt. Nếu PHP đặt ở ổ khác, sửa đường dẫn. Nếu thiếu extension trên XAMPP, có thể bật tạm bằng lệnh sau mà không cần sửa php.ini.

```powershell
& 'C:\xampp\php\php.exe' -n -d 'extension_dir=C:\xampp\php\ext' -d extension=mbstring -d extension=pdo_sqlite -S 127.0.0.1:8080
```

## Dữ liệu nằm ở đâu?

SQLite lưu riêng theo tài khoản Windows và đường dẫn thư mục dự án trong `%LOCALAPPDATA%\WorklyHR`. Mở lại cùng thư mục sẽ giữ dữ liệu. Đổi vị trí thư mục có thể tạo một bản mới. Chạy lệnh sau để xem đường dẫn chính xác hoặc khởi tạo trước.

```powershell
& 'C:\xampp\php\php.exe' database/install.php
```

Không cần chép dữ liệu MySQL. Nếu mang bản SQLite đã nhập thử sang máy khác, dừng máy chủ ở cả hai máy, sao lưu trước rồi chép tệp vào đúng đường dẫn do lệnh trên in ra ở máy đích. Trên máy dùng chung, đăng xuất, dừng máy chủ và dọn đúng tệp thử của mình sau buổi báo cáo. Không đưa tệp dữ liệu lên Git.

## Điểm khác với nhánh main

Nhánh main vẫn dùng MySQL. Nhánh này dùng PDO SQLite, bật khóa ngoại trên từng kết nối, lưu thời điểm theo dạng YYYY-MM-DD HH:MM:SS và dùng giao dịch ghi SQLite khi cấp mã hoặc chấm công. Các tệp Model và Controller đã thay đổi số dòng so với tài liệu MySQL. Phần giao diện và JavaScript giữ nguyên.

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



### Ca qua đêm

Ca 22:00–08:00 kết thúc sáng hôm sau. `ngay_lam` tính theo ngày bắt đầu ca; bản ghi lưu `vao_luc` và `ra_luc` đầy đủ ngày giờ. Vào lúc 01:00 thuộc ca đêm hôm trước và được tính đi muộn. Kết thúc ca sau nửa đêm cập nhật cùng bản ghi, không tạo công mới. Khi nhập công thủ công, chọn ngày bắt đầu ca; giờ buổi sáng của ca đêm tự hiểu là hôm sau.
