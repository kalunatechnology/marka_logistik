@echo off
title Marka Logistik - Laravel Server Launcher
color 0B
echo ===================================================================
echo             MARKA LOGISTIK - LARAVEL INERTIA SYSTEM
echo ===================================================================
echo.
cd /d "%~dp0"

echo [1/2] Menyiapkan database & environment...
if not exist "database\database.sqlite" (
    type nul > database\database.sqlite
    php -d error_reporting=22527 artisan migrate:fresh --seed
)

echo [2/2] Menjalankan server Laravel di http://127.0.0.1:8000 ...
echo.
echo ===================================================================
echo  STATUS: SERVER AKTIF & SIAP DIGUNAKAN!
echo.
echo  Silakan buka link berikut di browser Anda:
echo  --^> http://127.0.0.1:8000/admin/dashboard
echo  --^> http://127.0.0.1:8000/admin/login
echo.
echo  Akun Login Default:
echo    Email    : superadmin@boilerplate.com
echo    Password : rahasia123
echo ===================================================================
echo.
echo Catatan: Jangan tutup jendela hitam ini selama Anda menggunakan web.
echo.

php -d error_reporting=22527 artisan serve --host=127.0.0.1 --port=8000

pause
