# 🤝 HELP-IN Admin Dashboard

Panel administrasi internal untuk aplikasi marketplace jasa **HELP-IN**.

---

## 📋 Daftar Isi
1. [Persyaratan Sistem](#persyaratan-sistem)
2. [Instalasi](#instalasi)
3. [Konfigurasi Database](#konfigurasi-database)
4. [Menjalankan Aplikasi](#menjalankan-aplikasi)
5. [Akun Default Admin](#akun-default-admin)
6. [Struktur Proyek](#struktur-proyek)
7. [Daftar Halaman Admin](#daftar-halaman-admin)
8. [API Endpoints](#api-endpoints)
9. [Panduan Deploy](#panduan-deploy)

---

## ✅ Persyaratan Sistem

| Komponen    | Versi Minimum |
|-------------|---------------|
| PHP         | 8.2+          |
| Laravel     | 11.x          |
| MySQL       | 8.0+ / MariaDB 10.4+ |
| Composer    | 2.x           |
| Node.js     | 18+ (opsional, untuk asset build) |

---

## ⚡ Instalasi

### 1. Clone / Ekstrak Proyek
```bash
# Jika dari zip:
unzip helpin-admin.zip
cd helpin-admin

# Atau clone dari Git:
git clone https://github.com/yourrepo/helpin-admin.git
cd helpin-admin
```

### 2. Install Dependencies
```bash
composer install
```

### 3. Salin File Environment
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Edit File `.env`
```env
APP_NAME="HELP-IN Admin"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpin_admin
DB_USERNAME=root
DB_PASSWORD=your_password
```

---

## 🗄️ Konfigurasi Database

### 1. Buat Database MySQL
```sql
CREATE DATABASE helpin_admin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Jalankan Migrasi & Seeder
```bash
# Jalankan migrasi (buat semua tabel)
php artisan migrate

# Isi data dummy / default
php artisan db:seed

# Atau langsung keduanya sekaligus:
php artisan migrate --seed
```

### 3. Reset Database (jika perlu)
```bash
php artisan migrate:fresh --seed
```

---

## 🚀 Menjalankan Aplikasi

### Development
```bash
php artisan serve
# Akses: http://localhost:8000
```

### Storage Link (untuk upload file)
```bash
php artisan storage:link
```

### Optimize (untuk production)
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 🔐 Akun Default Admin

Setelah seeder berjalan, tersedia 3 akun admin:

| Nama         | Email                    | Password   | Role         |
|--------------|--------------------------|------------|--------------|
| Super Admin  | superadmin@helpin.id     | password   | Super Admin  |
| Budi Admin   | budi@helpin.id           | password   | Admin Staff  |
| Tim Keuangan | finance@helpin.id        | password   | Finance Team |

> ⚠️ **Ganti password** setelah login pertama kali di Production!

---

## 📁 Struktur Proyek

```
helpin-admin/
├── app/
│   ├── Exceptions/
│   │   └── Handler.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/                    ← API untuk Mobile App
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── OrderController.php
│   │   │   │   ├── ReviewController.php
│   │   │   │   ├── TransactionController.php
│   │   │   │   └── WorkerController.php
│   │   │   ├── ActivityLogController.php
│   │   │   ├── AuthController.php      ← Admin login/logout
│   │   │   ├── ChatController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── FinanceController.php
│   │   │   ├── NotificationController.php
│   │   │   ├── OrderController.php
│   │   │   ├── PromoController.php
│   │   │   ├── ReviewController.php
│   │   │   ├── SettingsController.php
│   │   │   ├── TransactionController.php
│   │   │   ├── UserController.php
│   │   │   └── WorkerController.php
│   │   └── Middleware/
│   │       └── AdminAuthenticate.php
│   ├── Models/
│   │   ├── ActivityLog.php
│   │   ├── AdminNotification.php
│   │   ├── AdminUser.php
│   │   ├── Chat.php
│   │   ├── Order.php
│   │   ├── Promo.php
│   │   ├── Review.php
│   │   ├── ServiceCategory.php
│   │   ├── SystemSetting.php
│   │   ├── Transaction.php
│   │   ├── User.php
│   │   └── Worker.php
│   └── Providers/
│       └── AppServiceProvider.php
│
├── config/
│   ├── app.php
│   ├── auth.php           ← Guard admin dikonfigurasi di sini
│   ├── cache.php
│   ├── cors.php
│   ├── database.php
│   ├── filesystems.php
│   ├── hashing.php
│   ├── logging.php
│   ├── mail.php
│   ├── queue.php
│   ├── sanctum.php
│   └── session.php
│
├── database/
│   ├── migrations/
│   │   ├── ..._create_users_table.php
│   │   ├── ..._create_service_categories_table.php
│   │   ├── ..._create_workers_table.php
│   │   ├── ..._create_orders_and_transactions_table.php
│   │   └── ..._create_supporting_tables.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── AdminUserSeeder.php
│       ├── ServiceCategorySeeder.php
│       ├── SystemSettingSeeder.php
│       ├── UserSeeder.php
│       ├── WorkerSeeder.php
│       ├── PromoSeeder.php
│       ├── OrderSeeder.php
│       ├── TransactionSeeder.php
│       ├── ReviewSeeder.php
│       └── ActivityLogSeeder.php
│
├── resources/views/
│   ├── layouts/app.blade.php      ← Master layout (sidebar + topbar)
│   ├── auth/login.blade.php
│   ├── dashboard/index.blade.php
│   ├── users/index.blade.php
│   ├── workers/index.blade.php
│   ├── orders/index.blade.php
│   ├── transactions/index.blade.php
│   ├── finance/index.blade.php
│   ├── promos/index.blade.php
│   ├── reviews/index.blade.php
│   ├── chats/
│   │   ├── index.blade.php
│   │   └── show.blade.php
│   ├── notifications/index.blade.php
│   ├── activity-log/index.blade.php
│   └── settings/index.blade.php
│
├── routes/
│   ├── web.php        ← Admin dashboard routes
│   ├── api.php        ← Mobile app API routes
│   └── console.php
│
├── public/
│   ├── index.php
│   └── .htaccess
│
├── bootstrap/
│   ├── app.php
│   └── providers.php
│
├── .env.example
├── artisan
├── composer.json
└── README.md
```

---

## 📄 Daftar Halaman Admin

| URL                  | Nama Halaman        | Keterangan                            |
|----------------------|---------------------|---------------------------------------|
| `/login`             | Login               | Halaman masuk admin                   |
| `/dashboard`         | Dashboard           | KPI, grafik tren, aktivitas terbaru   |
| `/users`             | Manajemen User      | Daftar, filter, blokir, export CSV    |
| `/workers`           | Manajemen Pekerja   | Verifikasi, rating, pendapatan        |
| `/orders`            | Manajemen Pesanan   | Status order, cancel, detail          |
| `/chats`             | Manajemen Chat      | Monitor percakapan in-app             |
| `/reviews`           | Ulasan & Rating     | Moderasi ulasan, sembunyikan, hapus   |
| `/transactions`      | Transaksi           | Riwayat bayar, refund, konfirmasi     |
| `/finance-report`    | Laporan Keuangan    | Revenue per kategori & metode bayar   |
| `/promos`            | Promo & Voucher     | CRUD kode promo / diskon              |
| `/notifications`     | Notifikasi          | Push notifikasi ke user / pekerja     |
| `/activity-log`      | Log Aktivitas       | Audit trail semua aksi admin          |
| `/settings`          | Pengaturan Sistem   | Umum, fee, kategori, manajemen admin  |

---

## 🔌 API Endpoints (Mobile App)

Base URL: `http://your-domain/api/v1`

### Authentication
| Method | Endpoint             | Deskripsi              |
|--------|----------------------|------------------------|
| POST   | `/auth/register`     | Registrasi pengguna baru |
| POST   | `/auth/login`        | Login & dapatkan token |
| POST   | `/auth/logout`       | Logout (hapus token)   |
| GET    | `/auth/profile`      | Profil pengguna        |
| PUT    | `/auth/profile`      | Update profil          |

### Categories & Workers
| Method | Endpoint                        | Deskripsi                    |
|--------|---------------------------------|------------------------------|
| GET    | `/categories`                   | Daftar kategori layanan      |
| GET    | `/workers`                      | Daftar pekerja tersedia      |
| GET    | `/workers/{id}`                 | Detail profil pekerja        |
| GET    | `/workers/{id}/reviews`         | Ulasan pekerja               |

### Orders (Customer)
| Method | Endpoint                        | Deskripsi                    |
|--------|---------------------------------|------------------------------|
| GET    | `/orders`                       | Riwayat pesanan saya         |
| POST   | `/orders`                       | Buat pesanan baru            |
| GET    | `/orders/{id}`                  | Detail pesanan               |
| POST   | `/orders/{id}/cancel`           | Batalkan pesanan             |

### Worker Actions
| Method | Endpoint                          | Deskripsi                  |
|--------|-----------------------------------|----------------------------|
| PUT    | `/worker/profile`                 | Update profil pekerja      |
| POST   | `/worker/verification`            | Submit dokumen verifikasi  |
| PUT    | `/worker/availability`            | Set status ketersediaan    |
| GET    | `/worker/orders`                  | Daftar pesanan masuk       |
| POST   | `/worker/orders/{id}/accept`      | Terima pesanan             |
| PUT    | `/worker/orders/{id}/status`      | Update status pengerjaan   |

### Reviews
| Method | Endpoint                        | Deskripsi                    |
|--------|---------------------------------|------------------------------|
| POST   | `/reviews`                      | Kirim ulasan pesanan         |
| POST   | `/reviews/{id}/report`          | Laporkan ulasan              |

### Transactions
| Method | Endpoint                        | Deskripsi                    |
|--------|---------------------------------|------------------------------|
| GET    | `/transactions`                 | Riwayat transaksi            |
| GET    | `/transactions/{id}`            | Detail transaksi             |

### Chat
| Method | Endpoint                        | Deskripsi                    |
|--------|---------------------------------|------------------------------|
| GET    | `/orders/{id}/messages`         | Daftar pesan dalam pesanan   |
| POST   | `/orders/{id}/messages`         | Kirim pesan                  |

### Notifications
| Method | Endpoint              | Deskripsi                      |
|--------|-----------------------|--------------------------------|
| GET    | `/notifications`      | Notifikasi untuk pengguna ini  |

---

## 🌐 Panduan Deploy ke Production

### Nginx Config
```nginx
server {
    listen 80;
    server_name helpin-admin.yourdomain.com;
    root /var/www/helpin-admin/public;
    index index.php;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Production Checklist
```bash
# 1. Set environment
APP_ENV=production
APP_DEBUG=false

# 2. Generate key
php artisan key:generate

# 3. Run migrations
php artisan migrate --force

# 4. Seed data awal
php artisan db:seed --force

# 5. Optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan icons:cache

# 6. Storage link
php artisan storage:link

# 7. Set permissions
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

---

## 🏗️ Database Schema

### Tabel Utama

```
users               → Pelanggan & pekerja (role: customer/worker/both)
admin_users         → Staff admin dashboard
workers             → Profil detail pekerja (extends users)
service_categories  → 8 kategori layanan
orders              → Pesanan (waiting→confirmed→in_progress→completed)
transactions        → Pembayaran setiap order
reviews             → Ulasan dari pelanggan ke pekerja
promos              → Kode diskon / voucher
chats               → Pesan dalam pesanan
admin_notifications → Broadcast notifikasi dari admin
activity_logs       → Audit trail semua aksi admin
system_settings     → Konfigurasi aplikasi (key-value)
```

---

## 🎨 Design System

| Token        | Value          | Penggunaan                 |
|--------------|----------------|----------------------------|
| Primary      | `#2563EB`      | Tombol, link, active nav   |
| Accent       | `#F59E0B`      | Highlight, badge warning   |
| Sidebar BG   | `#0F172A`      | Background sidebar         |
| Page BG      | `#F1F5F9`      | Background konten          |
| Success      | `#16A34A`      | Badge aktif / selesai      |
| Error        | `#DC2626`      | Badge blokir / gagal       |
| Font         | Inter          | Semua teks                 |

---

## 📞 Kontak & Support

- **Email Support**: support@helpin.id  
- **Developer**: HELP-IN Tech Team

---

*Dibuat dengan ❤️ menggunakan Laravel 11 + Blade + Chart.js*
