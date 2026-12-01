# RentalKu v2 — Sistem Informasi Penyewaan Mobil Berbasis Web + Telegram Bot

Pengembangan Sistem Informasi Penyewaan Mobil Berbasis Web dengan Integrasi Telegram Bot
sebagai Media Pemesanan dan Notifikasi Otomatis. (PHP + MySQLi + MySQL/phpMyAdmin)

## Fitur baru
- **Pemesanan via Telegram**: /booking dipandu 5 langkah (mobil → nama → HP → tanggal → lama → layanan → konfirmasi).
- **Notifikasi otomatis**: **hanya via Telegram** (tidak disimpan di web): booking baru → admin (tombol ✅ Konfirmasi / ❌ Tolak);
  perubahan status → pelanggan; pembatalan pelanggan → admin; pengingat H-1.
- **Ketersediaan per hari** (rentang tanggal, bukan hanya hari pertama) + cek live di form.
- **Kode booking** unik (RK261115-A7K2), riwayat status, pembatalan oleh pelanggan.
- Panel admin **Telegram Bot** (status, webhook, tes kirim, log), Profil & tautan akun.

## Tabel database
Lama: users, mobil, booking, layanan_mobil, ketersediaan_mobil, booking_layanan
Baru: **riwayat_status_booking**, **telegram_sessions**, **telegram_log**
Kolom baru: users (nama_lengkap, no_hp, telegram_chat_id, telegram_username, telegram_link_code, is_guest),
booking (kode_booking, tgl_selesai, sumber, reminder_sent).

## Instalasi (XAMPP/Laragon)
1. Salin folder `rental-mobil` ke `htdocs`.
2. phpMyAdmin → Import:
   - **Instalasi baru**: `database.sql` (menghapus & membuat ulang database rental_mobil).
   - **Database lama sudah ada data**: pilih database rental_mobil → Import `migrasi_v2.sql`.
3. Cek `config/db.php`. Login admin awal: `admin` / `admin123` (segera ganti).
4. Pastikan ekstensi **curl** aktif (php.ini: `extension=curl`), lalu restart Apache.

## Membuat Bot Telegram
1. Telegram → @BotFather → `/newbot` → salin **token**.
2. Isi `config/telegram.php`: `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET`.
3. **Cek koneksi**: `php telegram/cek_koneksi.php` (cek cURL, database, token, hapus webhook lama, daftarkan menu bot).
   **Localhost (Windows)**: klik dua kali `jalankan_bot.bat` — biarkan jendelanya tetap terbuka
   (atau manual: `php telegram/polling.php`). Bot HANYA membalas selama proses ini berjalan.
   **Hosting HTTPS**: Admin → Telegram Bot → Pasang Webhook.
4. Admin → Telegram Bot → "Daftarkan menu perintah bot".
5. Login admin → Profil → Buat Kode Tautan → kirim `/hubungkan KODE` ke bot (atau klik tombol "Buka Telegram").
   Sekarang admin menerima notifikasi pesanan + tombol konfirmasi.
6. Pelanggan: Profil → Hubungkan Telegram, atau langsung chat bot (dibuatkan akun tamu otomatis; jika kemudian menautkan akun web, datanya digabung).

## Pengingat H-1 (opsional)
Jadwalkan harian: `php cron/reminder.php` (Windows Task Scheduler / cron Linux).

## Perintah bot
Pelanggan: /start /menu /mobil /cari avanza 2022 /layanan /booking /status KODE /riwayat /batal KODE /hubungkan KODE /putuskan
Umum: /id (lihat Chat ID)
Admin: /pesanan /konfirmasi KODE /tolak KODE /mulai KODE /selesai KODE /pendapatan

## Alur status
pending → dikonfirmasi → berlangsung → selesai; pending/dikonfirmasi → dibatalkan (final, jadwal mobil dibebaskan).
Pelanggan hanya boleh membatalkan yang masih pending.

## Struktur baru
telegram/{handler,webhook,polling}.php · includes/{telegram,notifikasi,booking_service,akun_telegram}.php
api/cek_ketersediaan.php · cron/reminder.php · admin/telegram.php · profil.php

