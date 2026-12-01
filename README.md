# SPORTIFY Backend API — Laravel

Backend REST API untuk aplikasi **Penyewaan Lapangan** (Uji Asesmen Kelas Industri XII RPL — SMKN 8 Malang).

## Ringkasan
- **Framework**: Laravel (PHP 8.3+)
- **Database**: MySQL
- **Prefix API**: `/api/v1`
- **Skema**: 6 tabel sesuai Gambar Kerja — `users`, `jenis_lapangan`, `lapangan`, `tarif`, `booking`, `audit_log` (plus `personal_access_tokens` untuk token Sanctum).

## Role
1. **Penyewa** — daftar, login, lihat jadwal, booking, lihat bukti, batalkan sendiri.
2. **Petugas** — lihat daftar booking, konfirmasi pembayaran, batalkan, tandai selesai.
3. **Admin** — kelola jenis lapangan/lapangan/gambar/tarif/user, rekap pendapatan + ekspor, audit log.

## Instalasi
```bash
composer install
cp .env.example .env   # sesuaikan DB
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Akun dummy (password `password123`): `admin`, `petugas1`, `petugas2`, `penyewa1`, `penyewa2`.

## Endpoint utama
- `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`
- `GET /jenis-lapangan`, `GET /lapangan`, `GET /lapangan/{id}`, `GET /lapangan/{id}/availability`
- `GET /bookings`, `POST /bookings`, `GET /bookings/{id}`, `POST /bookings/{id}/cancel`, `POST /bookings/{id}/bukti`
- `GET /lapangan/{id}/price` (pratinjau harga slot tanpa membuat booking)
- `GET /profile`, `PUT /profile`, `PUT /profile/password`
- Petugas: `GET /petugas/bookings`, `GET /petugas/bookings/{id}`, `POST /petugas/bookings/{id}/approve|confirm|cancel|complete`
- Admin: CRUD `/admin/lapangan`, `/admin/jenis-lapangan`, `/admin/lapangan/{id}/tarif`, `/admin/users`, `GET /admin/bookings`, `GET /admin/laporan/pendapatan`, `GET /admin/laporan/pendapatan/export` (CSV), `GET /admin/audit-log`

## Alur Booking
Pilih lapangan → lihat slot kosong + harga (`/lapangan/{id}/availability`, `/lapangan/{id}/price`) → buat booking (**pembayaran tunai/cash saja, tanpa QRIS**) dengan status `menunggu_persetujuan` → petugas menyetujui (`POST /petugas/bookings/{id}/approve`) sehingga status menjadi `dibayar` dan **tiket (`kode_tiket`) diterbitkan** → tandai selesai (`selesai`). Booking hanya bisa dibatalkan sebelum disetujui petugas.

Halaman web `/booking` menyediakan wizard langkah demi langkah: pilih slot → rincian pembayaran (menampilkan harga nyata) → bayar tunai → tunggu persetujuan → terima tiket.

## Audit Log
Mencatat `login`, `logout`, `booking`, `bayar`, `batal`, `ekspor` (siapa, aksi, kapan).

## Testing
```bash
php artisan test
```
