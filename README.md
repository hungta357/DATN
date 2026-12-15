# CineNow — Website đặt vé xem phim tại rạp

Đồ án website đặt vé xem phim, xây dựng bằng **PHP 8+ theo mô hình MVC tự triển khai, PDO và MySQL 8.0**. Dự án hiện không sử dụng Laravel.

## 1. Công nghệ

- PHP 8.1 trở lên (khuyến nghị PHP 8.2/8.3)
- MySQL 8.0 hoặc tương thích
- PDO MySQL extension
- Bootstrap 5.3, Bootstrap Icons
- JavaScript thuần

## 2. Cài đặt trên máy cá nhân

1. Cài Laragon/XAMPP và bật Apache (nếu dùng) cùng MySQL.
2. Giải nén dự án, mở thư mục `DATN` bằng VS Code.
3. Sao chép `.env.example` thành `.env`.
4. Mở `.env`, chỉnh `DB_USERNAME` và `DB_PASSWORD` theo MySQL trên máy của bạn.
5. Mở Terminal tại thư mục `DATN` và chạy:

   ```bash
   php setup.php
   ```

   Lệnh này tạo database `cinema_complete`, tạo bảng, nạp dữ liệu phim/thể loại mẫu, poster nội bộ và tạo lịch chiếu demo cho 7 ngày tiếp theo. Nếu database đã tồn tại, lệnh sẽ bổ sung dữ liệu còn thiếu (bao gồm bảng sự cố/bảo trì và đặt vé nhóm); không xóa đơn đặt vé hiện có. Chỉ chạy trên môi trường phát triển; file `setup.php` đã được giới hạn chạy từ Terminal, không chạy qua trình duyệt.

6. Khởi động web server:

   ```bash
   php -S localhost:8000
   ```

7. Mở trình duyệt tại `http://localhost:8000`.

Có thể chạy `run-server.bat` trên Windows để tự khởi tạo database và mở server. Nếu PHP không nằm ở đường dẫn Laragon được khai báo sẵn trong file BAT, hãy bảo đảm lệnh `php` đã có trong PATH.

### 2.1 Cấu hình SMTP quên mật khẩu

Sao chép `.env.example` thành `.env`, sau đó cấu hình `MAIL_SMTP_HOST`, `MAIL_SMTP_PORT`, `MAIL_SMTP_USERNAME`, `MAIL_SMTP_PASSWORD`, `MAIL_FROM_EMAIL`, `MAIL_FROM_NAME` và `MAIL_SMTP_ENCRYPTION`.
Không commit file `.env` hoặc mật khẩu SMTP vào source control.

## 3. Tài khoản mẫu

Sau khi chạy `php setup.php`:

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Admin | `admin@cinema.vn` | `admin123` |
| Staff | `staff@cinema.vn` | `password` |
| Customer | `customer@cinema.vn` | `password` |

**Lưu ý:** Đây là tài khoản phục vụ chạy thử đồ án. Hãy đổi mật khẩu trước khi triển khai thật và không dùng các mật khẩu mẫu trên môi trường công khai.

## 4. Phân quyền

- **Admin:** Quản lý toàn bộ hệ thống.
- **Staff:** Xem lịch chiếu, xem và cập nhật ca trực cá nhân, thực hiện soát vé; tạo báo cáo bảo trì và xử lý các sự cố/khiếu nại được phân công. Staff không được truy cập các khu vực quản lý tài khoản, phim, phòng, suất chiếu, bắp nước hoặc mã giảm giá.
- **Customer:** Đăng ký, đăng nhập, tìm phim, xem lịch chiếu, đặt vé, quản lý vé cá nhân và gửi khiếu nại gắn với vé đã thanh toán.

## 5. Các chức năng đang có trong source

