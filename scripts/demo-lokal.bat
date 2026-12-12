@echo off
REM Menjalankan aplikasi TPAQ untuk demo di laptop, dengan data contoh baru.
REM Hanya untuk komputer lokal. Jangan dijalankan di hosting.
setlocal
cd /d "%~dp0.."
set "PATH=%USERPROFILE%\.config\herd\bin;%PATH%"

where php >nul 2>nul || (echo PHP tidak ditemukan. Pasang Laravel Herd dulu. & pause & exit /b 1)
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

echo.
echo ==============================================================
echo  Aplikasi berjalan. Buka di laptop:  http://localhost:8000
echo  Dari HP di WiFi yang sama, buka alamat IPv4 laptop berikut:
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do for /f "tokens=*" %%b in ("%%a") do echo     http://%%b:8000
echo  Akun uji ada di database\seeders\DemoSeeder.php (baris 17).
echo  Tutup jendela ini untuk menghentikan aplikasi.
echo ==============================================================
start "" http://localhost:8000
cd public
php -S 0.0.0.0:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
