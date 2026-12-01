@echo off
REM Menjalankan bot Telegram RentalKu (mode polling) di Windows.
REM Biarkan jendela ini tetap terbuka. Otomatis jalan lagi jika terhenti.
cd /d "%~dp0"
set PHP=php
if exist "C:\xampp\php\php.exe" set PHP=C:\xampp\php\php.exe
if exist "C:\laragon\bin\php" for /f "delims=" %%d in ('dir /b /ad /o-n "C:\laragon\bin\php"') do if exist "C:\laragon\bin\php\%%d\php.exe" set PHP=C:\laragon\bin\php\%%d\php.exe
echo Memakai PHP: %PHP%
"%PHP%" telegram\cek_koneksi.php
:ulang
"%PHP%" telegram\polling.php
echo Bot berhenti. Mencoba lagi dalam 5 detik... (tutup jendela untuk berhenti)
timeout /t 5 >nul
goto ulang