- Trang chủ, danh sách phim, tìm kiếm phim, lọc theo thể loại, chi tiết phim.
- Bộ dữ liệu demo gồm 16 phim, nhiều thể loại và poster SVG được lưu ngay trong source để không phụ thuộc dịch vụ ảnh bên ngoài.
- Script setup tự bổ sung lịch chiếu cho 7 ngày tiếp theo (tối đa 2 phòng × 5 khung giờ/ngày) và sinh sơ đồ ghế cho từng suất; chạy lại không tạo trùng suất cùng phòng/giờ.
- Lịch chiếu, bảng giá, thông tin rạp và ưu đãi.
- Đăng ký, đăng nhập, phân quyền theo vai trò.
- Quên mật khẩu bằng email OTP: yêu cầu reset, xác thực OTP 6 số, reset token một lần và mật khẩu mới.
- Trang tài khoản cho phép thành viên cập nhật họ tên, email và số điện thoại.
- Đăng nhập sai 5 lần sẽ bị tạm khóa 15 phút theo tài khoản và địa chỉ IP.
- Chọn ghế, tạo đơn đặt vé, thanh toán bằng phương thức đã cấu hình.
- Ví nội bộ, lịch sử đặt vé, vé điện tử và mã QR.
- Danh sách yêu thích, đánh giá phim, thông báo.
- Khu vực quản trị phim, phòng/ghế, suất chiếu, đơn vé, soát vé và bắp nước/mã giảm giá.
- Theo dõi sự cố/bảo trì: ghi nhận ảnh minh chứng, phân công nhân viên, đặt hạn xử lý, lưu lịch sử và Admin xác nhận hoàn thành. Ghế sự cố được khóa đặt; phòng có sự cố nghiêm trọng được tạm ngừng đến khi xác nhận khắc phục.
- Đặt vé nhóm: tạo mã mời, mời thành viên đã đăng nhập, mỗi người chọn một ghế; người tạo trả chung hoặc các thành viên chia đều thanh toán qua ví nội bộ.
- Quản lý khiếu nại vé: khách gửi yêu cầu trên vé của chính mình; Admin phân công nhân viên, cập nhật trạng thái và phản hồi, nhân viên chỉ xử lý yêu cầu được giao.
- Quản lý ca trực: Admin phân công nhân viên theo thời gian, nhiệm vụ và phòng; hệ thống chặn các ca trùng giờ cho cùng một nhân viên. Nhân viên xem lịch cá nhân và đánh dấu hoàn thành.
- Cảnh báo soát vé: lưu nhật ký mỗi lượt soát; phát hiện mã vé không tồn tại/không hợp lệ, quét trùng, nhiều lần quét thất bại trong 5 phút và lượt quét ngoài khung thời gian suất chiếu. Cảnh báo hiện tại màn hình Đơn vé & Soát vé.

Các bảng cho các nghiệp vụ mới được tạo idempotent từ các file `database/*_feature.sql` khi chạy `php setup.php`.

## 6. Ghi chú nghiệp vụ và giới hạn hiện tại

- Khi tạo suất chiếu, hệ thống sinh danh sách ghế cho suất chiếu.
- Quy trình giữ ghế sử dụng transaction và khóa bản ghi để hạn chế hai người đặt cùng ghế.
- Thời gian giữ ghế mặc định là 10 phút.
- Đơn chờ thanh toán hết hạn sẽ được đóng; ghế, tồn kho bắp nước và lượt sử dụng coupon được giải phóng để có thể đặt lại.
- Việc xác nhận thanh toán và phát hành vé được xử lý trong transaction.
- Các phương thức VNPay/MoMo trong database mới là cấu hình phương thức; **chưa được xem là tích hợp cổng thanh toán thật** nếu chưa có thông tin merchant, chữ ký và callback xác thực từ nhà cung cấp.
- Mã QR cần được kiểm thử cùng thiết bị/quy trình quét thực tế trước khi nghiệm thu.
- Nên kiểm thử lại toàn bộ luồng đặt vé, hết hạn giữ ghế, hoàn/hủy và soát vé trên database riêng trước khi demo.

## 7. Đưa source code lên GitHub

Mở Terminal tại thư mục `DATN`:

```bash
git init
git add .
git status
git commit -m "Initial commit - CineNow cinema booking"
git branch -M main
git remote add origin https://github.com/TEN_TAI_KHOAN/TEN_REPOSITORY.git
git push -u origin main
```

Thay URL mẫu bằng link repository GitHub của nhóm.

Nếu repository đã có remote `origin`, không chạy lại lệnh `git remote add origin`. Kiểm tra bằng:

```bash
git remote -v
```

Sau khi nhóm cập nhật code, lấy code mới:

```bash
git pull origin main
```

Đẩy thay đổi của bạn:

```bash
git add .
git commit -m "Improve cinema booking website"
git push origin main
```

Nếu làm trên nhánh riêng, thay `main` bằng tên nhánh của bạn.

## 8. Quy tắc an toàn khi đẩy GitHub

- Không đưa file `.env`, mật khẩu database, API key hoặc thông tin thanh toán thật lên GitHub.
- Không xóa file `.gitignore`.
- Chỉ đưa `.env.example` lên GitHub; mỗi thành viên tự tạo `.env` trên máy mình.
- Không commit dữ liệu khách hàng thật hoặc bản sao database có thông tin cá nhân.
- Trước khi commit, luôn kiểm tra `git status` và rà soát các file được staged.

## 9. Cấu trúc thư mục

```text
DATN/
├── app/
│   ├── Controllers/
│   ├── Core/
│   ├── Models/
│   └── Views/
├── config/
├── database/
│   ├── cinema_complete.sql
│   └── seed_sample_data.sql
├── public/
├── .env.example
├── .gitignore
├── index.php
├── setup.php
└── README.md
```
