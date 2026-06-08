# HELP-IN Laravel Web, MySQL, dan Mobile API

Project ini sekarang memakai satu stack utama:

- Backend dan web admin: Laravel 11
- Frontend web/admin: Laravel Blade + Vite
- Database: MySQL dari XAMPP
- Mobile integration: REST API Laravel Sanctum bearer token

Folder Next.js `frontend/` sudah tidak dipakai.

## 1. Jalankan XAMPP

1. Buka XAMPP Control Panel.
2. Start `Apache`.
3. Start `MySQL`.
4. Pastikan MySQL berjalan di `127.0.0.1:3306`.

## 2. Siapkan Database MySQL

Buka phpMyAdmin atau MySQL shell, lalu buat database:

```sql
CREATE DATABASE IF NOT EXISTS helpin_admin
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS helpin_admin_test
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

`helpin_admin` dipakai aplikasi. `helpin_admin_test` dipakai PHPUnit agar test tetap memakai MySQL.

## 3. Konfigurasi `.env`

Pastikan nilai utama seperti ini:

```env
APP_NAME="HELP-IN Admin"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
CORS_ALLOWED_ORIGINS=http://127.0.0.1:8000,http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpin_admin
DB_USERNAME=root
DB_PASSWORD=

PAYMENT_GATEWAY=midtrans
PAYMENT_CURRENCY=IDR
PAYMENT_EXPIRY_MINUTES=60
PAYMENT_CALLBACK_URL="${APP_URL}"
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_MERCHANT_ID=
MIDTRANS_IS_PRODUCTION=false

GOOGLE_CLIENT_ID=
GOOGLE_WEB_CLIENT_ID=
GOOGLE_CLIENT_IDS=
GOOGLE_MAPS_API_KEY=
GOOGLE_MAPS_BROWSER_KEY=
GOOGLE_MAPS_SERVER_KEY=
GOOGLE_MAPS_COUNTRY=ID
GOOGLE_MAPS_LANGUAGE=id
```

Untuk integrasi Google login mobile, isi `GOOGLE_WEB_CLIENT_ID` dengan OAuth Web Client ID, lalu isi `GOOGLE_CLIENT_IDS` dengan semua OAuth client ID mobile/web, pisahkan dengan koma.

## 4. Install Dependency

Jalankan dari root project:

```bash
composer install
npm install
```

Jika belum ada app key:

```bash
php artisan key:generate
```

## 5. Migrasi dan Seeder

```bash
php artisan migrate --seed
php artisan storage:link
```

Akun admin default setelah seeder:

| Role | Email | Password |
| --- | --- | --- |
| Super Admin | superadmin@helpin.id | password |
| Admin Staff | budi@helpin.id | password |
| Finance Team | finance@helpin.id | password |

Ganti password sebelum production.

## 6. Jalankan Web Admin Lokal

Terminal 1:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal 2 untuk asset development:

```bash
npm run dev
```

Buka:

```text
http://127.0.0.1:8000/login
```

## 7. Build untuk Publish

Sebelum upload ke hosting/VPS:

```bash
npm run build
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Upload project Laravel tanpa folder:

- `node_modules/`
- `vendor/` jika hosting menjalankan `composer install`
- file `.env` lokal jika akan diganti `.env` production

Pastikan folder berikut writable:

- `storage/`
- `bootstrap/cache/`

## 8. Base URL API Mobile

Local emulator Android:

```text
http://10.0.2.2:8000/api/v1
```

Local device fisik satu Wi-Fi:

```text
http://IP-LAPTOP-KAMU:8000/api/v1
```

Production:

```text
https://domain-kamu.com/api/v1
```

Untuk HP fisik, jalankan Laravel dengan host jaringan:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Cari IP laptop dengan:

```bash
ipconfig
```

Gunakan IPv4 Wi-Fi, contoh:

```text
http://192.168.1.20:8000/api/v1
```

## 9. Flow Integrasi Mobile

Header umum:

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer TOKEN_DARI_LOGIN
```

Urutan customer:

1. Register atau login.
2. Simpan token Sanctum dari response.
3. Tambahkan alamat tersimpan, bisa dari alamat manual atau titik lokasi GPS saat ini.
4. Ambil kategori layanan.
5. Ambil metode pembayaran.
6. Buat pesanan.
7. Buat transaksi pembayaran.
8. Polling status pembayaran/pesanan.
9. Kirim review setelah pesanan selesai.

Urutan worker:

1. Login.
2. Update profil worker.
3. Submit verifikasi worker.
4. Admin verifikasi dari web admin.
5. Worker update availability.
6. Worker lihat order, accept order, dan update status pekerjaan.

## 10. Endpoint Penting Mobile

Public:

```http
POST /auth/register
POST /auth/login
POST /auth/google
GET  /categories
GET  /payments/methods
GET  /workers
GET  /workers/{worker}
GET  /workers/{worker}/reviews
```

Authenticated:

```http
GET  /auth/profile
PUT  /auth/profile
POST /auth/logout

