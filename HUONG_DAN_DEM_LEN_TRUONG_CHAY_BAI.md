# Hướng dẫn đem bài lên trường và chạy (Đồng Hành — Quản lý nhân viên)

## 1. Ghi nhớ nhanh

Bài này là web **PHP thuần + MySQL**. Trên máy trường chỉ cần làm đúng 6 bước:

```text
1. Mở XAMPP.
2. Start Apache.
3. Start MySQL.
4. Copy thư mục htdocs vào C:\xampp\htdocs\nhansu_bt3
5. Import file database.sql bằng phpMyAdmin (http://localhost/phpmyadmin).
6. Mở http://localhost/nhansu_bt3/
```

Khi chạy đúng, trang đầu tiên hiện ra là **Landing page giới thiệu Đồng Hành** (có mục thử chấm công minh họa và nút **Đăng nhập**).

> **Lưu ý:** Nếu chạy bằng PHP built-in server trên terminal thay cho Apache:
> ```powershell
> cd C:\xampp\htdocs\nhansu_bt3
> C:\xampp\php\php.exe -S 127.0.0.1:8093 router.php
> ```
> Sau đó mở `http://127.0.0.1:8093`.

---

## 2. Cấu trúc thư mục mang theo

```text
BT3-php-na-dem-len-truong
|-- htdocs
|-- database.sql
|-- HUONG_DAN_DEM_LEN_TRUONG_CHAY_BAI.md
|-- xampp-windows-x64-8.2.12-0-VS16-installer.exe
```

Ý nghĩa:
- `htdocs`: toàn bộ mã nguồn web (`public/`, `includes/`, `database/`, `router.php`, `index.php`).
- `database.sql`: tạo database `nhansu_bt3`, các bảng và dữ liệu demo.
- `HUONG_DAN_DEM_LEN_TRUONG_CHAY_BAI.md`: file hướng dẫn này.
- `xampp-windows-x64-8.2.12-0-VS16-installer.exe`: bộ cài XAMPP nếu máy trường chưa có.

---

## 3. Tài khoản cần nhớ để demo

| Vai trò | Tên đăng nhập | Mật khẩu | Ghi chú |
| --- | --- | --- | --- |
| **Admin** | `admin` | `admin123` | Quản trị viên (Nguyễn Thị Ngọc Anh) |
| **Nhân viên** | `user1` | `user123` | Nhân viên mẫu (Nguyễn Minh Anh) |

Các tài khoản nhân viên khác trong dữ liệu mẫu (cùng mật khẩu `user123`): `hoangnam`, `thuha`, `ducminh`, `ngoclinh`. Có thể đăng nhập bằng tên đăng nhập hoặc email.

---

## 4. Dữ liệu demo đã có sẵn sau khi import

- **4 phòng ban:** Nhân sự, Công nghệ, Kinh doanh, Tài chính.
- **3 chức vụ:** Trưởng phòng, Chuyên viên, Nhân viên.
- **6 nhân viên mẫu** (1 Admin, 5 Nhân viên).
- **Dữ liệu chấm công** các ngày làm việc gần đây (có cả đúng giờ và đi muộn).
- **2 đơn nghỉ phép** đang chờ duyệt để demo luồng duyệt đơn.
- **2 thông báo** mẫu trên hệ thống.

---

## 5. Checklist trước khi lên trường

```text
[ ] USB có thư mục htdocs.
[ ] USB có file database.sql.
[ ] USB có file HUONG_DAN_DEM_LEN_TRUONG_CHAY_BAI.md.
[ ] USB có file cài XAMPP .exe.
[ ] Đã nén dự phòng 1 bản .zip gửi Drive / Zalo / Telegram.
[ ] Nhớ tài khoản admin / admin123 và user1 / user123.
```
