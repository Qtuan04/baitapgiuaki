# 🛒 Quản lý Sản phẩm + Người dùng

Project PHP thuần + MySQL quản lý sản phẩm theo từng người dùng.

---

## 📁 Cấu trúc thư mục

```
project/
├── config/
│   └── database.php       # Cấu hình kết nối MySQL
├── assets/
│   └── style.css          # CSS giao diện
├── init.php               # Khởi tạo database & bảng
├── signup.php             # Đăng ký tài khoản
├── login.php              # Đăng nhập
├── logout.php             # Đăng xuất
├── product.php            # Danh sách sản phẩm (tìm kiếm, sắp xếp, phân trang)
├── add_product.php        # Thêm sản phẩm
├── edit_product.php       # Sửa sản phẩm
└── delete_product.php     # Xóa sản phẩm
```

---

## ⚙️ Yêu cầu hệ thống

- PHP >= 7.4
- MySQL >= 5.7 hoặc MariaDB >= 10.3
- Web server: Apache (XAMPP/WAMP/LAMP) hoặc Nginx

---

## 🚀 Hướng dẫn cài đặt & chạy

### Bước 1: Cài đặt XAMPP (hoặc WAMP)

Tải và cài đặt [XAMPP](https://www.apachefriends.org/) nếu chưa có.

### Bước 2: Copy project vào thư mục web

```
# XAMPP trên Windows
C:\xampp\htdocs\project\

# XAMPP trên Linux/Mac
/opt/lampp/htdocs/project/
```

### Bước 3: Cấu hình database

Mở file `config/database.php` và chỉnh sửa thông tin kết nối:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');    // Username MySQL của bạn
define('DB_PASS', '');        // Password MySQL của bạn
```

### Bước 4: Khởi tạo database

Mở trình duyệt và truy cập:

```
http://localhost/project/init.php
```

Nhấn nút **"🚀 Khởi tạo dữ liệu"** để tạo database và bảng tự động.

### Bước 5: Sử dụng

Truy cập:
```
http://localhost/project/signup.php   → Đăng ký tài khoản
http://localhost/project/login.php    → Đăng nhập
http://localhost/project/product.php  → Quản lý sản phẩm
```

---

## 🗄️ SQL thủ công (nếu không dùng init.php)

Chạy các lệnh SQL sau trong phpMyAdmin hoặc MySQL CLI:

```sql
-- Tạo database
CREATE DATABASE IF NOT EXISTS `db_products`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `db_products`;

-- Tạo bảng users
CREATE TABLE IF NOT EXISTS `users` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `fullname`   VARCHAR(100)  NOT NULL,
    `email`      VARCHAR(100)  NOT NULL UNIQUE,
    `password`   VARCHAR(255)  NOT NULL,
    `address`    VARCHAR(255)  DEFAULT NULL,
    `birthday`   DATE          DEFAULT NULL,
    `created_at` DATETIME      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tạo bảng products
CREATE TABLE IF NOT EXISTS `products` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`     INT           NOT NULL,
    `name`        VARCHAR(150)  NOT NULL,
    `description` TEXT          DEFAULT NULL,
    `price`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `created_at`  DATETIME      DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_products_user`
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## ✨ Tính năng

| Tính năng | Mô tả |
|-----------|-------|
| Đăng ký | Tạo tài khoản với họ tên, email, mật khẩu, ngày sinh, địa chỉ |
| Đăng nhập | Xác thực bằng email + password |
| Quản lý sản phẩm | Thêm, sửa, xóa sản phẩm |
| Tìm kiếm | Tìm theo tên sản phẩm (LIKE) |
| Sắp xếp | Theo giá tăng/giảm, ngày tạo mới/cũ |
| Phân trang | 5 sản phẩm/trang |
| Xác nhận xóa | Hộp thoại confirm() trước khi xóa |

## 🔒 Bảo mật

- Prepared Statements chống SQL Injection
- `password_hash()` / `password_verify()` cho mật khẩu
- `htmlspecialchars()` chống XSS
- Kiểm tra `user_id` khi sửa/xóa (chỉ thao tác sản phẩm của mình)
- Session regeneration sau đăng nhập
- Kiểm tra session trên mọi trang cần xác thực