GET  /addresses
POST /addresses
PUT  /addresses/{address}
DELETE /addresses/{address}
POST /addresses/{address}/set-default

GET  /orders
POST /orders
GET  /orders/{order}
POST /orders/{order}/cancel
POST /orders/{order}/payments
GET  /orders/{order}/payments

GET  /transactions
GET  /transactions/{transaction}

GET  /orders/{order}/messages
POST /orders/{order}/messages

GET  /notifications
POST /reviews
POST /reviews/{review}/report

PUT  /worker/profile
POST /worker/verification
PUT  /worker/availability
GET  /worker/orders
POST /worker/orders/{orderId}/accept
PUT  /worker/orders/{orderId}/status
```

Semua path di atas diawali `/api/v1`.

## 11. Contoh Request Mobile

Login:

```http
POST /api/v1/auth/login
Content-Type: application/json
Accept: application/json

{
  "email": "customer@example.com",
  "password": "password"
}
```

Login Google dari mobile:

1. Aplikasi mobile menjalankan Google Sign-In memakai OAuth client ID milik Android/iOS/Web.
2. Ambil `idToken` dari hasil login Google.
3. Kirim `idToken` ke backend melalui endpoint berikut.
4. Simpan `token` Sanctum dari response sebagai bearer token untuk request berikutnya.

```http
POST /api/v1/auth/google
Content-Type: application/json
Accept: application/json

{
  "id_token": "ID_TOKEN_DARI_GOOGLE_SIGN_IN",
  "role": "customer",
  "device_name": "Pixel 8"
}
```

Untuk pendaftaran worker via Google, kirim juga `category_id`:

```http
POST /api/v1/auth/google
Content-Type: application/json
Accept: application/json

{
  "id_token": "ID_TOKEN_DARI_GOOGLE_SIGN_IN",
  "role": "worker",
  "category_id": 1,
  "device_name": "Android Worker"
}
```

Pastikan `.env` backend berisi semua OAuth client ID yang dipakai mobile/web:

```env
GOOGLE_CLIENT_IDS=android-client-id.apps.googleusercontent.com,ios-client-id.apps.googleusercontent.com,web-client-id.apps.googleusercontent.com
```

Buat order:

```http
POST /api/v1/orders
Authorization: Bearer TOKEN
Content-Type: application/json
Accept: application/json

{
  "category_id": 1,
  "description": "Butuh bersih rumah 2 kamar",
  "location": "Jakarta Pusat",
  "location_lat": -6.2,
  "location_lng": 106.816666,
  "payment_method": "qris",
  "total_amount": 50000,
  "notes": "Datang sore"
}
```

Atau pakai alamat tersimpan:

```http
POST /api/v1/orders
Authorization: Bearer TOKEN
Content-Type: application/json
Accept: application/json

{
  "category_id": 1,
  "description": "Butuh bersih rumah 2 kamar",
  "customer_address_id": 3,
  "payment_method": "qris",
  "total_amount": 50000
}
```

Simpan alamat dari lokasi customer saat ini:

```http
POST /api/v1/addresses
Authorization: Bearer TOKEN
Content-Type: application/json
Accept: application/json

{
  "label": "Lokasi Saat Ini",
  "latitude": -6.175392,
  "longitude": 106.827153,
  "source": "current_location",
  "is_default": true
}
```

Jika aplikasi mobile sudah mengambil hasil reverse-geocode dari `GET /maps/reverse-geocode?lat=...&lng=...`, kirim `address` juga agar tampilan alamat tersimpan lebih rapi.

Buat pembayaran:

```http
POST /api/v1/orders/1/payments
Authorization: Bearer TOKEN
Content-Type: application/json
Accept: application/json

{
  "payment_method": "qris"
}
```

## 12. Midtrans Webhook

Set notification URL Midtrans ke:

```text
https://domain-kamu.com/api/v1/payments/midtrans/webhook
```

Untuk local testing webhook, gunakan tunnel seperti ngrok:

```bash
ngrok http 8000
```

Lalu pakai URL HTTPS dari ngrok:

```text
https://xxxx.ngrok-free.app/api/v1/payments/midtrans/webhook
```

## 13. Verifikasi Sebelum Publish

Jalankan:

```bash
php artisan migrate:status
php artisan route:list --except-vendor
npm run build
php artisan test
```

Jika `php artisan test` gagal karena database test belum ada, buat `helpin_admin_test` seperti langkah nomor 2.
