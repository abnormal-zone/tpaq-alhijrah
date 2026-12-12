@echo off
REM Demo online sementara: aplikasi di laptop ini dibuka lewat alamat HTTPS acak dari Cloudflare.
REM Alamat hanya hidup selama jendela ini terbuka. Data yang dipakai adalah data contoh di laptop.
setlocal
cd /d "%~dp0.."
set "PATH=%USERPROFILE%\.config\herd\bin;%ProgramFiles(x86)%\cloudflared;%ProgramFiles%\cloudflared;%PATH%"

where php >nul 2>nul || (echo PHP tidak ditemukan. Pasang Laravel Herd dulu. & pause & exit /b 1)
where cloudflared >nul 2>nul || (echo cloudflared belum terpasang. Jalankan: winget install Cloudflare.cloudflared & pause & exit /b 1)
if not exist .env (copy .env.example .env >nul & php artisan key:generate --force)
if not exist database\database.sqlite type nul > database\database.sqlite

echo.
set /p ULANG="Isi ulang data contoh? Data lama di laptop ini akan dihapus. (y/n) "
if /i "%ULANG%"=="y" (
    php artisan migrate:fresh --force --seeder=DemoSeeder || (pause & exit /b 1)
) else (
    php artisan migrate --force
)
php artisan optimize:clear >nul

start "Server TPAQ (jangan ditutup)" /min cmd /c "cd public && php -S 127.0.0.1:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"

echo.
echo ==============================================================
echo  Sebentar lagi muncul alamat seperti:
echo     https://kata-kata-acak.trycloudflare.com
echo  Bagikan alamat itu ke pengurus. Bisa dibuka dari HP mana pun,
echo  termasuk untuk mencoba absen GPS.
echo  Tutup jendela ini untuk mematikan alamat online.
echo  Jika muncul "status 429", tunggu 1 menit lalu jalankan lagi.
echo ==============================================================
echo.
cloudflared tunnel --no-autoupdate --url http://127.0.0.1:8000
