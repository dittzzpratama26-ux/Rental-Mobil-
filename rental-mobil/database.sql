-- =========================================================
-- DATABASE: rental_mobil  (VERSI 2 - Integrasi Telegram Bot)
-- Import lewat phpMyAdmin -> tab Import (instalasi BARU).
-- Jika database lama sudah ada, gunakan migrasi_v2.sql.
--
-- Tabel inti      : users, mobil, booking, layanan_mobil,
--                   ketersediaan_mobil, booking_layanan
-- Tabel tambahan  : riwayat_status_booking,
--                   telegram_sessions, telegram_log
-- =========================================================

CREATE DATABASE IF NOT EXISTS rental_mobil CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE rental_mobil;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS telegram_log, telegram_sessions, riwayat_status_booking, notifikasi,
                     booking_layanan, ketersediaan_mobil, layanan_mobil, booking, mobil, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
-- TABLE: users
-- telegram_chat_id   : chat Telegram yang tertaut ke akun ini
-- telegram_link_code : kode sementara untuk perintah /hubungkan di bot
-- is_guest           : 1 = akun otomatis dibuat bot (belum punya akun web)
-- ---------------------------------------------------------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  nama_lengkap VARCHAR(100) DEFAULT NULL,
  no_hp VARCHAR(20) DEFAULT NULL,
  telegram_chat_id BIGINT DEFAULT NULL UNIQUE,
  telegram_username VARCHAR(64) DEFAULT NULL,
  telegram_link_code VARCHAR(12) DEFAULT NULL,
  telegram_link_expired DATETIME DEFAULT NULL,
  is_guest TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE: mobil
-- ---------------------------------------------------------
CREATE TABLE mobil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  tahun INT NOT NULL,
  harga DECIMAL(12,2) NOT NULL,
  gambar VARCHAR(255) DEFAULT NULL,
  deskripsi TEXT
) ENGINE=InnoDB;

CREATE INDEX idx_mobil_nama ON mobil(nama);
CREATE INDEX idx_mobil_tahun ON mobil(tahun);

-- ---------------------------------------------------------
-- TABLE: booking
-- sumber : asal pemesanan (web / telegram)
-- ---------------------------------------------------------
CREATE TABLE booking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_booking VARCHAR(20) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  mobil_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  tgl_rental DATE NOT NULL,
  lama_sewa INT NOT NULL,
  tgl_selesai DATE NOT NULL,
  harga_mobil DECIMAL(12,2) NOT NULL,
  harga_layanan DECIMAL(12,2) DEFAULT 0,
  total_harga DECIMAL(12,2) NOT NULL,
  status ENUM('pending','dikonfirmasi','berlangsung','selesai','dibatalkan') NOT NULL DEFAULT 'pending',
  sumber ENUM('web','telegram') NOT NULL DEFAULT 'web',
  reminder_sent TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_mobil FOREIGN KEY (mobil_id) REFERENCES mobil(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_booking_status ON booking(status);
CREATE INDEX idx_booking_tgl ON booking(tgl_rental);

-- ---------------------------------------------------------
-- TABLE: layanan_mobil
-- ---------------------------------------------------------
CREATE TABLE layanan_mobil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_layanan VARCHAR(100) NOT NULL,
  deskripsi TEXT,
  harga DECIMAL(12,2) NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE: ketersediaan_mobil  (SATU BARIS PER HARI SEWA)
-- ---------------------------------------------------------
CREATE TABLE ketersediaan_mobil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mobil_id INT NOT NULL,
  tanggal DATE NOT NULL,
  status ENUM('tersedia','dipesan') NOT NULL DEFAULT 'tersedia',
  booking_id INT DEFAULT NULL,
  CONSTRAINT fk_ketersediaan_mobil FOREIGN KEY (mobil_id) REFERENCES mobil(id) ON DELETE CASCADE,
  CONSTRAINT fk_ketersediaan_booking FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_ketersediaan ON ketersediaan_mobil(mobil_id, tanggal, status);

-- ---------------------------------------------------------
-- TABLE: booking_layanan
-- ---------------------------------------------------------
CREATE TABLE booking_layanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  layanan_id INT NOT NULL,
  hrg_saat_pesan DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_bl_booking FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE CASCADE,
  CONSTRAINT fk_bl_layanan FOREIGN KEY (layanan_id) REFERENCES layanan_mobil(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- TABEL BARU: RIWAYAT STATUS & TELEGRAM
-- =========================================================

-- ---------------------------------------------------------
-- TABLE: riwayat_status_booking  (jejak audit perubahan status)
-- diubah_oleh : web_user / web_admin / telegram_user / telegram_admin / sistem
-- ---------------------------------------------------------
CREATE TABLE riwayat_status_booking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  status_lama VARCHAR(20) DEFAULT NULL,
  status_baru VARCHAR(20) NOT NULL,
  diubah_oleh VARCHAR(30) NOT NULL DEFAULT 'sistem',
  user_id INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rsb_booking FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE: telegram_sessions  (status percakapan bot, mis. alur booking)
-- ---------------------------------------------------------
CREATE TABLE telegram_sessions (
  chat_id BIGINT PRIMARY KEY,
  step VARCHAR(30) NOT NULL DEFAULT 'idle',
  data TEXT,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- TABLE: telegram_log  (log pesan masuk & keluar bot)
-- ---------------------------------------------------------
CREATE TABLE telegram_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chat_id BIGINT DEFAULT NULL,
  arah ENUM('masuk','keluar') NOT NULL,
  pesan TEXT,
  status ENUM('ok','gagal') NOT NULL DEFAULT 'ok',
  keterangan VARCHAR(255) DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE INDEX idx_tglog_waktu ON telegram_log(created_at);

-- =========================================================
-- DATA CONTOH
-- Admin default  : username = admin , password = admin123
-- (segera ganti password setelah login pertama)
-- =========================================================
INSERT INTO users (username, password, role, nama_lengkap) VALUES
('admin', '$2y$12$WNxKM1du5CdzFy98HvupW.UXldU4VvJIxPjNi6.nRpN0kZfDU3MD.', 'admin', 'Administrator');

INSERT INTO mobil (nama, tahun, harga, gambar, deskripsi) VALUES
('Toyota Avanza', 2022, 350000, 'avanza.jpg', 'MPV keluarga, irit BBM, kapasitas 7 orang.'),
('Toyota Avanza', 2020, 300000, 'avanza2020.jpg', 'MPV keluarga tahun 2020, kondisi terawat.'),
('Honda Brio', 2023, 300000, 'brio.jpg', 'City car lincah, cocok untuk dalam kota.'),
('Daihatsu Xenia', 2021, 320000, 'xenia.jpg', 'MPV nyaman untuk perjalanan jauh.'),
('Toyota Innova', 2022, 500000, 'innova.jpg', 'MPV premium, nyaman untuk keluarga besar.'),
('Toyota Innova', 2019, 420000, 'innova2019.jpg', 'MPV premium tahun 2019.'),
('Honda HR-V', 2023, 450000, 'hrv.jpg', 'SUV stylish dengan fitur lengkap.'),
('Mitsubishi Pajero', 2022, 700000, 'pajero.jpg', 'SUV tangguh untuk segala medan.');

INSERT INTO layanan_mobil (nama_layanan, deskripsi, harga) VALUES
('Sewa Pengemudi', 'Mobil disewa lengkap dengan sopir berpengalaman.', 150000),
('Lepas Kunci', 'Mobil disewa tanpa pengemudi (self drive).', 0),
('Antar Jemput Bandara', 'Layanan antar jemput dari/ke bandara.', 100000);
