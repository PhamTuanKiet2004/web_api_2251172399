# HỆ THỐNG QUẢN LÝ LỊCH HẸN KHÁM BỆNH (DOCTOR APPOINTMENT SYSTEM)
**Mã Sinh Viên (Student ID):** 2251172399

Dự án này bao gồm một Backend API (Laravel) và một Client Mobile App (Flutter) cho hệ thống quản lý phòng khám.

---

## 1. Cấu trúc dự án
- **Thư mục gốc (Root)**: Chứa mã nguồn Backend (Laravel).
- **`flutter_app_2251172399/`**: Chứa mã nguồn ứng dụng Mobile (Flutter).

---

## 2. Hướng dẫn cài đặt Backend (Laravel)

### Yêu cầu hệ thống:
- **PHP**: >= 8.2 (Khuyên dùng XAMPP bản mới nhất).
- **Composer**: Trình quản lý thư viện PHP.
- **MySQL**: Cơ sở dữ liệu.

### Các bước cài đặt:

#### Bước 1: Cấu hình Cơ sở dữ liệu
1. Mở **phpMyAdmin** (thường là `http://localhost/phpmyadmin`).
2. Tạo một cơ sở dữ liệu mới tên là: `db_exam_2251172399`.

#### Bước 2: Cấu hình môi trường
Tại thư mục gốc của dự án, copy file cấu hình mẫu `.env.example` thành `.env`:
```bash
cp .env.example .env
```
*Lưu ý: Nếu dùng Windows CMD, bạn có thể dùng lệnh `copy .env.example .env` hoặc copy thủ công.*

Mở file `.env` và cấu hình thông tin database:
```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_exam_2251172399
DB_USERNAME=root
DB_PASSWORD=
```

#### Bước 3: Cài đặt thư viện
Chạy lệnh sau để cài đặt các gói phụ thuộc (dependencies):
```bash
composer install
```

#### Bước 4: Tạo khóa ứng dụng (App Key)
```bash
php artisan key:generate
```

#### Bước 5: Chạy Migrations và Seeders
Lệnh này sẽ tạo các bảng trong database và thêm dữ liệu mẫu (Admin, Bác sĩ, Bệnh nhân):
```bash
php artisan migrate:fresh --seed
```

#### Bước 6: Khởi chạy Server
```bash
php artisan serve
```
Server sẽ chạy tại: `http://localhost:8000`.
API Base URL: `http://localhost:8000/api`.

---

## 3. Hướng dẫn cài đặt Frontend (Flutter)

### Yêu cầu hệ thống:
- **Flutter SDK**: Đã được cài đặt và cấu hình biến môi trường.
- **Thiết bị chạy thử**: Máy ảo Android (Emulator) hoặc thiết bị thật.

### Các bước cài đặt:

#### Bước 1: Di chuyển vào thư mục Flutter
```bash
cd flutter_app_2251172399
```

#### Bước 2: Cài đặt thư viện
```bash
flutter pub get
```

#### Bước 3: Chạy ứng dụng
```bash
flutter run
```

### Lưu ý quan trọng khi chạy máy ảo Android:
Nếu bạn dùng Android Emulator, `localhost` của máy tính được map tới địa chỉ `10.0.2.2`.
- Hãy đảm bảo trong file cấu hình API của Flutter (ví dụ `lib/core/constants.dart` hoặc nơi định nghĩa Base URL), địa chỉ API là `http://10.0.2.2:8000/api`.
- Nếu chạy trên thiết bị thật, hãy dùng IP LAN của máy tính (ví dụ `192.168.1.x`).

---

## 4. Tài khoản kiểm thử (Test Credentials)

| Vai trò | Email | Mật khẩu |
|---|---|---|
| **Admin** | `admin@example.com` | `password` |
| **Bệnh nhân (Patient)** | `patient1@example.com` | `password` |
| **Bác sĩ (Doctor)** | `doctor@example.com` | `password` |

---

## 5. Tài liệu API
Danh sách đầy đủ các lệnh CURL để kiểm thử bằng Postman có thể xem trong file `postman_curls.md` (nếu có) hoặc tham khảo code trong `routes/api.php`.
