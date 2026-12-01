-- SPORTIFY — Skema database MySQL (sesuai Gambar Kerja / ER Diagram soal)
-- 6 tabel: users, jenis_lapangan, lapangan, tarif, booking, audit_log
-- Kolom tambahan di booking diizinkan oleh soal (poin 5: "boleh menambah kolom").

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(255) NOT NULL,
  username VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('penyewa', 'petugas', 'admin') NOT NULL DEFAULT 'penyewa',
  no_hp VARCHAR(30) NULL,
  email VARCHAR(255) NULL UNIQUE,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jenis_lapangan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lapangan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(255) NOT NULL,
  jenis_id INT NOT NULL,
  gambar VARCHAR(255) NULL,
  jam_buka TIME NOT NULL,
  jam_tutup TIME NOT NULL,
  jam_mulai_lampu TIME NOT NULL,
  status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_lapangan_jenis FOREIGN KEY (jenis_id) REFERENCES jenis_lapangan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tarif (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lapangan_id INT NOT NULL,
  tipe_hari ENUM('weekday', 'weekend') NOT NULL,
  pakai_lampu TINYINT(1) NOT NULL DEFAULT 0,
  harga_per_jam DECIMAL(12,2) NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX idx_tarif_lookup (lapangan_id, tipe_hari, pakai_lampu),
  CONSTRAINT fk_tarif_lapangan FOREIGN KEY (lapangan_id) REFERENCES lapangan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE booking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  lapangan_id INT NOT NULL,
  tanggal DATE NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  durasi_jam INT NOT NULL,
  total_biaya DECIMAL(12,2) NOT NULL,
  status ENUM('menunggu_pembayaran', 'dibayar', 'dibatalkan', 'selesai') NOT NULL,
  metode_pembayaran VARCHAR(20) NULL,
  created_at TIMESTAMP NULL,
  kode_booking VARCHAR(255) NOT NULL UNIQUE,
  alasan_pembatalan TEXT NULL,
  bukti_pembayaran VARCHAR(255) NULL,
  batas_pembayaran TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX idx_booking_lookup (lapangan_id, tanggal, status),
  INDEX idx_booking_user (user_id, status),
  CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_lapangan FOREIGN KEY (lapangan_id) REFERENCES lapangan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  aksi ENUM('login', 'logout', 'booking', 'bayar', 'batal', 'ekspor') NOT NULL,
  booking_id INT NULL,
  waktu TIMESTAMP NOT NULL,
  INDEX idx_audit_user_aksi (user_id, aksi),
  INDEX idx_audit_waktu (waktu),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_audit_booking FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
