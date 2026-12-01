-- =========================================================
-- MIGRASI v2: untuk database rental_mobil YANG SUDAH ADA
-- (data lama aman, tidak ada yang dihapus)
-- Jalankan lewat phpMyAdmin -> pilih database rental_mobil -> tab SQL/Import
-- =========================================================
USE rental_mobil;

-- 1) users: data Telegram
ALTER TABLE users
  ADD COLUMN nama_lengkap VARCHAR(100) DEFAULT NULL AFTER role,
  ADD COLUMN no_hp VARCHAR(20) DEFAULT NULL AFTER nama_lengkap,
  ADD COLUMN telegram_chat_id BIGINT DEFAULT NULL AFTER no_hp,
  ADD COLUMN telegram_username VARCHAR(64) DEFAULT NULL AFTER telegram_chat_id,
  ADD COLUMN telegram_link_code VARCHAR(12) DEFAULT NULL AFTER telegram_username,
  ADD COLUMN telegram_link_expired DATETIME DEFAULT NULL AFTER telegram_link_code,
  ADD COLUMN is_guest TINYINT(1) NOT NULL DEFAULT 0 AFTER telegram_link_expired,
  ADD UNIQUE KEY uq_users_chat (telegram_chat_id);

-- 2) booking: kode, tanggal selesai, sumber, reminder
ALTER TABLE booking
  ADD COLUMN kode_booking VARCHAR(20) DEFAULT NULL AFTER id,
  ADD COLUMN tgl_selesai DATE DEFAULT NULL AFTER lama_sewa,
  ADD COLUMN sumber ENUM('web','telegram') NOT NULL DEFAULT 'web' AFTER status,
  ADD COLUMN reminder_sent TINYINT(1) NOT NULL DEFAULT 0 AFTER sumber;

-- isi data lama
UPDATE booking SET kode_booking = CONCAT('RK', DATE_FORMAT(created_at,'%y%m%d'), '-', LPAD(id,4,'0')) WHERE kode_booking IS NULL;
UPDATE booking SET tgl_selesai = DATE_ADD(tgl_rental, INTERVAL (lama_sewa - 1) DAY) WHERE tgl_selesai IS NULL;

ALTER TABLE booking
  MODIFY kode_booking VARCHAR(20) NOT NULL,
  MODIFY tgl_selesai DATE NOT NULL,
  ADD UNIQUE KEY uq_booking_kode (kode_booking),
  ADD KEY idx_booking_status (status),
  ADD KEY idx_booking_tgl (tgl_rental);

-- 3) ketersediaan: ikut terhapus saat booking dihapus + index
ALTER TABLE ketersediaan_mobil DROP FOREIGN KEY fk_ketersediaan_booking;
ALTER TABLE ketersediaan_mobil
  ADD CONSTRAINT fk_ketersediaan_booking FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE CASCADE,
  ADD KEY idx_ketersediaan (mobil_id, tanggal, status);

-- isi hari-hari lanjutan untuk booking lama yang sewanya > 1 hari (booking aktif saja)
INSERT INTO ketersediaan_mobil (mobil_id, tanggal, status, booking_id)
SELECT b.mobil_id, DATE_ADD(b.tgl_rental, INTERVAL n.i DAY), 'dipesan', b.id
FROM booking b
JOIN (SELECT 1 i UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6
      UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11 UNION SELECT 12
      UNION SELECT 13 UNION SELECT 14 UNION SELECT 15 UNION SELECT 16 UNION SELECT 17 UNION SELECT 18
      UNION SELECT 19 UNION SELECT 20 UNION SELECT 21 UNION SELECT 22 UNION SELECT 23 UNION SELECT 24
      UNION SELECT 25 UNION SELECT 26 UNION SELECT 27 UNION SELECT 28 UNION SELECT 29) n
  ON n.i < b.lama_sewa
WHERE b.status <> 'dibatalkan';

-- booking lama yang dibatalkan tidak boleh menahan jadwal
DELETE k FROM ketersediaan_mobil k JOIN booking b ON b.id = k.booking_id WHERE b.status = 'dibatalkan';

-- 4) tabel baru
-- Notifikasi dikirim lewat Telegram saja (tidak disimpan di web).
-- Jika sebelumnya sudah ada tabel notifikasi, hapus:
DROP TABLE IF EXISTS notifikasi;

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

CREATE TABLE telegram_sessions (
  chat_id BIGINT PRIMARY KEY,
  step VARCHAR(30) NOT NULL DEFAULT 'idle',
  data TEXT,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE telegram_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  chat_id BIGINT DEFAULT NULL,
  arah ENUM('masuk','keluar') NOT NULL,
  pesan TEXT,
  status ENUM('ok','gagal') NOT NULL DEFAULT 'ok',
  keterangan VARCHAR(255) DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tglog_waktu (created_at)
) ENGINE=InnoDB;

-- 5) riwayat awal untuk booking lama
INSERT INTO riwayat_status_booking (booking_id, status_lama, status_baru, diubah_oleh, created_at)
SELECT id, NULL, status, 'sistem', created_at FROM booking;
