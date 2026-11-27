# SPORTIFY Backend API — Laravel 13

Backend REST API untuk platform pemesanan lapangan olahraga terpadu **SPORTIFY**, dikembangkan menggunakan **Laravel 13** dan **PHP 8.3+** dengan standar arsitektur clean, modular, dan menerapkan prinsip SOLID.

---

## 📌 Ringkasan Proyek

- **Nama Aplikasi**: SPORTIFY Backend API
- **Framework**: Laravel 13 (`v13.44.1`)
- **PHP**: PHP 8.3+
- **Database**: MySQL 8 (Didukung SQLite untuk suite testing otomatis)
- **Autentikasi**: Laravel Sanctum
- **Otorisasi**: Spatie Laravel Permission (Role & Permission)
- **Zona Waktu**: `Asia/Jakarta` (WIB)
- **Prefix API**: `/api/v1`

SPORTIFY merupakan website pemesanan lapangan olahraga milik satu perusahaan yang mengelola banyak lapangan olahraga secara terpusat (bukan sistem multi-vendor).

### 👥 Peran Pengguna (Role)
1. **ADMIN / PEMILIK**: Memiliki akses penuh terhadap manajemen pengguna, petugas, lapangan, tarif, fasilitas, jadwal, booking, pembayaran, laporan operasional, pengaturan perusahaan, dan audit log.
2. **PETUGAS**: Bertanggung jawab terhadap lapangan yang ditugaskan kepadanya. Dapat melihat jadwal dan booking pada lapangan penugasan, memvalidasi tiket digital, serta melakukan konfirmasi check-in.
3. **PENYEWA**: Pengguna publik yang dapat mendaftar, mencari katalog lapangan, mengecek ketersediaan kalender, melakukan reservasi booking sementara (temporary hold 15 menit), melakukan pembayaran QRIS, mendapatkan tiket digital ber-QR, dan mengelola profil.

---

## 🛠️ Persyaratan Sistem