## Link bot untuk pelanggan
https://t.me/Assistant_Sewa_Mobil_bot — tampil otomatis di navbar, beranda, footer, halaman booking, dan panel Admin → Telegram Bot (ada tombol bagikan via WhatsApp). Ubah `TELEGRAM_BOT_USERNAME` di config/telegram.php bila bot diganti.

## Link website untuk pelanggan
Isi `URL_WEB` di config/telegram.php dengan alamat web yang bisa dibuka dari internet. Setelah itu: tombol "🌐 Buka Website" muncul di menu bot, perintah `/web` aktif, dan Admin → Telegram Bot punya tombol "Kirim link website ke pelanggan" + bagikan via WhatsApp. Localhost/IP lokal diabaikan otomatis (Telegram menolak tombol ke alamat itu).

## Menjalankan bot tanpa terminal
Admin → Telegram Bot → **▶ Jalankan bot dari browser** (atau buka `telegram/jalan.php?key=SECRET`). Proses tetap hidup di server walau tab ditutup (maks 8 jam). Panel menampilkan status bot berjalan / belum. Alternatif: `jalankan_bot.bat`.
/start menampilkan menu: Lihat Mobil, Harga Sewa, Booking Mobil, Menuju Website, Riwayat, Bantuan.

## Telegram = notifikasi saja (tanpa booking di bot)
- **Booking hanya lewat website.** Bot tidak punya alur pemesanan; /booking hanya menjelaskan cara memesan.
- Bot menyediakan: info mobil & harga (/mobil /harga /cari /layanan), cek status (/status /riwayat), link website (/web), dan **notifikasi otomatis** (booking diterima, dikonfirmasi/ditolak, berlangsung, selesai, pengingat H-1; admin: pesanan baru, pesanan dikonfirmasi, pesanan dibatalkan).
- **Tautkan akun web ke Telegram (1 klik):** login → klik banner/tombol *Tautkan Telegram* (`tautkan.php`) → Telegram terbuka → tekan *Start*. Akun langsung tertaut dan notifikasi masuk ke chat itu. Banner pengingat tampil di semua halaman selama akun belum tertaut (pelanggan maupun admin).
- Admin menautkan akunnya dengan cara yang sama agar menerima notifikasi pesanan baru.

- **Admin di Telegram hanya menerima notifikasi** (tanpa tombol/perintah aksi). Konfirmasi atau pembatalan pesanan dilakukan di panel web (Admin → Pesanan Masuk); hasilnya otomatis dikirim ke Telegram pelanggan dan admin.

## Menu /start dengan logo + link website (pembaruan)
- `/start` sekarang menampilkan **logo RentalKu** (`assets/logo_banner.jpg`) bersama tombol menu. Ganti file itu dengan logo Anda sendiri (JPG, disarankan 1280x640) bila perlu.
- Menu baru **👤 Akun Saya** (`/akun`): tiap pengguna hanya melihat akun dan pesanannya sendiri (dipisah per chat Telegram yang tertaut).
- Satu bot Telegram milik admin (token di `config/telegram.php`), semua pelanggan memakai bot yang sama tetapi datanya terpisah per akun.
- Admin → Telegram Bot → **Daftarkan menu perintah bot** juga memasang tombol Menu (membuka website bila `URL_WEB` memakai https) dan deskripsi bot.
- **Foto profil bot**: Telegram → @BotFather → `/setuserpic` → pilih bot → kirim `assets/logo.png`.
  Gambar di layar sambutan sebelum START: `/setdescriptionpic` → kirim `assets/logo_banner.jpg`.

### Membuat link website yang bisa dikirim
1. Website saat ini di localhost, jadi perlu alamat publik. Cara cepat (gratis): pasang `cloudflared`, lalu jalankan
   `cloudflared tunnel --url http://localhost:80` -> muncul alamat `https://xxxx.trycloudflare.com`.
   (Alamat berubah setiap tunnel dijalankan ulang. Untuk alamat tetap, pakai hosting/domain.)
2. Isi `URL_WEB` di `config/telegram.php`, sertakan nama folder, mis. `https://xxxx.trycloudflare.com/rental-mobil`.
3. Daftarkan ulang menu (Admin → Telegram Bot). Link website muncul di tombol bot, `/web`, dan tombol bagikan WhatsApp di panel admin.
4. Link bot untuk dibagikan: https://t.me/Assistant_Sewa_Mobil_bot