- PHP `>= 8.3` (ekstensi: `pdo`, `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `bcmath`, `curl`)
- Composer `>= 2.8`
- MySQL `>= 8.0` atau MariaDB

---

## 🚀 Panduan Instalasi & Menjalankan Aplikasi

### 1. Klon Repositori & Masuk ke Folder Backend
```bash
cd backend
```

### 2. Instalasi Dependensi PHP
```bash
composer install
```

### 3. Konfigurasi Environment (`.env`)
Salin berkas `.env.example` ke `.env` (jika belum ada) dan sesuaikan konfigurasi database:
```env
APP_NAME=SPORTIFY
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sportify_db
DB_USERNAME=root
DB_PASSWORD=

FILESYSTEM_DISK=public
QUEUE_CONNECTION=database
```

Pastikan application key terisi:
```bash
php artisan key:generate
```

### 4. Eksekusi Migrasi & Seeder Lengkap
Jalankan migrasi dan seeder untuk membuat seluruh tabel dan data pengujian:
```bash
php artisan migrate:fresh --seed
```

### 5. Buat Symbolic Link Storage (Untuk Media/Foto)
```bash
php artisan storage:link
```

### 6. Menjalankan Server Pengembangan
```bash
php artisan serve
```
API akan aktif pada: `http://localhost:8000/api/v1`

### 7. Menjalankan Queue Worker & Scheduler
Buka terminal baru untuk memproses job dan rilis otomatis slot booking kedaluwarsa:
```bash
# Worker Queue
php artisan queue:work

# Scheduler (melepas temporary hold kedaluwarsa setiap menit)
php artisan schedule:work
```

Untuk mengeksekusi rilis slot kedaluwarsa secara manual:
```bash
php artisan sportify:release-expired-bookings
```

---

## 🔑 Akun & Kredensial Pengujian (Seeder)

Semua kata sandi default dummy adalah: `password123`

| Role | Username | Email | Keterangan |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin@sportify.test` | Akses penuh manajemen perusahaan |
| **Petugas 1** | `petugas1` | `petugas1@sportify.test` | Ditugaskan ke Lapangan 1 & Lapangan 2 |
| **Petugas 2** | `petugas2` | `petugas2@sportify.test` | Ditugaskan ke Lapangan 3 |
| **Penyewa 1** | `penyewa1` | `penyewa1@sportify.test` | Memiliki riwayat booking & tiket aktif |
| **Penyewa 2** | `penyewa2` | `penyewa2@sportify.test` | Memiliki booking menunggu pembayaran |

---

## 🧪 Menjalankan Pengujian (Automated Tests)

Pengujian feature dan unit dibangun menggunakan PHPUnit/Pest di atas SQLite in-memory:

```bash
# Menjalankan seluruh test suite
php artisan test

# Menjalankan test modul spesifik
php artisan test --filter=AuthTest
php artisan test --filter=FieldManagementTest
php artisan test --filter=BookingEngineTest
php artisan test --filter=PaymentTest
php artisan test --filter=TicketCheckinTest
php artisan test --filter=DashboardAndManagementTest
```

---

## 📖 Ringkasan Endpoint API

Format respon standar:
```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": {},
  "meta": null
}
```

### 1. Autentikasi & Profil (`/api/v1/auth`, `/api/v1/profile`)
- `POST /api/v1/auth/register` : Registrasi akun Penyewa (otomatis role `penyewa`).
- `POST /api/v1/auth/login` : Login dengan email/username dan password.
- `POST /api/v1/auth/logout` : Logout & revokasi token Sanctum saat ini.
- `GET /api/v1/auth/me` : Informasi pengguna terautentikasi lengkap dengan role dan permission.
- `POST /api/v1/auth/forgot-password` : Pembuatan token reset password.
- `POST /api/v1/auth/reset-password` : Reset password dengan token valid.
- `GET /api/v1/profile` : Mengambil data profil sendiri.
- `PUT /api/v1/profile` : Memperbarui data profil sendiri.
- `PUT /api/v1/profile/password` : Mengubah password akun sendiri.

### 2. Katalog Publik & Ketersediaan Lapangan
- `GET /api/v1/categories` : Daftar 7 kategori olahraga aktif.
- `GET /api/v1/fields` : Katalog lapangan aktif (filter kategori, lokasi, pencarian, sorting, paginasi).
- `GET /api/v1/fields/{slug}` : Detail lapangan berdasarkan slug.
- `GET /api/v1/fields/{id}/pricing` : Daftar tarif aktif lapangan.
- `GET /api/v1/fields/{id}/facilities` : Daftar fasilitas lapangan.
- `GET /api/v1/fields/{id}/availability?date=YYYY-MM-DD` : Slot ketersediaan per jam & harga.
- `GET /api/v1/fields/{id}/calendar?year=YYYY&month=MM` : Kalender ketersediaan bulanan.

### 3. Pemesanan & Pembayaran Penyewa
- `POST /api/v1/bookings` : Membuat booking (temporary hold 15 menit, hitung harga backend).
- `GET /api/v1/bookings` : Riwayat booking milik penyewa.
- `GET /api/v1/bookings/{id}` : Detail booking & status slot.
- `POST /api/v1/bookings/{id}/cancel` : Pembatalan booking.
- `POST /api/v1/bookings/{id}/payments` : Inisiasi instruksi pembayaran QRIS.
- `GET /api/v1/bookings/{id}/payment` : Mengambil informasi transaksi pembayaran booking.
- `POST /api/v1/payments/{id}/check-status` : Periksa & sinkronisasi status pembayaran ke gateway.
- `GET /api/v1/tickets` : Daftar tiket digital milik penyewa.
- `GET /api/v1/tickets/{id}/qr` : Mengambil payload dan token verifikasi QR tiket.

### 4. Operasional Petugas (`/api/v1/petugas`)
- `GET /api/v1/petugas/dashboard/summary` : Ringkasan statistik operasional lapangan penugasan.
- `GET /api/v1/petugas/dashboard/today-bookings` : Booking hari ini pada lapangan penugasan.
- `GET /api/v1/petugas/dashboard/schedules` : Jadwal mendatang lapangan penugasan.
- `GET /api/v1/petugas/dashboard/activities` : Riwayat check-in petugas.
- `GET /api/v1/petugas/fields` : Daftar lapangan yang ditugaskan ke petugas.
- `GET /api/v1/petugas/fields/{id}` : Detail lapangan (403 jika di luar penugasan).
- `GET /api/v1/petugas/bookings` : Daftar booking pada lapangan penugasan.
- `GET /api/v1/petugas/bookings/{id}` : Detail booking penugasan.
- `POST /api/v1/petugas/check-in/validate` : Validasi token QR / kode tiket.
- `POST /api/v1/petugas/check-in/confirm` : Konfirmasi check-in tiket (mencegah duplikasi).
- `GET /api/v1/petugas/check-in/history` : Log riwayat check-in petugas.

### 5. Manajemen Admin (`/api/v1/admin`)
- `GET /api/v1/admin/dashboard/summary` : Ringkasan metrik perusahaan (pendapatan, booking, users).
- `GET /api/v1/admin/dashboard/revenue` : Grafik pendapatan bulanan.
- `GET /api/v1/admin/dashboard/bookings` : Statistik status booking.
- `GET /api/v1/admin/dashboard/recent-activities` : 10 aktivitas audit log terbaru.
- `GET /api/v1/admin/dashboard/top-fields` : Lapangan terpopuler dengan jumlah pesanan.
- `GET /api/v1/admin/reports/revenue` : Laporan keuangan & pendapatan terperinci.
- `GET /api/v1/admin/reports/bookings` : Laporan riwayat booking perusahaan.
- `GET /api/v1/admin/reports/field-usage` : Laporan utilisasi lapangan.
- `GET /api/v1/admin/users` : Manajemen pengguna (filter role, status, search).
- `POST /api/v1/admin/staff` : Pembuatan akun petugas baru & penugasan lapangan.
- `PATCH /api/v1/admin/users/{id}/status` : Mengaktifkan/menonaktifkan akun pengguna.
- `GET /api/v1/admin/fields` : CRUD lapangan olahraga.
- `POST /api/v1/admin/fields/{id}/images` : Upload galeri foto lapangan.
- `POST /api/v1/admin/fields/{id}/pricing` : CRUD aturan tarif (weekday/weekend/day/night).
- `POST /api/v1/admin/staff/{id}/assign-fields` : Penugasan petugas ke lapangan.
- `GET /api/v1/admin/blocked-schedules` : Blokir jadwal lapangan untuk pemeliharaan/acara.
- `GET /api/v1/admin/transactions/summary` : Ringkasan seluruh transaksi pembayaran.
- `GET /api/v1/admin/audit-logs` : Log audit seluruh aktivitas sensitif sistem.
- `GET & PUT /api/v1/admin/settings/company` : Konfigurasi informasi & kebijakan perusahaan.

### 6. Webhook Pembayaran
- `POST /api/v1/webhooks/payments/{provider}` : Webhook transaksi pembayaran (diverifikasi via signature HMAC-SHA256, dilengkapi proteksi idempotensi).

---

## 🔒 Fitur Keamanan & Integritas Transaksi
- **Pencegahan Double Booking**: Validasi atomik dengan `lockForUpdate()`, penahanan slot sementara (`held`), dan pemeriksaan tumpang-tindih rentang waktu slot di database.
- **Perhitungan Harga Server-Side**: Frontend tidak dapat memanipulasi total harga; `PricingService` menghitung harga berdasarkan jam mulai, selesai, weekday vs weekend, dan tarif aktif.
- **Proteksi IDOR & Role Isolation**: Policy dan middleware membatasi akses antar-role secara ketat (Petugas dilarang mengakses lapangan yang tidak ditugaskan; Penyewa hanya dapat mengakses data pribadi).
- **Audit Logging**: Setiap aksi sensitif (login, perubahan user, pembuatan lapangan, perubahan tarif, booking, pembayaran, check-in, perubahan konfigurasi) otomatis tercatat pada tabel `audit_logs` dengan penghapusan field sensitif (password/token).
